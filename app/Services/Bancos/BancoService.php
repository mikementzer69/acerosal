<?php

namespace App\Services\Bancos;

use App\Models\Bancos\BancoChequera;
use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoMovimiento;
use App\Models\Bancos\BancoRemesa;
use App\Models\Cxc\CxcPago;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BancoService
{
    /**
     * Crea una nueva Cuenta Bancaria o Caja y registra su saldo inicial de apertura si es > 0.
     */
    public function crearCuenta(array $data, int $idEmpresa, ?int $idUsuario = null): BancoCuenta
    {
        return DB::transaction(function () use ($data, $idEmpresa, $idUsuario) {
            $saldoInicial = round((float) ($data['saldo_inicial'] ?? 0), 2);
            $fechaIni = !empty($data['fecha_saldo_inicial'])
                ? Carbon::parse($data['fecha_saldo_inicial'])->toDateString()
                : now()->toDateString();
            $esCajaDefecto = !empty($data['es_caja_defecto']);

            if ($esCajaDefecto) {
                BancoCuenta::where('id_empresa', $idEmpresa)->update(['es_caja_defecto' => 0]);
            }

            $cuenta = BancoCuenta::create([
                'id_empresa'          => $idEmpresa,
                'nombre_banco'        => trim((string) $data['nombre_banco']),
                'numero_cuenta'       => trim((string) $data['numero_cuenta']),
                'alias'               => !empty($data['alias']) ? trim((string) $data['alias']) : null,
                'tipo_cuenta'         => strtoupper(trim((string) ($data['tipo_cuenta'] ?? 'CORRIENTE'))),
                'moneda'              => strtoupper(trim((string) ($data['moneda'] ?? 'USD'))),
                'titular'             => !empty($data['titular']) ? trim((string) $data['titular']) : null,
                'saldo_inicial'       => $saldoInicial,
                'fecha_saldo_inicial' => $fechaIni,
                'saldo_actual'        => $saldoInicial,
                'id_cuenta_contable'  => !empty($data['id_cuenta_contable']) ? (int) $data['id_cuenta_contable'] : null,
                'es_caja_defecto'     => $esCajaDefecto,
                'activa'              => true,
                'observaciones'       => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
                'creado_por'          => $idUsuario,
            ]);

            if (abs($saldoInicial) > 0.004) {
                BancoMovimiento::create([
                    'id_empresa'          => $idEmpresa,
                    'id_cuenta_bancaria'  => $cuenta->id_cuenta_bancaria,
                    'fecha'               => $fechaIni,
                    'tipo'                => $saldoInicial >= 0 ? 'INGRESO' : 'EGRESO',
                    'subtipo'             => 'SALDO_INICIAL',
                    'numero_documento'    => 'APERTURA',
                    'beneficiario_origen' => $cuenta->nombre_banco,
                    'concepto'            => "Saldo inicial de apertura ({$cuenta->numero_cuenta})",
                    'monto'               => abs($saldoInicial),
                    'saldo_posterior'     => $saldoInicial,
                    'origen_modulo'       => 'MANUAL',
                    'conciliado'          => true,
                    'fecha_conciliacion'  => $fechaIni,
                    'estado'              => 'APLICADO',
                    'registrado_por'      => $idUsuario,
                ]);
            }

            return $cuenta;
        });
    }

    /**
     * Actualiza los datos maestros de una cuenta bancaria o caja.
     */
    public function actualizarCuenta(int $idCuenta, array $data, int $idEmpresa): BancoCuenta
    {
        return DB::transaction(function () use ($idCuenta, $data, $idEmpresa) {
            $cuenta = BancoCuenta::where('id_empresa', $idEmpresa)
                ->where('id_cuenta_bancaria', $idCuenta)
                ->lockForUpdate()
                ->firstOrFail();

            $esCajaDefecto = !empty($data['es_caja_defecto']);
            if ($esCajaDefecto) {
                BancoCuenta::where('id_empresa', $idEmpresa)
                    ->where('id_cuenta_bancaria', '!=', $cuenta->id_cuenta_bancaria)
                    ->update(['es_caja_defecto' => 0]);
            }

            $cuenta->update([
                'nombre_banco'       => trim((string) $data['nombre_banco']),
                'numero_cuenta'      => trim((string) $data['numero_cuenta']),
                'alias'              => !empty($data['alias']) ? trim((string) $data['alias']) : null,
                'tipo_cuenta'        => strtoupper(trim((string) ($data['tipo_cuenta'] ?? $cuenta->tipo_cuenta))),
                'titular'            => !empty($data['titular']) ? trim((string) $data['titular']) : null,
                'id_cuenta_contable' => !empty($data['id_cuenta_contable']) ? (int) $data['id_cuenta_contable'] : null,
                'es_caja_defecto'    => $esCajaDefecto,
                'activa'             => array_key_exists('activa', $data) ? (bool) $data['activa'] : $cuenta->activa,
                'observaciones'      => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
            ]);

            return $cuenta->fresh();
        });
    }

    /**
     * Registra una nueva chequera vinculada a una cuenta bancaria.
     */
    public function crearChequera(array $data, int $idEmpresa): BancoChequera
    {
        $cuenta = BancoCuenta::where('id_empresa', $idEmpresa)
            ->findOrFail((int) $data['id_cuenta_bancaria']);

        $inicio = (int) $data['numero_inicio'];
        $fin = (int) $data['numero_fin'];
        if ($inicio <= 0 || $fin < $inicio) {
            throw new \InvalidArgumentException('El número final de la chequera debe ser mayor o igual al número inicial.');
        }

        return BancoChequera::create([
            'id_empresa'         => $idEmpresa,
            'id_cuenta_bancaria' => $cuenta->id_cuenta_bancaria,
            'serie'              => !empty($data['serie']) ? trim((string) $data['serie']) : null,
            'numero_inicio'      => $inicio,
            'numero_fin'         => $fin,
            'correlativo_actual' => $inicio,
            'estado'             => 'ACTIVA',
            'observaciones'      => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
        ]);
    }

    /**
     * Registra un movimiento de Ingreso o Egreso en el Libro Auxiliar de Bancos con actualización atómica de saldo.
     */
    public function registrarMovimiento(array $data, int $idEmpresa, ?int $idUsuario = null): BancoMovimiento
    {
        return DB::transaction(function () use ($data, $idEmpresa, $idUsuario) {
            $cuenta = BancoCuenta::where('id_empresa', $idEmpresa)
                ->where('id_cuenta_bancaria', (int) $data['id_cuenta_bancaria'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$cuenta->activa) {
                throw new \RuntimeException("La cuenta '{$cuenta->nombre_banco} ({$cuenta->numero_cuenta})' está inactiva.");
            }

            $tipo = strtoupper(trim((string) ($data['tipo'] ?? 'INGRESO')));
            if (!in_array($tipo, ['INGRESO', 'EGRESO'], true)) {
                throw new \InvalidArgumentException('El tipo de movimiento debe ser INGRESO o EGRESO.');
            }

            $monto = round((float) ($data['monto'] ?? 0), 2);
            if ($monto <= 0.004) {
                throw new \InvalidArgumentException('El monto del movimiento debe ser mayor a $0.00.');
            }

            $subtipo = strtoupper(trim((string) ($data['subtipo'] ?? 'MANUAL')));
            $fecha = !empty($data['fecha']) ? Carbon::parse($data['fecha'])->toDateString() : now()->toDateString();
            $numDoc = !empty($data['numero_documento']) ? trim((string) $data['numero_documento']) : null;
            $idChequera = !empty($data['id_chequera']) ? (int) $data['id_chequera'] : null;
            $estadoCheque = null;

            // Si es un cheque emitido, asignar correlativo de chequera activa si corresponde
            if ($tipo === 'EGRESO' && $subtipo === 'CHEQUE') {
                $estadoCheque = 'EMITIDO';
                $chequera = null;

                if ($idChequera) {
                    $chequera = BancoChequera::where('id_empresa', $idEmpresa)
                        ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
                        ->where('id_chequera', $idChequera)
                        ->lockForUpdate()
                        ->first();
                } elseif (!$numDoc) {
                    $chequera = BancoChequera::where('id_empresa', $idEmpresa)
                        ->where('id_cuenta_bancaria', $cuenta->id_cuenta_bancaria)
                        ->where('estado', 'ACTIVA')
                        ->orderBy('id_chequera', 'asc')
                        ->lockForUpdate()
                        ->first();
                }

                if ($chequera && $chequera->estado === 'ACTIVA') {
                    if ($chequera->correlativo_actual > $chequera->numero_fin) {
                        $chequera->update(['estado' => 'AGOTADA']);
                        throw new \RuntimeException('La chequera seleccionada está agotada. Registre una nueva chequera.');
                    }

                    $numAsignado = $chequera->correlativo_actual;
                    if (!$numDoc) {
                        $pref = $chequera->serie ? ($chequera->serie . '-') : 'CH-';
                        $numDoc = $pref . str_pad((string) $numAsignado, 6, '0', STR_PAD_LEFT);
                    }
                    $idChequera = $chequera->id_chequera;

                    $siguiente = $numAsignado + 1;
                    $chequera->update([
                        'correlativo_actual' => $siguiente,
                        'estado'             => $siguiente > $chequera->numero_fin ? 'AGOTADA' : 'ACTIVA',
                    ]);
                }
            }

            $delta = $tipo === 'INGRESO' ? $monto : -$monto;
            $nuevoSaldo = round((float) $cuenta->saldo_actual + $delta, 2);

            $mov = BancoMovimiento::create([
                'id_empresa'          => $idEmpresa,
                'id_cuenta_bancaria'  => $cuenta->id_cuenta_bancaria,
                'fecha'               => $fecha,
                'tipo'                => $tipo,
                'subtipo'             => $subtipo,
                'numero_documento'    => $numDoc,
                'beneficiario_origen' => !empty($data['beneficiario_origen']) ? trim((string) $data['beneficiario_origen']) : null,
                'concepto'            => trim((string) ($data['concepto'] ?? 'Movimiento bancario')),
                'monto'               => $monto,
                'saldo_posterior'     => $nuevoSaldo,
                'origen_modulo'       => strtoupper(trim((string) ($data['origen_modulo'] ?? 'MANUAL'))),
                'origen_id'           => !empty($data['origen_id']) ? (int) $data['origen_id'] : null,
                'id_chequera'         => $idChequera,
                'estado_cheque'       => $estadoCheque,
                'conciliado'          => !empty($data['conciliado']),
                'estado'              => 'APLICADO',
                'registrado_por'      => $idUsuario,
            ]);

            $this->recalcularSaldoCuenta((int) $cuenta->id_cuenta_bancaria);

            return $mov->fresh();
        });
    }

    /**
     * Anula un movimiento bancario (y su movimiento par si es traspaso o remesa) recalculando saldos.
     */
    public function anularMovimiento(
        int $idMovimiento,
        string $motivo,
        int $idEmpresa,
        ?int $idUsuario = null,
        bool $permitirDesdeModuloOrigen = false
    ): BancoMovimiento {
        $motivo = trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Ingrese un motivo de anulación válido (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($idMovimiento, $motivo, $idEmpresa, $idUsuario, $permitirDesdeModuloOrigen) {
            $mov = BancoMovimiento::where('id_empresa', $idEmpresa)
                ->where('id_movimiento', $idMovimiento)
                ->lockForUpdate()
                ->firstOrFail();

            if ($mov->estado === 'ANULADO') {
                throw new \RuntimeException('Este movimiento ya se encuentra anulado.');
            }

            if ($mov->subtipo === 'SALDO_INICIAL') {
                throw new \RuntimeException('No se puede anular el movimiento de saldo inicial de apertura.');
            }

            if ($mov->conciliado) {
                throw new \RuntimeException('No se puede anular un movimiento que ya fue conciliado contra extracto bancario.');
            }

            if (!$permitirDesdeModuloOrigen && in_array($mov->origen_modulo, ['CXC', 'CXP'], true)) {
                $modNombre = $mov->origen_modulo === 'CXC' ? 'Cuentas por Cobrar (Historial de Recibos)' : 'Cuentas por Pagar';
                throw new \RuntimeException(
                    "Este movimiento proviene de {$modNombre}. Anule el recibo/pago desde ese módulo para mantener ambos módulos sincronizados."
                );
            }

            $cuentasARecalcular = [(int) $mov->id_cuenta_bancaria];

            $mov->update([
                'estado'           => 'ANULADO',
                'estado_cheque'    => $mov->estado_cheque ? 'ANULADO' : null,
                'motivo_anulacion' => $motivo,
                'anulado_por'      => $idUsuario,
                'anulado_at'       => now(),
            ]);

            // Si era un traspaso entre cuentas propias, anular también el movimiento hermano
            if ($mov->origen_modulo === 'TRASPASO' && $mov->origen_id) {
                $hermano = BancoMovimiento::where('id_empresa', $idEmpresa)
                    ->where('id_movimiento', $mov->origen_id)
                    ->lockForUpdate()
                    ->first();

                if ($hermano && $hermano->estado !== 'ANULADO') {
                    if ($hermano->conciliado) {
                        throw new \RuntimeException('La contraparte de este traspaso ya está conciliada en el banco destino.');
                    }
                    $hermano->update([
                        'estado'           => 'ANULADO',
                        'motivo_anulacion' => "Anulación vinculada de traspaso: {$motivo}",
                        'anulado_por'      => $idUsuario,
                        'anulado_at'       => now(),
                    ]);
                    $cuentasARecalcular[] = (int) $hermano->id_cuenta_bancaria;
                }
            }

            // Si era una remesa de Caja -> Banco, anular remesa, movimiento par y liberar recibos CxC
            if ($mov->origen_modulo === 'REMESA' && $mov->origen_id) {
                $remesa = BancoRemesa::where('id_empresa', $idEmpresa)
                    ->where('id_remesa', $mov->origen_id)
                    ->lockForUpdate()
                    ->first();

                if ($remesa && $remesa->estado !== 'ANULADA') {
                    $idsMovRem = array_filter([$remesa->id_movimiento_egreso, $remesa->id_movimiento_ingreso]);
                    $movsRem = BancoMovimiento::where('id_empresa', $idEmpresa)
                        ->whereIn('id_movimiento', $idsMovRem)
                        ->lockForUpdate()
                        ->get();

                    foreach ($movsRem as $mr) {
                        if ($mr->id_movimiento !== $mov->id_movimiento && $mr->conciliado) {
                            throw new \RuntimeException('La contraparte bancaria de esta remesa ya está conciliada.');
                        }
                        if ($mr->estado !== 'ANULADO') {
                            $mr->update([
                                'estado'           => 'ANULADO',
                                'motivo_anulacion' => "Anulación de remesa {$remesa->numero_remesa}: {$motivo}",
                                'anulado_por'      => $idUsuario,
                                'anulado_at'       => now(),
                            ]);
                        }
                        $cuentasARecalcular[] = (int) $mr->id_cuenta_bancaria;
                    }

                    $remesa->update(['estado' => 'ANULADA']);

                    if (Schema::hasColumn('cxc_pagos', 'id_remesa')) {
                        CxcPago::where('id_empresa', $idEmpresa)
                            ->where('id_remesa', $remesa->id_remesa)
                            ->update(['id_remesa' => null]);
                    }
                }
            }

            foreach (array_unique($cuentasARecalcular) as $idCta) {
                $this->recalcularSaldoCuenta($idCta);
            }

            return $mov->fresh();
        });
    }

    /**
     * Registra un Traspaso / Transferencia entre cuentas propias (Egreso en origen + Ingreso en destino).
     */
    public function registrarTraspaso(array $data, int $idEmpresa, ?int $idUsuario = null): array
    {
        $idOrigen = (int) $data['id_cuenta_origen'];
        $idDestino = (int) $data['id_cuenta_destino'];
        if ($idOrigen === $idDestino) {
            throw new \InvalidArgumentException('La cuenta origen y la cuenta destino deben ser diferentes.');
        }

        $monto = round((float) $data['monto'], 2);
        if ($monto <= 0.004) {
            throw new \InvalidArgumentException('El monto del traspaso debe ser mayor a $0.00.');
        }

        $fecha = !empty($data['fecha']) ? Carbon::parse($data['fecha'])->toDateString() : now()->toDateString();
        $ref = !empty($data['referencia']) ? trim((string) $data['referencia']) : ('TRASP-' . now()->format('YmdHis'));
        $conceptoExtra = !empty($data['concepto']) ? (' — ' . trim((string) $data['concepto'])) : '';

        return DB::transaction(function () use ($idOrigen, $idDestino, $monto, $fecha, $ref, $conceptoExtra, $idEmpresa, $idUsuario) {
            $ctaOrigen = BancoCuenta::where('id_empresa', $idEmpresa)->findOrFail($idOrigen);
            $ctaDestino = BancoCuenta::where('id_empresa', $idEmpresa)->findOrFail($idDestino);

            $egreso = $this->registrarMovimiento([
                'id_cuenta_bancaria'  => $ctaOrigen->id_cuenta_bancaria,
                'fecha'               => $fecha,
                'tipo'                => 'EGRESO',
                'subtipo'             => 'TRASPASO_EGRESO',
                'numero_documento'    => $ref,
                'beneficiario_origen' => $ctaDestino->nombre_banco . ' (' . $ctaDestino->numero_cuenta . ')',
                'concepto'            => "Traspaso enviado hacia {$ctaDestino->nombre_banco} ({$ctaDestino->numero_cuenta}){$conceptoExtra}",
                'monto'               => $monto,
                'origen_modulo'       => 'TRASPASO',
            ], $idEmpresa, $idUsuario);

            $ingreso = $this->registrarMovimiento([
                'id_cuenta_bancaria'  => $ctaDestino->id_cuenta_bancaria,
                'fecha'               => $fecha,
                'tipo'                => 'INGRESO',
                'subtipo'             => 'TRASPASO_INGRESO',
                'numero_documento'    => $ref,
                'beneficiario_origen' => $ctaOrigen->nombre_banco . ' (' . $ctaOrigen->numero_cuenta . ')',
                'concepto'            => "Traspaso recibido desde {$ctaOrigen->nombre_banco} ({$ctaOrigen->numero_cuenta}){$conceptoExtra}",
                'monto'               => $monto,
                'origen_modulo'       => 'TRASPASO',
                'origen_id'           => $egreso->id_movimiento,
            ], $idEmpresa, $idUsuario);

            $egreso->update(['origen_id' => $ingreso->id_movimiento]);

            return ['egreso' => $egreso->fresh(), 'ingreso' => $ingreso->fresh()];
        });
    }

    /**
     * Agrupa recibos de CxC cobrados en Caja (efectivo/cheque) en una sola Remesa Bancaria.
     */
    public function registrarRemesaCaja(array $data, int $idEmpresa, ?int $idUsuario = null): BancoRemesa
    {
        $idOrigen = (int) $data['id_cuenta_origen'];
        $idDestino = (int) $data['id_cuenta_destino'];
        if ($idOrigen === $idDestino) {
            throw new \InvalidArgumentException('La cuenta origen (Caja) y la cuenta bancaria destino deben ser distintas.');
        }

        $idsRecibos = array_values(array_unique(array_filter(array_map('intval', (array) ($data['ids_recibos'] ?? [])))));
        $fecha = !empty($data['fecha_remesa']) ? Carbon::parse($data['fecha_remesa'])->toDateString() : now()->toDateString();
        $boleta = !empty($data['numero_boleta']) ? trim((string) $data['numero_boleta']) : null;
        $obs = !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null;

        return DB::transaction(function () use ($idOrigen, $idDestino, $idsRecibos, $fecha, $boleta, $obs, $data, $idEmpresa, $idUsuario) {
            $ctaOrigen = BancoCuenta::where('id_empresa', $idEmpresa)->findOrFail($idOrigen);
            $ctaDestino = BancoCuenta::where('id_empresa', $idEmpresa)->findOrFail($idDestino);

            $montoTotal = 0.00;
            $recibosLock = collect();

            if (!empty($idsRecibos)) {
                $recibosLock = CxcPago::where('id_empresa', $idEmpresa)
                    ->whereIn('id_pago', $idsRecibos)
                    ->where('estado', 'APLICADO')
                    ->whereNull('id_remesa')
                    ->lockForUpdate()
                    ->get();

                if ($recibosLock->isEmpty()) {
                    throw new \RuntimeException('Los recibos seleccionados ya fueron remesados o están anulados.');
                }

                foreach ($recibosLock as $rec) {
                    // Sumar el monto real en efectivo/cheque ingresado a caja de ese recibo
                    $movOrig = $rec->id_movimiento_banco
                        ? BancoMovimiento::find($rec->id_movimiento_banco)
                        : null;
                    $montoTotal = round($montoTotal + (float) ($movOrig ? $movOrig->monto : $rec->monto_total), 2);
                }
            } else {
                $montoTotal = round((float) ($data['monto_manual'] ?? 0), 2);
            }

            if ($montoTotal <= 0.004) {
                throw new \InvalidArgumentException('Seleccione al menos un recibo pendiente de remesar o indique un monto válido.');
            }

            $numeroRemesa = $this->generarSiguienteNumeroRemesa($idEmpresa);
            $docRef = $boleta ?: $numeroRemesa;
            $cantRecibos = $recibosLock->count();
            $txtRecibos = $cantRecibos > 0
                ? " ({$cantRecibos} recibo(s) CxC: " . $recibosLock->pluck('numero_recibo')->take(5)->implode(', ') . ($cantRecibos > 5 ? '...' : '') . ')'
                : '';

            $remesa = BancoRemesa::create([
                'id_empresa'        => $idEmpresa,
                'numero_remesa'     => $numeroRemesa,
                'id_cuenta_origen'  => $ctaOrigen->id_cuenta_bancaria,
                'id_cuenta_destino' => $ctaDestino->id_cuenta_bancaria,
                'fecha_remesa'      => $fecha,
                'numero_boleta'     => $boleta,
                'monto_total'       => $montoTotal,
                'cantidad_recibos'  => $cantRecibos,
                'observaciones'     => $obs,
                'estado'            => 'APLICADA',
                'registrado_por'    => $idUsuario,
            ]);

            $movEgreso = $this->registrarMovimiento([
                'id_cuenta_bancaria'  => $ctaOrigen->id_cuenta_bancaria,
                'fecha'               => $fecha,
                'tipo'                => 'EGRESO',
                'subtipo'             => 'REMESA_EGRESO',
                'numero_documento'    => $docRef,
                'beneficiario_origen' => $ctaDestino->nombre_banco,
                'concepto'            => "Remesa {$numeroRemesa} enviada a {$ctaDestino->nombre_banco} ({$ctaDestino->numero_cuenta}){$txtRecibos}",
                'monto'               => $montoTotal,
                'origen_modulo'       => 'REMESA',
                'origen_id'           => $remesa->id_remesa,
            ], $idEmpresa, $idUsuario);

            $movIngreso = $this->registrarMovimiento([
                'id_cuenta_bancaria'  => $ctaDestino->id_cuenta_bancaria,
                'fecha'               => $fecha,
                'tipo'                => 'INGRESO',
                'subtipo'             => 'REMESA_INGRESO',
                'numero_documento'    => $docRef,
                'beneficiario_origen' => $ctaOrigen->nombre_banco,
                'concepto'            => "Remesa {$numeroRemesa} depositada desde {$ctaOrigen->nombre_banco}{$txtRecibos}" . ($obs ? " — {$obs}" : ''),
                'monto'               => $montoTotal,
                'origen_modulo'       => 'REMESA',
                'origen_id'           => $remesa->id_remesa,
            ], $idEmpresa, $idUsuario);

            $remesa->update([
                'id_movimiento_egreso'  => $movEgreso->id_movimiento,
                'id_movimiento_ingreso' => $movIngreso->id_movimiento,
            ]);

            if ($cantRecibos > 0) {
                CxcPago::whereIn('id_pago', $recibosLock->pluck('id_pago')->all())
                    ->update(['id_remesa' => $remesa->id_remesa]);
            }

            return $remesa->fresh();
        });
    }

    /**
     * Cambia el estado físico de un cheque emitido (EMITIDO -> ENTREGADO -> COBRADO).
     */
    public function actualizarEstadoCheque(int $idMovimiento, string $nuevoEstado, int $idEmpresa): BancoMovimiento
    {
        $nuevoEstado = strtoupper(trim($nuevoEstado));
        if (!in_array($nuevoEstado, ['EMITIDO', 'ENTREGADO', 'COBRADO'], true)) {
            throw new \InvalidArgumentException('Estado de cheque inválido.');
        }

        $mov = BancoMovimiento::where('id_empresa', $idEmpresa)
            ->where('id_movimiento', $idMovimiento)
            ->where('subtipo', 'CHEQUE')
            ->where('estado', 'APLICADO')
            ->firstOrFail();

        $mov->update(['estado_cheque' => $nuevoEstado]);
        return $mov;
    }

    /**
     * Recalcula el saldo corrido (saldo_posterior) de todos los movimientos aplicados y el saldo_actual de la cuenta.
     */
    public function recalcularSaldoCuenta(int $idCuentaBancaria): float
    {
        $cuenta = BancoCuenta::findOrFail($idCuentaBancaria);

        $movs = BancoMovimiento::where('id_cuenta_bancaria', $idCuentaBancaria)
            ->where('estado', 'APLICADO')
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        // Si existe un movimiento SALDO_INICIAL explícito, partimos de 0; si no, partimos de saldo_inicial de la cuenta
        $tieneMovInicial = $movs->contains(fn($m) => $m->subtipo === 'SALDO_INICIAL');
        $saldo = $tieneMovInicial ? 0.00 : round((float) $cuenta->saldo_inicial, 2);

        foreach ($movs as $m) {
            if ($m->tipo === 'INGRESO') {
                $saldo = round($saldo + (float) $m->monto, 2);
            } else {
                $saldo = round($saldo - (float) $m->monto, 2);
            }

            if (abs((float) $m->saldo_posterior - $saldo) > 0.001) {
                DB::table('bancos_movimientos')
                    ->where('id_movimiento', $m->id_movimiento)
                    ->update(['saldo_posterior' => $saldo]);
            }
        }

        DB::table('bancos_cuentas')
            ->where('id_cuenta_bancaria', $idCuentaBancaria)
            ->update(['saldo_actual' => $saldo, 'updated_at' => now()]);

        return $saldo;
    }

    /**
     * Obtiene KPIs y tarjetas de cuentas con saldo en libros, cheques en tránsito y saldo disponible.
     */
    public function obtenerResumenDashboard(int $idEmpresa): array
    {
        $cuentas = BancoCuenta::with(['chequeraActiva', 'cuentaContable'])
            ->where('id_empresa', $idEmpresa)
            ->orderByRaw("CASE WHEN tipo_cuenta IN ('CORRIENTE','AHORRO') THEN 0 ELSE 1 END")
            ->orderBy('nombre_banco')
            ->get();

        $transitoPorCuenta = DB::table('bancos_movimientos')
            ->where('id_empresa', $idEmpresa)
            ->where('estado', 'APLICADO')
            ->where('subtipo', 'CHEQUE')
            ->whereIn('estado_cheque', ['EMITIDO', 'ENTREGADO'])
            ->where('conciliado', 0)
            ->groupBy('id_cuenta_bancaria')
            ->selectRaw('id_cuenta_bancaria, COUNT(*) as cant, COALESCE(SUM(monto), 0) as total')
            ->get()
            ->keyBy('id_cuenta_bancaria');

        $iniMes = now()->startOfMonth()->toDateString();
        $finMes = now()->endOfMonth()->toDateString();

        $flujoMes = DB::table('bancos_movimientos')
            ->where('id_empresa', $idEmpresa)
            ->where('estado', 'APLICADO')
            ->whereNotIn('subtipo', ['SALDO_INICIAL', 'TRASPASO_INGRESO', 'TRASPASO_EGRESO', 'REMESA_INGRESO', 'REMESA_EGRESO'])
            ->whereBetween('fecha', [$iniMes, $finMes])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) as ingresos,
                COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) as egresos
            ")
            ->first();

        $totalBancos = 0.00;
        $totalCajas = 0.00;
        $totalChequesTransito = 0.00;
        $cantChequesTransito = 0;

        $tarjetas = [];
        foreach ($cuentas as $c) {
            $tr = $transitoPorCuenta->get($c->id_cuenta_bancaria);
            $trMonto = round((float) ($tr->total ?? 0), 2);
            $trCant = (int) ($tr->cant ?? 0);

            if ($c->activa) {
                if ($c->esCaja()) {
                    $totalCajas = round($totalCajas + (float) $c->saldo_actual, 2);
                } else {
                    $totalBancos = round($totalBancos + (float) $c->saldo_actual, 2);
                }
                $totalChequesTransito = round($totalChequesTransito + $trMonto, 2);
                $cantChequesTransito += $trCant;
            }

            $tarjetas[] = [
                'cuenta'                => $c,
                'saldo_libros'          => round((float) $c->saldo_actual, 2),
                'cheques_transito_cant' => $trCant,
                'cheques_transito_monto'=> $trMonto,
                'saldo_banco_estimado'  => round((float) $c->saldo_actual + $trMonto, 2),
            ];
        }

        // Recibos CxC cobrados en Caja pendientes de remesar
        $recibosSinRemesar = 0;
        $montoSinRemesar = 0.00;
        $idsCajas = $cuentas->filter(fn($c) => $c->esCaja())->pluck('id_cuenta_bancaria')->all();
        if (!empty($idsCajas) && Schema::hasColumn('cxc_pagos', 'id_remesa')) {
            $pend = DB::table('cxc_pagos')
                ->where('id_empresa', $idEmpresa)
                ->where('estado', 'APLICADO')
                ->whereNull('id_remesa')
                ->whereIn('id_cuenta_bancaria', $idsCajas)
                ->selectRaw('COUNT(*) as cant, COALESCE(SUM(monto_total), 0) as total')
                ->first();
            $recibosSinRemesar = (int) ($pend->cant ?? 0);
            $montoSinRemesar = round((float) ($pend->total ?? 0), 2);
        }

        return [
            'tarjetas' => $tarjetas,
            'kpis'     => [
                'total_bancos'           => $totalBancos,
                'total_cajas'            => $totalCajas,
                'total_disponible'       => round($totalBancos + $totalCajas, 2),
                'cheques_transito_monto' => $totalChequesTransito,
                'cheques_transito_cant'  => $cantChequesTransito,
                'ingresos_mes'           => round((float) ($flujoMes->ingresos ?? 0), 2),
                'egresos_mes'            => round((float) ($flujoMes->egresos ?? 0), 2),
                'recibos_sin_remesar'    => $recibosSinRemesar,
                'monto_sin_remesar'      => $montoSinRemesar,
            ],
        ];
    }

    public function generarSiguienteNumeroRemesa(int $idEmpresa): string
    {
        $maxId = (int) (DB::table('bancos_remesas')
            ->where('id_empresa', $idEmpresa)
            ->max('id_remesa') ?? 0);
        return 'REM-' . str_pad((string) ($maxId + 1), 6, '0', STR_PAD_LEFT);
    }
}
