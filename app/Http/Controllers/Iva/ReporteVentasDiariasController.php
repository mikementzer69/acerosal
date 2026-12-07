<?php

namespace App\Http\Controllers\Iva;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iva\VentasDiariasFilterRequest;
use App\Services\Iva\VentasDiariasReportService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Pagination\LengthAwarePaginator;

class ReporteVentasDiariasController extends Controller
{
    protected VentasDiariasReportService $reportService;

    public function __construct(VentasDiariasReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Determina si el usuario autenticado es un Vendedor restringido a sus propias ventas
     * (rol Vendedor estándar; excluye a Vendedor Supervisor, quien puede ver todos los vendedores).
     */
    private function esVendedor(): bool
    {
        return auth()->check() && auth()->user()->esVendedorRestringido();
    }

    /**
     * Si el usuario logueado es Vendedor, fuerza el filtro id_vendedor a su propio id_usuario
     * en pantalla, PDF y Excel para que únicamente pueda ver sus propias ventas.
     */
    private function aplicarRestriccionVendedor(array $filtros): array
    {
        if ($this->esVendedor()) {
            $idUsuario = auth()->user()->id_usuario ?? session('idUsuario');
            $filtros['id_vendedor'] = (string) $idUsuario;
        }

        return $filtros;
    }

    /**
     * Vista principal del Informe de Ventas Diarias según Facturación Electrónica (DTE).
     */
    public function index(VentasDiariasFilterRequest $request)
    {
        $esVendedor = $this->esVendedor();
        $filtros = $this->aplicarRestriccionVendedor($request->validated());
        $reporte = $this->reportService->generar($filtros);

        $nombreVendedorLogueado = $esVendedor
            ? trim((auth()->user()->nombre ?? '') . ' ' . (auth()->user()->apellidos ?? ''))
            : null;

        $todosRegistros = $reporte['registros'];
        $perPage = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $slice = array_slice($todosRegistros, ($currentPage - 1) * $perPage, $perPage);

        $registrosPaginados = new LengthAwarePaginator(
            $slice,
            count($todosRegistros),
            $perPage,
            $currentPage,
            [
                'path'  => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('iva.reportes.ventas_diarias', compact(
            'reporte',
            'registrosPaginados',
            'esVendedor',
            'nombreVendedorLogueado'
        ));
    }

    /**
     * Descarga el Informe de Ventas Diarias en formato PDF (formato contable + cuadro por vendedor).
     */
    public function exportPdf(VentasDiariasFilterRequest $request)
    {
        $filtros = $this->aplicarRestriccionVendedor($request->validated());
        $reporte = $this->reportService->generar($filtros);

        $fIni = str_replace('-', '', $reporte['filtros']['fecha_inicio']);
        $fFin = str_replace('-', '', $reporte['filtros']['fecha_fin']);
        $filename = "Informe_Ventas_Diarias_DTE_{$fIni}_{$fFin}.pdf";

        return Pdf::loadView('iva.reportes.pdf_ventas_diarias', compact('reporte'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download($filename);
    }

    /**
     * Descarga el Informe de Ventas Diarias en formato Excel (.xlsx) con detalle y resumen por vendedor.
     */
    public function exportExcel(VentasDiariasFilterRequest $request)
    {
        $filtrosReq = $this->aplicarRestriccionVendedor($request->validated());
        $reporte = $this->reportService->generar($filtrosReq);
        $exporter = new SimpleXlsxExporter();

        $empresa = $reporte['empresa'];
        $filtros = $reporte['filtros'];
        $totales = $reporte['totales'];
        $registros = $reporte['registros'];
        $vendedores = $reporte['resumen_vendedores'];
        $resumenPagos = $reporte['resumen_pagos'] ?? [];

        $tituloSub = "Informe de Ventas desde {$filtros['fecha_inicio_fmt']} hasta {$filtros['fecha_fin_fmt']} — {$filtros['condicion_print']}";

        // ==========================================
        // HOJA 1: DETALLE DE VENTAS + CUADRO VENDEDOR
        // ==========================================
        $rows = [];
        $merges = [];

        $rows[] = [
            ['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE],
        ];
        $merges[] = 'A1:M1';

        $rows[] = [
            ['v' => $tituloSub, 's' => SimpleXlsxExporter::STYLE_SUBTITLE],
        ];
        $merges[] = 'A2:M2';

        $rows[] = [
            ['v' => "Generado el: {$reporte['generado_hora']} | Fuente: " . ($reporte['fuente'] === 'DTE_API' ? 'Facturación Electrónica (DTE)' : 'Respaldo Local ERP'), 's' => SimpleXlsxExporter::STYLE_NORMAL],
        ];
        $merges[] = 'A3:M3';

        $rows[] = [];

        // Encabezados de tabla principal (Row 5)
        $rows[] = [
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'N° Control DTE', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vendedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Condición', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Forma de Pago', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravada', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'I.V.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Perc/Ret', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($registros as $r) {
            $docLabel = $r['documento_corto'] . ($r['invalidado'] ? ' (ANULADO)' : '');
            $rows[] = [
                ['v' => $r['fecha_larga'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $r['cliente_codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $r['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $docLabel, 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $r['numero_control'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $r['vendedor_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $r['condicion_texto'] ?? 'Contado', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $r['forma_pago_texto'] ?? 'Efectivo', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $r['gravada'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $r['iva'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $r['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $r['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $r['saldo'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        // Fila de totales
        $totalRowNum = count($rows) + 1;
        $rows[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $totales['gravada'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['iva'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['saldo'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $merges[] = "A{$totalRowNum}:H{$totalRowNum}";

        // Espaciado + Cuadro Agrupado por Condición y Forma de Pago en la misma hoja
        $rows[] = [];
        $rows[] = [];

        $secPagoRowNum = count($rows) + 1;
        $rows[] = [
            ['v' => 'RESUMEN POR CONDICIÓN Y FORMA DE PAGO', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
        ];
        $merges[] = "A{$secPagoRowNum}:I{$secPagoRowNum}";

        $rows[] = [
            ['v' => 'Condición', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Forma de Pago', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravada', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'I.V.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Perc/Ret', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '% Participación', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($resumenPagos as $rp) {
            $rows[] = [
                ['v' => $rp['condicion_texto'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $rp['forma_pago_texto'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $rp['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $rp['gravada'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $rp['iva'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $rp['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $rp['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $rp['saldo'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($rp['porcentaje'] / 100, 6), 's' => SimpleXlsxExporter::STYLE_TD_PERCENT, 't' => 'n'],
            ];
        }

        $totalPagoRowNum = count($rows) + 1;
        $rows[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTAL POR FORMA DE PAGO', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $totales['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $totales['gravada'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['iva'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['saldo'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => ($totales['total'] != 0 ? 1.0 : 0.0), 's' => SimpleXlsxExporter::STYLE_TOTAL_PCT, 't' => 'n'],
        ];
        $merges[] = "A{$totalPagoRowNum}:B{$totalPagoRowNum}";

        // Espaciado + Cuadro de Vendedores en la misma hoja
        $rows[] = [];
        $rows[] = [];

        $secRowNum = count($rows) + 1;
        $rows[] = [
            ['v' => 'RESUMEN DE VENTAS POR VENDEDOR', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
        ];
        $merges[] = "A{$secRowNum}:G{$secRowNum}";

        $rows[] = [
            ['v' => 'Vendedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravada', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'I.V.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Perc/Ret', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Venta', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '% Participación', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($vendedores as $v) {
            $rows[] = [
                ['v' => $v['vendedor_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $v['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $v['gravada'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['iva'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($v['porcentaje'] / 100, 6), 's' => SimpleXlsxExporter::STYLE_TD_PERCENT, 't' => 'n'],
            ];
        }

        $rows[] = [
            ['v' => 'TOTAL VENDEDORES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $totales['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $totales['gravada'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['iva'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => ($totales['total'] != 0 ? 1.0 : 0.0), 's' => SimpleXlsxExporter::STYLE_TOTAL_PCT, 't' => 'n'],
        ];

        $exporter->addSheet(
            'Ventas Diarias',
            [12, 13, 36, 14, 34, 24, 13, 28, 14, 13, 13, 15, 14],
            $rows,
            $merges
        );

        // ==========================================
        // HOJA 2: RESUMEN DEDICADO POR VENDEDOR
        // ==========================================
        $vRows = [];
        $vMerges = ['A1:G1', 'A2:G2'];

        $vRows[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $vRows[] = [['v' => "Resumen de Ventas por Vendedor ({$filtros['fecha_inicio_fmt']} al {$filtros['fecha_fin_fmt']})", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $vRows[] = [];
        $vRows[] = [
            ['v' => 'Vendedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravada', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'I.V.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Perc/Ret', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Venta', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '% Participación', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($vendedores as $v) {
            $vRows[] = [
                ['v' => $v['vendedor_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $v['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $v['gravada'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['iva'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $v['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($v['porcentaje'] / 100, 6), 's' => SimpleXlsxExporter::STYLE_TD_PERCENT, 't' => 'n'],
            ];
        }

        $vRows[] = [
            ['v' => 'TOTALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $totales['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $totales['gravada'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['iva'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['perc_ret'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $totales['total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => ($totales['total'] != 0 ? 1.0 : 0.0), 's' => SimpleXlsxExporter::STYLE_TOTAL_PCT, 't' => 'n'],
        ];

        $exporter->addSheet(
            'Resumen Vendedores',
            [32, 13, 15, 14, 14, 16, 16],
            $vRows,
            $vMerges
        );

        // ==========================================
        // HOJA 3: PARETO 80/20 (PRODUCTOS Y CLIENTES)
        // ==========================================
        $resumenProductos = $reporte['resumen_productos'] ?? [];
        $resumenClientes = $reporte['resumen_clientes'] ?? [];
        $pRows = [];
        $pMerges = ['A1:G1', 'A2:G2'];

        $pRows[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $pRows[] = [['v' => "Análisis Pareto 80/20 — Top Productos y Clientes ({$filtros['fecha_inicio_fmt']} al {$filtros['fecha_fin_fmt']})", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $pRows[] = [];

        $secProdRow = count($pRows) + 1;
        $pRows[] = array_fill(0, 7, ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR]);
        $pRows[count($pRows) - 1][0]['v'] = 'TOP PRODUCTOS MÁS VENDIDOS (PARETO 80/20)';
        $pMerges[] = "A{$secProdRow}:G{$secProdRow}";

        $pRows[] = [
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Descripción Producto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cortes', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Libras', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Venta Neta ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '% Acumulado', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Clase ABC', 's' => SimpleXlsxExporter::STYLE_TH],
        ];
        foreach ($resumenProductos as $pr) {
            $pRows[] = [
                ['v' => $pr['codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pr['descripcion'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pr['cortes'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $pr['total_libras'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $pr['venta_neta'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($pr['acumulado_pct'] / 100, 6), 's' => SimpleXlsxExporter::STYLE_TD_PERCENT, 't' => 'n'],
                ['v' => $pr['clase_abc'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ];
        }

        $pRows[] = [];
        $secCliRow = count($pRows) + 1;
        $pRows[] = array_fill(0, 7, ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR]);
        $pRows[count($pRows) - 1][0]['v'] = 'TOP CLIENTES QUE MÁS COMPRAN (PARETO 80/20)';
        $pMerges[] = "A{$secCliRow}:G{$secCliRow}";

        $pRows[] = [
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Compra ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '% Acumulado', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Clase ABC', 's' => SimpleXlsxExporter::STYLE_TH],
        ];
        foreach ($resumenClientes as $cl) {
            $pRows[] = [
                ['v' => $cl['cliente_codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $cl['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $cl['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $cl['saldo'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cl['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round($cl['acumulado_pct'] / 100, 6), 's' => SimpleXlsxExporter::STYLE_TD_PERCENT, 't' => 'n'],
                ['v' => $cl['clase_abc'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ];
        }

        $exporter->addSheet(
            'Pareto 80-20',
            [14, 38, 12, 14, 16, 15, 12],
            $pRows,
            $pMerges
        );

        $binary = $exporter->generateBinary();

        $fIni = str_replace('-', '', $filtros['fecha_inicio']);
        $fFin = str_replace('-', '', $filtros['fecha_fin']);
        $filename = "Informe_Ventas_Diarias_DTE_{$fIni}_{$fFin}.xlsx";

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
