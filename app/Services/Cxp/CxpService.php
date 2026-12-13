<?php

namespace App\Services\Cxp;

use App\Models\Bancos\BancoCuenta;
use App\Models\Cxp\CxpCuenta;
use App\Models\Cxp\CxpMovimiento;
use App\Models\Cxp\CxpPago;
use App\Models\Cxp\CxpPagoDetalle;
use App\Models\Inventario\Compra;
use App\Models\Inventario\Proveedor;
use App\Services\Bancos\BancoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CxpService
{
    public function obtenerSaldoProveedor(int $idProveedor, int $idEmpresa): float
    {
        return round((float) CxpCuenta::where('id_empresa', $idEmpresa)
            ->where('id_proveedor', $idProveedor)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->sum('saldo_pendiente'), 2);
    }

    public function generarSiguienteNumeroEgreso(int $idEmpresa): string
    {
        $maxId = (int) (DB::table('cxp_pagos')
            ->where('id_empresa', $idEmpresa)
            ->max('id_pago_cxp') ?? 0);
        return 'EGR-' . str_pad((string) ($maxId + 1), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Importa automáticamente las compras registradas en `compras` que aún no existen en `cxp_cuentas`.
     */
    public function sincronizarDesdeCompras(int $idEmpresa, ?int $idUsuario = null, int $diasCreditoDefecto = 30): array
    {
        $existentesIds = CxpCuenta::where('id_empresa', $idEmpresa)
            ->whereNotNull('id_compra')
            ->pluck('id_compra')
            ->all();

        $compras = Compra::with('proveedor')
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->when(!empty($existentesIds), fn($q) => $q->whereNotIn('id_compra', $existentesIds))
            ->orderBy('id_compra', 'asc')
            ->get();

        $importadas = 0;
        $omitidasSinMonto = 0;

        foreach ($compras as $comp) {
            $monto = round((float) ($comp->total_factura ?: $comp->importe_total_factura ?: 0), 2);
            if ($monto <= 0.004 || empty($comp->id_proveedor)) {
                $omitidasSinMonto++;
                continue;
            }

            $origenProv = strtoupper(trim((string) ($comp->proveedor?->origen ?? '')));
            $esImport = in_array($origenProv, ['E', 'EXTRANJERO', 'IMPORTACION', 'IMPORTACIÓN', 'INTERNACIONAL'], true);
            $fEmi = $comp->fecha_emision_factura ?: ($comp->fecha_ingreso ?: now()->toDateString());
            $numDoc = trim((string) ($comp->numero_factura ?: ('COMP-' . $comp->id_compra)));

            $this->registrarCargo([
                'id_proveedor'     => (int) $comp->id_proveedor,
                'id_compra'        => (int) $comp->id_compra,
                'origen'           => 'COMPRA',
                'tipo_documento'   => $esImport ? 'IMPORT' : 'CCF',
                'numero_documento' => $numDoc,
                'fecha_emision'    => Carbon::parse($fEmi)->toDateString(),
                'dias_credito'     => $diasCreditoDefecto,
                'categoria_gasto'  => 'Inventario / Acero',
                'monto_original'   => $monto,
                'saldo_pendiente'  => $monto,
                'observaciones'    => "Importado automáticamente desde Compra #{$comp->id_compra}",
            ], $idEmpresa, $idUsuario);

            $importadas++;
        }

        return [
            'importadas'         => $importadas,
            'omitidas_sin_monto' => $omitidasSinMonto,
            'revisadas'          => $compras->count(),
        ];
    }

    /**
     * Registra una nueva factura de compra, gasto operativo o saldo inicial por pagar.
     */
    public function registrarCargo(array $data, int $idEmpresa, ?int $idUsuario = null): CxpCuenta
    {
        return DB::transaction(function () use ($data, $idEmpresa, $idUsuario) {
            $proveedor = Proveedor::findOrFail((int) $data['id_proveedor']);

            $origen = strtoupper(trim((string) ($data['origen'] ?? 'GASTO')));
            if (!in_array($origen, ['COMPRA', 'GASTO', 'SALDO_INICIAL', 'MANUAL', 'DTE_JSON'], true)) {
                $origen = 'GASTO';
            }

            $tipoDoc = strtoupper(trim((string) ($data['tipo_documento'] ?? 'CCF')));
            $numDoc = trim((string) $data['numero_documento']);
            $fEmi = Carbon::parse($data['fecha_emision'])->startOfDay();
            $dias = max(0, (int) ($data['dias_credito'] ?? 30));
            $fVenc = !empty($data['fecha_vencimiento'])
                ? Carbon::parse($data['fecha_vencimiento'])->startOfDay()
                : $fEmi->copy()->addDays($dias);

            $montoOriginal = round((float) $data['monto_original'], 2);
            if ($montoOriginal <= 0.004) {
                throw new \InvalidArgumentException('El monto original debe ser mayor a $0.00.');
            }

            $saldoPend = isset($data['saldo_pendiente']) && $data['saldo_pendiente'] !== '' && $data['saldo_pendiente'] !== null
                ? round((float) $data['saldo_pendiente'], 2)
                : $montoOriginal;
            if ($saldoPend > $montoOriginal) {
                $saldoPend = $montoOriginal;
            }
            if ($saldoPend <= 0.004) {
                throw new \InvalidArgumentException('El saldo pendiente debe ser mayor a $0.00.');
            }

            $pagadoPrevio = round(max(0.00, $montoOriginal - $saldoPend), 2);
            $estado = $pagadoPrevio > 0.004 ? 'PARCIAL' : 'PENDIENTE';

            $datosCrear = [
                'id_empresa'        => $idEmpresa,
                'id_proveedor'      => $proveedor->id_proveedor,
                'id_compra'         => !empty($data['id_compra']) ? (int) $data['id_compra'] : null,
                'origen'            => $origen,
                'tipo_documento'    => $tipoDoc,
                'numero_documento'  => $numDoc,
                'fecha_emision'     => $fEmi->toDateString(),
                'dias_credito'      => $dias,
                'fecha_vencimiento' => $fVenc->toDateString(),
                'categoria_gasto'   => !empty($data['categoria_gasto']) ? trim((string) $data['categoria_gasto']) : 'Otros Gastos',
                'monto_original'    => $montoOriginal,
                'monto_pagado'      => $pagadoPrevio,
                'saldo_pendiente'   => $saldoPend,
                'estado'            => $estado,
                'observaciones'     => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
                'creado_por'        => $idUsuario,
            ];

            if (Schema::hasColumn('cxp_cuentas', 'dte_codigo_generacion')) {
                $datosCrear['dte_codigo_generacion'] = !empty($data['dte_codigo_generacion']) ? strtoupper(trim((string) $data['dte_codigo_generacion'])) : null;
                $datosCrear['dte_numero_control'] = !empty($data['dte_numero_control']) ? trim((string) $data['dte_numero_control']) : null;
                $datosCrear['dte_sello_recibido'] = !empty($data['dte_sello_recibido']) ? trim((string) $data['dte_sello_recibido']) : null;
                $datosCrear['condicion_operacion'] = isset($data['condicion_operacion']) ? (int) $data['condicion_operacion'] : 2;
                $datosCrear['monto_gravado'] = round((float) ($data['monto_gravado'] ?? 0), 2);
                $datosCrear['monto_exento'] = round((float) ($data['monto_exento'] ?? 0), 2);
                $datosCrear['monto_iva'] = round((float) ($data['monto_iva'] ?? 0), 2);
                $datosCrear['monto_ret_perc'] = round((float) ($data['monto_ret_perc'] ?? 0), 2);
            }

            $cuenta = CxpCuenta::create($datosCrear);

            $nuevoSaldo = $this->obtenerSaldoProveedor((int) $proveedor->id_proveedor, $idEmpresa);
            $tipoMov = match ($origen) {
                'COMPRA'        => 'CARGO_COMPRA',
                'SALDO_INICIAL' => 'SALDO_INICIAL',
                default         => 'CARGO_GASTO',
            };

            CxpMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_proveedor'    => $proveedor->id_proveedor,
                'id_cxp'          => $cuenta->id_cxp,
                'fecha'           => $fEmi->toDateString(),
                'tipo_movimiento' => $tipoMov,
                'referencia'      => $numDoc,
                'cargo'           => $saldoPend,
                'abono'           => 0.00,
                'saldo_acumulado' => $nuevoSaldo,
                'concepto'        => "{$cuenta->tipo_label} {$numDoc} ({$cuenta->categoria_gasto})" . ($cuenta->observaciones ? " — {$cuenta->observaciones}" : ''),
                'id_usuario'      => $idUsuario,
            ]);

            return $cuenta;
        });
    }

    /**
     * Registra un Comprobante de Egreso / Pago a Proveedor aplicable a 1 o N facturas
     * y genera automáticamente el egreso (cheque o transferencia) en el Módulo de Bancos.
     */
    public function registrarPago(
        array $cabecera,
        array $aplicaciones,
        int $idEmpresa,
        ?int $idUsuario = null
    ): CxpPago {
        return DB::transaction(function () use ($cabecera, $aplicaciones, $idEmpresa, $idUsuario) {
            $idProveedor = (int) $cabecera['id_proveedor'];
            $proveedor = Proveedor::findOrFail($idProveedor);

            $lineas = [];
            foreach ($aplicaciones as $ap) {
                $monto = round((float) ($ap['monto_aplicado'] ?? 0), 2);
                $idCxp = (int) ($ap['id_cxp'] ?? 0);
                if ($idCxp <= 0 || $monto <= 0.004) {
                    continue;
                }
                $tipoAp = strtoupper(trim((string) ($ap['tipo_aplicacion'] ?? 'ABONO')));
                if (!array_key_exists($tipoAp, CxpPagoDetalle::TIPOS_APLICACION)) {
                    $tipoAp = 'ABONO';
                }
                $lineas[] = [
                    'id_cxp'          => $idCxp,
                    'monto_aplicado'  => $monto,
                    'tipo_aplicacion' => $tipoAp,
                ];
            }

            if (empty($lineas)) {
                throw new \InvalidArgumentException('Debe aplicar un monto mayor a $0.00 al menos a una factura pendiente.');
            }

            $idsCuentas = array_values(array_unique(array_column($lineas, 'id_cxp')));
            $cuentasLock = CxpCuenta::where('id_empresa', $idEmpresa)
                ->where('id_proveedor', $idProveedor)
                ->whereIn('id_cxp', $idsCuentas)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_cxp');

            // Validar suma por factura
            $porCuenta = [];
            foreach ($lineas as $l) {
                $porCuenta[$l['id_cxp']] = round(($porCuenta[$l['id_cxp']] ?? 0.0) + $l['monto_aplicado'], 2);
            }
            foreach ($porCuenta as $idCxp => $suma) {
                $cta = $cuentasLock->get($idCxp);
                if (!$cta || in_array($cta->estado, ['ANULADA', 'PAGADA'], true)) {
                    throw new \RuntimeException("El documento CxP #{$idCxp} no está disponible para pago.");
                }
                if ($suma > ((float) $cta->saldo_pendiente + 0.01)) {
                    throw new \InvalidArgumentException(
                        "El monto aplicado (\$" . number_format($suma, 2) . ") supera el saldo pendiente de {$cta->numero_documento} (\$" . number_format($cta->saldo_pendiente, 2) . ').'
                    );
                }
            }

            $numeroEgreso = !empty($cabecera['numero_egreso'])
                ? trim((string) $cabecera['numero_egreso'])
                : $this->generarSiguienteNumeroEgreso($idEmpresa);
            $fechaPago = !empty($cabecera['fecha_pago'])
                ? Carbon::parse($cabecera['fecha_pago'])->toDateString()
                : now()->toDateString();
            $formaPago = strtoupper(trim((string) ($cabecera['forma_pago'] ?? 'TRANSFERENCIA')));
            $idCuentaBancaria = !empty($cabecera['id_cuenta_bancaria']) ? (int) $cabecera['id_cuenta_bancaria'] : null;
            $refCheque = !empty($cabecera['numero_cheque_ref']) ? trim((string) $cabecera['numero_cheque_ref']) : null;

            $montoTotal = 0.00;
            $montoBanco = 0.00;
            $montoRetenciones = 0.00;
            foreach ($lineas as $l) {
                $montoTotal = round($montoTotal + $l['monto_aplicado'], 2);
                if ($l['tipo_aplicacion'] === 'ABONO') {
                    $montoBanco = round($montoBanco + $l['monto_aplicado'], 2);
                } else {
                    $montoRetenciones = round($montoRetenciones + $l['monto_aplicado'], 2);
                }
            }

            $pago = CxpPago::create([
                'id_empresa'         => $idEmpresa,
                'id_proveedor'       => $idProveedor,
                'numero_egreso'      => $numeroEgreso,
                'fecha_pago'         => $fechaPago,
                'forma_pago'         => $formaPago,
                'id_cuenta_bancaria' => $idCuentaBancaria,
                'numero_cheque_ref'  => $refCheque,
                'monto_total'        => $montoTotal,
                'monto_banco'        => $montoBanco,
                'monto_retenciones'  => $montoRetenciones,
                'observaciones'      => !empty($cabecera['observaciones']) ? trim((string) $cabecera['observaciones']) : null,
                'estado'             => 'APLICADO',
                'registrado_por'     => $idUsuario,
            ]);

            $docsTxt = [];
            foreach ($lineas as $l) {
                /** @var CxpCuenta $cta */
                $cta = $cuentasLock->get($l['id_cxp']);
                $saldoAnt = round((float) $cta->saldo_pendiente, 2);
                $aplicar = min($saldoAnt, $l['monto_aplicado']);
                $saldoPost = max(0.00, round($saldoAnt - $aplicar, 2));
                $nuevoPagado = round((float) $cta->monto_pagado + $aplicar, 2);
                $nuevoEst = $saldoPost <= 0.004 ? 'PAGADA' : 'PARCIAL';

                $cta->update([
                    'monto_pagado'    => $nuevoPagado,
                    'saldo_pendiente' => $saldoPost,
                    'estado'          => $nuevoEst,
                ]);

                CxpPagoDetalle::create([
                    'id_pago_cxp'     => $pago->id_pago_cxp,
                    'id_cxp'          => $cta->id_cxp,
                    'tipo_aplicacion' => $l['tipo_aplicacion'],
                    'saldo_anterior'  => $saldoAnt,
                    'monto_aplicado'  => $aplicar,
                    'saldo_posterior' => $saldoPost,
                ]);

                $docsTxt[] = "{$cta->numero_documento} (\$" . number_format($aplicar, 2) . ')';
            }

            $resumenDocs = implode(', ', array_slice($docsTxt, 0, 5)) . (count($docsTxt) > 5 ? ' y más' : '');
            $nuevoSaldoProv = $this->obtenerSaldoProveedor($idProveedor, $idEmpresa);

            CxpMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_proveedor'    => $idProveedor,
                'id_cxp'          => count($idsCuentas) === 1 ? $idsCuentas[0] : null,
                'id_pago_cxp'     => $pago->id_pago_cxp,
                'fecha'           => $fechaPago,
                'tipo_movimiento' => 'PAGO_EGRESO',
                'referencia'      => $numeroEgreso,
                'cargo'           => 0.00,
                'abono'           => $montoTotal,
                'saldo_acumulado' => $nuevoSaldoProv,
                'concepto'        => "Pago Egreso {$numeroEgreso} ({$pago->forma_pago_texto}) aplicado a: {$resumenDocs}",
                'id_usuario'      => $idUsuario,
            ]);

            // Descontar automáticamente de Bancos / Caja si se seleccionó cuenta y hay salida monetaria real
            if ($idCuentaBancaria && $montoBanco > 0.004 && Schema::hasTable('bancos_cuentas')) {
                $ctaBco = BancoCuenta::where('id_empresa', $idEmpresa)
                    ->where('id_cuenta_bancaria', $idCuentaBancaria)
                    ->where('activa', 1)
                    ->first();

                if ($ctaBco) {
                    $subtipoBco = $formaPago === 'CHEQUE' ? 'CHEQUE' : 'PAGO_CXP';
                    $movBco = app(BancoService::class)->registrarMovimiento([
                        'id_cuenta_bancaria'  => $ctaBco->id_cuenta_bancaria,
                        'fecha'               => $fechaPago,
                        'tipo'                => 'EGRESO',
                        'subtipo'             => $subtipoBco,
                        'numero_documento'    => $refCheque ?: ($subtipoBco === 'CHEQUE' ? null : $numeroEgreso),
                        'beneficiario_origen' => $proveedor->nombre,
                        'concepto'            => "Pago CxP {$numeroEgreso} — {$proveedor->nombre} ({$resumenDocs})",
                        'monto'               => $montoBanco,
                        'origen_modulo'       => 'CXP',
                        'origen_id'           => $pago->id_pago_cxp,
                    ], $idEmpresa, $idUsuario);

                    $pago->update([
                        'id_movimiento_banco' => $movBco->id_movimiento,
                        'numero_cheque_ref'   => $movBco->numero_documento ?: $refCheque,
                    ]);
                }
            }

            return $pago->fresh(['proveedor', 'detalles.cuenta', 'cuentaBancaria', 'movimientoBanco']);
        });
    }

    /**
     * Anula un Comprobante de Egreso restaurando saldos de facturas y revirtiendo el egreso en Bancos.
     */
    public function anularPago(int $idPagoCxp, string $motivo, int $idEmpresa, ?int $idUsuario = null): CxpPago
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Ingrese un motivo de anulación válido (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($idPagoCxp, $motivo, $idEmpresa, $idUsuario) {
            $pago = CxpPago::with('detalles')
                ->where('id_empresa', $idEmpresa)
                ->where('id_pago_cxp', $idPagoCxp)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pago->estado === 'ANULADO') {
                throw new \RuntimeException("El egreso {$pago->numero_egreso} ya está anulado.");
            }

            // Revertir primero el movimiento en Bancos (si está conciliado bloqueará la transacción)
            if ($pago->id_movimiento_banco && Schema::hasTable('bancos_movimientos')) {
                app(BancoService::class)->anularMovimiento(
                    (int) $pago->id_movimiento_banco,
                    "Anulación Pago CxP {$pago->numero_egreso}: {$motivo}",
                    $idEmpresa,
                    $idUsuario,
                    true
                );
            }

            $idsCuentas = $pago->detalles->pluck('id_cxp')->unique()->values()->all();
            $cuentasLock = CxpCuenta::where('id_empresa', $idEmpresa)
                ->whereIn('id_cxp', $idsCuentas)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_cxp');

            foreach ($pago->detalles as $det) {
                $cta = $cuentasLock->get($det->id_cxp);
                if (!$cta || $cta->estado === 'ANULADA') {
                    continue;
                }
                $rev = round((float) $det->monto_aplicado, 2);
                $nuevoPagado = max(0.00, round((float) $cta->monto_pagado - $rev, 2));
                $nuevoSaldo = min((float) $cta->monto_original, round((float) $cta->saldo_pendiente + $rev, 2));
                $nuevoEst = $nuevoSaldo <= 0.004 ? 'PAGADA' : ($nuevoPagado > 0.004 ? 'PARCIAL' : 'PENDIENTE');

                $cta->update([
                    'monto_pagado'    => $nuevoPagado,
                    'saldo_pendiente' => $nuevoSaldo,
                    'estado'          => $nuevoEst,
                ]);
            }

            $pago->update([
                'estado'           => 'ANULADO',
                'motivo_anulacion' => $motivo,
                'anulado_por'      => $idUsuario,
                'anulado_at'       => now(),
            ]);

            $nuevoSaldoProv = $this->obtenerSaldoProveedor((int) $pago->id_proveedor, $idEmpresa);

            CxpMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_proveedor'    => $pago->id_proveedor,
                'id_cxp'          => count($idsCuentas) === 1 ? $idsCuentas[0] : null,
                'id_pago_cxp'     => $pago->id_pago_cxp,
                'fecha'           => now()->toDateString(),
                'tipo_movimiento' => 'ANULACION_PAGO',
                'referencia'      => $pago->numero_egreso,
                'cargo'           => round((float) $pago->monto_total, 2),
                'abono'           => 0.00,
                'saldo_acumulado' => $nuevoSaldoProv,
                'concepto'        => "Reversión por anulación de Egreso {$pago->numero_egreso} — Motivo: {$motivo}",
                'id_usuario'      => $idUsuario,
            ]);

            return $pago->fresh();
        });
    }

    /**
     * Anula una cuenta por pagar si no tiene pagos aplicados.
     */
    public function anularCuenta(int $idCxp, string $motivo, int $idEmpresa, ?int $idUsuario = null): CxpCuenta
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Ingrese un motivo de anulación válido (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($idCxp, $motivo, $idEmpresa, $idUsuario) {
            $cta = CxpCuenta::where('id_empresa', $idEmpresa)
                ->where('id_cxp', $idCxp)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cta->estado === 'ANULADA') {
                throw new \RuntimeException('Este documento ya está anulado.');
            }

            $tienePagos = DB::table('cxp_pago_detalles as d')
                ->join('cxp_pagos as p', 'd.id_pago_cxp', '=', 'p.id_pago_cxp')
                ->where('d.id_cxp', $cta->id_cxp)
                ->where('p.estado', 'APLICADO')
                ->exists();

            if ($tienePagos) {
                throw new \RuntimeException('Este documento tiene egresos aplicados. Anule primero los pagos asociados.');
            }

            $saldoRev = round((float) $cta->saldo_pendiente, 2);
            $cta->update([
                'saldo_pendiente'  => 0.00,
                'estado'           => 'ANULADA',
                'anulado_por'      => $idUsuario,
                'motivo_anulacion' => $motivo,
                'anulado_at'       => now(),
            ]);

            $nuevoSaldo = $this->obtenerSaldoProveedor((int) $cta->id_proveedor, $idEmpresa);
            CxpMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_proveedor'    => $cta->id_proveedor,
                'id_cxp'          => $cta->id_cxp,
                'fecha'           => now()->toDateString(),
                'tipo_movimiento' => 'ANULACION_CARGO',
                'referencia'      => $cta->numero_documento,
                'cargo'           => 0.00,
                'abono'           => $saldoRev,
                'saldo_acumulado' => $nuevoSaldo,
                'concepto'        => "Anulación de documento {$cta->numero_documento} — Motivo: {$motivo}",
                'id_usuario'      => $idUsuario,
            ]);

            return $cta->fresh();
        });
    }

    /**
     * Construye el reporte de Antigüedad de Saldos por Proveedor.
     */
    public function construirAntiguedadSaldos(array $filtros, int $idEmpresa): array
    {
        $fechaCorte = !empty($filtros['fecha_corte'])
            ? Carbon::parse($filtros['fecha_corte'])->startOfDay()
            : now()->startOfDay();

        $query = CxpCuenta::with('proveedor')
            ->where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004);

        if (!empty($filtros['id_proveedor'])) {
            $query->where('id_proveedor', (int) $filtros['id_proveedor']);
        }
        if (!empty($filtros['categoria_gasto'])) {
            $query->where('categoria_gasto', trim((string) $filtros['categoria_gasto']));
        }

        $cuentas = $query->orderBy('fecha_vencimiento', 'asc')->get();

        $agrupado = [];
        $totales = ['vigente' => 0.0, 'd1_30' => 0.0, 'd31_60' => 0.0, 'd61_90' => 0.0, 'd91_mas' => 0.0, 'total' => 0.0, 'docs' => 0];

        foreach ($cuentas as $c) {
            $pid = (int) $c->id_proveedor;
            if (!isset($agrupado[$pid])) {
                $agrupado[$pid] = [
                    'id_proveedor' => $pid,
                    'nombre'       => $c->proveedor?->nombre ?? ("Proveedor #{$pid}"),
                    'origen'       => $c->proveedor?->origen ?? '',
                    'docs'         => 0,
                    'vigente'      => 0.0,
                    'd1_30'        => 0.0,
                    'd31_60'       => 0.0,
                    'd61_90'       => 0.0,
                    'd91_mas'      => 0.0,
                    'total'        => 0.0,
                ];
            }

            $saldo = round((float) $c->saldo_pendiente, 2);
            $mora = $c->diasMora($fechaCorte);
            $bucket = $mora <= 0 ? 'vigente' : ($mora <= 30 ? 'd1_30' : ($mora <= 60 ? 'd31_60' : ($mora <= 90 ? 'd61_90' : 'd91_mas')));

            $agrupado[$pid][$bucket] = round($agrupado[$pid][$bucket] + $saldo, 2);
            $agrupado[$pid]['total'] = round($agrupado[$pid]['total'] + $saldo, 2);
            $agrupado[$pid]['docs']++;

            $totales[$bucket] = round($totales[$bucket] + $saldo, 2);
            $totales['total'] = round($totales['total'] + $saldo, 2);
            $totales['docs']++;
        }

        usort($agrupado, fn($a, $b) => $b['total'] <=> $a['total']);

        return [
            'fecha_corte' => $fechaCorte->toDateString(),
            'filas'       => array_values($agrupado),
            'totales'     => $totales,
        ];
    }

    /**
     * Construye el Estado de Cuenta / Kárdex histórico de un Proveedor.
     */
    public function construirEstadoCuentaProveedor(int $idProveedor, array $filtros, int $idEmpresa): array
    {
        $proveedor = Proveedor::findOrFail($idProveedor);
        $fIni = !empty($filtros['fecha_inicio']) ? Carbon::parse($filtros['fecha_inicio'])->toDateString() : now()->subMonths(3)->toDateString();
        $fFin = !empty($filtros['fecha_fin']) ? Carbon::parse($filtros['fecha_fin'])->toDateString() : now()->toDateString();

        $saldoPrev = DB::table('cxp_movimientos')
            ->where('id_empresa', $idEmpresa)
            ->where('id_proveedor', $idProveedor)
            ->whereDate('fecha', '<', $fIni)
            ->selectRaw('COALESCE(SUM(cargo - abono), 0) as s')
            ->value('s');
        $saldoAnterior = round((float) $saldoPrev, 2);

        $movimientos = CxpMovimiento::with('usuario')
            ->where('id_empresa', $idEmpresa)
            ->where('id_proveedor', $idProveedor)
            ->whereDate('fecha', '>=', $fIni)
            ->whereDate('fecha', '<=', $fFin)
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        $abiertas = CxpCuenta::where('id_empresa', $idEmpresa)
            ->where('id_proveedor', $idProveedor)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_vencimiento', 'asc')
            ->get();

        return [
            'proveedor'      => $proveedor,
            'fecha_inicio'   => $fIni,
            'fecha_fin'      => $fFin,
            'saldo_anterior' => $saldoAnterior,
            'movimientos'    => $movimientos,
            'abiertas'       => $abiertas,
            'saldo_actual'   => $this->obtenerSaldoProveedor($idProveedor, $idEmpresa),
        ];
    }
}
