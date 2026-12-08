<?php

namespace App\Http\Controllers\Iva;

use App\Http\Controllers\Controller;
use App\Services\Iva\LibroVentasService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class LibroVentasController extends Controller
{
    protected LibroVentasService $libroService;

    public function __construct(LibroVentasService $libroService)
    {
        $this->libroService = $libroService;
    }

    /**
     * Extrae y valida los filtros comunes de período y formato.
     */
    private function extraerFiltros(Request $request): array
    {
        $validated = $request->validate([
            'anio'               => 'nullable|integer|min:2020|max:2100',
            'mes'                => 'nullable|integer|min:1|max:12',
            'tipo_libro'         => 'nullable|string|in:contribuyentes,consumidor_final,resumen',
            'modo_cf'            => 'nullable|string|in:diario,detalle',
            'incluir_anulados'   => 'nullable',
            'tipo_ingreso_renta' => 'nullable|string|max:5',
            'per_page'           => 'nullable|integer|in:15,25,50,100',
        ]);

        // Si el formulario ya fue enviado (tiene mes/anio en query), respetar checkbox desmarcado;
        // en la carga inicial sin parámetros, incluir anulados por defecto (requisito de libro legal).
        $incluirAnulados = $request->has('mes') || $request->has('anio')
            ? $request->boolean('incluir_anulados')
            : true;

        return [
            'anio'               => (int) ($validated['anio'] ?? now()->year),
            'mes'                => (int) ($validated['mes'] ?? now()->month),
            'tipo_libro'         => $validated['tipo_libro'] ?? 'contribuyentes',
            'modo_cf'            => $validated['modo_cf'] ?? 'diario',
            'incluir_anulados'   => $incluirAnulados,
            'tipo_ingreso_renta' => $validated['tipo_ingreso_renta'] ?? '3',
            'per_page'           => (int) ($validated['per_page'] ?? 25),
        ];
    }

    /**
     * Vista principal del Libro de Ventas (Normativa Ministerio de Hacienda - El Salvador).
     */
    public function index(Request $request)
    {
        $filtros = $this->extraerFiltros($request);
        $reporte = $this->libroService->generar($filtros);

        $perPage = $filtros['per_page'];
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        // Paginar el listado activo (los totales y descargas siempre cubren el mes completo)
        $listaContrib = $reporte['contribuyentes']['registros'];
        $contribuyentesPaginados = new LengthAwarePaginator(
            array_slice($listaContrib, ($currentPage - 1) * $perPage, $perPage),
            count($listaContrib),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $listaCf = $filtros['modo_cf'] === 'diario'
            ? $reporte['consumidor_final']['agrupado_dia']
            : $reporte['consumidor_final']['detalle_docs'];
        $cfPaginados = new LengthAwarePaginator(
            array_slice($listaCf, ($currentPage - 1) * $perPage, $perPage),
            count($listaCf),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $meses = LibroVentasService::MESES;
        $tiposIngresoRenta = LibroVentasService::TIPOS_INGRESO_RENTA;
        $anioActual = (int) now()->year;
        $anios = range($anioActual + 1, max(2023, $anioActual - 5));

        return view('iva.reportes.libro_ventas', compact(
            'reporte',
            'contribuyentesPaginados',
            'cfPaginados',
            'perPage',
            'meses',
            'anios',
            'tiposIngresoRenta'
        ));
    }

    /**
     * Descarga el Libro de Ventas en formato PDF legal horizontal (Contribuyentes, Consumidor Final o Ambos).
     */
    public function exportPdf(Request $request)
    {
        $filtros = $this->extraerFiltros($request);
        $reporte = $this->libroService->generar($filtros);

        $alcance = $request->input('alcance', $filtros['tipo_libro']);
        if (!in_array($alcance, ['contribuyentes', 'consumidor_final', 'ambos'], true)) {
            $alcance = 'ambos';
        }

        $periodoYm = $reporte['filtros']['periodo_ym'];
        $sufijo = match ($alcance) {
            'contribuyentes'   => 'Contribuyentes',
            'consumidor_final' => 'ConsumidorFinal',
            default            => 'Completo',
        };
        $filename = "Libro_Ventas_MH_{$sufijo}_{$periodoYm}.pdf";

        return Pdf::loadView('iva.reportes.pdf_libro_ventas', compact('reporte', 'alcance'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download($filename);
    }

    /**
     * Descarga el Libro de Ventas completo en Excel (.xlsx) con 4 hojas:
     * 1) Libro Contribuyentes (Anexo 1)
     * 2) Libro Consumidor Final y Exportaciones (Anexo 2 - Diario)
     * 3) Detalle DTE Consumidor Final / Exportaciones
     * 4) Resumen Mensual F07
     */
    public function exportExcel(Request $request)
    {
        $filtros = $this->extraerFiltros($request);
        $reporte = $this->libroService->generar($filtros);

        $exporter = new SimpleXlsxExporter();
        $empresa = $reporte['empresa'];
        $f = $reporte['filtros'];
        $contrib = $reporte['contribuyentes'];
        $cf = $reporte['consumidor_final'];
        $resF07 = $reporte['resumen_f07'];

        $lineaLegal = "NIT: " . ($empresa['nit'] ?: 'N/D') . "   |   NRC: " . ($empresa['nrc'] ?: 'N/D') . "   |   PERÍODO: {$f['periodo_texto']}   |   VALORES EXPRESADOS EN USD";

        // ============================================================
        // HOJA 1: LIBRO DE VENTAS A CONTRIBUYENTES (ANEXO 1 - CCF/NC/ND)
        // ============================================================
        $r1 = [];
        $m1 = [];
        $r1[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $m1[] = 'A1:P1';
        $r1[] = [['v' => 'LIBRO DE VENTAS A CONTRIBUYENTES (NORMATIVA MH — ANEXO 1 F07)', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $m1[] = 'A2:P2';
        $r1[] = [['v' => $lineaLegal, 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $m1[] = 'A3:P3';
        $r1[] = [];

        $r1[] = [
            ['v' => 'N°', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Tipo', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'N° Control DTE', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código Generación (UUID)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Sello Recepción MH', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'NRC', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'NIT / DUI', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Nombre del Cliente / Razón Social', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Ventas Exentas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'No Sujetas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravadas Locales', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Débito Fiscal (13%)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'IVA Percibido (1%)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'IVA Retenido (1%)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Ventas', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($contrib['registros'] as $row) {
            $docId = $row['cliente_nit'] !== '' ? $row['cliente_nit'] : $row['cliente_dui'];
            $r1[] = [
                ['v' => $row['correlativo'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $row['fecha_larga'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['tipo_dte'] . ' - ' . $row['tipo_dte_corto'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['numero_control'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['codigo_generacion'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['sello_recibido'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['cliente_nrc'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $docId, 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $row['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $row['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['gravadas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['debito_fiscal'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['iva_percibido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['iva_retenido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $row['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $tc = $contrib['totales'];
        $t1Row = count($r1) + 1;
        $r1[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTALES CONTRIBUYENTES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tc['exentas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['gravadas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['debito_fiscal'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['iva_percibido'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['iva_retenido'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tc['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m1[] = "A{$t1Row}:I{$t1Row}";

        $exporter->addSheet(
            'Anexo 1 Contribuyentes',
            [6, 12, 11, 32, 38, 42, 13, 18, 36, 14, 13, 16, 16, 15, 15, 16],
            $r1,
            $m1
        );

        // ============================================================
        // HOJA 2: LIBRO CONSUMIDOR FINAL Y EXPORTACIONES (ANEXO 2 - DIARIO)
        // ============================================================
        $r2 = [];
        $m2 = [];
        $r2[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $m2[] = 'A1:L1';
        $r2[] = [['v' => 'LIBRO DE VENTAS A CONSUMIDOR FINAL Y EXPORTACIONES (NORMATIVA MH — ANEXO 2 F07)', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $m2[] = 'A2:L2';
        $r2[] = [['v' => $lineaLegal, 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $m2[] = 'A3:L3';
        $r2[] = [];

        $r2[] = [
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Tipo DTE', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Del N° Control', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Al N° Control', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Anul.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Ventas Exentas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'No Sujetas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravadas Locales (c/IVA)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Export. C.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Export. Fuera C.A.', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Ventas Diarias', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($cf['agrupado_dia'] as $g) {
            $r2[] = [
                ['v' => $g['fecha_larga'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $g['tipo_dte'] . ' - ' . $g['tipo_dte_corto'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $g['del_numero_control'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $g['al_numero_control'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $g['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $g['cantidad_anulados'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $g['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $g['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $g['gravadas_locales'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $g['exportaciones_ca'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $g['exportaciones_fuera_ca'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $g['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $tcf = $cf['totales'];
        $t2Row = count($r2) + 1;
        $r2[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTALES CONSUMIDOR FINAL Y EXP.', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tcf['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $tcf['cantidad_anulados'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $tcf['exentas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tcf['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tcf['gravadas_locales'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tcf['exportaciones_ca'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tcf['exportaciones_fuera_ca'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tcf['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m2[] = "A{$t2Row}:D{$t2Row}";

        // Cuadro de determinación de Débito Fiscal (Art. 83 RACT)
        $r2[] = [];
        $secRow = count($r2) + 1;
        $r2[] = [
            ['v' => 'DETERMINACIÓN DE VENTAS NETAS Y DÉBITO FISCAL (CONSUMIDOR FINAL)', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
        ];
        $m2[] = "A{$secRow}:D{$secRow}";

        $rl = $cf['resumen_legal'];
        $r2[] = [
            ['v' => 'Ventas Gravadas Locales (con IVA incluido)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $rl['gravadas_con_iva'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $m2[] = 'A' . count($r2) . ':C' . count($r2);
        $r2[] = [
            ['v' => 'Ventas Gravadas Netas (Gravadas ÷ 1.13)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $rl['gravadas_netas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $m2[] = 'A' . count($r2) . ':C' . count($r2);
        $r2[] = [
            ['v' => 'Débito Fiscal 13% Consumidor Final', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $rl['debito_fiscal'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m2[] = 'A' . count($r2) . ':C' . count($r2);

        $exporter->addSheet(
            'Anexo 2 Consumidor Final',
            [12, 11, 32, 32, 8, 8, 15, 14, 20, 15, 17, 18],
            $r2,
            $m2
        );

        // ============================================================
        // HOJA 3: DETALLE DTE CONSUMIDOR FINAL Y EXPORTACIONES (AUDITORÍA)
        // ============================================================
        $r3 = [];
        $m3 = [];
        $r3[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $m3[] = 'A1:L1';
        $r3[] = [['v' => 'DETALLE DOCUMENTO POR DOCUMENTO — CONSUMIDOR FINAL (01) Y EXPORTACIONES (11)', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $m3[] = 'A2:L2';
        $r3[] = [['v' => $lineaLegal, 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $m3[] = 'A3:L3';
        $r3[] = [];

        $r3[] = [
            ['v' => 'N°', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Tipo', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'N° Control DTE', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código Generación', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Sello Recepción MH', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Exentas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'No Sujetas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Gravadas (c/IVA)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Exportaciones', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($cf['detalle_docs'] as $d) {
            $r3[] = [
                ['v' => $d['correlativo'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $d['fecha_larga'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $d['tipo_dte'] . ' - ' . $d['tipo_dte_corto'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $d['numero_control'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $d['codigo_generacion'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $d['sello_recibido'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $d['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $d['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $d['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $d['gravadas_locales'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $d['exportaciones_total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $d['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet(
            'Detalle CF y Exp',
            [6, 12, 11, 32, 38, 42, 34, 14, 14, 16, 15, 16],
            $r3,
            $m3
        );

        // ============================================================
        // HOJA 4: RESUMEN MENSUAL CONSOLIDADO PARA F07
        // ============================================================
        $r4 = [];
        $m4 = [];
        $r4[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $m4[] = 'A1:E1';
        $r4[] = [['v' => "RESUMEN MENSUAL DE VENTAS PARA DECLARACIÓN F07 — {$f['periodo_texto']}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $m4[] = 'A2:E2';
        $r4[] = [['v' => $lineaLegal, 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $m4[] = 'A3:E3';
        $r4[] = [];

        $r4[] = [
            ['v' => 'Concepto Tributario (F07)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Contribuyentes (Anexo 1)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Consumidor Final (Anexo 2)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Exportaciones (FEX 11)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total Consolidado', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        $r4[] = [
            ['v' => 'Ventas Exentas', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $tc['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $rl['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['exentas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'Ventas No Sujetas', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $tc['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $rl['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['no_sujetas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'Exportaciones (Tasa 0%)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['exportaciones_total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['exportaciones_total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'Ventas Gravadas Netas (Base Imponible)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $resF07['gravadas_contrib_netas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['gravadas_cf_netas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['gravadas_totales_netas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'Débito Fiscal (IVA 13%)', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $resF07['debito_contrib'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $resF07['debito_cf'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $resF07['debito_fiscal_total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'IVA Percibido (1%)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $resF07['iva_percibido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['iva_percibido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'IVA Retenido (1%)', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => $resF07['iva_retenido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $resF07['iva_retenido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r4[] = [
            ['v' => 'TOTAL VENTAS DEL PERÍODO', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tc['total_ventas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => round($rl['total_general'] - $rl['exportaciones_total'], 2), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $resF07['exportaciones_total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $resF07['total_general_ventas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];

        $exporter->addSheet(
            'Resumen F07',
            [40, 22, 22, 20, 20],
            $r4,
            $m4
        );

        $binary = $exporter->generateBinary();
        $filename = "Libro_Ventas_MH_{$f['periodo_ym']}.xlsx";

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Descarga el CSV oficial de Anexo 1 (Ventas a Contribuyentes — F07 v14, 20 columnas, ';', sin encabezados).
     */
    public function exportCsvAnexo1(Request $request)
    {
        $filtros = $this->extraerFiltros($request);
        $reporte = $this->libroService->generar($filtros);
        $csv = $this->libroService->construirCsvAnexo1($reporte);

        $filename = "Anexo1_F07_Contribuyentes_{$reporte['filtros']['periodo_ym']}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Descarga el CSV oficial de Anexo 2 (Ventas a Consumidor Final y Exportaciones — F07 v14, 23 columnas, ';', sin encabezados).
     */
    public function exportCsvAnexo2(Request $request)
    {
        $filtros = $this->extraerFiltros($request);
        $reporte = $this->libroService->generar($filtros);
        $csv = $this->libroService->construirCsvAnexo2($reporte);

        $filename = "Anexo2_F07_ConsumidorFinal_{$reporte['filtros']['periodo_ym']}.csv";

        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
