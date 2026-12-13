<?php

namespace App\Services\Cxc;

use App\Models\Cxc\CxcCuenta;
use App\Models\Cxc\CxcMovimiento;
use App\Models\Cxc\CxcPago;
use App\Models\Cxc\CxcPagoDetalle;
use App\Models\Cxc\CxcPromesaPago;
use App\Models\Inventario\Cliente;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\OrdenDespacho;
use App\Services\DteClientService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CxcService
{
    protected DteClientService $dteClient;

    public function __construct(DteClientService $dteClient)
    {
        $this->dteClient = $dteClient;
    }

    /**
     * Obtiene el saldo pendiente total actual de un cliente en una empresa.
     */
    public function obtenerSaldoCliente(int $idCliente, int $idEmpresa): float
    {
        $saldo = CxcCuenta::where('id_empresa', $idEmpresa)
            ->where('id_cliente', $idCliente)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->sum('saldo_pendiente');

        return round((float) $saldo, 2);
    }

    /**
     * Genera el siguiente correlativo de Recibo de Cobro por empresa (ej. REC-000001).
     */
    public function generarSiguienteNumeroRecibo(int $idEmpresa): string
    {
        $maxNum = (int) (DB::table('cxc_pagos')
            ->where('id_empresa', $idEmpresa)
            ->where('numero_recibo', 'LIKE', 'REC-%')
            ->select(DB::raw('MAX(CAST(SUBSTRING(numero_recibo, 5) AS UNSIGNED)) as max_num'))
            ->value('max_num') ?? 0);

        $siguiente = $maxNum + 1;
        $recibo = 'REC-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);

        while (DB::table('cxc_pagos')->where('id_empresa', $idEmpresa)->where('numero_recibo', $recibo)->exists()) {
            $siguiente++;
            $recibo = 'REC-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);
        }

        return $recibo;
    }

    /**
     * Genera correlativo sugerido para documentos de Saldo Inicial o Manuales.
     */
    public function generarSiguienteDocumentoManual(int $idEmpresa, string $prefijo = 'INI'): string
    {
        $prefijo = strtoupper(trim($prefijo)) ?: 'INI';
        $patron = $prefijo . '-%';

        $maxNum = (int) (DB::table('cxc_cuentas')
            ->where('id_empresa', $idEmpresa)
            ->where('numero_documento', 'LIKE', $patron)
            ->select(DB::raw('MAX(CAST(SUBSTRING(numero_documento, ' . (strlen($prefijo) + 2) . ') AS UNSIGNED)) as max_num'))
            ->value('max_num') ?? 0);

        $siguiente = $maxNum + 1;
        return $prefijo . '-' . str_pad((string) $siguiente, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Sincroniza desde el microservicio de Facturación Electrónica (DTE) todos los documentos
     * emitidos A Crédito (condicion_operacion = 2), Notas de Crédito (05) e Invalidaciones.
     */
    public function sincronizarDesdeDte(
        int $idEmpresa,
        string $fechaInicio,
        string $fechaFin,
        ?int $idUsuario = null,
        bool $incluirPendientesPrueba = false
    ): array {
        $resultado = [
            'ok'                => false,
            'fuente'            => 'DTE_API',
            'nuevos_cargos'     => 0,
            'notas_credito'     => 0,
            'anulados'          => 0,
            'omitidos_sin_cli'  => 0,
            'ya_existentes'     => 0,
            'alertas'           => [],
            'mensaje'           => '',
        ];

        $rawDocs = [];
        $respuesta = $this->dteClient->obtenerVentasDiarias([
            'fecha_inicio'     => $fechaInicio,
            'fecha_fin'        => $fechaFin,
            'id_empresa'       => $idEmpresa,
            'incluir_anulados' => 1,
        ]);

        if (!empty($respuesta['success']) && !$incluirPendientesPrueba) {
            $rawDocs = $respuesta['data'] ?? [];
            $resultado['ok'] = true;
            $resultado['fuente'] = 'DTE_API';
        } else {
            // Respaldo directo leyendo tabla facturas_dte en MySQL (misma BD o BD hermana en el mismo servidor MySQL)
            $respaldoSql = $this->leerFacturasDteDesdeMysql($idEmpresa, $fechaInicio, $fechaFin, $incluirPendientesPrueba);
            if ($respaldoSql['ok']) {
                $rawDocs = $respaldoSql['data'];
                $resultado['ok'] = true;
                $resultado['fuente'] = $respaldoSql['fuente'];
            } elseif (!empty($respuesta['success'])) {
                $rawDocs = $respuesta['data'] ?? [];
                $resultado['ok'] = true;
                $resultado['fuente'] = 'DTE_API';
            } else {
                $errApi = $respuesta['message'] ?? 'No se pudo conectar con el servicio DTE.';
                $resultado['mensaje'] = $errApi . ' (Tampoco se encontró la tabla facturas_dte accesible directo en MySQL: ' . $respaldoSql['error'] . ')';
                return $resultado;
            }
        }

        if (empty($rawDocs)) {
            $resultado['mensaje'] = "Conexión exitosa ({$resultado['fuente']}): no se encontraron documentos en el rango {$fechaInicio} al {$fechaFin}.";
            return $resultado;
        }

        // Pre-cargar órdenes de despacho y catálogo de clientes para cruce rápido sin N+1
        $todosClientes = Cliente::where('estado', '!=', 'ELIMINADO')->get();
        $clientesPorId = $todosClientes->keyBy('id_cliente');
        $clientesPorNrc = [];
        $clientesPorDoc = [];
        $clientesPorNombre = [];

        $indexarCliente = function (Cliente $cli) use (&$clientesPorId, &$clientesPorNrc, &$clientesPorDoc, &$clientesPorNombre) {
            $clientesPorId->put((int) $cli->id_cliente, $cli);
            $nrcLimpio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($cli->nrc ?? ''));
            if ($nrcLimpio !== '') {
                $clientesPorNrc[$nrcLimpio] = $cli;
            }
            foreach ([$cli->nit, $cli->documento, $cli->dui, $cli->nite] as $docVal) {
                $docLimpio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($docVal ?? ''));
                if ($docLimpio !== '') {
                    $clientesPorDoc[$docLimpio] = $cli;
                }
            }
            $nomKey = mb_strtoupper(trim((string) ($cli->nombre ?? '')), 'UTF-8');
            if ($nomKey !== '') {
                $clientesPorNombre[$nomKey] = $cli;
            }
        };

        foreach ($todosClientes as $cli) {
            $indexarCliente($cli);
        }

        // Mapa de vendedores por nombre completo para vincular vendedor_nombre cuando la orden histórica ya no exista
        $vendedoresPorNombre = [];
        foreach (DB::table('usuarios')->get(['id_usuario', 'nombre', 'apellidos']) as $u) {
            $full = mb_strtoupper(preg_replace('/\s+/', ' ', trim(($u->nombre ?? '') . ' ' . ($u->apellidos ?? ''))), 'UTF-8');
            if ($full !== '') {
                $vendedoresPorNombre[$full] = (int) $u->id_usuario;
            }
        }
        $clientesAutocreados = 0;

        $idsOrden = [];
        $uuids = [];
        foreach ($rawDocs as $d) {
            if (!empty($d['id_orden_despacho'])) {
                $idsOrden[] = (int) $d['id_orden_despacho'];
            }
            if (!empty($d['codigo_generacion'])) {
                $uuids[] = strtoupper(trim((string) $d['codigo_generacion']));
            }
        }

        $tieneColUuid = Schema::hasColumn('ordenes_despacho', 'dte_codigo_generacion');
        $ordenes = collect();
        if (!empty($idsOrden) || ($tieneColUuid && !empty($uuids))) {
            $ordenes = OrdenDespacho::where('id_empresa', $idEmpresa)
                ->where(function ($q) use ($idsOrden, $uuids, $tieneColUuid) {
                    if (!empty($idsOrden)) {
                        $q->whereIn('id_orden_despacho', array_unique($idsOrden));
                    }
                    if ($tieneColUuid && !empty($uuids)) {
                        $q->orWhereIn('dte_codigo_generacion', array_unique($uuids));
                    }
                })
                ->get();
        }
        $ordenesPorId = $ordenes->keyBy('id_orden_despacho');
        $ordenesPorUuid = [];
        if ($tieneColUuid) {
            foreach ($ordenes as $o) {
                if (!empty($o->dte_codigo_generacion)) {
                    $ordenesPorUuid[strtoupper(trim($o->dte_codigo_generacion))] = $o;
                }
            }
        }

        // Separar: primero procesamos cargos e invalidaciones, luego Notas de Crédito (05)
        $docsCargos = [];
        $docsNotasCredito = [];
        foreach ($rawDocs as $doc) {
            $tipo = str_pad((string) ($doc['tipo_dte'] ?? '01'), 2, '0', STR_PAD_LEFT);
            if ($tipo === '05') {
                $docsNotasCredito[] = $doc;
            } else {
                $docsCargos[] = $doc;
            }
        }

        // 1. Procesar facturas/CCF/ND/FEX a crédito e invalidaciones
        $conteoContado = 0;
        $conteoCreditoApi = 0;
        foreach ($docsCargos as $doc) {
            $tipoDte = str_pad((string) ($doc['tipo_dte'] ?? '01'), 2, '0', STR_PAD_LEFT);
            if (!in_array($tipoDte, ['01', '03', '06', '11'], true)) {
                continue;
            }

            $uuid = strtoupper(trim((string) ($doc['codigo_generacion'] ?? '')));
            $control = trim((string) ($doc['numero_control'] ?? ''));
            $idOrdenRef = !empty($doc['id_orden_despacho']) ? (int) $doc['id_orden_despacho'] : 0;

            if ($uuid === '' && $control === '') {
                if (!empty($doc['_dte_row_id'])) {
                    $control = 'DTE-ID-' . $doc['_dte_row_id'];
                } elseif ($idOrdenRef > 0) {
                    $control = 'OD-DTE-' . $idOrdenRef;
                } else {
                    continue;
                }
            }

            $invalidado = !empty($doc['invalidado']);
            $condicionOp = (int) ($doc['condicion_operacion'] ?? 1);
            if (!$invalidado) {
                if ($condicionOp === 2) {
                    $conteoCreditoApi++;
                } else {
                    $conteoContado++;
                }
            }

            // Buscar si ya existe en cxc_cuentas
            $existente = CxcCuenta::where('id_empresa', $idEmpresa)
                ->where(function ($q) use ($uuid, $control, $idOrdenRef) {
                    $pusoCondicion = false;
                    if ($uuid !== '') {
                        $q->where('dte_codigo_generacion', $uuid);
                        $pusoCondicion = true;
                    }
                    if ($control !== '') {
                        $pusoCondicion
                            ? $q->orWhere('dte_numero_control', $control)
                            : $q->where('dte_numero_control', $control);
                        $pusoCondicion = true;
                    }
                    if (!$pusoCondicion && $idOrdenRef > 0) {
                        $q->where('id_orden_despacho', $idOrdenRef);
                    }
                })
                ->first();

            // Si el documento fue invalidado en Hacienda y ya existía en CxC
            if ($invalidado) {
                if ($existente && $existente->estado !== 'ANULADA') {
                    if ((float) $existente->monto_abonado > 0.004) {
                        $resultado['alertas'][] = "El documento {$existente->numero_documento} figura INVALIDADO en DTE pero ya tiene abonos aplicados (\${$existente->monto_abonado}). Anule primero su recibo para revertirlo.";
                    } else {
                        DB::transaction(function () use ($existente, $idEmpresa, $idUsuario) {
                            $saldoRevertido = round((float) $existente->saldo_pendiente, 2);
                            $existente->update([
                                'saldo_pendiente'  => 0.00,
                                'estado'           => 'ANULADA',
                                'anulado_por'      => $idUsuario,
                                'motivo_anulacion' => 'Invalidación detectada automáticamente desde DTE.',
                                'anulado_at'       => now(),
                            ]);

                            if ($saldoRevertido > 0) {
                                $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $existente->id_cliente, $idEmpresa);
                                CxcMovimiento::create([
                                    'id_empresa'      => $idEmpresa,
                                    'id_cliente'      => $existente->id_cliente,
                                    'id_cxc'          => $existente->id_cxc,
                                    'fecha'           => now()->toDateString(),
                                    'tipo_movimiento' => 'ANULACION_CARGO',
                                    'referencia'      => $existente->numero_documento,
                                    'cargo'           => 0.00,
                                    'abono'           => $saldoRevertido,
                                    'saldo_acumulado' => $nuevoSaldoCli,
                                    'concepto'        => "Baja automática por invalidación DTE ({$existente->dte_numero_control})",
                                    'id_usuario'      => $idUsuario,
                                ]);
                            }
                        });
                        $resultado['anulados']++;
                    }
                }
                continue;
            }

            // Solo importamos documentos con condicion_operacion = 2 (A Crédito)
            if ($condicionOp !== 2) {
                continue;
            }

            if ($existente) {
                $resultado['ya_existentes']++;
                continue;
            }

            // Resolver orden y cliente
            $orden = null;
            if (!empty($doc['id_orden_despacho']) && $ordenesPorId->has((int) $doc['id_orden_despacho'])) {
                $orden = $ordenesPorId->get((int) $doc['id_orden_despacho']);
            } elseif ($uuid !== '' && isset($ordenesPorUuid[$uuid])) {
                $orden = $ordenesPorUuid[$uuid];
            }

            $cliente = $this->resolverClienteDesdeDte($doc, $orden, $clientesPorId, $clientesPorNrc, $clientesPorDoc, $clientesPorNombre);
            if (!$cliente) {
                // Auto-registrar el cliente en acerosal.clientes a partir de los datos fiscales completos del DTE
                $cliente = $this->crearClienteDesdeReceptorDte($doc);
                if ($cliente) {
                    $indexarCliente($cliente);
                    $clientesAutocreados++;
                }
            }
            if (!$cliente) {
                $resultado['omitidos_sin_cli']++;
                $nomRef = trim((string) ($doc['cliente_nombre'] ?? 'Desconocido'));
                $resultado['alertas'][] = "DTE {$control} ({$nomRef}) omitido: sin datos de cliente.";
                continue;
            }

            $totalPagar = round((float) ($doc['total_pagar'] ?? 0), 2);
            if ($totalPagar <= 0 && $orden) {
                $totalPagar = $this->estimarTotalDesdeOrdenDespacho($orden->id_orden_despacho, $idEmpresa, $tipoDte);
            }
            if ($totalPagar <= 0) {
                continue;
            }

            $totalGravado = round((float) ($doc['total_gravado'] ?? 0) + (float) ($doc['total_exento'] ?? 0) + (float) ($doc['total_no_sujeto'] ?? 0), 2);
            $totalIva = round((float) ($doc['total_iva'] ?? 0), 2);
            $percRet = round((float) ($doc['percepcion_iva'] ?? 0) - (float) ($doc['retencion_iva'] ?? 0), 2);

            $fechaEmision = Carbon::parse($doc['fecha_emision'])->startOfDay();
            $diasCredDte = (int) ($doc['plazo_credito'] ?? $doc['dias_credito'] ?? 0);
            $diasCredito = $diasCredDte > 0 ? $diasCredDte : max(0, (int) ($cliente->dias_credito ?? 0));
            $fechaVenc = !empty($doc['fecha_vencimiento'])
                ? Carbon::parse($doc['fecha_vencimiento'])->startOfDay()
                : $fechaEmision->copy()->addDays($diasCredito);

            $docCorto = $this->formatearDocumentoCorto(
                $tipoDte,
                $control,
                $doc['correlativo'] ?? null,
                $doc['numero_orden_origen'] ?? ($orden?->numero_orden ?? null)
            );
            $idVendedor = $orden?->id_usuario ?? null;
            if (!$idVendedor && !empty($doc['vendedor_nombre'])) {
                $vendKey = mb_strtoupper(preg_replace('/\s+/', ' ', trim((string) $doc['vendedor_nombre'])), 'UTF-8');
                $idVendedor = $vendedoresPorNombre[$vendKey] ?? null;
            }

            DB::transaction(function () use (
                $idEmpresa,
                $cliente,
                $idVendedor,
                $orden,
                $tipoDte,
                $docCorto,
                $control,
                $uuid,
                $fechaEmision,
                $diasCredito,
                $fechaVenc,
                $totalGravado,
                $totalIva,
                $percRet,
                $totalPagar,
                $idUsuario
            ) {
                $cuenta = CxcCuenta::create([
                    'id_empresa'            => $idEmpresa,
                    'id_cliente'            => $cliente->id_cliente,
                    'id_vendedor'           => $idVendedor,
                    'id_orden_despacho'     => $orden?->id_orden_despacho,
                    'origen'                => 'DTE',
                    'tipo_dte'              => $tipoDte,
                    'numero_documento'      => $docCorto,
                    'dte_numero_control'    => $control ?: null,
                    'dte_codigo_generacion' => $uuid ?: null,
                    'fecha_emision'         => $fechaEmision->toDateString(),
                    'dias_credito'          => $diasCredito,
                    'fecha_vencimiento'     => $fechaVenc->toDateString(),
                    'monto_gravado'         => $totalGravado,
                    'monto_iva'             => $totalIva,
                    'monto_perc_ret'        => $percRet,
                    'monto_original'        => $totalPagar,
                    'monto_abonado'         => 0.00,
                    'monto_notas_credito'   => 0.00,
                    'saldo_pendiente'       => $totalPagar,
                    'estado'                => 'PENDIENTE',
                    'observaciones'         => $orden ? "Sincronizado desde DTE — Orden #{$orden->numero_orden}" : 'Sincronizado desde Facturación Electrónica (DTE)',
                    'creado_por'            => $idUsuario,
                ]);

                $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $cliente->id_cliente, $idEmpresa);

                CxcMovimiento::create([
                    'id_empresa'      => $idEmpresa,
                    'id_cliente'      => $cliente->id_cliente,
                    'id_cxc'          => $cuenta->id_cxc,
                    'fecha'           => $fechaEmision->toDateString(),
                    'tipo_movimiento' => 'CARGO_DTE',
                    'referencia'      => $docCorto,
                    'cargo'           => $totalPagar,
                    'abono'           => 0.00,
                    'saldo_acumulado' => $nuevoSaldoCli,
                    'concepto'        => "Venta a crédito {$docCorto}" . ($control ? " ({$control})" : ''),
                    'id_usuario'      => $idUsuario,
                ]);
            });

            $resultado['nuevos_cargos']++;
        }

        // 2. Procesar Notas de Crédito (05) válidas vinculadas a facturas a crédito
        foreach ($docsNotasCredito as $nc) {
            if (!empty($nc['invalidado'])) {
                continue;
            }
            $ncUuid = strtoupper(trim((string) ($nc['codigo_generacion'] ?? '')));
            $ncControl = trim((string) ($nc['numero_control'] ?? ''));
            $montoNc = round(abs((float) ($nc['total_pagar'] ?? 0)), 2);

            if ($ncUuid === '' || $montoNc <= 0) {
                continue;
            }

            // Verificar idempotencia (que no se haya aplicado antes)
            $yaAplicada = CxcMovimiento::where('id_empresa', $idEmpresa)
                ->where('dte_referencia_uuid', $ncUuid)
                ->exists();
            if ($yaAplicada) {
                continue;
            }

            // Localizar cuenta destino por documento relacionado o por id_orden_despacho
            $refRel = strtoupper(trim((string) (
                $nc['documento_relacionado_uuid']
                ?? $nc['codigo_generacion_relacionado']
                ?? $nc['numero_documento_relacionado']
                ?? ''
            )));

            $cuentaDestino = null;
            if ($refRel !== '') {
                $cuentaDestino = CxcCuenta::where('id_empresa', $idEmpresa)
                    ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                    ->where(function ($q) use ($refRel) {
                        $q->where('dte_codigo_generacion', $refRel)
                          ->orWhere('dte_numero_control', $refRel);
                    })
                    ->first();
            }
            if (!$cuentaDestino && !empty($nc['id_orden_despacho'])) {
                $cuentaDestino = CxcCuenta::where('id_empresa', $idEmpresa)
                    ->where('id_orden_despacho', (int) $nc['id_orden_despacho'])
                    ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                    ->first();
            }

            if ($cuentaDestino && (float) $cuentaDestino->saldo_pendiente > 0.004) {
                DB::transaction(function () use ($cuentaDestino, $nc, $ncUuid, $ncControl, $montoNc, $idEmpresa, $idUsuario) {
                    $cuentaLock = CxcCuenta::where('id_cxc', $cuentaDestino->id_cxc)->lockForUpdate()->first();
                    if (!$cuentaLock || (float) $cuentaLock->saldo_pendiente <= 0.004) {
                        return;
                    }

                    $aplicar = min((float) $cuentaLock->saldo_pendiente, $montoNc);
                    $nuevoNc = round((float) $cuentaLock->monto_notas_credito + $aplicar, 2);
                    $nuevoSaldo = max(0.00, round((float) $cuentaLock->saldo_pendiente - $aplicar, 2));
                    $nuevoEstado = $nuevoSaldo <= 0.004 ? 'PAGADA' : 'PARCIAL';

                    $cuentaLock->update([
                        'monto_notas_credito' => $nuevoNc,
                        'saldo_pendiente'     => $nuevoSaldo,
                        'estado'              => $nuevoEstado,
                    ]);

                    $ncCorto = $this->formatearDocumentoCorto('05', $ncControl);
                    $fechaNc = !empty($nc['fecha_emision'])
                        ? Carbon::parse($nc['fecha_emision'])->toDateString()
                        : now()->toDateString();

                    $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $cuentaLock->id_cliente, $idEmpresa);

                    CxcMovimiento::create([
                        'id_empresa'          => $idEmpresa,
                        'id_cliente'          => $cuentaLock->id_cliente,
                        'id_cxc'              => $cuentaLock->id_cxc,
                        'fecha'               => $fechaNc,
                        'tipo_movimiento'     => 'NOTA_CREDITO',
                        'referencia'          => $ncCorto,
                        'dte_referencia_uuid' => $ncUuid,
                        'cargo'               => 0.00,
                        'abono'               => $aplicar,
                        'saldo_acumulado'     => $nuevoSaldoCli,
                        'concepto'            => "Nota de Crédito {$ncCorto} aplicada a {$cuentaLock->numero_documento}",
                        'id_usuario'          => $idUsuario,
                    ]);
                });

                $resultado['notas_credito']++;
            }
        }

        $resultado['mensaje'] = sprintf(
            'Sincronización completada vía %s (%d docs leídos: %d A Crédito, %d Contado) → %d nuevos importados, %d clientes nuevos sincronizados, %d notas de crédito, %d anulaciones, %d ya existían.',
            $resultado['fuente'],
            count($rawDocs),
            $conteoCreditoApi,
            $conteoContado,
            $resultado['nuevos_cargos'],
            $clientesAutocreados,
            $resultado['notas_credito'],
            $resultado['anulados'],
            $resultado['ya_existentes']
        );

        return $resultado;
    }

    /**
     * Registra un Saldo Inicial Histórico o un Cargo Manual directamente en la cartera del cliente.
     */
    public function registrarCargoManual(array $data, int $idEmpresa, ?int $idUsuario = null): CxcCuenta
    {
        return DB::transaction(function () use ($data, $idEmpresa, $idUsuario) {
            $cliente = Cliente::findOrFail((int) $data['id_cliente']);

            $origen = in_array(($data['origen'] ?? 'SALDO_INICIAL'), ['SALDO_INICIAL', 'MANUAL', 'ORDEN_LOCAL'], true)
                ? $data['origen']
                : 'SALDO_INICIAL';

            $tipoDte = trim((string) ($data['tipo_dte'] ?? ($origen === 'SALDO_INICIAL' ? 'INI' : '03')));
            $numeroDoc = trim((string) ($data['numero_documento'] ?? ''));
            if ($numeroDoc === '') {
                $numeroDoc = $this->generarSiguienteDocumentoManual($idEmpresa, $origen === 'SALDO_INICIAL' ? 'INI' : 'CAR');
            }

            $fechaEmision = Carbon::parse($data['fecha_emision'])->startOfDay();
            $diasCredito = isset($data['dias_credito']) && $data['dias_credito'] !== ''
                ? max(0, (int) $data['dias_credito'])
                : max(0, (int) ($cliente->dias_credito ?? 0));

            $fechaVenc = !empty($data['fecha_vencimiento'])
                ? Carbon::parse($data['fecha_vencimiento'])->startOfDay()
                : $fechaEmision->copy()->addDays($diasCredito);

            $montoOriginal = round((float) $data['monto_original'], 2);
            $saldoInicialPendiente = isset($data['saldo_pendiente']) && $data['saldo_pendiente'] !== '' && $data['saldo_pendiente'] !== null
                ? round((float) $data['saldo_pendiente'], 2)
                : $montoOriginal;

            if ($saldoInicialPendiente > $montoOriginal) {
                $saldoInicialPendiente = $montoOriginal;
            }

            $abonadoPrevio = round(max(0.00, $montoOriginal - $saldoInicialPendiente), 2);
            $estado = $saldoInicialPendiente <= 0.004
                ? 'PAGADA'
                : ($abonadoPrevio > 0.004 ? 'PARCIAL' : 'PENDIENTE');

            $montoGravado = round($montoOriginal / 1.13, 2);
            $montoIva = ($tipoDte === '03' || $tipoDte === '06') ? round($montoOriginal - $montoGravado, 2) : 0.00;

            $cuenta = CxcCuenta::create([
                'id_empresa'          => $idEmpresa,
                'id_cliente'          => $cliente->id_cliente,
                'id_vendedor'         => !empty($data['id_vendedor']) ? (int) $data['id_vendedor'] : null,
                'id_orden_despacho'   => !empty($data['id_orden_despacho']) ? (int) $data['id_orden_despacho'] : null,
                'origen'              => $origen,
                'tipo_dte'            => $tipoDte,
                'numero_documento'    => $numeroDoc,
                'dte_numero_control'  => !empty($data['dte_numero_control']) ? trim((string) $data['dte_numero_control']) : null,
                'fecha_emision'       => $fechaEmision->toDateString(),
                'dias_credito'        => $diasCredito,
                'fecha_vencimiento'   => $fechaVenc->toDateString(),
                'monto_gravado'       => $montoGravado,
                'monto_iva'           => $montoIva,
                'monto_perc_ret'      => 0.00,
                'monto_original'      => $montoOriginal,
                'monto_abonado'       => $abonadoPrevio,
                'monto_notas_credito' => 0.00,
                'saldo_pendiente'     => $saldoInicialPendiente,
                'estado'              => $estado,
                'observaciones'       => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
                'creado_por'          => $idUsuario,
            ]);

            $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $cliente->id_cliente, $idEmpresa);
            $tipoMov = $origen === 'SALDO_INICIAL' ? 'SALDO_INICIAL' : 'CARGO_MANUAL';

            CxcMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_cliente'      => $cliente->id_cliente,
                'id_cxc'          => $cuenta->id_cxc,
                'fecha'           => $fechaEmision->toDateString(),
                'tipo_movimiento' => $tipoMov,
                'referencia'      => $numeroDoc,
                'cargo'           => $saldoInicialPendiente,
                'abono'           => 0.00,
                'saldo_acumulado' => $nuevoSaldoCli,
                'concepto'        => ($origen === 'SALDO_INICIAL' ? "Saldo inicial documento {$numeroDoc}" : "Cargo a crédito {$numeroDoc}")
                    . (!empty($data['observaciones']) ? ' — ' . trim((string) $data['observaciones']) : ''),
                'id_usuario'      => $idUsuario,
            ]);

            return $cuenta;
        });
    }

    /**
     * Registra un Recibo de Cobro aplicable a una o múltiples facturas del cliente con bloqueo transaccional.
     *
     * @param array $cabecera ['id_cliente', 'fecha_pago', 'forma_pago', 'banco', 'referencia', 'observaciones', 'numero_recibo'?]
     * @param array $aplicaciones [['id_cxc' => int, 'monto_aplicado' => float, 'tipo_aplicacion' => string], ...]
     */
    public function registrarPago(
        array $cabecera,
        array $aplicaciones,
        int $idEmpresa,
        ?int $idUsuario = null
    ): CxcPago {
        return DB::transaction(function () use ($cabecera, $aplicaciones, $idEmpresa, $idUsuario) {
            $idCliente = (int) $cabecera['id_cliente'];
            $cliente = Cliente::findOrFail($idCliente);

            $lineasLimpias = [];
            foreach ($aplicaciones as $ap) {
                $monto = round((float) ($ap['monto_aplicado'] ?? 0), 2);
                $idCxc = (int) ($ap['id_cxc'] ?? 0);
                if ($idCxc > 0 && $monto > 0.004) {
                    $tipoAp = in_array(($ap['tipo_aplicacion'] ?? 'ABONO'), ['ABONO', 'RETENCION_1_IVA', 'DESCUENTO'], true)
                        ? $ap['tipo_aplicacion']
                        : 'ABONO';
                    $lineasLimpias[] = [
                        'id_cxc'          => $idCxc,
                        'monto_aplicado'  => $monto,
                        'tipo_aplicacion' => $tipoAp,
                    ];
                }
            }

            if (empty($lineasLimpias)) {
                throw new \InvalidArgumentException('Debe ingresar al menos un monto de abono mayor a $0.00 en alguna factura.');
            }

            $numeroRecibo = trim((string) ($cabecera['numero_recibo'] ?? ''));
            if (
                $numeroRecibo === ''
                || DB::table('cxc_pagos')->where('id_empresa', $idEmpresa)->where('numero_recibo', $numeroRecibo)->lockForUpdate()->exists()
            ) {
                $numeroRecibo = $this->generarSiguienteNumeroRecibo($idEmpresa);
            }

            $fechaPago = Carbon::parse($cabecera['fecha_pago'])->toDateString();
            $formaPago = str_pad((string) ($cabecera['forma_pago'] ?? '01'), 2, '0', STR_PAD_LEFT);

            // Bloquear cuentas involucradas en orden ascendente de ID para evitar deadlocks
            $idsCuentas = array_values(array_unique(array_column($lineasLimpias, 'id_cxc')));
            sort($idsCuentas);

            $cuentasLock = CxcCuenta::where('id_empresa', $idEmpresa)
                ->whereIn('id_cxc', $idsCuentas)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_cxc');

            $montoTotalRecibo = 0.00;
            foreach ($lineasLimpias as $linea) {
                $cuenta = $cuentasLock->get($linea['id_cxc']);
                if (!$cuenta) {
                    throw new \RuntimeException("La factura seleccionada (ID #{$linea['id_cxc']}) no existe en esta empresa.");
                }
                if ((int) $cuenta->id_cliente !== $idCliente) {
                    throw new \RuntimeException("El documento {$cuenta->numero_documento} no pertenece al cliente {$cliente->nombre}.");
                }
                if ($cuenta->estado === 'ANULADA') {
                    throw new \RuntimeException("El documento {$cuenta->numero_documento} se encuentra ANULADO y no admite pagos.");
                }
                if ($linea['monto_aplicado'] > ((float) $cuenta->saldo_pendiente + 0.005)) {
                    throw new \RuntimeException(
                        "El abono (\${$linea['monto_aplicado']}) supera el saldo pendiente (\${$cuenta->saldo_pendiente}) del documento {$cuenta->numero_documento}."
                    );
                }
                $montoTotalRecibo += $linea['monto_aplicado'];
            }

            $montoTotalRecibo = round($montoTotalRecibo, 2);

            // Determinar si hay cuenta bancaria / caja destino vinculada
            $idCuentaBancaria = !empty($cabecera['id_cuenta_bancaria']) ? (int) $cabecera['id_cuenta_bancaria'] : null;
            $bancoNombreTxt = !empty($cabecera['banco']) ? trim((string) $cabecera['banco']) : null;
            $tieneModuloBancos = Schema::hasTable('bancos_cuentas') && Schema::hasColumn('cxc_pagos', 'id_cuenta_bancaria');

            if ($tieneModuloBancos && $idCuentaBancaria) {
                $ctaBancoObj = \App\Models\Bancos\BancoCuenta::where('id_empresa', $idEmpresa)
                    ->where('id_cuenta_bancaria', $idCuentaBancaria)
                    ->where('activa', 1)
                    ->first();
                if ($ctaBancoObj) {
                    if (!$bancoNombreTxt) {
                        $bancoNombreTxt = $ctaBancoObj->nombre_banco . ' (' . $ctaBancoObj->numero_cuenta . ')';
                    }
                } else {
                    $idCuentaBancaria = null;
                }
            } else {
                $idCuentaBancaria = null;
            }

            $datosPago = [
                'id_empresa'     => $idEmpresa,
                'id_cliente'     => $idCliente,
                'numero_recibo'  => $numeroRecibo,
                'fecha_pago'     => $fechaPago,
                'forma_pago'     => $formaPago,
                'banco'          => $bancoNombreTxt,
                'referencia'     => !empty($cabecera['referencia']) ? trim((string) $cabecera['referencia']) : null,
                'monto_total'    => $montoTotalRecibo,
                'observaciones'  => !empty($cabecera['observaciones']) ? trim((string) $cabecera['observaciones']) : null,
                'registrado_por' => $idUsuario,
                'estado'         => 'APLICADO',
            ];
            if ($tieneModuloBancos && $idCuentaBancaria) {
                $datosPago['id_cuenta_bancaria'] = $idCuentaBancaria;
            }

            $pago = CxcPago::create($datosPago);

            $docsAplicadosTxt = [];
            $montoIngresoBanco = 0.00;

            foreach ($lineasLimpias as $linea) {
                /** @var CxcCuenta $cuenta */
                $cuenta = $cuentasLock->get($linea['id_cxc']);
                $saldoAnterior = round((float) $cuenta->saldo_pendiente, 2);
                $aplicar = min($saldoAnterior, $linea['monto_aplicado']);
                if ($linea['tipo_aplicacion'] === 'ABONO') {
                    $montoIngresoBanco = round($montoIngresoBanco + $aplicar, 2);
                }
                $saldoPosterior = max(0.00, round($saldoAnterior - $aplicar, 2));
                $nuevoAbonado = round((float) $cuenta->monto_abonado + $aplicar, 2);
                $nuevoEstado = $saldoPosterior <= 0.004 ? 'PAGADA' : 'PARCIAL';

                $cuenta->update([
                    'monto_abonado'   => $nuevoAbonado,
                    'saldo_pendiente' => $saldoPosterior,
                    'estado'          => $nuevoEstado,
                ]);

                CxcPagoDetalle::create([
                    'id_pago'         => $pago->id_pago,
                    'id_cxc'          => $cuenta->id_cxc,
                    'tipo_aplicacion' => $linea['tipo_aplicacion'],
                    'saldo_anterior'  => $saldoAnterior,
                    'monto_aplicado'  => $aplicar,
                    'saldo_posterior' => $saldoPosterior,
                ]);

                // Cruce automático con Promesas de Pago activas sobre esta factura
                if (Schema::hasTable('cxc_promesas_pago')) {
                    $promesasAbiertas = CxcPromesaPago::where('id_empresa', $idEmpresa)
                        ->where('id_cxc', $cuenta->id_cxc)
                        ->whereIn('estado', ['PENDIENTE', 'PARCIAL', 'INCUMPLIDA'])
                        ->orderBy('fecha_promesa', 'asc')
                        ->orderBy('id_promesa', 'asc')
                        ->lockForUpdate()
                        ->get();

                    if ($saldoPosterior <= 0.004) {
                        foreach ($promesasAbiertas as $prom) {
                            $prom->update([
                                'monto_cumplido'       => round((float) $prom->monto_prometido, 2),
                                'estado'               => 'CUMPLIDA',
                                'id_pago_cumplimiento' => $pago->id_pago,
                                'cumplida_at'          => now(),
                            ]);
                        }
                    } else {
                        $disponiblePromesa = $aplicar;
                        foreach ($promesasAbiertas as $prom) {
                            if ($disponiblePromesa <= 0.004) {
                                break;
                            }
                            $faltanteProm = max(0.0, round((float) $prom->monto_prometido - (float) $prom->monto_cumplido, 2));
                            if ($faltanteProm <= 0.004) {
                                continue;
                            }
                            $cubrir = min($disponiblePromesa, $faltanteProm);
                            $nuevoCumplido = round((float) $prom->monto_cumplido + $cubrir, 2);
                            $cumplidaTotal = ($nuevoCumplido >= ((float) $prom->monto_prometido - 0.005));

                            $prom->update([
                                'monto_cumplido'       => $nuevoCumplido,
                                'estado'               => $cumplidaTotal ? 'CUMPLIDA' : 'PARCIAL',
                                'id_pago_cumplimiento' => $pago->id_pago,
                                'cumplida_at'          => $cumplidaTotal ? now() : null,
                            ]);

                            $disponiblePromesa = round($disponiblePromesa - $cubrir, 2);
                        }
                    }
                }

                $docsAplicadosTxt[] = "{$cuenta->numero_documento} (\$" . number_format($aplicar, 2) . ')';
            }

            $nuevoSaldoCli = $this->obtenerSaldoCliente($idCliente, $idEmpresa);
            $resumenDocs = implode(', ', array_slice($docsAplicadosTxt, 0, 5));
            if (count($docsAplicadosTxt) > 5) {
                $resumenDocs .= ' y ' . (count($docsAplicadosTxt) - 5) . ' más';
            }

            CxcMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_cliente'      => $idCliente,
                'id_cxc'          => count($idsCuentas) === 1 ? $idsCuentas[0] : null,
                'id_pago'         => $pago->id_pago,
                'fecha'           => $fechaPago,
                'tipo_movimiento' => 'ABONO_RECIBO',
                'referencia'      => $numeroRecibo,
                'cargo'           => 0.00,
                'abono'           => $montoTotalRecibo,
                'saldo_acumulado' => $nuevoSaldoCli,
                'concepto'        => "Cobro Recibo {$numeroRecibo} ({$pago->forma_pago_texto}) aplicado a: {$resumenDocs}",
                'id_usuario'      => $idUsuario,
            ]);

            // Registrar automáticamente el ingreso en Libro de Bancos / Caja si se seleccionó cuenta y es cobro monetario
            if ($tieneModuloBancos && $idCuentaBancaria && $formaPago !== '99' && $montoIngresoBanco > 0.004) {
                $movBanco = app(\App\Services\Bancos\BancoService::class)->registrarMovimiento([
                    'id_cuenta_bancaria'  => $idCuentaBancaria,
                    'fecha'               => $fechaPago,
                    'tipo'                => 'INGRESO',
                    'subtipo'             => 'DEPOSITO_CXC',
                    'numero_documento'    => $pago->referencia ?: $numeroRecibo,
                    'beneficiario_origen' => $cliente->nombre,
                    'concepto'            => "Cobro CxC Recibo {$numeroRecibo} — {$cliente->nombre} ({$resumenDocs})",
                    'monto'               => $montoIngresoBanco,
                    'origen_modulo'       => 'CXC',
                    'origen_id'           => $pago->id_pago,
                ], $idEmpresa, $idUsuario);

                $pago->update(['id_movimiento_banco' => $movBanco->id_movimiento]);
            }

            return $pago->load(['cliente', 'detalles.cuenta', 'usuario']);
        });
    }

    /**
     * Anula (revierte) un Recibo de Cobro restaurando los saldos pendientes de todas las facturas afectadas.
     */
    public function anularPago(int $idPago, string $motivo, int $idEmpresa, ?int $idUsuario = null): CxcPago
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Debe especificar un motivo válido para la anulación del recibo (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($idPago, $motivo, $idEmpresa, $idUsuario) {
            $pago = CxcPago::with('detalles')
                ->where('id_empresa', $idEmpresa)
                ->where('id_pago', $idPago)
                ->lockForUpdate()
                ->firstOrFail();

            if ($pago->estado === 'ANULADO') {
                throw new \RuntimeException("El recibo {$pago->numero_recibo} ya se encuentra anulado.");
            }

            // Si el recibo ya fue incluido en una remesa bancaria activa, exigir anular la remesa primero
            if (Schema::hasColumn('cxc_pagos', 'id_remesa') && !empty($pago->id_remesa)) {
                $remesaActiva = DB::table('bancos_remesas')
                    ->where('id_remesa', $pago->id_remesa)
                    ->where('estado', 'APLICADA')
                    ->first();
                if ($remesaActiva) {
                    throw new \RuntimeException(
                        "El recibo {$pago->numero_recibo} ya fue incluido en la Remesa Bancaria {$remesaActiva->numero_remesa}. Anule primero esa remesa en el módulo de Bancos."
                    );
                }
            }

            // Si el recibo generó un movimiento en Bancos/Caja, revertirlo dentro de la misma transacción
            if (Schema::hasTable('bancos_movimientos') && !empty($pago->id_movimiento_banco)) {
                app(\App\Services\Bancos\BancoService::class)->anularMovimiento(
                    (int) $pago->id_movimiento_banco,
                    "Anulación Recibo CxC {$pago->numero_recibo}: {$motivo}",
                    $idEmpresa,
                    $idUsuario,
                    true
                );
            }

            $idsCuentas = $pago->detalles->pluck('id_cxc')->unique()->sort()->values()->all();
            $cuentasLock = CxcCuenta::where('id_empresa', $idEmpresa)
                ->whereIn('id_cxc', $idsCuentas)
                ->lockForUpdate()
                ->get()
                ->keyBy('id_cxc');

            foreach ($pago->detalles as $det) {
                $cuenta = $cuentasLock->get($det->id_cxc);
                if (!$cuenta) {
                    continue;
                }

                $montoRevertir = round((float) $det->monto_aplicado, 2);
                $nuevoAbonado = max(0.00, round((float) $cuenta->monto_abonado - $montoRevertir, 2));
                $maximoPendiente = max(0.00, round((float) $cuenta->monto_original - (float) $cuenta->monto_notas_credito, 2));
                $nuevoSaldo = min($maximoPendiente, round((float) $cuenta->saldo_pendiente + $montoRevertir, 2));

                if ($cuenta->estado !== 'ANULADA') {
                    $tienePagosONc = ($nuevoAbonado + (float) $cuenta->monto_notas_credito) > 0.004;
                    $nuevoEstado = $nuevoSaldo <= 0.004 ? 'PAGADA' : ($tienePagosONc ? 'PARCIAL' : 'PENDIENTE');

                    $cuenta->update([
                        'monto_abonado'   => $nuevoAbonado,
                        'saldo_pendiente' => $nuevoSaldo,
                        'estado'          => $nuevoEstado,
                    ]);
                }
            }

            $pago->update([
                'estado'           => 'ANULADO',
                'motivo_anulacion' => $motivo,
                'anulado_por'      => $idUsuario,
                'anulado_at'       => now(),
            ]);

            // Si había promesas marcadas cumplidas con este recibo, reabrirlas limpiamente
            if (Schema::hasTable('cxc_promesas_pago')) {
                $hoyStr = now()->toDateString();
                $promesasVinculadas = CxcPromesaPago::where('id_empresa', $idEmpresa)
                    ->where('id_pago_cumplimiento', $pago->id_pago)
                    ->lockForUpdate()
                    ->get();

                foreach ($promesasVinculadas as $prom) {
                    $vencidaProm = $prom->fecha_promesa && $prom->fecha_promesa->toDateString() < $hoyStr;
                    $prom->update([
                        'monto_cumplido'       => 0.00,
                        'estado'               => $vencidaProm ? 'INCUMPLIDA' : 'PENDIENTE',
                        'id_pago_cumplimiento' => null,
                        'cumplida_at'          => null,
                    ]);
                }
            }

            $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $pago->id_cliente, $idEmpresa);

            CxcMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_cliente'      => $pago->id_cliente,
                'id_cxc'          => count($idsCuentas) === 1 ? $idsCuentas[0] : null,
                'id_pago'         => $pago->id_pago,
                'fecha'           => now()->toDateString(),
                'tipo_movimiento' => 'ANULACION_PAGO',
                'referencia'      => $pago->numero_recibo,
                'cargo'           => round((float) $pago->monto_total, 2),
                'abono'           => 0.00,
                'saldo_acumulado' => $nuevoSaldoCli,
                'concepto'        => "Reversión por anulación de Recibo {$pago->numero_recibo} — Motivo: {$motivo}",
                'id_usuario'      => $idUsuario,
            ]);

            return $pago;
        });
    }

    /**
     * Anula un documento cargado manualmente o como saldo inicial (si no posee recibos activos).
     */
    public function anularCuentaManual(int $idCxc, string $motivo, int $idEmpresa, ?int $idUsuario = null): CxcCuenta
    {
        $motivo = trim($motivo);
        if (mb_strlen($motivo, 'UTF-8') < 5) {
            throw new \InvalidArgumentException('Ingrese el motivo de anulación del cargo (mínimo 5 caracteres).');
        }

        return DB::transaction(function () use ($idCxc, $motivo, $idEmpresa, $idUsuario) {
            $cuenta = CxcCuenta::where('id_empresa', $idEmpresa)
                ->where('id_cxc', $idCxc)
                ->lockForUpdate()
                ->firstOrFail();

            if ($cuenta->estado === 'ANULADA') {
                throw new \RuntimeException("El documento {$cuenta->numero_documento} ya está anulado.");
            }

            $tieneRecibosActivos = DB::table('cxc_pago_detalles as d')
                ->join('cxc_pagos as p', 'd.id_pago', '=', 'p.id_pago')
                ->where('d.id_cxc', $cuenta->id_cxc)
                ->where('p.estado', 'APLICADO')
                ->exists();

            if ($tieneRecibosActivos) {
                throw new \RuntimeException("El documento {$cuenta->numero_documento} tiene recibos de cobro aplicados. Anule primero los recibos asociados.");
            }

            $saldoRevertido = round((float) $cuenta->saldo_pendiente, 2);

            $cuenta->update([
                'saldo_pendiente'  => 0.00,
                'estado'           => 'ANULADA',
                'anulado_por'      => $idUsuario,
                'motivo_anulacion' => $motivo,
                'anulado_at'       => now(),
            ]);

            $nuevoSaldoCli = $this->obtenerSaldoCliente((int) $cuenta->id_cliente, $idEmpresa);

            CxcMovimiento::create([
                'id_empresa'      => $idEmpresa,
                'id_cliente'      => $cuenta->id_cliente,
                'id_cxc'          => $cuenta->id_cxc,
                'fecha'           => now()->toDateString(),
                'tipo_movimiento' => 'ANULACION_CARGO',
                'referencia'      => $cuenta->numero_documento,
                'cargo'           => 0.00,
                'abono'           => $saldoRevertido,
                'saldo_acumulado' => $nuevoSaldoCli,
                'concepto'        => "Anulación de documento {$cuenta->numero_documento} — Motivo: {$motivo}",
                'id_usuario'      => $idUsuario,
            ]);

            return $cuenta;
        });
    }

    /**
     * Evalúa el estado crediticio de un cliente (para semáforo visual en Orden de Despacho y Estado de Cuenta).
     */
    public function obtenerEstadoCreditoCliente(int $idCliente, int $idEmpresa): array
    {
        $cliente = Cliente::findOrFail($idCliente);
        $hoy = now()->startOfDay();

        $cuentasAbiertas = CxcCuenta::where('id_empresa', $idEmpresa)
            ->where('id_cliente', $idCliente)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_vencimiento', 'asc')
            ->get();

        $saldoTotal = 0.00;
        $saldoVencido = 0.00;
        $facturasVencidas = 0;
        $maxDiasMora = 0;

        foreach ($cuentasAbiertas as $c) {
            $saldo = round((float) $c->saldo_pendiente, 2);
            $saldoTotal += $saldo;
            $mora = $c->diasMora($hoy);
            if ($mora > 0) {
                $saldoVencido += $saldo;
                $facturasVencidas++;
                if ($mora > $maxDiasMora) {
                    $maxDiasMora = $mora;
                }
            }
        }

        $saldoTotal = round($saldoTotal, 2);
        $saldoVencido = round($saldoVencido, 2);
        $limiteCredito = round((float) ($cliente->limite_credito ?? 0), 2);
        $diasCredito = (int) ($cliente->dias_credito ?? 0);
        $creditoDisponible = $limiteCredito > 0 ? round($limiteCredito - $saldoTotal, 2) : 0.00;
        $estadoCli = strtoupper(trim((string) ($cliente->estado ?? 'ACTIVO')));

        $bloqueado = ($estadoCli === 'BLOQUEADO');
        $excedeLimite = ($limiteCredito > 0 && $saldoTotal > $limiteCredito);
        $sinLineaConfigurada = ($limiteCredito <= 0 && $diasCredito <= 0);
        $tieneMora = ($facturasVencidas > 0);

        $nivel = 'OK';
        $alertas = [];

        if ($bloqueado) {
            $nivel = 'CRITICO';
            $alertas[] = 'El cliente figura con estado BLOQUEADO en el maestro de clientes.';
        }
        if ($tieneMora) {
            $nivel = 'CRITICO';
            $alertas[] = "Presenta {$facturasVencidas} factura(s) vencida(s) por \$" . number_format($saldoVencido, 2) . " (hasta {$maxDiasMora} días de mora).";
        }
        if ($excedeLimite) {
            $nivel = 'CRITICO';
            $exceso = round($saldoTotal - $limiteCredito, 2);
            $alertas[] = 'Ha superado su límite de crédito autorizado por $' . number_format($exceso, 2) . '.';
        } elseif ($limiteCredito > 0 && $saldoTotal >= ($limiteCredito * 0.85)) {
            if ($nivel === 'OK') {
                $nivel = 'ADVERTENCIA';
            }
            $pct = round(($saldoTotal / $limiteCredito) * 100, 1);
            $alertas[] = "Ha utilizado el {$pct}% de su límite de crédito (Disponible: \$" . number_format(max(0, $creditoDisponible), 2) . ').';
        } elseif ($sinLineaConfigurada && $saldoTotal > 0) {
            if ($nivel === 'OK') {
                $nivel = 'ADVERTENCIA';
            }
            $alertas[] = 'Tiene saldo pendiente pero su ficha aún tiene Límite de Crédito en $0.00.';
        }

        if (empty($alertas)) {
            $alertas[] = $limiteCredito > 0
                ? 'Cliente al día — Crédito disponible: $' . number_format($creditoDisponible, 2) . " ({$diasCredito} días plazo)."
                : 'Cliente sin mora registrada.';
        }

        return [
            'id_cliente'          => $cliente->id_cliente,
            'codigo'              => $cliente->codigo,
            'nombre'              => $cliente->nombre,
            'tipo_contribuyente'  => $cliente->tipo_contribuyente,
            'estado_cliente'      => $estadoCli,
            'limite_credito'      => $limiteCredito,
            'dias_credito'        => $diasCredito,
            'saldo_total'         => $saldoTotal,
            'saldo_vencido'       => $saldoVencido,
            'saldo_vigente'       => round(max(0, $saldoTotal - $saldoVencido), 2),
            'credito_disponible'  => $creditoDisponible,
            'facturas_abiertas'   => $cuentasAbiertas->count(),
            'facturas_vencidas'   => $facturasVencidas,
            'max_dias_mora'       => $maxDiasMora,
            'bloqueado'           => $bloqueado,
            'excede_limite'       => $excedeLimite,
            'tiene_mora'          => $tieneMora,
            'nivel_alerta'        => $nivel,
            'mensajes'            => $alertas,
            'mensaje_resumen'     => implode(' ', $alertas),
        ];
    }

    /**
     * Construye el Reporte de Antigüedad de Saldos (Aging Report: Al día, 1-30, 31-60, 61-90, +90 días).
     */
    public function construirReporteAntiguedad(array $filtros, int $idEmpresa): array
    {
        $fechaCorte = !empty($filtros['fecha_corte'])
            ? Carbon::parse($filtros['fecha_corte'])->startOfDay()
            : now()->startOfDay();

        $idClienteFiltro = !empty($filtros['id_cliente']) ? (int) $filtros['id_cliente'] : null;
        $idVendedorFiltro = !empty($filtros['id_vendedor']) ? (int) $filtros['id_vendedor'] : null;
        $soloVencidas = !empty($filtros['solo_vencidas']);

        $query = CxcCuenta::with(['cliente', 'vendedor'])
            ->where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->whereDate('fecha_emision', '<=', $fechaCorte->toDateString())
            ->orderBy('fecha_vencimiento', 'asc');

        if ($idClienteFiltro) {
            $query->where('id_cliente', $idClienteFiltro);
        }
        if ($idVendedorFiltro) {
            $query->where('id_vendedor', $idVendedorFiltro);
        }

        $cuentas = $query->get();

        $totales = [
            'cantidad_clientes' => 0,
            'cantidad_docs'     => 0,
            'corriente'         => 0.00,
            'd1_30'             => 0.00,
            'd31_60'            => 0.00,
            'd61_90'            => 0.00,
            'd90_mas'           => 0.00,
            'total_vencido'     => 0.00,
            'total_cartera'     => 0.00,
        ];

        $clientesMap = [];

        foreach ($cuentas as $c) {
            $mora = $c->diasMora($fechaCorte);
            if ($soloVencidas && $mora <= 0) {
                continue;
            }

            $saldo = round((float) $c->saldo_pendiente, 2);
            $tramo = match (true) {
                $mora <= 0  => 'corriente',
                $mora <= 30 => 'd1_30',
                $mora <= 60 => 'd31_60',
                $mora <= 90 => 'd61_90',
                default     => 'd90_mas',
            };

            $idCli = (int) $c->id_cliente;
            if (!isset($clientesMap[$idCli])) {
                $cli = $c->cliente;
                $clientesMap[$idCli] = [
                    'id_cliente'     => $idCli,
                    'codigo'         => $cli?->codigo ?: str_pad((string) $idCli, 5, '0', STR_PAD_LEFT),
                    'nombre'         => $cli?->nombre ?: 'Cliente #' . $idCli,
                    'telefono'       => $cli?->telefono ?: '',
                    'limite_credito' => round((float) ($cli?->limite_credito ?? 0), 2),
                    'dias_credito'   => (int) ($cli?->dias_credito ?? 0),
                    'cantidad_docs'  => 0,
                    'max_mora'       => 0,
                    'corriente'      => 0.00,
                    'd1_30'          => 0.00,
                    'd31_60'         => 0.00,
                    'd61_90'         => 0.00,
                    'd90_mas'        => 0.00,
                    'total_vencido'  => 0.00,
                    'total'          => 0.00,
                    'documentos'     => [],
                ];
            }

            $clientesMap[$idCli]['cantidad_docs']++;
            $clientesMap[$idCli][$tramo] = round($clientesMap[$idCli][$tramo] + $saldo, 2);
            $clientesMap[$idCli]['total'] = round($clientesMap[$idCli]['total'] + $saldo, 2);
            if ($mora > 0) {
                $clientesMap[$idCli]['total_vencido'] = round($clientesMap[$idCli]['total_vencido'] + $saldo, 2);
                if ($mora > $clientesMap[$idCli]['max_mora']) {
                    $clientesMap[$idCli]['max_mora'] = $mora;
                }
            }

            $vendNom = $c->vendedor
                ? trim(($c->vendedor->nombre ?? '') . ' ' . ($c->vendedor->apellidos ?? ''))
                : 'General';

            $clientesMap[$idCli]['documentos'][] = [
                'id_cxc'            => $c->id_cxc,
                'numero_documento'  => $c->numero_documento,
                'tipo_dte'          => $c->tipo_dte,
                'fecha_emision'     => $c->fecha_emision?->format('d/m/Y') ?? '',
                'fecha_vencimiento' => $c->fecha_vencimiento?->format('d/m/Y') ?? '',
                'dias_credito'      => $c->dias_credito,
                'dias_mora'         => $mora,
                'vendedor'          => $vendNom,
                'monto_original'    => round((float) $c->monto_original, 2),
                'monto_abonado'     => round((float) $c->monto_abonado + (float) $c->monto_notas_credito, 2),
                'saldo_pendiente'   => $saldo,
                'tramo'             => $tramo,
            ];

            $totales['cantidad_docs']++;
            $totales[$tramo] = round($totales[$tramo] + $saldo, 2);
            if ($mora > 0) {
                $totales['total_vencido'] = round($totales['total_vencido'] + $saldo, 2);
            }
            $totales['total_cartera'] = round($totales['total_cartera'] + $saldo, 2);
        }

        $clientesLista = array_values($clientesMap);
        usort($clientesLista, fn($a, $b) => $b['total'] <=> $a['total']);
        $totales['cantidad_clientes'] = count($clientesLista);

        $empresa = $this->obtenerDatosEmpresa($idEmpresa);

        return [
            'empresa' => $empresa,
            'filtros' => [
                'fecha_corte'     => $fechaCorte->toDateString(),
                'fecha_corte_fmt' => $fechaCorte->format('d/m/Y'),
                'id_cliente'      => $idClienteFiltro,
                'id_vendedor'     => $idVendedorFiltro,
                'solo_vencidas'   => $soloVencidas,
            ],
            'generado_hora' => now()->format('d/m/Y H:i'),
            'clientes'      => $clientesLista,
            'totales'       => $totales,
        ];
    }

    /**
     * Construye el Estado de Cuenta completo de un cliente (Facturas abiertas + Kárdex histórico en rango).
     */
    public function construirEstadoCuentaCliente(int $idCliente, array $filtros, int $idEmpresa): array
    {
        $cliente = Cliente::findOrFail($idCliente);
        $empresa = $this->obtenerDatosEmpresa($idEmpresa);
        $credito = $this->obtenerEstadoCreditoCliente($idCliente, $idEmpresa);

        $fechaInicio = !empty($filtros['fecha_inicio'])
            ? Carbon::parse($filtros['fecha_inicio'])->toDateString()
            : now()->subMonths(3)->startOfMonth()->toDateString();

        $fechaFin = !empty($filtros['fecha_fin'])
            ? Carbon::parse($filtros['fecha_fin'])->toDateString()
            : now()->toDateString();

        $facturasPendientes = CxcCuenta::with('vendedor')
            ->where('id_empresa', $idEmpresa)
            ->where('id_cliente', $idCliente)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_emision', 'asc')
            ->orderBy('id_cxc', 'asc')
            ->get();

        // Saldo anterior antes de fecha_inicio según movimientos
        $ant = DB::table('cxc_movimientos')
            ->where('id_empresa', $idEmpresa)
            ->where('id_cliente', $idCliente)
            ->whereDate('fecha', '<', $fechaInicio)
            ->selectRaw('COALESCE(SUM(cargo), 0) as total_cargos, COALESCE(SUM(abono), 0) as total_abonos')
            ->first();

        $saldoInicialPeriodo = round((float) ($ant->total_cargos ?? 0) - (float) ($ant->total_abonos ?? 0), 2);

        $movimientosRaw = CxcMovimiento::with('usuario')
            ->where('id_empresa', $idEmpresa)
            ->where('id_cliente', $idCliente)
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        $saldoCorriente = $saldoInicialPeriodo;
        $totalCargosPeriodo = 0.00;
        $totalAbonosPeriodo = 0.00;
        $movimientos = [];

        foreach ($movimientosRaw as $m) {
            $cargo = round((float) $m->cargo, 2);
            $abono = round((float) $m->abono, 2);
            $saldoCorriente = round($saldoCorriente + $cargo - $abono, 2);
            $totalCargosPeriodo += $cargo;
            $totalAbonosPeriodo += $abono;

            $movimientos[] = [
                'id_movimiento'   => $m->id_movimiento,
                'id_cxc'          => $m->id_cxc,
                'id_pago'         => $m->id_pago,
                'fecha'           => $m->fecha?->format('d/m/Y') ?? '',
                'tipo_movimiento' => $m->tipo_movimiento,
                'referencia'      => $m->referencia,
                'concepto'        => $m->concepto,
                'cargo'           => $cargo,
                'abono'           => $abono,
                'saldo'           => $saldoCorriente,
                'usuario'         => $m->usuario ? trim(($m->usuario->nombre ?? '') . ' ' . ($m->usuario->apellidos ?? '')) : 'Sistema',
            ];
        }

        return [
            'empresa' => $empresa,
            'cliente' => $cliente,
            'credito' => $credito,
            'filtros' => [
                'fecha_inicio'     => $fechaInicio,
                'fecha_fin'        => $fechaFin,
                'fecha_inicio_fmt' => Carbon::parse($fechaInicio)->format('d/m/Y'),
                'fecha_fin_fmt'    => Carbon::parse($fechaFin)->format('d/m/Y'),
            ],
            'generado_hora'        => now()->format('d/m/Y H:i'),
            'facturas_pendientes'  => $facturasPendientes,
            'saldo_inicial'        => $saldoInicialPeriodo,
            'total_cargos_periodo' => round($totalCargosPeriodo, 2),
            'total_abonos_periodo' => round($totalAbonosPeriodo, 2),
            'saldo_final_periodo'  => $saldoCorriente,
            'movimientos'          => $movimientos,
        ];
    }

    /**
     * Construye el Reporte de Cobros / Recibos emitidos en un período.
     */
    public function construirReporteCobros(array $filtros, int $idEmpresa): array
    {
        $fechaInicio = !empty($filtros['fecha_inicio'])
            ? Carbon::parse($filtros['fecha_inicio'])->toDateString()
            : now()->startOfMonth()->toDateString();

        $fechaFin = !empty($filtros['fecha_fin'])
            ? Carbon::parse($filtros['fecha_fin'])->toDateString()
            : now()->toDateString();

        $formaPago = !empty($filtros['forma_pago'])
            ? str_pad((string) $filtros['forma_pago'], 2, '0', STR_PAD_LEFT)
            : null;
        $idCliente = !empty($filtros['id_cliente']) ? (int) $filtros['id_cliente'] : null;
        $incluirAnulados = !empty($filtros['incluir_anulados']);

        $query = CxcPago::with(['cliente', 'usuario', 'detalles.cuenta'])
            ->where('id_empresa', $idEmpresa)
            ->whereBetween('fecha_pago', [$fechaInicio, $fechaFin])
            ->orderBy('fecha_pago', 'desc')
            ->orderBy('id_pago', 'desc');

        if (!$incluirAnulados) {
            $query->where('estado', 'APLICADO');
        }
        if ($formaPago) {
            $query->where('forma_pago', $formaPago);
        }
        if ($idCliente) {
            $query->where('id_cliente', $idCliente);
        }

        $pagos = $query->get();

        $totalCobrado = 0.00;
        $cantidadAplicados = 0;
        $cantidadAnulados = 0;
        $porFormaPago = [];

        foreach ($pagos as $p) {
            if ($p->estado === 'ANULADO') {
                $cantidadAnulados++;
                continue;
            }
            $cantidadAplicados++;
            $monto = round((float) $p->monto_total, 2);
            $totalCobrado += $monto;

            $fpKey = str_pad((string) $p->forma_pago, 2, '0', STR_PAD_LEFT);
            if (!isset($porFormaPago[$fpKey])) {
                $porFormaPago[$fpKey] = [
                    'codigo'   => $fpKey,
                    'etiqueta' => $p->forma_pago_texto,
                    'cantidad' => 0,
                    'monto'    => 0.00,
                ];
            }
            $porFormaPago[$fpKey]['cantidad']++;
            $porFormaPago[$fpKey]['monto'] = round($porFormaPago[$fpKey]['monto'] + $monto, 2);
        }

        $resumenFormas = array_values($porFormaPago);
        usort($resumenFormas, fn($a, $b) => $b['monto'] <=> $a['monto']);

        return [
            'empresa' => $this->obtenerDatosEmpresa($idEmpresa),
            'filtros' => [
                'fecha_inicio'     => $fechaInicio,
                'fecha_fin'        => $fechaFin,
                'fecha_inicio_fmt' => Carbon::parse($fechaInicio)->format('d/m/Y'),
                'fecha_fin_fmt'    => Carbon::parse($fechaFin)->format('d/m/Y'),
                'forma_pago'       => $formaPago,
                'id_cliente'       => $idCliente,
                'incluir_anulados' => $incluirAnulados,
            ],
            'generado_hora' => now()->format('d/m/Y H:i'),
            'pagos'         => $pagos,
            'resumen_formas'=> $resumenFormas,
            'totales'       => [
                'cantidad_aplicados' => $cantidadAplicados,
                'cantidad_anulados'  => $cantidadAnulados,
                'total_cobrado'      => round($totalCobrado, 2),
            ],
        ];
    }

    /**
     * Datos normalizados de la empresa activa.
     */
    public function obtenerDatosEmpresa(int $idEmpresa): array
    {
        $empresa = Empresa::where('id_empresa', $idEmpresa)->first();
        $razon = trim((string) ($empresa->razon_social ?? ''));
        if ($razon !== '' && str_contains(mb_strtolower($razon, 'UTF-8'), 'prueba')) {
            $razon = '';
        }
        $nombre = trim((string) ($razon ?: ($empresa->nombre ?? '') ?: 'ACEROSAL S.A. DE C.V.'));

        return [
            'id_empresa' => $idEmpresa,
            'nombre'     => $nombre,
            'nit'        => $empresa->nit ?? '',
            'nrc'        => $empresa->nrc ?? '',
            'direccion'  => $empresa->direccion ?? '',
            'telefono'   => $empresa->telefono ?? '',
        ];
    }

    protected function resolverClienteDesdeDte(
        array $doc,
        ?OrdenDespacho $orden,
        $clientesPorId,
        array $clientesPorNrc,
        array $clientesPorDoc,
        array $clientesPorNombre = []
    ): ?Cliente {
        if ($orden && $clientesPorId->has((int) $orden->id_cliente)) {
            return $clientesPorId->get((int) $orden->id_cliente);
        }
        if (!empty($doc['id_cliente_origen']) && $clientesPorId->has((int) $doc['id_cliente_origen'])) {
            return $clientesPorId->get((int) $doc['id_cliente_origen']);
        }
        $nrcLimpio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($doc['cliente_nrc'] ?? ''));
        if ($nrcLimpio !== '' && isset($clientesPorNrc[$nrcLimpio])) {
            return $clientesPorNrc[$nrcLimpio];
        }
        $docLimpio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($doc['cliente_num_documento'] ?? ''));
        if ($docLimpio !== '' && isset($clientesPorDoc[$docLimpio])) {
            return $clientesPorDoc[$docLimpio];
        }
        $nitLimpio = preg_replace('/[^A-Za-z0-9]/', '', (string) ($doc['cliente_nit'] ?? ''));
        if ($nitLimpio !== '' && isset($clientesPorDoc[$nitLimpio])) {
            return $clientesPorDoc[$nitLimpio];
        }
        $nomKey = mb_strtoupper(trim((string) ($doc['cliente_nombre'] ?? '')), 'UTF-8');
        if ($nomKey !== '' && isset($clientesPorNombre[$nomKey])) {
            return $clientesPorNombre[$nomKey];
        }

        return null;
    }

    /**
     * Crea automáticamente el cliente en `acerosal.clientes` a partir de los campos receptor_* del DTE
     * cuando una factura a crédito pertenece a un cliente que aún no estaba en el catálogo local.
     */
    protected function crearClienteDesdeReceptorDte(array $doc): ?Cliente
    {
        $nombre = trim((string) ($doc['cliente_nombre'] ?? ''));
        if ($nombre === '') {
            $nombre = 'CONSUMIDOR FINAL';
        }

        $digitsNit = preg_replace('/\D/', '', (string) ($doc['cliente_nit'] ?? $doc['cliente_num_documento'] ?? ''));
        $nitFormateado = null;
        $docFormateado = null;

        if (strlen($digitsNit) === 14) {
            $nitFormateado = substr($digitsNit, 0, 4) . '-' . substr($digitsNit, 4, 6) . '-' . substr($digitsNit, 10, 3) . '-' . substr($digitsNit, 13, 1);
            $docFormateado = $nitFormateado;
        } elseif (strlen($digitsNit) === 9) {
            $docFormateado = substr($digitsNit, 0, 8) . '-' . substr($digitsNit, 8, 1);
            $nitFormateado = $docFormateado;
        }

        $nrcFormateado = null;
        $digitsNrc = preg_replace('/\D/', '', (string) ($doc['cliente_nrc'] ?? ''));
        if (strlen($digitsNrc) >= 2 && strlen($digitsNrc) <= 8) {
            $nrcFormateado = substr($digitsNrc, 0, -1) . '-' . substr($digitsNrc, -1);
        }

        $esJuridico = (strlen($digitsNit) === 14 && preg_match('/\b(S\.?A\.?|DE\s+C\.?V\.?|LTDA|SOCIEDAD|EMPRESA|TALLER|INVERSIONES|CORPORACION|GRUPO)\b/iu', $nombre));
        $tipoContrib = strtoupper(trim((string) ($doc['cliente_tipo_contribuyente'] ?? 'O')));
        if (!in_array($tipoContrib, ['O', 'P', 'M', 'G'], true)) {
            $tipoContrib = 'O';
        }

        $nextId = ((int) Cliente::max('id_cliente')) + 1;
        $codigo = 'CLI-' . str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
        while (Cliente::where('codigo', $codigo)->exists()) {
            $nextId++;
            $codigo = 'CLI-' . str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
        }

        return Cliente::create([
            'codigo'             => $codigo,
            'nombre'             => mb_substr($nombre, 0, 150, 'UTF-8'),
            'nombre_comercial'   => mb_substr(trim((string) ($doc['cliente_nombre_comercial'] ?? $nombre)), 0, 150, 'UTF-8') ?: null,
            'tipo_cliente'       => $esJuridico ? 'JURIDICO' : 'NATURAL',
            'documento'          => $docFormateado,
            'nit'                => $nitFormateado,
            'nrc'                => $nrcFormateado,
            'telefono'           => mb_substr(trim((string) ($doc['cliente_telefono'] ?? '')), 0, 25, 'UTF-8') ?: null,
            'correo'             => mb_substr(trim((string) ($doc['cliente_correo'] ?? '')), 0, 120, 'UTF-8') ?: null,
            'direccion'          => trim((string) ($doc['cliente_direccion'] ?? '')) ?: null,
            'ciudad'             => mb_substr(trim((string) ($doc['cliente_municipio'] ?? '')), 0, 80, 'UTF-8') ?: null,
            'departamento'       => mb_substr(trim((string) ($doc['cliente_departamento'] ?? '')), 0, 80, 'UTF-8') ?: null,
            'pais'               => 'El Salvador',
            'limite_credito'     => 0.00,
            'dias_credito'       => 30,
            'origen'             => 'N',
            'tipo_contribuyente' => $tipoContrib,
            'exento'             => !empty($doc['cliente_es_exento']) ? '1' : '0',
            'notas'              => 'Importado automáticamente desde Facturación Electrónica (DTE)',
            'estado'             => 'ACTIVO',
        ]);
    }

    protected function formatearDocumentoCorto(
        string $tipoDte,
        string $numeroControl,
        $correlativo = null,
        ?string $ordenOrigen = null
    ): string
    {
        $prefijo = match ($tipoDte) {
            '01' => 'FE',
            '03' => 'CCF',
            '05' => 'NC',
            '06' => 'ND',
            '11' => 'FEX',
            default => 'DTE',
        };

        if ($numeroControl === '') {
            return $correlativo ? "{$prefijo} {$correlativo}" : $prefijo;
        }

        if (str_starts_with($numeroControl, 'DTE-ID-') || str_starts_with($numeroControl, 'OD-DTE-')) {
            if (!empty($correlativo) && !empty($ordenOrigen)) {
                return "{$prefijo} #{$correlativo} ({$ordenOrigen})";
            }
            if (!empty($ordenOrigen)) {
                return "{$prefijo} ({$ordenOrigen})";
            }
            if (!empty($correlativo)) {
                return "{$prefijo} #{$correlativo}";
            }
            return "{$prefijo} ({$numeroControl})";
        }

        $partes = explode('-', $numeroControl);
        $corr = ltrim((string) end($partes), '0');
        return $prefijo . ' ' . ($corr !== '' ? $corr : '0');
    }

    /**
     * Respaldo directo SQL: localiza y lee `facturas_dte` en la misma base de datos o en una BD hermana
     * del mismo servidor MySQL cuando el endpoint HTTP de Facturación Electrónica no está disponible.
     */
    protected function leerFacturasDteDesdeMysql(
        int $idEmpresa,
        string $fechaInicio,
        string $fechaFin,
        bool $incluirPendientesPrueba = false
    ): array {
        $erroresConexion = [];

        // Probamos primero la conexión dedicada `mysql_dte` (ej. contenedor factura-mysql puerto 3309) y luego la conexión local `mysql`
        foreach (['mysql_dte', 'mysql'] as $nombreConn) {
            try {
                $conn = DB::connection($nombreConn);
                $dbConfigurada = (string) $conn->getDatabaseName();
                $schemaDestino = null;

                if ($dbConfigurada !== '' && strtolower($dbConfigurada) !== 'information_schema') {
                    $existeEnConfig = $conn->select(
                        "SELECT TABLE_SCHEMA FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'facturas_dte' LIMIT 1",
                        [$dbConfigurada]
                    );
                    if (!empty($existeEnConfig[0]->TABLE_SCHEMA)) {
                        $schemaDestino = $existeEnConfig[0]->TABLE_SCHEMA;
                    }
                }

                if (!$schemaDestino) {
                    $hallazgo = $conn->select(
                        "SELECT TABLE_SCHEMA FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'facturas_dte' LIMIT 1"
                    );
                    if (!empty($hallazgo[0]->TABLE_SCHEMA)) {
                        $schemaDestino = $hallazgo[0]->TABLE_SCHEMA;
                    }
                }

                if (!$schemaDestino) {
                    $erroresConexion[] = "{$nombreConn}: sin tabla facturas_dte";
                    continue;
                }

                $colsInfo = $conn->select(
                    "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'facturas_dte'",
                    [$schemaDestino]
                );
                if (empty($colsInfo)) {
                    $erroresConexion[] = "{$nombreConn}: sin columnas legibles";
                    continue;
                }

                $mapaCols = [];
                foreach ($colsInfo as $c) {
                    $mapaCols[strtolower($c->COLUMN_NAME)] = $c->COLUMN_NAME;
                }

                $pick = function (array $candidatos) use ($mapaCols): ?string {
                    foreach ($candidatos as $cand) {
                        if (isset($mapaCols[strtolower($cand)])) {
                            return $mapaCols[strtolower($cand)];
                        }
                    }
                    return null;
                };

                $colId        = $pick(['id', 'id_factura_dte', 'id_dte', 'id_factura']);
                $colEmpresa   = $pick(['id_empresa', 'empresa_id', 'id_emisor', 'emisor_id']);
                $colFecha     = $pick(['fecha_emision', 'fecha_facturacion', 'fecha_documento', 'fecha', 'created_at']);
                $colCondicion = $pick(['condicion_operacion', 'condicion_pago', 'condicion']);
                $colEstado    = $pick(['estado', 'estado_mh', 'estado_dte']);
                $colInvalid   = $pick(['invalidado', 'anulado', 'eliminado']);
                $colTipo      = $pick(['tipo_dte', 'tipo_documento', 'cod_dte']);
                $colControl   = $pick(['numero_control', 'dte_numero_control', 'num_control']);
                $colUuid      = $pick(['codigo_generacion', 'dte_codigo_generacion', 'uuid']);
                $colOrden     = $pick(['id_orden_despacho', 'orden_despacho_id', 'id_orden']);
                $colClienteId = $pick(['id_cliente', 'id_cliente_origen', 'cliente_id', 'id_receptor']);
                $colCliNom    = $pick(['cliente_nombre', 'receptor_nombre', 'nombre_receptor', 'razon_social_receptor', 'nombre_cliente']);
                $colCliCom    = $pick(['receptor_nombre_comercial', 'cliente_nombre_comercial', 'nombre_comercial']);
                $colCliNrc    = $pick(['cliente_nrc', 'receptor_nrc', 'nrc_receptor', 'nrc']);
                $colCliDoc    = $pick(['cliente_num_documento', 'receptor_num_documento', 'num_documento_receptor', 'documento_receptor']);
                $colCliNit    = $pick(['receptor_nit', 'cliente_nit', 'nit_receptor']);
                $colCliTel    = $pick(['receptor_telefono', 'cliente_telefono']);
                $colCliCor    = $pick(['receptor_correo', 'cliente_correo']);
                $colCliDir    = $pick(['receptor_direccion', 'cliente_direccion']);
                $colCliDep    = $pick(['receptor_departamento_nombre', 'cliente_departamento']);
                $colCliMun    = $pick(['receptor_municipio_nombre', 'cliente_municipio']);
                $colCliTipCon = $pick(['receptor_tipo_contribuyente', 'tipo_contribuyente']);
                $colCliExento = $pick(['receptor_es_exento', 'exento']);
                $colVendNom   = $pick(['vendedor_nombre', 'nombre_vendedor']);
                $colOrdOrig   = $pick(['numero_orden_origen', 'no_orden']);
                $colCorr      = $pick(['correlativo']);
                $colDocRelNum = $pick(['doc_relacionado_numero', 'numero_documento_relacionado']);
                $colTotal     = $pick(['total_pagar', 'monto_total_operacion', 'total_venta', 'monto_total', 'total']);
                $colGravado   = $pick(['total_gravada', 'total_gravado', 'subtotal_gravado', 'subtotal']);
                $colExento    = $pick(['total_exenta', 'total_exento']);
                $colNoSuj     = $pick(['total_no_sujeta', 'total_no_sujeto']);
                $colIva       = $pick(['total_iva', 'iva', 'monto_iva']);
                $colRet       = $pick(['iva_retenido_1', 'iva_retenido', 'retencion_iva', 'monto_retencion']);
                $colPerc      = $pick(['iva_percibido_1', 'iva_percibido', 'percepcion_iva', 'monto_percepcion']);
                $colPlazo     = $pick(['plazo_credito', 'dias_credito', 'periodo_plazo', 'plazo']);
                $colJson      = $pick(['dte_json_original', 'json_dte', 'dte_json', 'documento_json', 'payload_json', 'json']);

                $qb = $conn->table(DB::raw("`{$schemaDestino}`.`facturas_dte`"));

                if ($colEmpresa) {
                    $qb->where($colEmpresa, $idEmpresa);
                }
                if ($colFecha) {
                    $qb->whereBetween(DB::raw("DATE(`{$colFecha}`)"), [$fechaInicio, $fechaFin]);
                }

                $estadosPermitidos = ['PROCESADO', 'CERTIFICADO', 'RECIBIDO', 'EMITIDO', 'ACEPTADO', 'INVALIDADO', 'ANULADO'];
                if ($incluirPendientesPrueba) {
                    $estadosPermitidos = array_merge($estadosPermitidos, ['PENDIENTE', 'BORRADOR', 'FIRMADO', 'CREADO']);
                }
                if ($colEstado) {
                    $qb->whereIn(DB::raw("UPPER(TRIM(`{$colEstado}`))"), $estadosPermitidos);
                }

                $filas = $qb->get();
                $docs = [];

                foreach ($filas as $f) {
                    $arr = (array) $f;
                    $jsonParsed = [];
                    if ($colJson && !empty($arr[$colJson]) && is_string($arr[$colJson])) {
                        $decoded = json_decode($arr[$colJson], true);
                        if (is_array($decoded)) {
                            $jsonParsed = $decoded;
                        }
                    }

                    $estadoVal = $colEstado ? strtoupper(trim((string) ($arr[$colEstado] ?? 'PROCESADO'))) : 'PROCESADO';
                    $esInvalidado = ($colInvalid && !empty($arr[$colInvalid]))
                        || in_array($estadoVal, ['INVALIDADO', 'ANULADO'], true);

                    $condVal = $colCondicion && isset($arr[$colCondicion])
                        ? (int) $arr[$colCondicion]
                        : (int) ($jsonParsed['resumen']['condicionOperacion'] ?? 1);

                    $tipoVal = $colTipo && !empty($arr[$colTipo])
                        ? str_pad((string) $arr[$colTipo], 2, '0', STR_PAD_LEFT)
                        : str_pad((string) ($jsonParsed['identificacion']['tipoDte'] ?? '03'), 2, '0', STR_PAD_LEFT);

                    $totalPagar = $colTotal && isset($arr[$colTotal])
                        ? (float) $arr[$colTotal]
                        : (float) ($jsonParsed['resumen']['montoTotalOperacion'] ?? $jsonParsed['resumen']['totalPagar'] ?? 0);

                    $totalGrav = $colGravado && isset($arr[$colGravado])
                        ? (float) $arr[$colGravado]
                        : (float) ($jsonParsed['resumen']['totalGravada'] ?? 0);

                    $cliNom = $colCliNom && !empty($arr[$colCliNom])
                        ? (string) $arr[$colCliNom]
                        : (string) ($jsonParsed['receptor']['nombre'] ?? '');

                    $cliNrc = $colCliNrc && !empty($arr[$colCliNrc])
                        ? (string) $arr[$colCliNrc]
                        : (string) ($jsonParsed['receptor']['nrc'] ?? '');

                    $cliDoc = $colCliDoc && !empty($arr[$colCliDoc])
                        ? (string) $arr[$colCliDoc]
                        : (string) ($jsonParsed['receptor']['nit'] ?? $jsonParsed['receptor']['numDocumento'] ?? '');

                    $fechaVal = $colFecha && !empty($arr[$colFecha])
                        ? substr((string) $arr[$colFecha], 0, 10)
                        : (string) ($jsonParsed['identificacion']['fecEmi'] ?? now()->toDateString());

                    $docs[] = [
                        '_dte_row_id'               => $colId ? ($arr[$colId] ?? null) : null,
                        'tipo_dte'                  => $tipoVal,
                        'correlativo'               => $colCorr ? ($arr[$colCorr] ?? null) : null,
                        'numero_orden_origen'       => $colOrdOrig ? trim((string) ($arr[$colOrdOrig] ?? '')) : null,
                        'vendedor_nombre'           => $colVendNom ? trim((string) ($arr[$colVendNom] ?? '')) : null,
                        'numero_control'            => $colControl ? trim((string) ($arr[$colControl] ?? '')) : (string) ($jsonParsed['identificacion']['numeroControl'] ?? ''),
                        'codigo_generacion'         => $colUuid ? strtoupper(trim((string) ($arr[$colUuid] ?? ''))) : strtoupper((string) ($jsonParsed['identificacion']['codigoGeneracion'] ?? '')),
                        'numero_documento_relacionado' => $colDocRelNum ? trim((string) ($arr[$colDocRelNum] ?? '')) : null,
                        'fecha_emision'             => $fechaVal,
                        'condicion_operacion'       => $condVal,
                        'estado_mh'                 => $estadoVal,
                        'invalidado'                => $esInvalidado,
                        'id_orden_despacho'         => $colOrden ? ($arr[$colOrden] ?? null) : null,
                        'id_cliente_origen'         => $colClienteId ? ($arr[$colClienteId] ?? null) : null,
                        'cliente_nombre'            => $cliNom,
                        'cliente_nombre_comercial'  => $colCliCom ? trim((string) ($arr[$colCliCom] ?? '')) : $cliNom,
                        'cliente_nrc'               => $cliNrc,
                        'cliente_num_documento'     => $cliDoc,
                        'cliente_nit'               => $colCliNit ? trim((string) ($arr[$colCliNit] ?? '')) : $cliDoc,
                        'cliente_telefono'          => $colCliTel ? trim((string) ($arr[$colCliTel] ?? '')) : null,
                        'cliente_correo'            => $colCliCor ? trim((string) ($arr[$colCliCor] ?? '')) : null,
                        'cliente_direccion'         => $colCliDir ? trim((string) ($arr[$colCliDir] ?? '')) : null,
                        'cliente_departamento'      => $colCliDep ? trim((string) ($arr[$colCliDep] ?? '')) : null,
                        'cliente_municipio'         => $colCliMun ? trim((string) ($arr[$colCliMun] ?? '')) : null,
                        'cliente_tipo_contribuyente'=> $colCliTipCon ? trim((string) ($arr[$colCliTipCon] ?? 'O')) : 'O',
                        'cliente_es_exento'         => $colCliExento ? (int) ($arr[$colCliExento] ?? 0) : 0,
                        'total_gravado'             => $totalGrav,
                        'total_exento'              => $colExento ? (float) ($arr[$colExento] ?? 0) : (float) ($jsonParsed['resumen']['totalExenta'] ?? 0),
                        'total_no_sujeto'           => $colNoSuj ? (float) ($arr[$colNoSuj] ?? 0) : (float) ($jsonParsed['resumen']['totalNoSuj'] ?? 0),
                        'total_iva'                 => $colIva ? (float) ($arr[$colIva] ?? 0) : (float) ($jsonParsed['resumen']['totalIva'] ?? 0),
                        'retencion_iva'             => $colRet ? (float) ($arr[$colRet] ?? 0) : (float) ($jsonParsed['resumen']['ivaRete1'] ?? 0),
                        'percepcion_iva'            => $colPerc ? (float) ($arr[$colPerc] ?? 0) : (float) ($jsonParsed['resumen']['ivaPerci1'] ?? 0),
                        'total_pagar'               => $totalPagar,
                        'plazo_credito'             => $colPlazo ? (int) ($arr[$colPlazo] ?? 0) : 0,
                    ];
                }

                return [
                    'ok'     => true,
                    'fuente' => "BD_DIRECTA ({$nombreConn}: {$schemaDestino}.facturas_dte)",
                    'data'   => $docs,
                ];
            } catch (\Throwable $e) {
                $erroresConexion[] = "{$nombreConn}: " . $e->getMessage();
            }
        }

        return [
            'ok'    => false,
            'error' => implode(' | ', $erroresConexion),
        ];
    }

    /**
     * Estima el total con IVA desde ordenes_despacho_detalle cuando un registro DTE en estado PENDIENTE
     * aún no tiene calculado `total_pagar` en facturas_dte.
     */
    protected function estimarTotalDesdeOrdenDespacho(int $idOrdenDespacho, int $idEmpresa, string $tipoDte): float
    {
        $subtotal = (float) DB::table('ordenes_despacho_detalle')
            ->where('id_orden_despacho', $idOrdenDespacho)
            ->where('id_empresa', $idEmpresa)
            ->selectRaw('COALESCE(SUM((cantidad_libras + IFNULL(merma_libras, 0)) * IFNULL(precio_venta_sin_iva, 0)), 0) as sub')
            ->value('sub');

        if ($subtotal <= 0) {
            return 0.00;
        }

        return $tipoDte === '11' ? round($subtotal, 2) : round($subtotal * 1.13, 2);
    }

    /**
     * Registra una nueva Promesa de Pago sobre un documento por cobrar abierto.
     */
    public function registrarPromesaPago(array $data, int $idEmpresa, ?int $idUsuario = null): CxcPromesaPago
    {
        return DB::transaction(function () use ($data, $idEmpresa, $idUsuario) {
            $cuenta = CxcCuenta::where('id_empresa', $idEmpresa)
                ->where('id_cxc', (int) $data['id_cxc'])
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($cuenta->estado, ['PAGADA', 'ANULADA'], true) || (float) $cuenta->saldo_pendiente <= 0.004) {
                throw new \RuntimeException("El documento {$cuenta->numero_documento} ya no posee saldo pendiente para comprometer.");
            }

            $reemplazarAnteriores = !array_key_exists('reemplazar_anteriores', $data)
                || filter_var($data['reemplazar_anteriores'], FILTER_VALIDATE_BOOLEAN);

            if ($reemplazarAnteriores) {
                $anteriores = CxcPromesaPago::where('id_empresa', $idEmpresa)
                    ->where('id_cxc', $cuenta->id_cxc)
                    ->whereIn('estado', ['PENDIENTE', 'PARCIAL', 'INCUMPLIDA'])
                    ->lockForUpdate()
                    ->get();

                foreach ($anteriores as $ant) {
                    if ((float) $ant->monto_cumplido > 0.004) {
                        $ant->update([
                            'monto_prometido' => round((float) $ant->monto_cumplido, 2),
                            'estado'          => 'CUMPLIDA',
                            'cumplida_at'     => $ant->cumplida_at ?: now(),
                        ]);
                    } else {
                        $ant->update(['estado' => 'CANCELADA']);
                    }
                }
            }

            $montoPrometido = round((float) $data['monto_prometido'], 2);
            if ($montoPrometido <= 0) {
                throw new \InvalidArgumentException('El monto prometido debe ser mayor a $0.00.');
            }

            $otrosComprometidos = (float) CxcPromesaPago::where('id_empresa', $idEmpresa)
                ->where('id_cxc', $cuenta->id_cxc)
                ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
                ->selectRaw('COALESCE(SUM(monto_prometido - monto_cumplido), 0) as rest')
                ->value('rest');

            $maximoPermitido = round(max(0.0, (float) $cuenta->saldo_pendiente - $otrosComprometidos), 2);
            if ($montoPrometido > ($maximoPermitido + 0.01)) {
                throw new \InvalidArgumentException(
                    "El monto prometido (\${$montoPrometido}) supera el saldo libre del documento (\${$maximoPermitido}). Marque 'Reemplazar promesas anteriores' o ajuste el monto."
                );
            }

            $fechaPromesa = Carbon::parse($data['fecha_promesa'])->toDateString();
            $hoyStr = now()->toDateString();
            $canal = strtoupper(trim((string) ($data['canal'] ?? 'LLAMADA')));
            if (!array_key_exists($canal, CxcPromesaPago::CANALES)) {
                $canal = 'LLAMADA';
            }

            return CxcPromesaPago::create([
                'id_empresa'       => $idEmpresa,
                'id_cxc'           => $cuenta->id_cxc,
                'id_cliente'       => $cuenta->id_cliente,
                'fecha_promesa'    => $fechaPromesa,
                'monto_prometido'  => min((float) $cuenta->saldo_pendiente, $montoPrometido),
                'monto_cumplido'   => 0.00,
                'contacto_cliente' => !empty($data['contacto_cliente']) ? trim((string) $data['contacto_cliente']) : null,
                'canal'            => $canal,
                'observaciones'    => !empty($data['observaciones']) ? trim((string) $data['observaciones']) : null,
                'estado'           => $fechaPromesa < $hoyStr ? 'INCUMPLIDA' : 'PENDIENTE',
                'registrado_por'   => $idUsuario,
            ]);
        });
    }

    /**
     * Cancela una Promesa de Pago activa.
     */
    public function cancelarPromesaPago(int $idPromesa, int $idEmpresa): CxcPromesaPago
    {
        $promesa = CxcPromesaPago::where('id_empresa', $idEmpresa)->findOrFail($idPromesa);
        if ($promesa->estado === 'CUMPLIDA') {
            throw new \RuntimeException('No se puede cancelar una promesa que ya fue cumplida con un recibo de pago.');
        }

        $promesa->update(['estado' => 'CANCELADA']);
        return $promesa;
    }

    /**
     * Construye el Dashboard integral de Proyección de Flujo de Efectivo (Cash Flow Semanal/Mensual),
     * Alertas Preventivas de Próximos Vencimientos y Seguimiento de Promesas de Pago.
     */
    public function construirCashFlowYAlertas(array $filtros, int $idEmpresa): array
    {
        $hoy = now()->startOfDay();
        $hoyStr = $hoy->toDateString();

        // Actualizar automáticamente en BD promesas vencidas cuya fecha ya pasó
        if (Schema::hasTable('cxc_promesas_pago')) {
            DB::table('cxc_promesas_pago')
                ->where('id_empresa', $idEmpresa)
                ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
                ->whereDate('fecha_promesa', '<', $hoyStr)
                ->whereRaw('(monto_prometido - monto_cumplido) > 0.004')
                ->update(['estado' => 'INCUMPLIDA', 'updated_at' => now()]);
        }

        $agrupacionInput = strtolower(trim((string) ($filtros['agrupacion'] ?? 'mensual')));
        $agrupacion = in_array($agrupacionInput, ['mensual', 'semanal'], true)
            ? $agrupacionInput
            : 'mensual';

        $horizontesPermitidos = $agrupacion === 'semanal' ? [1, 2, 4, 8, 12] : [1, 2, 3, 6, 12];
        $horizonte = (int) ($filtros['horizonte'] ?? ($agrupacion === 'semanal' ? 8 : 6));
        if (!in_array($horizonte, $horizontesPermitidos, true)) {
            $horizonte = $agrupacion === 'semanal' ? 8 : 6;
        }

        $diasAlerta = (int) ($filtros['dias_alerta'] ?? 7);
        if (!in_array($diasAlerta, [7, 15, 30], true)) {
            $diasAlerta = 7;
        }

        $idClienteFiltro = !empty($filtros['id_cliente']) ? (int) $filtros['id_cliente'] : null;
        $idVendedorFiltro = !empty($filtros['id_vendedor']) ? (int) $filtros['id_vendedor'] : null;

        // 1. Definir cubetas de tiempo (Mensual o Semanal)
        $periodos = [];
        $nombresMesesCortos = [1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic'];

        if ($agrupacion === 'mensual') {
            $cursor = $hoy->copy()->startOfMonth();
            for ($i = 0; $i < $horizonte; $i++) {
                $ini = $cursor->copy()->startOfMonth();
                $fin = $cursor->copy()->endOfMonth();
                $key = $ini->format('Y-m');
                $periodos[$key] = [
                    'key'                    => $key,
                    'etiqueta'               => ($nombresMesesCortos[(int) $ini->month] ?? $ini->format('M')) . ' ' . $ini->year,
                    'rango_fmt'              => $ini->format('d/m/Y') . ' - ' . $fin->format('d/m/Y'),
                    'inicio'                 => $ini,
                    'fin'                    => $fin,
                    'teorico_vencimiento'    => 0.00,
                    'comprometido_promesas'  => 0.00,
                    'vigente_sin_promesa'    => 0.00,
                    'flujo_ajustado'         => 0.00,
                    'diferencia'             => 0.00,
                    'cant_docs_vencen'       => 0,
                    'cant_promesas'          => 0,
                ];
                $cursor->addMonth();
            }
        } else {
            $cursor = $hoy->copy()->startOfWeek(Carbon::MONDAY);
            for ($i = 0; $i < $horizonte; $i++) {
                $ini = $cursor->copy();
                $fin = $cursor->copy()->endOfWeek(Carbon::SUNDAY);
                $key = 'W' . ($i + 1) . '_' . $ini->format('Ymd');
                $periodos[$key] = [
                    'key'                    => $key,
                    'etiqueta'               => 'Sem ' . $ini->format('d/m') . ' al ' . $fin->format('d/m'),
                    'rango_fmt'              => $ini->format('d/m/Y') . ' - ' . $fin->format('d/m/Y'),
                    'inicio'                 => $ini,
                    'fin'                    => $fin,
                    'teorico_vencimiento'    => 0.00,
                    'comprometido_promesas'  => 0.00,
                    'vigente_sin_promesa'    => 0.00,
                    'flujo_ajustado'         => 0.00,
                    'diferencia'             => 0.00,
                    'cant_docs_vencen'       => 0,
                    'cant_promesas'          => 0,
                ];
                $cursor->addWeek();
            }
        }

        $resolverBucketKey = function (Carbon $fecha) use ($periodos): ?string {
            $f = $fecha->copy()->startOfDay();
            foreach ($periodos as $k => $p) {
                if ($f->betweenIncluded($p['inicio'], $p['fin'])) {
                    return $k;
                }
            }
            return null;
        };

        // 2. Consultar facturas abiertas y sus promesas
        $cuentasQuery = CxcCuenta::with(['cliente', 'vendedor', 'promesas.usuario'])
            ->where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004);

        if ($idClienteFiltro) {
            $cuentasQuery->where('id_cliente', $idClienteFiltro);
        }
        if ($idVendedorFiltro) {
            $cuentasQuery->where('id_vendedor', $idVendedorFiltro);
        }

        $cuentasAbiertas = $cuentasQuery->orderBy('fecha_vencimiento', 'asc')->get();

        $carteraTotal = 0.00;
        $moraSinPromesaMonto = 0.00;
        $moraSinPromesaCount = 0;
        $fueraHorizonteMonto = 0.00;

        $proximosVencer = [];
        $vencenHoyCount = 0;
        $proximosVencerMonto = 0.00;

        $promesasAgenda = [];
        $promesasVigentesMonto = 0.00;
        $promesasHoySemanaMonto = 0.00;
        $promesasHoySemanaCount = 0;

        $promesasIncumplidas = [];
        $promesasIncumplidasMonto = 0.00;

        $limiteAlerta = $hoy->copy()->addDays($diasAlerta)->endOfDay();
        $limiteSemana = $hoy->copy()->addDays(7)->endOfDay();

        foreach ($cuentasAbiertas as $c) {
            $saldo = round((float) $c->saldo_pendiente, 2);
            $carteraTotal += $saldo;

            $fVenc = $c->fecha_vencimiento ? Carbon::parse($c->fecha_vencimiento)->startOfDay() : $hoy->copy();
            $estaVencida = $fVenc->lt($hoy);
            $diasParaVencer = (int) $hoy->diffInDays($fVenc, false);

            // Escenario Teórico: por fecha_vencimiento (solo si vence desde el inicio del primer período)
            $bucketVenc = $fVenc->gte($hoy) ? $resolverBucketKey($fVenc) : null;
            if ($bucketVenc !== null) {
                $periodos[$bucketVenc]['teorico_vencimiento'] = round($periodos[$bucketVenc]['teorico_vencimiento'] + $saldo, 2);
                $periodos[$bucketVenc]['cant_docs_vencen']++;
            }

            // Revisar promesas asociadas a esta factura
            $prometidoVigenteFactura = 0.00;
            $proximaPromesaFactura = null;

            foreach ($c->promesas as $prom) {
                $estEf = $prom->estadoEfectivo($hoy);
                $restanteProm = $prom->monto_restante;

                if ($estEf === 'INCUMPLIDA' && $restanteProm > 0.004) {
                    $montoInc = min($saldo, $restanteProm);
                    $promesasIncumplidasMonto += $montoInc;
                    $fProm = Carbon::parse($prom->fecha_promesa)->startOfDay();
                    $promesasIncumplidas[] = [
                        'id_promesa'       => $prom->id_promesa,
                        'id_cxc'           => $c->id_cxc,
                        'id_cliente'       => $c->id_cliente,
                        'numero_documento' => $c->numero_documento,
                        'cliente_codigo'   => $c->cliente?->codigo ?? '',
                        'cliente_nombre'   => $c->cliente?->nombre ?? ('Cliente #' . $c->id_cliente),
                        'cliente_telefono' => $c->cliente?->telefono ?? '',
                        'fecha_promesa'    => $fProm->format('d/m/Y'),
                        'fecha_promesa_iso'=> $fProm->toDateString(),
                        'dias_atraso'      => (int) $fProm->diffInDays($hoy),
                        'monto_prometido'  => $montoInc,
                        'saldo_factura'    => $saldo,
                        'canal'            => $prom->canal_texto,
                        'contacto_cliente' => $prom->contacto_cliente,
                        'observaciones'    => $prom->observaciones,
                    ];
                } elseif (in_array($estEf, ['PENDIENTE', 'PARCIAL'], true) && $restanteProm > 0.004) {
                    $cupoRestanteFactura = max(0.0, round($saldo - $prometidoVigenteFactura, 2));
                    $montoValido = min($cupoRestanteFactura, $restanteProm);
                    if ($montoValido <= 0.004) {
                        continue;
                    }

                    $prometidoVigenteFactura = round($prometidoVigenteFactura + $montoValido, 2);
                    $promesasVigentesMonto += $montoValido;

                    $fProm = Carbon::parse($prom->fecha_promesa)->startOfDay();
                    if (!$proximaPromesaFactura || $fProm->lt($proximaPromesaFactura['fecha_carbon'])) {
                        $proximaPromesaFactura = [
                            'fecha_carbon' => $fProm,
                            'fecha_fmt'    => $fProm->format('d/m/Y'),
                            'monto'        => $montoValido,
                        ];
                    }

                    if ($fProm->lte($limiteSemana)) {
                        $promesasHoySemanaMonto += $montoValido;
                        $promesasHoySemanaCount++;
                    }

                    $bProm = $resolverBucketKey($fProm);
                    if ($bProm !== null) {
                        $periodos[$bProm]['comprometido_promesas'] = round($periodos[$bProm]['comprometido_promesas'] + $montoValido, 2);
                        $periodos[$bProm]['cant_promesas']++;
                    } else {
                        $fueraHorizonteMonto = round($fueraHorizonteMonto + $montoValido, 2);
                    }

                    $promesasAgenda[] = [
                        'id_promesa'       => $prom->id_promesa,
                        'id_cxc'           => $c->id_cxc,
                        'id_cliente'       => $c->id_cliente,
                        'numero_documento' => $c->numero_documento,
                        'cliente_codigo'   => $c->cliente?->codigo ?? '',
                        'cliente_nombre'   => $c->cliente?->nombre ?? ('Cliente #' . $c->id_cliente),
                        'cliente_telefono' => $c->cliente?->telefono ?? '',
                        'fecha_promesa'    => $fProm->format('d/m/Y'),
                        'fecha_promesa_iso'=> $fProm->toDateString(),
                        'dias_faltan'      => (int) $hoy->diffInDays($fProm, false),
                        'monto_prometido'  => $montoValido,
                        'saldo_factura'    => $saldo,
                        'canal'            => $prom->canal_texto,
                        'contacto_cliente' => $prom->contacto_cliente,
                        'observaciones'    => $prom->observaciones,
                    ];
                }
            }

            // Remanente de la factura NO cubierto por una promesa vigente
            $remanenteSinPromesa = max(0.0, round($saldo - $prometidoVigenteFactura, 2));
            if ($remanenteSinPromesa > 0.004) {
                if ($estaVencida) {
                    $moraSinPromesaMonto = round($moraSinPromesaMonto + $remanenteSinPromesa, 2);
                    $moraSinPromesaCount++;
                } else {
                    if ($bucketVenc !== null) {
                        $periodos[$bucketVenc]['vigente_sin_promesa'] = round($periodos[$bucketVenc]['vigente_sin_promesa'] + $remanenteSinPromesa, 2);
                    } else {
                        $fueraHorizonteMonto = round($fueraHorizonteMonto + $remanenteSinPromesa, 2);
                    }
                }
            }

            // Alertas de Próximos a Vencer (entre HOY y HOY + dias_alerta)
            if (!$estaVencida && $fVenc->lte($limiteAlerta)) {
                $proximosVencerMonto = round($proximosVencerMonto + $saldo, 2);
                if ($diasParaVencer === 0) {
                    $vencenHoyCount++;
                }
                $proximosVencer[] = [
                    'id_cxc'            => $c->id_cxc,
                    'id_cliente'        => $c->id_cliente,
                    'numero_documento'  => $c->numero_documento,
                    'cliente_codigo'    => $c->cliente?->codigo ?? '',
                    'cliente_nombre'    => $c->cliente?->nombre ?? ('Cliente #' . $c->id_cliente),
                    'cliente_telefono'  => $c->cliente?->telefono ?? '',
                    'vendedor'          => $c->vendedor ? trim(($c->vendedor->nombre ?? '') . ' ' . ($c->vendedor->apellidos ?? '')) : 'General',
                    'fecha_emision'     => $c->fecha_emision?->format('d/m/Y') ?? '',
                    'fecha_vencimiento' => $fVenc->format('d/m/Y'),
                    'fecha_venc_iso'    => $fVenc->toDateString(),
                    'dias_para_vencer'  => $diasParaVencer,
                    'saldo_pendiente'   => $saldo,
                    'promesa_activa'    => $proximaPromesaFactura,
                ];
            }
        }

        // Consolidar totales por período de Cash Flow
        $totalesFlujo = [
            'teorico_vencimiento'   => 0.00,
            'comprometido_promesas' => 0.00,
            'vigente_sin_promesa'   => 0.00,
            'flujo_ajustado'        => 0.00,
            'diferencia'            => 0.00,
        ];

        foreach ($periodos as &$p) {
            $p['flujo_ajustado'] = round($p['comprometido_promesas'] + $p['vigente_sin_promesa'], 2);
            $p['diferencia'] = round($p['flujo_ajustado'] - $p['teorico_vencimiento'], 2);

            $totalesFlujo['teorico_vencimiento'] = round($totalesFlujo['teorico_vencimiento'] + $p['teorico_vencimiento'], 2);
            $totalesFlujo['comprometido_promesas'] = round($totalesFlujo['comprometido_promesas'] + $p['comprometido_promesas'], 2);
            $totalesFlujo['vigente_sin_promesa'] = round($totalesFlujo['vigente_sin_promesa'] + $p['vigente_sin_promesa'], 2);
            $totalesFlujo['flujo_ajustado'] = round($totalesFlujo['flujo_ajustado'] + $p['flujo_ajustado'], 2);
            $totalesFlujo['diferencia'] = round($totalesFlujo['diferencia'] + $p['diferencia'], 2);
        }
        unset($p);

        usort($promesasAgenda, fn($a, $b) => strcmp($a['fecha_promesa_iso'], $b['fecha_promesa_iso']));
        usort($promesasIncumplidas, fn($a, $b) => $b['dias_atraso'] <=> $a['dias_atraso']);
        usort($proximosVencer, fn($a, $b) => $a['dias_para_vencer'] <=> $b['dias_para_vencer']);

        // Tasa global de cumplimiento de promesas
        $statsProm = DB::table('cxc_promesas_pago')
            ->where('id_empresa', $idEmpresa)
            ->where('estado', '!=', 'CANCELADA')
            ->selectRaw("
                SUM(CASE WHEN estado = 'CUMPLIDA' THEN 1 ELSE 0 END) as cumplidas,
                SUM(CASE WHEN estado = 'INCUMPLIDA' THEN 1 ELSE 0 END) as incumplidas,
                COUNT(*) as total
            ")
            ->first();

        $cantCumplidas = (int) ($statsProm->cumplidas ?? 0);
        $cantIncumplidasHist = (int) ($statsProm->incumplidas ?? 0);
        $baseEvaluada = $cantCumplidas + $cantIncumplidasHist;
        $tasaCumplimiento = $baseEvaluada > 0 ? round(($cantCumplidas / $baseEvaluada) * 100, 1) : 100.0;

        return [
            'empresa' => $this->obtenerDatosEmpresa($idEmpresa),
            'filtros' => [
                'agrupacion'  => $agrupacion,
                'horizonte'   => $horizonte,
                'dias_alerta' => $diasAlerta,
                'id_cliente'  => $idClienteFiltro,
                'id_vendedor' => $idVendedorFiltro,
            ],
            'generado_hora' => now()->format('d/m/Y H:i'),
            'kpis'          => [
                'cartera_total'              => round($carteraTotal, 2),
                'proximos_vencer_monto'      => round($proximosVencerMonto, 2),
                'proximos_vencer_count'      => count($proximosVencer),
                'vencen_hoy_count'           => $vencenHoyCount,
                'promesas_vigentes_monto'    => round($promesasVigentesMonto, 2),
                'promesas_vigentes_count'    => count($promesasAgenda),
                'promesas_hoy_semana_monto'  => round($promesasHoySemanaMonto, 2),
                'promesas_hoy_semana_count'  => $promesasHoySemanaCount,
                'promesas_incumplidas_monto' => round($promesasIncumplidasMonto, 2),
                'promesas_incumplidas_count' => count($promesasIncumplidas),
                'mora_sin_promesa_monto'     => round($moraSinPromesaMonto, 2),
                'mora_sin_promesa_count'     => $moraSinPromesaCount,
                'fuera_horizonte_monto'      => round($fueraHorizonteMonto, 2),
                'tasa_cumplimiento_pct'      => $tasaCumplimiento,
                'cant_cumplidas_hist'        => $cantCumplidas,
                'cant_incumplidas_hist'      => $cantIncumplidasHist,
            ],
            'periodos'             => array_values($periodos),
            'totales_flujo'        => $totalesFlujo,
            'proximos_vencer'      => $proximosVencer,
            'promesas_agenda'      => $promesasAgenda,
            'promesas_incumplidas' => $promesasIncumplidas,
        ];
    }
}
