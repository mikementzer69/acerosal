<?php

namespace App\Services\Iva;

use App\Models\Inventario\Cliente;
use App\Models\Inventario\Empresa;
use App\Models\Inventario\OrdenDespacho;
use App\Services\DteClientService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VentasDiariasReportService
{
    public const FORMAS_PAGO = [
        '01' => 'Billetes y monedas',
        '02' => 'Tarjeta Débito',
        '03' => 'Tarjeta Crédito',
        '04' => 'Cheque',
        '05' => 'Transferencia / Depósito Bancario',
        '06' => 'Giro bancario',
        '08' => 'Monedero electrónico',
        '09' => 'Dinero electrónico',
        '99' => 'Saldo a favor',
    ];

    protected DteClientService $dteClient;

    public function __construct(DteClientService $dteClient)
    {
        $this->dteClient = $dteClient;
    }

    /**
     * Genera la estructura completa del Informe de Ventas Diarias según Facturación Electrónica (DTE),
     * enriqueciendo cada registro con el vendedor y código de cliente desde la Orden de Despacho.
     */
    public function generar(array $filtros, ?int $idEmpresa = null): array
    {
        $idEmpresa = $idEmpresa ?: (int)(session('idEmpresa') ?: 1);
        $fechaInicio = $filtros['fecha_inicio'];
        $fechaFin = $filtros['fecha_fin'];
        $tipoDte = $filtros['tipo_dte'] ?? null;
        $condicionOperacion = isset($filtros['condicion_operacion']) && $filtros['condicion_operacion'] !== ''
            ? (int)$filtros['condicion_operacion']
            : null;
        $formaPagoFiltro = isset($filtros['forma_pago']) && $filtros['forma_pago'] !== ''
            ? str_pad((string)$filtros['forma_pago'], 2, '0', STR_PAD_LEFT)
            : null;
        $idVendedorFiltro = isset($filtros['id_vendedor']) && $filtros['id_vendedor'] !== ''
            ? (string)$filtros['id_vendedor']
            : null;
        $incluirAnulados = filter_var($filtros['incluir_anulados'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $empresa = Empresa::where('id_empresa', $idEmpresa)->first();

        $respuestaApi = $this->dteClient->obtenerVentasDiarias([
            'fecha_inicio'        => $fechaInicio,
            'fecha_fin'           => $fechaFin,
            'id_empresa'          => $idEmpresa,
            'tipo_dte'            => $tipoDte,
            'condicion_operacion' => $condicionOperacion,
            'forma_pago'          => $formaPagoFiltro,
            'incluir_anulados'    => $incluirAnulados ? 1 : 0,
        ]);

        $fuente = 'DTE_API';
        $advertencia = null;
        $emisorApi = null;

        if (!empty($respuestaApi['success']) && $respuestaApi['success'] === true) {
            $rawDocs = $respuestaApi['data'] ?? [];
            $emisorApi = $respuestaApi['emisor'] ?? null;
            $registros = $this->procesarDesdeApi($rawDocs, $idEmpresa);
        } else {
            $fuente = 'ERP_LOCAL';
            $advertencia = $respuestaApi['message']
                ?? 'No se pudo conectar al servicio de Facturación Electrónica; mostrando respaldo local de órdenes facturadas.';
            $registros = $this->procesarRespaldoLocal($idEmpresa, $fechaInicio, $fechaFin, $tipoDte, $condicionOperacion);
        }

        // Aplicar filtro por forma de pago (respaldo defensivo en ERP)
        if ($formaPagoFiltro !== null) {
            $registros = array_values(array_filter(
                $registros,
                fn(array $row) => (string)($row['forma_pago'] ?? '01') === $formaPagoFiltro
            ));
        }

        // Aplicar filtro por vendedor si fue seleccionado
        if ($idVendedorFiltro !== null) {
            $registros = array_values(array_filter(
                $registros,
                fn(array $row) => (string)$row['vendedor_key'] === $idVendedorFiltro
            ));
        }

        // Calcular totales generales
        $totales = [
            'cantidad_docs' => count($registros),
            'gravada'       => 0.00,
            'iva'           => 0.00,
            'perc_ret'      => 0.00,
            'total'         => 0.00,
            'saldo'         => 0.00,
        ];

        foreach ($registros as $row) {
            $totales['gravada'] += $row['gravada'];
            $totales['iva'] += $row['iva'];
            $totales['perc_ret'] += $row['perc_ret'];
            $totales['total'] += $row['total'];
            $totales['saldo'] += $row['saldo'];
        }

        foreach (['gravada', 'iva', 'perc_ret', 'total', 'saldo'] as $campo) {
            $totales[$campo] = round($totales[$campo], 2);
        }

        // Agrupar resumen por vendedor, por condición + forma de pago, por cliente (80/20) y por producto (80/20)
        $resumenVendedores = $this->construirResumenVendedores($registros, $totales['total']);
        $resumenPagos = $this->construirResumenPagos($registros, $totales['total']);
        $resumenClientes = $this->construirResumenClientes($registros, $totales['total']);
        $resumenProductos = $this->construirResumenProductos($registros, $idEmpresa);

        $dashboardKpis = [
            'top_vendedor'             => $resumenVendedores[0] ?? null,
            'top_cliente'              => $resumenClientes[0] ?? null,
            'top_producto'             => $resumenProductos[0] ?? null,
            'pareto_clientes_a_count'  => count(array_filter($resumenClientes, fn($c) => ($c['clase_abc'] ?? '') === 'A')),
            'pareto_clientes_total'    => count($resumenClientes),
            'pareto_productos_a_count' => count(array_filter($resumenProductos, fn($p) => ($p['clase_abc'] ?? '') === 'A')),
            'pareto_productos_total'   => count($resumenProductos),
        ];

        $condicionLabel = match ($condicionOperacion) {
            1 => 'Contado',
            2 => 'A Crédito',
            3 => 'Otro (Mixto)',
            default => 'General (Todos)',
        };

        $formaPagoLabel = $formaPagoFiltro !== null
            ? (self::FORMAS_PAGO[$formaPagoFiltro] ?? $formaPagoFiltro)
            : null;

        $condicionTituloPrint = match ($condicionOperacion) {
            1 => 'Contado',
            2 => 'A Crédito',
            3 => 'Otro (Mixto)',
            default => 'General',
        };

        if ($formaPagoLabel !== null) {
            $condicionLabel .= ' — ' . $formaPagoLabel;
            $condicionTituloPrint .= ' / ' . $formaPagoLabel;
        }

        // Evitar textos de prueba en empresas.razon_social (ej. "razon de pruebas");
        // priorizar el nombre legal registrado en el Emisor DTE o empresas.nombre.
        $razonLimpia = trim((string)($empresa->razon_social ?? ''));
        if ($razonLimpia !== '' && str_contains(mb_strtolower($razonLimpia, 'UTF-8'), 'prueba')) {
            $razonLimpia = '';
        }
        $empresaNombre = trim((string)(
            ($emisorApi['nombre_razon_social'] ?? '')
            ?: ($empresa->nombre ?? '')
            ?: $razonLimpia
            ?: 'ACEROSAL S.A. DE C.V.'
        ));

        return [
            'empresa' => [
                'id_empresa'   => $idEmpresa,
                'nombre'       => $empresaNombre,
                'razon_social' => $empresaNombre,
                'nit'          => $empresa->nit ?? ($emisorApi['nit'] ?? null),
                'nrc'          => $empresa->nrc ?? ($emisorApi['nrc'] ?? null),
                'direccion'    => $empresa->direccion ?? null,
            ],
            'filtros' => [
                'fecha_inicio'        => $fechaInicio,
                'fecha_fin'           => $fechaFin,
                'fecha_inicio_fmt'    => Carbon::parse($fechaInicio)->format('d/m/Y'),
                'fecha_fin_fmt'       => Carbon::parse($fechaFin)->format('d/m/Y'),
                'tipo_dte'            => $tipoDte,
                'condicion_operacion' => $condicionOperacion,
                'condicion_label'     => $condicionLabel,
                'condicion_print'     => $condicionTituloPrint,
                'forma_pago'          => $formaPagoFiltro,
                'forma_pago_label'    => $formaPagoLabel,
                'id_vendedor'         => $idVendedorFiltro,
                'incluir_anulados'    => $incluirAnulados,
            ],
            'fuente'                 => $fuente,
            'advertencia'            => $advertencia,
            'generado_en'            => now()->format('d/m/Y'),
            'generado_hora'          => now()->format('d/m/Y H:i'),
            'registros'              => $registros,
            'totales'                => $totales,
            'resumen_vendedores'     => $resumenVendedores,
            'resumen_pagos'          => $resumenPagos,
            'resumen_clientes'       => $resumenClientes,
            'resumen_productos'      => $resumenProductos,
            'dashboard_kpis'         => $dashboardKpis,
            'vendedores_disponibles' => $this->obtenerVendedoresDisponibles(),
        ];
    }

    /**
     * Enriquecimiento en lote (sin N+1) de los DTE devueltos por factura_electronica
     * cruzándolos con ordenes_despacho -> vendedor y cliente.
     */
    protected function procesarDesdeApi(array $rawDocs, int $idEmpresa): array
    {
        if (empty($rawDocs)) {
            return [];
        }

        $idsOrden = [];
        $uuids = [];
        $controles = [];
        $idsCliente = [];

        foreach ($rawDocs as $doc) {
            if (!empty($doc['id_orden_despacho'])) {
                $idsOrden[] = (int)$doc['id_orden_despacho'];
            }
            if (!empty($doc['codigo_generacion'])) {
                $uuids[] = strtoupper(trim((string)$doc['codigo_generacion']));
            }
            if (!empty($doc['numero_control'])) {
                $controles[] = trim((string)$doc['numero_control']);
            }
            if (!empty($doc['id_cliente_origen'])) {
                $idsCliente[] = (int)$doc['id_cliente_origen'];
            }
        }

        $idsOrden = array_values(array_unique($idsOrden));
        $uuids = array_values(array_unique($uuids));
        $controles = array_values(array_unique($controles));
        $idsCliente = array_values(array_unique($idsCliente));

        $tieneColUuid = Schema::hasColumn('ordenes_despacho', 'dte_codigo_generacion');
        $tieneColControl = Schema::hasColumn('ordenes_despacho', 'dte_numero_control');

        $ordenes = collect();
        if (!empty($idsOrden) || ($tieneColUuid && !empty($uuids)) || ($tieneColControl && !empty($controles))) {
            $ordenes = OrdenDespacho::with(['cliente', 'vendedor'])
                ->where(function ($q) use ($idsOrden, $uuids, $controles, $tieneColUuid, $tieneColControl) {
                    $tieneCondicion = false;
                    if (!empty($idsOrden)) {
                        $q->whereIn('id_orden_despacho', $idsOrden);
                        $tieneCondicion = true;
                    }
                    if ($tieneColUuid && !empty($uuids)) {
                        $tieneCondicion
                            ? $q->orWhereIn('dte_codigo_generacion', $uuids)
                            : $q->whereIn('dte_codigo_generacion', $uuids);
                        $tieneCondicion = true;
                    }
                    if ($tieneColControl && !empty($controles)) {
                        $tieneCondicion
                            ? $q->orWhereIn('dte_numero_control', $controles)
                            : $q->whereIn('dte_numero_control', $controles);
                    }
                })
                ->get();
        }

        $ordenesPorId = $ordenes->keyBy('id_orden_despacho');
        $ordenesPorUuid = [];
        $ordenesPorControl = [];
        foreach ($ordenes as $ord) {
            if ($tieneColUuid && !empty($ord->dte_codigo_generacion)) {
                $ordenesPorUuid[strtoupper(trim($ord->dte_codigo_generacion))] = $ord;
            }
            if ($tieneColControl && !empty($ord->dte_numero_control)) {
                $ordenesPorControl[trim($ord->dte_numero_control)] = $ord;
            }
        }

        // Clientes de respaldo por id_cliente_origen (sin N+1)
        $clientesPorId = !empty($idsCliente)
            ? Cliente::whereIn('id_cliente', $idsCliente)->get()->keyBy('id_cliente')
            : collect();

        // Saldos reales vivos desde Cuentas por Cobrar (cxc_cuentas) si ya fueron sincronizados
        $saldosCxcPorUuid = [];
        if (!empty($uuids) && Schema::hasTable('cxc_cuentas')) {
            $saldosCxcPorUuid = DB::table('cxc_cuentas')
                ->where('id_empresa', $idEmpresa)
                ->whereIn('dte_codigo_generacion', $uuids)
                ->where('estado', '!=', 'ANULADA')
                ->pluck('saldo_pendiente', 'dte_codigo_generacion')
                ->mapWithKeys(fn($val, $k) => [strtoupper(trim((string) $k)) => round((float) $val, 2)])
                ->all();
        }

        $registros = [];

        foreach ($rawDocs as $doc) {
            $orden = null;
            if (!empty($doc['id_orden_despacho']) && $ordenesPorId->has((int)$doc['id_orden_despacho'])) {
                $orden = $ordenesPorId->get((int)$doc['id_orden_despacho']);
            } elseif (!empty($doc['codigo_generacion'])) {
                $uuidKey = strtoupper(trim((string)$doc['codigo_generacion']));
                $orden = $ordenesPorUuid[$uuidKey] ?? null;
            }
            if (!$orden && !empty($doc['numero_control'])) {
                $orden = $ordenesPorControl[trim((string)$doc['numero_control'])] ?? null;
            }

            $cliente = $orden?->cliente;
            if (!$cliente && !empty($doc['id_cliente_origen'])) {
                $cliente = $clientesPorId->get((int)$doc['id_cliente_origen']);
            }

            // Resolver vendedor prioritariamente desde la Orden de Despacho
            $vendedorKey = 'SIN_VENDEDOR';
            $vendedorNombre = 'Sin Vendedor Asignado';

            if ($orden && $orden->vendedor) {
                $vendedorKey = (string)$orden->vendedor->id_usuario;
                $vendedorNombre = trim(($orden->vendedor->nombre ?? '') . ' ' . ($orden->vendedor->apellidos ?? ''));
            } elseif (!empty($doc['vendedor_nombre'])) {
                $vendedorNombre = trim((string)$doc['vendedor_nombre']);
                $vendedorKey = 'TXT_' . md5(mb_strtoupper($vendedorNombre, 'UTF-8'));
            }

            if ($vendedorNombre === '') {
                $vendedorNombre = 'Sin Vendedor Asignado';
            }

            // Código de cliente (ej. CLI-N001 o 002058)
            $clienteCodigo = '';
            if ($cliente) {
                $clienteCodigo = trim((string)($cliente->codigo ?: str_pad((string)$cliente->id_cliente, 6, '0', STR_PAD_LEFT)));
            } elseif (!empty($doc['id_cliente_origen'])) {
                $clienteCodigo = str_pad((string)$doc['id_cliente_origen'], 6, '0', STR_PAD_LEFT);
            }

            $tipoDte = (string)($doc['tipo_dte'] ?? '01');
            $invalidado = !empty($doc['invalidado']);
            $signo = $invalidado ? 0.0 : ($tipoDte === '05' ? -1.0 : 1.0);

            $totalGravadoRaw = (float)($doc['total_gravado'] ?? 0);
            $totalExentoRaw = (float)($doc['total_exento'] ?? 0);
            $totalNoSujetoRaw = (float)($doc['total_no_sujeto'] ?? 0);
            $totalIvaRaw = (float)($doc['total_iva'] ?? 0);
            $retencionRaw = (float)($doc['retencion_iva'] ?? 0);
            $percepcionRaw = (float)($doc['percepcion_iva'] ?? 0);
            $totalPagarRaw = (float)($doc['total_pagar'] ?? 0);

            // Formato contable salvadoreño (igual al reporte de referencia):
            // - FE (01) y FEX (11): Gravada incluye IVA (FE) / monto total, I.V.A. = 0.00 en columna para no duplicar.
            // - CCF (03), NC (05), ND (06): Gravada neta + I.V.A. 13% + Perc/Ret = Total.
            $gravada = round($signo * ($totalGravadoRaw + $totalExentoRaw + $totalNoSujetoRaw), 2);
            $ivaColumna = in_array($tipoDte, ['03', '05', '06'], true)
                ? round($signo * $totalIvaRaw, 2)
                : 0.00;
            $percRet = round($signo * ($percepcionRaw - $retencionRaw), 2);
            $total = round($signo * $totalPagarRaw, 2);

            $condicionOp = (int)($doc['condicion_operacion'] ?? 1);
            $uuidUpper = strtoupper(trim((string)($doc['codigo_generacion'] ?? '')));
            if ($condicionOp === 2 && !$invalidado) {
                $saldo = array_key_exists($uuidUpper, $saldosCxcPorUuid)
                    ? (float) $saldosCxcPorUuid[$uuidUpper]
                    : $total;
            } else {
                $saldo = 0.00;
            }

            $fechaCarbon = Carbon::parse($doc['fecha_emision']);

            $registros[] = [
                'fecha'                 => $fechaCarbon->format('Y-m-d'),
                'fecha_corta'           => $fechaCarbon->format('d/m/y'),
                'fecha_larga'           => $fechaCarbon->format('d/m/Y'),
                'cliente_codigo'        => $clienteCodigo,
                'cliente_nombre'        => mb_strtoupper(trim((string)($doc['cliente_nombre'] ?? ($cliente->nombre ?? 'CONSUMIDOR FINAL'))), 'UTF-8'),
                'tipo_dte'              => $tipoDte,
                'documento_corto'       => $this->formatearDocumentoCorto($tipoDte, (string)($doc['numero_control'] ?? '')),
                'numero_control'        => (string)($doc['numero_control'] ?? ''),
                'codigo_generacion'     => (string)($doc['codigo_generacion'] ?? ''),
                'estado_mh'             => (string)($doc['estado_mh'] ?? 'PROCESADO'),
                'invalidado'            => $invalidado,
                'id_orden_despacho'     => $orden?->id_orden_despacho ?? ($doc['id_orden_despacho'] ?? null),
                'numero_orden'          => $orden?->numero_orden ?? ($doc['numero_orden_origen'] ?? null),
                'vendedor_key'          => $vendedorKey,
                'vendedor_nombre'       => $vendedorNombre,
                'condicion_operacion'   => $condicionOp,
                'condicion_texto'       => match ($condicionOp) {
                    2 => 'A Crédito',
                    3 => 'Otro (Mixto)',
                    default => 'Contado',
                },
                'forma_pago'            => ($codFp = str_pad((string)($doc['forma_pago'] ?? '01'), 2, '0', STR_PAD_LEFT)),
                'forma_pago_texto'      => self::FORMAS_PAGO[$codFp] ?? ($doc['forma_pago_texto'] ?? 'Billetes y monedas'),
                'gravada'               => $gravada,
                'iva'                   => $ivaColumna,
                'perc_ret'              => $percRet,
                'total'                 => $total,
                'saldo'                 => $saldo,
            ];
        }

        return $registros;
    }

    /**
     * Respaldo local leyendo órdenes de despacho con estado_dte = 'S' en caso de que
     * el microservicio factura_electronica no responda temporalmente.
     */
    protected function procesarRespaldoLocal(
        int $idEmpresa,
        string $fechaInicio,
        string $fechaFin,
        ?string $tipoDte,
        ?int $condicionOperacion
    ): array {
        if ($condicionOperacion === 2 || !Schema::hasColumn('ordenes_despacho', 'estado_dte')) {
            return [];
        }

        $tieneFechaDte = Schema::hasColumn('ordenes_despacho', 'dte_fecha_emision');
        $tieneTipoDte = Schema::hasColumn('ordenes_despacho', 'dte_tipo');
        $tieneControl = Schema::hasColumn('ordenes_despacho', 'dte_numero_control');

        $exprFecha = $tieneFechaDte ? 'DATE(COALESCE(dte_fecha_emision, fecha))' : 'DATE(fecha)';

        $query = OrdenDespacho::with([
            'cliente',
            'vendedor',
            'detalles.familia',
            'detalles.producto',
        ])
        ->where('id_empresa', $idEmpresa)
        ->where('estado_dte', 'S')
        ->whereBetween(DB::raw($exprFecha), [$fechaInicio, $fechaFin])
        ->orderByRaw("{$exprFecha} ASC");

        if ($tieneTipoDte) {
            $query->orderBy('dte_tipo', 'asc');
        }
        if ($tieneControl) {
            $query->orderBy('dte_numero_control', 'asc');
        }
        if ($tipoDte && $tieneTipoDte) {
            $query->where('dte_tipo', $tipoDte);
        }

        $ordenes = $query->get();
        $registros = [];

        foreach ($ordenes as $orden) {
            $totalesOrden = $this->calcularTotalesOrdenLocal($orden);
            $tipo = (string)($orden->dte_tipo ?? '01');
            $fechaRef = ($tieneFechaDte && !empty($orden->dte_fecha_emision)) ? $orden->dte_fecha_emision : $orden->fecha;
            $fechaCarbon = Carbon::parse($fechaRef);

            $cliente = $orden->cliente;
            $clienteCodigo = $cliente
                ? trim((string)($cliente->codigo ?: str_pad((string)$cliente->id_cliente, 6, '0', STR_PAD_LEFT)))
                : '';

            $vendedorKey = $orden->vendedor ? (string)$orden->vendedor->id_usuario : 'SIN_VENDEDOR';
            $vendedorNombre = $orden->vendedor
                ? trim(($orden->vendedor->nombre ?? '') . ' ' . ($orden->vendedor->apellidos ?? ''))
                : 'Sin Vendedor Asignado';

            $gravada = ($tipo === '01')
                ? round($totalesOrden['subtotal_sin_iva'] + $totalesOrden['iva'], 2)
                : $totalesOrden['subtotal_sin_iva'];
            $ivaColumna = ($tipo === '03') ? $totalesOrden['iva'] : 0.00;
            $percRet = $totalesOrden['retencion_1'] > 0 ? -$totalesOrden['retencion_1'] : 0.00;

            $registros[] = [
                'fecha'               => $fechaCarbon->format('Y-m-d'),
                'fecha_corta'         => $fechaCarbon->format('d/m/y'),
                'fecha_larga'         => $fechaCarbon->format('d/m/Y'),
                'cliente_codigo'      => $clienteCodigo,
                'cliente_nombre'      => mb_strtoupper(trim((string)($cliente->nombre ?? 'CONSUMIDOR FINAL')), 'UTF-8'),
                'tipo_dte'            => $tipo,
                'documento_corto'     => $this->formatearDocumentoCorto($tipo, (string)($orden->dte_numero_control ?? '')),
                'numero_control'      => (string)($orden->dte_numero_control ?? ''),
                'codigo_generacion'   => (string)($orden->dte_codigo_generacion ?? ''),
                'estado_mh'           => 'PROCESADO',
                'invalidado'          => false,
                'id_orden_despacho'   => $orden->id_orden_despacho,
                'numero_orden'        => $orden->numero_orden,
                'vendedor_key'        => $vendedorKey,
                'vendedor_nombre'     => $vendedorNombre ?: 'Sin Vendedor Asignado',
                'condicion_operacion' => 1,
                'condicion_texto'     => 'Contado',
                'forma_pago'          => '01',
                'forma_pago_texto'    => self::FORMAS_PAGO['01'],
                'gravada'             => $gravada,
                'iva'                 => $ivaColumna,
                'perc_ret'            => $percRet,
                'total'               => $totalesOrden['total_pagar'],
                'saldo'               => 0.00,
            ];
        }

        return $registros;
    }

    /**
     * Construye el cuadro resumen por vendedor con montos y porcentaje de participación.
     */
    protected function construirResumenVendedores(array $registros, float $granTotal): array
    {
        $agrupado = [];

        foreach ($registros as $row) {
            $key = (string)$row['vendedor_key'];
            if (!isset($agrupado[$key])) {
                $agrupado[$key] = [
                    'vendedor_key'    => $key,
                    'vendedor_nombre' => $row['vendedor_nombre'],
                    'cantidad_docs'   => 0,
                    'gravada'         => 0.00,
                    'iva'             => 0.00,
                    'perc_ret'        => 0.00,
                    'total'           => 0.00,
                    'porcentaje'      => 0.00,
                ];
            }

            $agrupado[$key]['cantidad_docs']++;
            $agrupado[$key]['gravada'] += $row['gravada'];
            $agrupado[$key]['iva'] += $row['iva'];
            $agrupado[$key]['perc_ret'] += $row['perc_ret'];
            $agrupado[$key]['total'] += $row['total'];
        }

        $lista = array_values($agrupado);

        foreach ($lista as &$item) {
            $item['gravada'] = round($item['gravada'], 2);
            $item['iva'] = round($item['iva'], 2);
            $item['perc_ret'] = round($item['perc_ret'], 2);
            $item['total'] = round($item['total'], 2);
            $item['porcentaje'] = $granTotal != 0.0
                ? round(($item['total'] / $granTotal) * 100, 2)
                : 0.00;
        }
        unset($item);

        usort($lista, fn($a, $b) => $b['total'] <=> $a['total']);

        return $lista;
    }

    /**
     * Construye el resumen agrupado por Condición de Operación y Forma de Pago (CAT-016 / CAT-017).
     */
    protected function construirResumenPagos(array $registros, float $granTotal): array
    {
        $mapa = [];

        foreach ($registros as $row) {
            $condOp = (int)($row['condicion_operacion'] ?? 1);
            $condTxt = $row['condicion_texto'] ?? ($condOp === 2 ? 'A Crédito' : ($condOp === 3 ? 'Otro (Mixto)' : 'Contado'));
            $codFp = str_pad((string)($row['forma_pago'] ?? '01'), 2, '0', STR_PAD_LEFT);
            $fpTxt = self::FORMAS_PAGO[$codFp] ?? ($row['forma_pago_texto'] ?? 'Billetes y monedas');

            $key = "{$condOp}|{$codFp}";
            if (!isset($mapa[$key])) {
                $mapa[$key] = [
                    'condicion_operacion' => $condOp,
                    'condicion_texto'     => $condTxt,
                    'forma_pago'          => $codFp,
                    'forma_pago_texto'    => $fpTxt,
                    'cantidad_docs'       => 0,
                    'gravada'             => 0.00,
                    'iva'                 => 0.00,
                    'perc_ret'            => 0.00,
                    'total'               => 0.00,
                    'saldo'               => 0.00,
                    'porcentaje'          => 0.00,
                ];
            }

            $mapa[$key]['cantidad_docs']++;
            $mapa[$key]['gravada'] += $row['gravada'];
            $mapa[$key]['iva'] += $row['iva'];
            $mapa[$key]['perc_ret'] += $row['perc_ret'];
            $mapa[$key]['total'] += $row['total'];
            $mapa[$key]['saldo'] += $row['saldo'];
        }

        $lista = array_values($mapa);
        foreach ($lista as &$item) {
            $item['gravada'] = round($item['gravada'], 2);
            $item['iva'] = round($item['iva'], 2);
            $item['perc_ret'] = round($item['perc_ret'], 2);
            $item['total'] = round($item['total'], 2);
            $item['saldo'] = round($item['saldo'], 2);
            $item['porcentaje'] = $granTotal != 0.0
                ? round(($item['total'] / $granTotal) * 100, 2)
                : 0.00;
        }
        unset($item);

        usort($lista, function ($a, $b) {
            if ($a['condicion_operacion'] !== $b['condicion_operacion']) {
                return $a['condicion_operacion'] <=> $b['condicion_operacion'];
            }
            return $b['total'] <=> $a['total'];
        });

        return $lista;
    }

    /**
     * Construye el Top de Clientes con análisis Pareto 80/20 (A / B / C).
     */
    protected function construirResumenClientes(array $registros, float $granTotal): array
    {
        $mapa = [];
        foreach ($registros as $row) {
            if (!empty($row['invalidado'])) {
                continue;
            }
            $cod = trim((string)($row['cliente_codigo'] ?? ''));
            $nom = trim((string)($row['cliente_nombre'] ?? 'CONSUMIDOR FINAL'));
            $key = $cod !== '' ? $cod : md5(mb_strtoupper($nom, 'UTF-8'));

            if (!isset($mapa[$key])) {
                $mapa[$key] = [
                    'cliente_codigo' => $cod ?: '-',
                    'cliente_nombre' => $nom,
                    'cantidad_docs'  => 0,
                    'total'          => 0.00,
                    'saldo'          => 0.00,
                    'porcentaje'     => 0.00,
                    'acumulado_pct'  => 0.00,
                    'clase_abc'      => 'C',
                ];
            }
            $mapa[$key]['cantidad_docs']++;
            $mapa[$key]['total'] += $row['total'];
            $mapa[$key]['saldo'] += $row['saldo'];
        }

        $lista = array_values($mapa);
        usort($lista, fn($a, $b) => $b['total'] <=> $a['total']);

        $acum = 0.0;
        foreach ($lista as $idx => &$item) {
            $item['total'] = round($item['total'], 2);
            $item['saldo'] = round($item['saldo'], 2);
            $pct = $granTotal > 0 ? round(($item['total'] / $granTotal) * 100, 2) : 0.00;
            $acumPrev = $acum;
            $acum = min(100.0, round($acum + $pct, 2));
            $item['porcentaje'] = $pct;
            $item['acumulado_pct'] = $acum;
            $item['clase_abc'] = ($idx === 0 || $acumPrev < 80.0) ? 'A' : ($acumPrev < 95.0 ? 'B' : 'C');
        }
        unset($item);

        return $lista;
    }

    /**
     * Construye el Top de Productos Vendidos con análisis Pareto 80/20 (A / B / C)
     * a partir de las órdenes de despacho vinculadas a los DTE del rango consultado.
     */
    protected function construirResumenProductos(array $registros, int $idEmpresa): array
    {
        $idsOrden = [];
        foreach ($registros as $row) {
            if (empty($row['invalidado']) && !empty($row['id_orden_despacho'])) {
                $idsOrden[] = (int)$row['id_orden_despacho'];
            }
        }
        $idsOrden = array_values(array_unique($idsOrden));
        if (empty($idsOrden)) {
            return [];
        }

        $detalles = DB::table('ordenes_despacho_detalle as d')
            ->join('productos as p', function ($join) {
                $join->on('d.id_producto', '=', 'p.id_producto')
                     ->on('d.id_empresa', '=', 'p.id_empresa');
            })
            ->leftJoin('familias as f', function ($join) {
                $join->on('p.id_familia', '=', 'f.id_familia')
                     ->on('p.id_empresa', '=', 'f.id_empresa');
            })
            ->where('d.id_empresa', $idEmpresa)
            ->whereIn('d.id_orden_despacho', $idsOrden)
            ->select(
                'p.id_producto',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'p.peso_lb_mts',
                'f.nombre as familia_nombre',
                DB::raw('COUNT(d.id_detalle) as cortes'),
                DB::raw('SUM(d.cantidad_metros) as total_metros'),
                DB::raw('SUM(d.cantidad_libras + IFNULL(d.merma_libras, 0)) as total_libras'),
                DB::raw('SUM((d.cantidad_libras + IFNULL(d.merma_libras, 0)) * IFNULL(d.precio_venta_sin_iva, 0)) as venta_neta')
            )
            ->groupBy('p.id_producto', 'p.codigo', 'p.descripcion', 'p.milimetros', 'p.pulgadas', 'p.peso_lb_mts', 'f.nombre')
            ->orderByDesc('venta_neta')
            ->get();

        $totalVentaProd = 0.0;
        foreach ($detalles as $d) {
            $totalVentaProd += (float)$d->venta_neta;
        }

        $lista = [];
        $acum = 0.0;
        foreach ($detalles as $idx => $d) {
            $venta = round((float)$d->venta_neta, 2);
            $pct = $totalVentaProd > 0 ? round(($venta / $totalVentaProd) * 100, 2) : 0.00;
            $acumPrev = $acum;
            $acum = min(100.0, round($acum + $pct, 2));
            $lista[] = [
                'id_producto'    => $d->id_producto,
                'codigo'         => $d->codigo ?: '-',
                'descripcion'    => $d->descripcion,
                'familia_nombre' => $d->familia_nombre ?: '-',
                'cortes'         => (int)$d->cortes,
                'total_metros'   => round((float)$d->total_metros, 4),
                'total_libras'   => round((float)$d->total_libras, 2),
                'venta_neta'     => $venta,
                'porcentaje'     => $pct,
                'acumulado_pct'  => $acum,
                'clase_abc'      => ($idx === 0 || $acumPrev < 80.0) ? 'A' : ($acumPrev < 95.0 ? 'B' : 'C'),
            ];
        }

        return $lista;
    }

    /**
     * Formatea el número de control DTE en formato corto tipo reporte (ej. FE 802, CCF 13555).
     */
    protected function formatearDocumentoCorto(string $tipoDte, string $numeroControl): string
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
            return $prefijo;
        }

        $partes = explode('-', $numeroControl);
        $correlativoRaw = end($partes);
        $correlativo = ltrim((string)$correlativoRaw, '0');
        if ($correlativo === '') {
            $correlativo = '0';
        }

        return "{$prefijo} {$correlativo}";
    }

    /**
     * Obtiene usuarios activos para poblar el filtro de vendedores.
     */
    protected function obtenerVendedoresDisponibles()
    {
        return DB::table('usuarios')
            ->where('inactivo', 0)
            ->select('id_usuario', 'nombre', 'apellidos')
            ->orderBy('nombre')
            ->get()
            ->map(function ($u) {
                return [
                    'id'     => (string)$u->id_usuario,
                    'nombre' => trim(($u->nombre ?? '') . ' ' . ($u->apellidos ?? '')),
                ];
            });
    }

    /**
     * Fórmula financiera de respaldo para órdenes locales de Acerosal.
     */
    protected function calcularTotalesOrdenLocal(OrdenDespacho $orden): array
    {
        $totalSubtotal = 0.0;

        $detallesAgrupados = $orden->detalles->groupBy(function ($item) {
            $metros = number_format(floatval($item->cantidad_metros), 4, '.', '');
            $medidaSol = trim($item->medida_solicitada ?? '');
            $idLote = $item->id_lote ?? 0;
            $idProd = $item->id_producto ?? 0;
            $precio = number_format(floatval($item->precio_venta_sin_iva ?? 0), 2, '.', '');
            return "{$idProd}_{$idLote}_{$metros}_{$medidaSol}_{$precio}";
        });

        foreach ($detallesAgrupados as $grupo) {
            $primer = $grupo->first();
            $cantidadCortes = max(1, $grupo->count());
            $medidaUnitaria = floatval($primer->cantidad_metros);
            $mermaUnitaria = floatval($primer->merma_metros ?? ($primer->producto->tolerancia ?? 0));
            $metros = $grupo->sum(fn($d) => floatval($d->cantidad_metros));
            $libras = $grupo->sum(fn($d) => floatval($d->cantidad_libras));
            $mermaLibras = $grupo->sum(fn($d) => floatval($d->merma_libras ?? 0));

            $precioPorLibra = floatval($primer->precio_venta_sin_iva ?? 0);
            if ($precioPorLibra <= 0 && !empty($primer->familia)) {
                if (in_array(intval($orden->motivo_precio ?? 0), [1, 2], true) && floatval($primer->familia->precio_especial ?? 0) > 0) {
                    $precioPorLibra = floatval($primer->familia->precio_especial);
                } else {
                    $precioPorLibra = floatval($primer->familia->precio_lista ?? 0);
                }
            }

            $largoPedido = floatval($medidaUnitaria > 0 ? $medidaUnitaria : ($metros / $cantidadCortes));
            $largoConMerma = $largoPedido + $mermaUnitaria;

            $pesoPorMetro = floatval($primer->producto->peso_lb_mts ?? 0);
            if ($pesoPorMetro <= 0 && $metros > 0 && $libras > 0) {
                $pesoPorMetro = $libras / $metros;
            }

            $librasPorCorte = $pesoPorMetro > 0
                ? ($pesoPorMetro * $largoConMerma)
                : (($libras + $mermaLibras) / $cantidadCortes);

            $totalSubtotal += round($librasPorCorte * $precioPorLibra * $cantidadCortes, 2);
        }

        $esExentoCliente = (($orden->cliente->exento ?? '0') === '1');
        $totalSubtotal = round($totalSubtotal, 2);
        $iva = $esExentoCliente ? 0.00 : round($totalSubtotal * 0.13, 2);
        $subtotalConIva = round($totalSubtotal + $iva, 2);

        $tipoRaw = strtoupper(trim((string)($orden->cliente->tipo_contribuyente ?? 'O')));
        $esGranContribuyente = in_array($tipoRaw, ['G', '1'], true);
        $aplicaRetencion1 = (!$esExentoCliente && $esGranContribuyente && $totalSubtotal >= 100.00);
        $retencion1 = $aplicaRetencion1 ? round($totalSubtotal * 0.01, 2) : 0.00;
        $granTotal = round($subtotalConIva - $retencion1, 2);

        return [
            'subtotal_sin_iva' => $totalSubtotal,
            'iva'              => $iva,
            'retencion_1'      => $retencion1,
            'total_pagar'      => $granTotal,
        ];
    }
}
