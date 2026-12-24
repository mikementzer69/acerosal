<?php

namespace App\Services\Contabilidad;

use App\Models\Asiento;
use App\Models\AsientoDetalle;
use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoMovimiento;
use App\Models\Cxc\CxcPago;
use App\Models\Cxp\CxpPago;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PartidaAutomaticaService
{
    protected MatrizContableService $matriz;

    public function __construct(MatrizContableService $matriz)
    {
        $this->matriz = $matriz;
    }

    /**
     * Genera una partida en Borrador desde un Recibo de Cobro CxC (tipo ABO).
     */
    public function registrarDesdeCxcPago(CxcPago $pago): ?Asiento
    {
        try {
            if (!$this->tablasListas()) {
                return null;
            }

            $idEmpresa = (int) $pago->id_empresa;
            if ($pago->id_asiento || $this->existeOrigen($idEmpresa, 'CXC_PAGO', (int) $pago->id_pago)) {
                return null;
            }

            $pago->loadMissing(['cliente', 'detalles', 'cuentaBancaria']);

            $montoAbono = 0.0;
            $montoRetIva = 0.0;
            $montoDescuento = 0.0;

            foreach ($pago->detalles as $d) {
                $val = round((float) $d->monto_aplicado, 2);
                if ($val <= 0) {
                    continue;
                }
                match ($d->tipo_aplicacion) {
                    'RETENCION_1_IVA' => $montoRetIva = round($montoRetIva + $val, 2),
                    'DESCUENTO'       => $montoDescuento = round($montoDescuento + $val, 2),
                    default           => $montoAbono = round($montoAbono + $val, 2),
                };
            }

            $total = round($montoAbono + $montoRetIva + $montoDescuento, 2);
            if ($total <= 0) {
                return null;
            }

            $ctaCliente = $this->matriz->obtenerCuentaId($idEmpresa, 'cxc_clientes_locales');
            if (!$ctaCliente) {
                Log::warning("PartidaAutomatica CxC #{$pago->id_pago}: falta configurar 'cxc_clientes_locales'.");
                return null;
            }

            $lineas = [];
            $ref = trim(($pago->numero_recibo ?: "ID {$pago->id_pago}") . ' — ' . ($pago->cliente?->nombre ?? 'Cliente'));

            if ($montoAbono > 0) {
                $ctaBanco = $this->resolverCuentaBanco($pago->cuentaBancaria, $idEmpresa, 'bancos_caja_general');
                if (!$ctaBanco) {
                    Log::warning("PartidaAutomatica CxC #{$pago->id_pago}: no se pudo resolver cuenta de banco/caja.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaBanco,
                    'descripcion' => "Ingreso cobro {$ref}",
                    'debe'        => $montoAbono,
                    'haber'       => 0,
                ];
            }

            if ($montoRetIva > 0) {
                $ctaRet = $this->matriz->obtenerCuentaId($idEmpresa, 'cxc_retencion_iva_1');
                if (!$ctaRet) {
                    Log::warning("PartidaAutomatica CxC #{$pago->id_pago}: falta configurar 'cxc_retencion_iva_1'.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaRet,
                    'descripcion' => "Retención 1% IVA {$ref}",
                    'debe'        => $montoRetIva,
                    'haber'       => 0,
                ];
            }

            if ($montoDescuento > 0) {
                $ctaDesc = $this->matriz->obtenerCuentaId($idEmpresa, 'cxc_descuentos_ventas');
                if (!$ctaDesc) {
                    Log::warning("PartidaAutomatica CxC #{$pago->id_pago}: falta configurar 'cxc_descuentos_ventas'.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaDesc,
                    'descripcion' => "Descuento sobre venta {$ref}",
                    'debe'        => $montoDescuento,
                    'haber'       => 0,
                ];
            }

            $lineas[] = [
                'cuenta_id'   => $ctaCliente,
                'descripcion' => "Abono CxC {$ref}",
                'debe'        => 0,
                'haber'       => $total,
            ];

            $fecha = $pago->fecha_pago?->format('Y-m-d') ?: now()->format('Y-m-d');
            $asiento = $this->crearAsiento(
                $idEmpresa,
                'ABO',
                $fecha,
                "Cobro CxC {$ref}",
                'CXC_PAGO',
                (int) $pago->id_pago,
                $lineas
            );

            if ($asiento) {
                DB::table('cxc_pagos')
                    ->where('id_pago', $pago->id_pago)
                    ->update(['id_asiento' => $asiento->id]);
            }

            return $asiento;
        } catch (\Throwable $e) {
            Log::warning("PartidaAutomatica CxC #{$pago->id_pago} omitida: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Genera una partida en Borrador desde un Comprobante de Egreso CxP (CH / NC / E).
     */
    public function registrarDesdeCxpPago(CxpPago $pago): ?Asiento
    {
        try {
            if (!$this->tablasListas()) {
                return null;
            }

            $idEmpresa = (int) $pago->id_empresa;
            if ($pago->id_asiento || $this->existeOrigen($idEmpresa, 'CXP_PAGO', (int) $pago->id_pago_cxp)) {
                return null;
            }

            $pago->loadMissing(['proveedor', 'detalles', 'cuentaBancaria']);

            $montoBanco = 0.0;
            $montoRetRenta = 0.0;
            $montoRetIva = 0.0;
            $montoDescuento = 0.0;

            foreach ($pago->detalles as $d) {
                $val = round((float) $d->monto_aplicado, 2);
                if ($val <= 0) {
                    continue;
                }
                match ($d->tipo_aplicacion) {
                    'RETENCION_RENTA_10' => $montoRetRenta = round($montoRetRenta + $val, 2),
                    'RETENCION_IVA_1'    => $montoRetIva = round($montoRetIva + $val, 2),
                    'DESCUENTO'          => $montoDescuento = round($montoDescuento + $val, 2),
                    default              => $montoBanco = round($montoBanco + $val, 2),
                };
            }

            $total = round($montoBanco + $montoRetRenta + $montoRetIva + $montoDescuento, 2);
            if ($total <= 0) {
                return null;
            }

            $ctaProveedor = $this->matriz->obtenerCuentaId($idEmpresa, 'cxp_proveedores_locales');
            if (!$ctaProveedor) {
                Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp}: falta configurar 'cxp_proveedores_locales'.");
                return null;
            }

            $ref = trim(($pago->numero_egreso ?: "ID {$pago->id_pago_cxp}") . ' — ' . ($pago->proveedor?->nombre ?? 'Proveedor'));
            $lineas = [[
                'cuenta_id'   => $ctaProveedor,
                'descripcion' => "Pago CxP {$ref}",
                'debe'        => $total,
                'haber'       => 0,
            ]];

            if ($montoBanco > 0) {
                $ctaBanco = $this->resolverCuentaBanco($pago->cuentaBancaria, $idEmpresa, 'bancos_caja_general');
                if (!$ctaBanco) {
                    Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp}: no se pudo resolver cuenta bancaria/caja.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaBanco,
                    'descripcion' => "Desembolso {$ref}",
                    'debe'        => 0,
                    'haber'       => $montoBanco,
                ];
            }

            if ($montoRetRenta > 0) {
                $ctaRenta = $this->matriz->obtenerCuentaId($idEmpresa, 'cxp_retencion_renta_10');
                if (!$ctaRenta) {
                    Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp}: falta configurar 'cxp_retencion_renta_10'.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaRenta,
                    'descripcion' => "Retención 10% Renta {$ref}",
                    'debe'        => 0,
                    'haber'       => $montoRetRenta,
                ];
            }

            if ($montoRetIva > 0) {
                $ctaIva = $this->matriz->obtenerCuentaId($idEmpresa, 'cxp_retencion_iva_1_pagar');
                if (!$ctaIva) {
                    Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp}: falta configurar 'cxp_retencion_iva_1_pagar'.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaIva,
                    'descripcion' => "Retención 1% IVA {$ref}",
                    'debe'        => 0,
                    'haber'       => $montoRetIva,
                ];
            }

            if ($montoDescuento > 0) {
                $ctaDesc = $this->matriz->obtenerCuentaId($idEmpresa, 'cxp_descuentos_compras');
                if (!$ctaDesc) {
                    Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp}: falta configurar 'cxp_descuentos_compras'.");
                    return null;
                }
                $lineas[] = [
                    'cuenta_id'   => $ctaDesc,
                    'descripcion' => "Descuento sobre compra {$ref}",
                    'debe'        => 0,
                    'haber'       => $montoDescuento,
                ];
            }

            $tipoPartida = match (strtoupper((string) $pago->forma_pago)) {
                'CHEQUE'   => 'CH',
                'EFECTIVO' => 'E',
                default    => 'NC',
            };

            $fecha = $pago->fecha_pago?->format('Y-m-d') ?: now()->format('Y-m-d');
            $asiento = $this->crearAsiento(
                $idEmpresa,
                $tipoPartida,
                $fecha,
                "Egreso CxP {$ref}",
                'CXP_PAGO',
                (int) $pago->id_pago_cxp,
                $lineas
            );

            if ($asiento) {
                DB::table('cxp_pagos')
                    ->where('id_pago_cxp', $pago->id_pago_cxp)
                    ->update(['id_asiento' => $asiento->id]);
            }

            return $asiento;
        } catch (\Throwable $e) {
            Log::warning("PartidaAutomatica CxP #{$pago->id_pago_cxp} omitida: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Genera una partida en Borrador desde un movimiento bancario manual (E / CH / RM / NC).
     */
    public function registrarDesdeBancoMovimiento(BancoMovimiento $mov): ?Asiento
    {
        try {
            if (!$this->tablasListas()) {
                return null;
            }

            $idEmpresa = (int) $mov->id_empresa;
            if ($mov->id_asiento || $this->existeOrigen($idEmpresa, 'BANCO_MOV', (int) $mov->id_movimiento)) {
                return null;
            }

            // No duplicar asientos de movimientos ya generados por CxC/CxP o traspasos
            if (in_array(strtoupper((string) $mov->origen_modulo), ['CXC', 'CXP', 'TRASPASO'], true)) {
                return null;
            }

            $monto = round((float) $mov->monto, 2);
            if ($monto <= 0) {
                return null;
            }

            $mov->loadMissing('cuentaBancaria');
            $ctaBanco = $this->resolverCuentaBanco($mov->cuentaBancaria, $idEmpresa, 'bancos_caja_general');
            if (!$ctaBanco) {
                Log::warning("PartidaAutomatica BancoMov #{$mov->id_movimiento}: no se pudo resolver cuenta bancaria/caja.");
                return null;
            }

            $subtipo = strtoupper((string) $mov->subtipo);
            $tipo = strtoupper((string) $mov->tipo);

            $claveContra = match ($subtipo) {
                'COMISION', 'NOTA_DEBITO' => 'bancos_comisiones_cargos',
                'NOTA_CREDITO'            => 'bancos_intereses_ganados',
                'GASTO_DIRECTO'           => 'cxp_gasto_otros',
                'CHEQUE'                  => 'cxp_proveedores_locales',
                'REMESA_INGRESO'          => 'bancos_caja_general',
                default                   => null,
            };

            if (!$claveContra) {
                return null;
            }

            $ctaContra = $this->matriz->obtenerCuentaId($idEmpresa, $claveContra);
            if (!$ctaContra || $ctaContra === $ctaBanco) {
                return null;
            }

            $tipoPartida = match ($subtipo) {
                'CHEQUE'         => 'CH',
                'REMESA_INGRESO' => 'RM',
                'COMISION', 'NOTA_DEBITO' => 'NC',
                default          => ($tipo === 'INGRESO' ? 'RM' : 'E'),
            };

            $desc = trim(($mov->numero_documento ? "[{$mov->numero_documento}] " : '') . ($mov->concepto ?: $mov->subtipo_texto));

            if ($tipo === 'INGRESO') {
                $lineas = [
                    ['cuenta_id' => $ctaBanco, 'descripcion' => $desc, 'debe' => $monto, 'haber' => 0],
                    ['cuenta_id' => $ctaContra, 'descripcion' => $desc, 'debe' => 0, 'haber' => $monto],
                ];
            } else {
                $lineas = [
                    ['cuenta_id' => $ctaContra, 'descripcion' => $desc, 'debe' => $monto, 'haber' => 0],
                    ['cuenta_id' => $ctaBanco, 'descripcion' => $desc, 'debe' => 0, 'haber' => $monto],
                ];
            }

            $fecha = $mov->fecha?->format('Y-m-d') ?: now()->format('Y-m-d');
            $asiento = $this->crearAsiento(
                $idEmpresa,
                $tipoPartida,
                $fecha,
                "Banco ({$subtipo}): {$desc}",
                'BANCO_MOV',
                (int) $mov->id_movimiento,
                $lineas
            );

            if ($asiento) {
                DB::table('bancos_movimientos')
                    ->where('id_movimiento', $mov->id_movimiento)
                    ->update(['id_asiento' => $asiento->id]);
            }

            return $asiento;
        } catch (\Throwable $e) {
            Log::warning("PartidaAutomatica BancoMov #{$mov->id_movimiento} omitida: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Genera una partida de Diario (D) en Borrador para un traspaso entre cuentas propias.
     */
    public function registrarDesdeTraspaso(BancoMovimiento $egreso, BancoMovimiento $ingreso): ?Asiento
    {
        try {
            if (!$this->tablasListas()) {
                return null;
            }

            $idEmpresa = (int) $egreso->id_empresa;
            if ($egreso->id_asiento || $this->existeOrigen($idEmpresa, 'BANCO_TRASPASO', (int) $egreso->id_movimiento)) {
                return null;
            }

            $monto = round((float) $egreso->monto, 2);
            if ($monto <= 0) {
                return null;
            }

            $egreso->loadMissing('cuentaBancaria');
            $ingreso->loadMissing('cuentaBancaria');

            $ctaOrigen  = $this->resolverCuentaBanco($egreso->cuentaBancaria, $idEmpresa, null);
            $ctaDestino = $this->resolverCuentaBanco($ingreso->cuentaBancaria, $idEmpresa, null);

            if (!$ctaOrigen || !$ctaDestino || $ctaOrigen === $ctaDestino) {
                return null;
            }

            $desc = trim("Traspaso {$egreso->cuentaBancaria?->nombre_banco} → {$ingreso->cuentaBancaria?->nombre_banco} " . ($egreso->numero_documento ?: ''));
            $lineas = [
                ['cuenta_id' => $ctaDestino, 'descripcion' => $desc, 'debe' => $monto, 'haber' => 0],
                ['cuenta_id' => $ctaOrigen, 'descripcion' => $desc, 'debe' => 0, 'haber' => $monto],
            ];

            $fecha = $egreso->fecha?->format('Y-m-d') ?: now()->format('Y-m-d');
            $asiento = $this->crearAsiento(
                $idEmpresa,
                'D',
                $fecha,
                $desc,
                'BANCO_TRASPASO',
                (int) $egreso->id_movimiento,
                $lineas
            );

            if ($asiento) {
                DB::table('bancos_movimientos')
                    ->whereIn('id_movimiento', [$egreso->id_movimiento, $ingreso->id_movimiento])
                    ->update(['id_asiento' => $asiento->id]);
            }

            return $asiento;
        } catch (\Throwable $e) {
            Log::warning("PartidaAutomatica Traspaso #{$egreso->id_movimiento} omitida: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Marca como anulado un asiento vinculado si el documento origen se anula.
     */
    public function anularAsiento(?int $idAsiento, int $idEmpresa, string $motivo = ''): void
    {
        try {
            if (!$idAsiento || !$this->tablasListas()) {
                return;
            }

            $asiento = Asiento::withoutGlobalScope('empresa')
                ->where('idEmpresa', $idEmpresa)
                ->where('id', $idAsiento)
                ->first();

            if (!$asiento) {
                return;
            }

            $nuevaDesc = mb_substr(
                trim($asiento->descripcion . ' [ANULADO: ' . ($motivo ?: 'Documento origen anulado') . ']'),
                0,
                255
            );

            $asiento->update([
                'estado'      => 'anulado',
                'activo'      => 0,
                'descripcion' => $nuevaDesc,
            ]);
        } catch (\Throwable $e) {
            Log::warning("AnularAsiento #{$idAsiento} omitido: " . $e->getMessage());
        }
    }

    /**
     * Crea el asiento y sus detalles en una transacción validando partida doble.
     */
    protected function crearAsiento(
        int $idEmpresa,
        string $tipoPartida,
        string $fecha,
        string $descripcion,
        string $origenModulo,
        int $origenId,
        array $lineas
    ): ?Asiento {
        $totalDebe  = round(array_sum(array_column($lineas, 'debe')), 2);
        $totalHaber = round(array_sum(array_column($lineas, 'haber')), 2);

        if ($totalDebe <= 0 || abs($totalDebe - $totalHaber) > 0.009) {
            Log::warning("PartidaAutomatica {$origenModulo} #{$origenId}: no cuadra ({$totalDebe} vs {$totalHaber}).");
            return null;
        }

        return DB::transaction(function () use ($idEmpresa, $tipoPartida, $fecha, $descripcion, $origenModulo, $origenId, $lineas, $totalDebe, $totalHaber) {
            $corr = $this->matriz->obtenerSiguienteCorrelativo($idEmpresa, $tipoPartida, $fecha);

            $asiento = Asiento::withoutGlobalScope('empresa')->create([
                'idEmpresa'      => $idEmpresa,
                'tipo_partida'   => $tipoPartida,
                'correlativo'    => $corr['correlativo'],
                'numero_partida' => $corr['numero_partida'],
                'fecha'          => $fecha,
                'descripcion'    => mb_substr($descripcion, 0, 255),
                'total_debe'     => $totalDebe,
                'total_haber'    => $totalHaber,
                'estado'         => 'borrador',
                'origen_modulo'  => $origenModulo,
                'origen_id'      => $origenId,
                'activo'         => 1,
            ]);

            foreach ($lineas as $l) {
                AsientoDetalle::create([
                    'idEmpresa'   => $idEmpresa,
                    'asiento_id'  => $asiento->id,
                    'cuenta_id'   => (int) $l['cuenta_id'],
                    'descripcion' => mb_substr((string) ($l['descripcion'] ?? ''), 0, 255),
                    'debe'        => round((float) $l['debe'], 2),
                    'haber'       => round((float) $l['haber'], 2),
                ]);
            }

            return $asiento;
        });
    }

    protected function resolverCuentaBanco(?BancoCuenta $banco, int $idEmpresa, ?string $fallbackClave): ?int
    {
        if ($banco && $banco->id_cuenta_contable) {
            return (int) $banco->id_cuenta_contable;
        }

        if ($banco) {
            if ($banco->tipo_cuenta === 'CAJA_GENERAL') {
                return $this->matriz->obtenerCuentaId($idEmpresa, 'bancos_caja_general');
            }
            if ($banco->tipo_cuenta === 'CAJA_CHICA') {
                return $this->matriz->obtenerCuentaId($idEmpresa, 'bancos_caja_chica');
            }
        }

        return $fallbackClave ? $this->matriz->obtenerCuentaId($idEmpresa, $fallbackClave) : null;
    }

    protected function existeOrigen(int $idEmpresa, string $modulo, int $origenId): bool
    {
        return Asiento::withoutGlobalScope('empresa')
            ->where('idEmpresa', $idEmpresa)
            ->where('origen_modulo', $modulo)
            ->where('origen_id', $origenId)
            ->where('estado', '!=', 'anulado')
            ->exists();
    }

    protected function tablasListas(): bool
    {
        return Schema::hasTable('cuentas')
            && Schema::hasTable('asientos')
            && Schema::hasTable('asiento_detalles')
            && Schema::hasTable('contabilidad_config')
            && Schema::hasColumn('asientos', 'tipo_partida');
    }
}
