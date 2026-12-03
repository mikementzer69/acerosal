<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReporteInventarioController extends Controller
{
    public const TIPOS_VALIDOS = [
        'valorizado'     => 'Inventario Valorizado',
        'retazos'        => 'Retazos / Sobrantes',
        'stock_critico'  => 'Stock Crítico y Rotación',
        'mermas'         => 'Tolerancia por Corte',
        'conteo_fisico'  => 'Hoja de Conteo Físico',
        'sin_movimiento' => 'Material sin Movimiento',
        'ajustes'        => 'Ajustes de Inventario',
    ];

    public function index(Request $request)
    {
        $idEmpresa = (int) (session('idEmpresa') ?? 1);
        $tipo = array_key_exists($request->input('tipo'), self::TIPOS_VALIDOS)
            ? $request->input('tipo')
            : 'valorizado';

        $data = $this->generarDatosReporte($tipo, $idEmpresa, $request);

        $familias = DB::table('familias')
            ->where('id_empresa', $idEmpresa)
            ->where('inactivo', 0)
            ->orderBy('nombre')
            ->get(['id_familia', 'nombre']);

        $ubicaciones = DB::table('ubicaciones')
            ->orderBy('nombre')
            ->get(['id_ubicacion', 'nombre']);

        $fechasCierre = DB::table('cierre_diario_log')
            ->where('id_empresa', $idEmpresa)
            ->where('estado', 'OK')
            ->orderBy('fecha', 'desc')
            ->limit(30)
            ->pluck('fecha');

        return view('inventario.reportes.index', [
            'tipo'         => $tipo,
            'tipos'        => self::TIPOS_VALIDOS,
            'reporte'      => $data,
            'familias'     => $familias,
            'ubicaciones'  => $ubicaciones,
            'fechasCierre' => $fechasCierre,
        ]);
    }

    public function exportPdf(Request $request)
    {
        $idEmpresa = (int) (session('idEmpresa') ?? 1);
        $tipo = array_key_exists($request->input('tipo'), self::TIPOS_VALIDOS)
            ? $request->input('tipo')
            : 'valorizado';

        $reporte = $this->generarDatosReporte($tipo, $idEmpresa, $request);
        $fechaTag = now()->format('Ymd_His');
        $filename = "Reporte_Inventario_{$tipo}_{$fechaTag}.pdf";

        return Pdf::loadView('inventario.reportes.pdf', compact('tipo', 'reporte'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download($filename);
    }

    public function exportExcel(Request $request)
    {
        $idEmpresa = (int) (session('idEmpresa') ?? 1);
        $tipo = array_key_exists($request->input('tipo'), self::TIPOS_VALIDOS)
            ? $request->input('tipo')
            : 'valorizado';

        $reporte = $this->generarDatosReporte($tipo, $idEmpresa, $request);
        $exporter = new SimpleXlsxExporter();

        $colCount = count($reporte['columnas']);
        $lastColLetter = $this->colLetter($colCount);

        $rows = [];
        $merges = [];

        $rows[] = [['v' => $reporte['empresa'] . ' — ' . $reporte['titulo'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $merges[] = "A1:{$lastColLetter}1";

        $rows[] = [['v' => $reporte['subtitulo'], 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $merges[] = "A2:{$lastColLetter}2";

        $rows[] = [['v' => 'Generado el: ' . $reporte['generado_en'], 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $merges[] = "A3:{$lastColLetter}3";

        $rows[] = [];

        // Encabezados
        $headerRow = [];
        $colWidths = [];
        foreach ($reporte['columnas'] as $col) {
            $headerRow[] = ['v' => $col['label'], 's' => SimpleXlsxExporter::STYLE_TH];
            $colWidths[] = $col['width'] ?? 16;
        }
        $rows[] = $headerRow;

        // Filas
        foreach ($reporte['filas'] as $fila) {
            $rowCells = [];
            foreach ($reporte['columnas'] as $col) {
                $val = $fila[$col['key']] ?? '';
                $fmt = $col['format'] ?? 'text';
                if ($fmt === 'currency') {
                    $rowCells[] = ['v' => round((float) $val, 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'];
                } elseif ($fmt === 'number') {
                    $rowCells[] = ['v' => round((float) $val, 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'];
                } elseif ($fmt === 'int') {
                    $rowCells[] = ['v' => (int) $val, 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'];
                } elseif ($fmt === 'center') {
                    $rowCells[] = ['v' => (string) $val, 's' => SimpleXlsxExporter::STYLE_TD_CENTER];
                } else {
                    $rowCells[] = ['v' => (string) $val, 's' => SimpleXlsxExporter::STYLE_TD_LEFT];
                }
            }
            $rows[] = $rowCells;
        }

        // Fila de totales si existe
        if (!empty($reporte['fila_totales'])) {
            $totRow = [];
            foreach ($reporte['columnas'] as $idx => $col) {
                $k = $col['key'];
                if ($idx === 0) {
                    $totRow[] = ['v' => 'TOTALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL];
                } elseif (array_key_exists($k, $reporte['fila_totales'])) {
                    $fmt = $col['format'] ?? 'number';
                    $val = $reporte['fila_totales'][$k];
                    if ($fmt === 'int') {
                        $totRow[] = ['v' => (int) $val, 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'];
                    } else {
                        $totRow[] = ['v' => round((float) $val, 4), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'];
                    }
                } else {
                    $totRow[] = ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL];
                }
            }
            $rows[] = $totRow;
        }

        $exporter->addSheet($reporte['titulo'], $colWidths, $rows, $merges);

        // Hoja adicional de Resumen por Calidad para Inventario Valorizado
        if ($tipo === 'valorizado' && !empty($reporte['resumen_familias'])) {
            $resRows = [
                [['v' => $reporte['empresa'] . ' — Resumen por Calidad', 's' => SimpleXlsxExporter::STYLE_TITLE]],
                [['v' => $reporte['subtitulo'], 's' => SimpleXlsxExporter::STYLE_SUBTITLE]],
                [],
                [
                    ['v' => 'Calidad / Familia', 's' => SimpleXlsxExporter::STYLE_TH],
                    ['v' => 'Productos', 's' => SimpleXlsxExporter::STYLE_TH],
                    ['v' => 'Piezas', 's' => SimpleXlsxExporter::STYLE_TH],
                    ['v' => 'Metros', 's' => SimpleXlsxExporter::STYLE_TH],
                    ['v' => 'Libras', 's' => SimpleXlsxExporter::STYLE_TH],
                    ['v' => 'Valor Total (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
                ],
            ];
            $tProd = 0; $tPzs = 0; $tMts = 0; $tLbs = 0; $tVal = 0;
            foreach ($reporte['resumen_familias'] as $rf) {
                $resRows[] = [
                    ['v' => $rf['familia'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                    ['v' => (int) $rf['productos'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                    ['v' => (int) $rf['piezas'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                    ['v' => round((float) $rf['metros'], 4), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                    ['v' => round((float) $rf['libras'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                    ['v' => round((float) $rf['valor_total'], 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ];
                $tProd += (int) $rf['productos'];
                $tPzs  += (int) $rf['piezas'];
                $tMts  += (float) $rf['metros'];
                $tLbs  += (float) $rf['libras'];
                $tVal  += (float) $rf['valor_total'];
            }
            $resRows[] = [
                ['v' => 'TOTAL GENERAL', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
                ['v' => $tProd, 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
                ['v' => $tPzs, 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
                ['v' => round($tMts, 4), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
                ['v' => round($tLbs, 2), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
                ['v' => round($tVal, 2), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ];
            $exporter->addSheet('Resumen por Calidad', [34, 14, 14, 16, 16, 20], $resRows, ['A1:F1', 'A2:F2']);
        }

        $binary = $exporter->generateBinary();
        $fechaTag = now()->format('Ymd_His');
        $filename = "Reporte_Inventario_{$tipo}_{$fechaTag}.xlsx";

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    private function exprCosto(): string
    {
        static $hasCosto = null;
        if ($hasCosto === null) {
            $hasCosto = Schema::hasColumn('familias', 'costo');
        }
        return $hasCosto
            ? 'COALESCE(NULLIF(p.precio_unitario_bodega, 0), f.costo, 0)'
            : 'COALESCE(p.precio_unitario_bodega, 0)';
    }

    private function generarDatosReporte(string $tipo, int $idEmpresa, Request $request): array
    {
        $nombreEmpresa = session('nombreEmpresa')
            ?? (DB::table('empresas')->where('id_empresa', $idEmpresa)->value('nombre') ?? 'ACEROSAL');

        $base = [
            'empresa'          => strtoupper($nombreEmpresa),
            'generado_en'      => now()->format('d/m/Y H:i'),
            'resumen_familias' => [],
            'fila_totales'     => [],
        ];

        return match ($tipo) {
            'valorizado'     => array_merge($base, $this->reporteValorizado($idEmpresa, $request)),
            'retazos'        => array_merge($base, $this->reporteRetazos($idEmpresa, $request)),
            'stock_critico'  => array_merge($base, $this->reporteStockCritico($idEmpresa, $request)),
            'mermas'         => array_merge($base, $this->reporteMermas($idEmpresa, $request)),
            'conteo_fisico'  => array_merge($base, $this->reporteConteoFisico($idEmpresa, $request)),
            'sin_movimiento' => array_merge($base, $this->reporteSinMovimiento($idEmpresa, $request)),
            'ajustes'        => array_merge($base, $this->reporteAjustes($idEmpresa, $request)),
        };
    }

    /**
     * 1. INVENTARIO VALORIZADO (en vivo o por fecha de cierre diario)
     */
    private function reporteValorizado(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $fechaCierre = $request->input('fecha_cierre');
        $soloConStock = $request->has('filtrar') ? $request->boolean('solo_con_stock') : true;

        if (!empty($fechaCierre)) {
            $q = DB::table('saldos_diarios_inventario as s')
                ->join('productos as p', 'p.id_producto', '=', 's.id_producto')
                ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
                ->where('s.id_empresa', $idEmpresa)
                ->where('p.id_empresa', $idEmpresa)
                ->where('s.fecha', $fechaCierre)
                ->where('p.eliminado', 0)
                ->select(
                    'f.nombre as familia',
                    'p.codigo',
                    'p.descripcion',
                    'p.milimetros',
                    'p.pulgadas',
                    's.saldo_piezas as piezas',
                    's.saldo_metros as metros',
                    's.saldo_libras as libras',
                    's.costo_unitario as costo',
                    DB::raw('(s.saldo_libras * s.costo_unitario) as valor_total')
                );
            if ($idFamilia) {
                $q->where('p.id_familia', $idFamilia);
            }
            if ($soloConStock) {
                $q->where('s.saldo_metros', '>', 0);
            }
            $rowsDB = $q->orderBy('f.nombre')->orderBy('p.codigo')->get();
            $subtitulo = 'Foto histórica al cierre del ' . Carbon::parse($fechaCierre)->format('d/m/Y');
        } else {
            $q = DB::table('productos as p')
                ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
                ->where('p.id_empresa', $idEmpresa)
                ->where('p.eliminado', 0)
                ->select(
                    'f.nombre as familia',
                    'p.codigo',
                    'p.descripcion',
                    'p.milimetros',
                    'p.pulgadas',
                    DB::raw('COALESCE(p.stock_actual, 0) as piezas'),
                    DB::raw('COALESCE(p.stock_metros, 0) as metros'),
                    DB::raw('COALESCE(p.peso_total_libras, 0) as libras'),
                    DB::raw($this->exprCosto() . ' as costo')
                );
            if ($idFamilia) {
                $q->where('p.id_familia', $idFamilia);
            }
            if ($soloConStock) {
                $q->where('p.stock_metros', '>', 0);
            }
            $rowsDB = $q->orderBy('f.nombre')->orderBy('p.codigo')->get();
            $subtitulo = 'Existencias actuales en vivo al ' . now()->format('d/m/Y H:i');
        }

        $filas = [];
        $resumenFam = [];
        $totPiezas = 0;
        $totMetros = 0.0;
        $totLibras = 0.0;
        $totValor  = 0.0;

        foreach ($rowsDB as $r) {
            $piezas = (int) $r->piezas;
            $metros = (float) $r->metros;
            $libras = (float) $r->libras;
            $costo  = (float) $r->costo;
            $valor  = isset($r->valor_total) ? (float) $r->valor_total : ($libras * $costo);

            $filas[] = [
                'familia'     => $r->familia,
                'codigo'      => $r->codigo,
                'producto'    => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'piezas'      => $piezas,
                'metros'      => round($metros, 4),
                'libras'      => round($libras, 2),
                'costo'       => round($costo, 4),
                'valor_total' => round($valor, 2),
            ];

            if (!isset($resumenFam[$r->familia])) {
                $resumenFam[$r->familia] = [
                    'familia' => $r->familia, 'productos' => 0, 'piezas' => 0, 'metros' => 0.0, 'libras' => 0.0, 'valor_total' => 0.0
                ];
            }
            $resumenFam[$r->familia]['productos']++;
            $resumenFam[$r->familia]['piezas']      += $piezas;
            $resumenFam[$r->familia]['metros']      += $metros;
            $resumenFam[$r->familia]['libras']      += $libras;
            $resumenFam[$r->familia]['valor_total'] += $valor;

            $totPiezas += $piezas;
            $totMetros += $metros;
            $totLibras += $libras;
            $totValor  += $valor;
        }

        return [
            'titulo'           => 'Inventario Valorizado por Calidad y Producto',
            'subtitulo'        => $subtitulo . ($soloConStock ? ' (Solo con existencias)' : ' (Todos los productos)'),
            'kpis'             => [
                ['label' => 'Productos', 'value' => number_format(count($filas)), 'color' => '#38bdf8'],
                ['label' => 'Total Piezas', 'value' => number_format($totPiezas), 'color' => '#a78bfa'],
                ['label' => 'Total Metros', 'value' => number_format($totMetros, 2) . ' m', 'color' => '#60a5fa'],
                ['label' => 'Total Libras', 'value' => number_format($totLibras, 2) . ' lb', 'color' => '#fbbf24'],
                ['label' => 'Valor Total USD', 'value' => '$' . number_format($totValor, 2), 'color' => '#34d399'],
            ],
            'columnas'         => [
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 24],
                ['key' => 'codigo', 'label' => 'Código', 'format' => 'center', 'width' => 13],
                ['key' => 'producto', 'label' => 'Producto / Medidas', 'format' => 'text', 'width' => 42],
                ['key' => 'piezas', 'label' => 'Piezas', 'format' => 'int', 'width' => 11],
                ['key' => 'metros', 'label' => 'Metros', 'format' => 'number', 'width' => 14],
                ['key' => 'libras', 'label' => 'Libras', 'format' => 'number', 'width' => 14],
                ['key' => 'costo', 'label' => 'Costo ($/lb)', 'format' => 'currency', 'width' => 14],
                ['key' => 'valor_total', 'label' => 'Valor Total ($)', 'format' => 'currency', 'width' => 16],
            ],
            'filas'            => $filas,
            'resumen_familias' => array_values($resumenFam),
            'fila_totales'     => [
                'piezas'      => $totPiezas,
                'metros'      => round($totMetros, 4),
                'libras'      => round($totLibras, 2),
                'valor_total' => round($totValor, 2),
            ],
        ];
    }

    /**
     * 2. RETAZOS / SOBRANTES DE BARRA
     */
    private function reporteRetazos(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $longitudMax = floatval($request->input('longitud_max', 1.00));
        if ($longitudMax <= 0) {
            $longitudMax = 1.00;
        }

        $q = DB::table('piezas as pz')
            ->join('productos as p', 'p.id_producto', '=', 'pz.id_producto')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->leftJoin('lotes as l', 'l.id_lote', '=', 'pz.id_lote')
            ->leftJoin('ubicaciones as u', 'u.id_ubicacion', '=', 'p.id_ubicacion')
            ->where('pz.id_empresa', $idEmpresa)
            ->where('pz.eliminado', 0)
            ->where('pz.cantidad_metros_actual', '>', 0.001)
            ->where('pz.cantidad_metros_actual', '<=', $longitudMax)
            ->select(
                'f.nombre as familia',
                'p.codigo as cod_producto',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'l.codigo as lote',
                'pz.codigo as pieza',
                'u.nombre as ubicacion',
                'pz.cantidad_metros_actual as metros',
                'pz.peso_libras_actual as libras',
                DB::raw($this->exprCosto() . ' as costo')
            );

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }

        $rowsDB = $q->orderBy('f.nombre')->orderBy('p.codigo')->orderBy('pz.cantidad_metros_actual')->get();

        $filas = [];
        $totMts = 0.0; $totLbs = 0.0; $totVal = 0.0;
        foreach ($rowsDB as $r) {
            $m = (float) $r->metros;
            $lb = (float) $r->libras;
            $val = $lb * (float) $r->costo;
            $filas[] = [
                'familia'      => $r->familia,
                'cod_producto' => $r->cod_producto,
                'producto'     => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'lote'         => $r->lote ?? '-',
                'pieza'        => $r->pieza,
                'ubicacion'    => $r->ubicacion ?? 'Sin ubic.',
                'metros'       => round($m, 4),
                'libras'       => round($lb, 2),
                'valor_total'  => round($val, 2),
            ];
            $totMts += $m; $totLbs += $lb; $totVal += $val;
        }

        return [
            'titulo'    => 'Reporte de Retazos / Sobrantes de Barra',
            'subtitulo' => 'Piezas activas con longitud menor o igual a ' . number_format($longitudMax, 2) . ' m',
            'kpis'      => [
                ['label' => 'Piezas Retazo', 'value' => number_format(count($filas)), 'color' => '#fbbf24'],
                ['label' => 'Metros en Retazos', 'value' => number_format($totMts, 2) . ' m', 'color' => '#60a5fa'],
                ['label' => 'Libras en Retazos', 'value' => number_format($totLbs, 2) . ' lb', 'color' => '#a78bfa'],
                ['label' => 'Capital en Retazos', 'value' => '$' . number_format($totVal, 2), 'color' => '#34d399'],
            ],
            'columnas'  => [
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 22],
                ['key' => 'cod_producto', 'label' => 'Código', 'format' => 'center', 'width' => 12],
                ['key' => 'producto', 'label' => 'Producto', 'format' => 'text', 'width' => 36],
                ['key' => 'lote', 'label' => 'Lote', 'format' => 'center', 'width' => 11],
                ['key' => 'pieza', 'label' => 'Código Pieza', 'format' => 'center', 'width' => 22],
                ['key' => 'ubicacion', 'label' => 'Ubicación', 'format' => 'center', 'width' => 12],
                ['key' => 'metros', 'label' => 'Long. (m)', 'format' => 'number', 'width' => 12],
                ['key' => 'libras', 'label' => 'Peso (lb)', 'format' => 'number', 'width' => 12],
                ['key' => 'valor_total', 'label' => 'Valor ($)', 'format' => 'currency', 'width' => 13],
            ],
            'filas'        => $filas,
            'fila_totales' => [
                'metros'      => round($totMts, 4),
                'libras'      => round($totLbs, 2),
                'valor_total' => round($totVal, 2),
            ],
        ];
    }

    /**
     * 3. STOCK CRÍTICO / SIN INVENTARIO + ROTACIÓN
     */
    private function reporteStockCritico(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $umbralMetros = floatval($request->input('umbral_metros', 3.00));
        $diasRotacion = max(1, (int) $request->input('dias_rotacion', 60));
        $fechaDesde = now()->subDays($diasRotacion)->startOfDay()->format('Y-m-d H:i:s');

        $salidasSub = DB::table('movimientos_inventario')
            ->select(
                'id_producto',
                DB::raw('SUM(cantidad) as metros_vendidos'),
                DB::raw('COUNT(*) as num_cortes')
            )
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->where('tipo', 'salida')
            ->where('fecha', '>=', $fechaDesde)
            ->groupBy('id_producto');

        $q = DB::table('productos as p')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->leftJoinSub($salidasSub, 'sal', 'sal.id_producto', '=', 'p.id_producto')
            ->where('p.id_empresa', $idEmpresa)
            ->where('p.eliminado', 0)
            ->whereRaw('COALESCE(p.stock_metros, 0) <= ?', [$umbralMetros])
            ->select(
                'f.nombre as familia',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                DB::raw('COALESCE(p.stock_metros, 0) as stock_metros'),
                DB::raw('COALESCE(p.peso_total_libras, 0) as stock_libras'),
                DB::raw('COALESCE(sal.metros_vendidos, 0) as metros_vendidos'),
                DB::raw('COALESCE(sal.num_cortes, 0) as num_cortes')
            );

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }

        $rowsDB = $q->orderByDesc('metros_vendidos')->orderBy('stock_metros')->orderBy('f.nombre')->get();

        $filas = [];
        $sinStock = 0; $stockBajo = 0; $conDemanda = 0;
        foreach ($rowsDB as $r) {
            $sm = (float) $r->stock_metros;
            $mv = (float) $r->metros_vendidos;
            if ($sm <= 0.001) {
                $estado = 'SIN STOCK';
                $sinStock++;
            } else {
                $estado = 'STOCK BAJO';
                $stockBajo++;
            }
            if ($mv > 0) {
                $conDemanda++;
            }
            $filas[] = [
                'familia'         => $r->familia,
                'codigo'          => $r->codigo,
                'producto'        => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'stock_metros'    => round($sm, 4),
                'stock_libras'    => round((float) $r->stock_libras, 2),
                'metros_vendidos' => round($mv, 4),
                'num_cortes'      => (int) $r->num_cortes,
                'estado'          => $estado,
            ];
        }

        return [
            'titulo'    => 'Stock Crítico / Sin Inventario + Rotación',
            'subtitulo' => "Productos con <= " . number_format($umbralMetros, 2) . " m disponibles | Demanda de últimos {$diasRotacion} días (ordenado por mayor rotación)",
            'kpis'      => [
                ['label' => 'Total Alertas', 'value' => number_format(count($filas)), 'color' => '#60a5fa'],
                ['label' => 'Sin Stock (0 m)', 'value' => number_format($sinStock), 'color' => '#f87171'],
                ['label' => 'Stock Bajo', 'value' => number_format($stockBajo), 'color' => '#fbbf24'],
                ['label' => 'Con Demanda Reciente', 'value' => number_format($conDemanda), 'color' => '#34d399'],
            ],
            'columnas'  => [
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 24],
                ['key' => 'codigo', 'label' => 'Código', 'format' => 'center', 'width' => 13],
                ['key' => 'producto', 'label' => 'Producto / Medidas', 'format' => 'text', 'width' => 40],
                ['key' => 'stock_metros', 'label' => 'Disp. (m)', 'format' => 'number', 'width' => 13],
                ['key' => 'stock_libras', 'label' => 'Disp. (lb)', 'format' => 'number', 'width' => 13],
                ['key' => 'metros_vendidos', 'label' => "Salidas {$diasRotacion}d (m)", 'format' => 'number', 'width' => 16],
                ['key' => 'num_cortes', 'label' => 'Cortes', 'format' => 'int', 'width' => 10],
                ['key' => 'estado', 'label' => 'Estado', 'format' => 'center', 'width' => 14],
            ],
            'filas' => $filas,
        ];
    }

    /**
     * 4. MERMAS POR CORTE
     */
    private function reporteMermas(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $fechaInicio = $request->input('fecha_inicio') ?: now()->startOfMonth()->format('Y-m-d');
        $fechaFin = $request->input('fecha_fin') ?: now()->format('Y-m-d');

        $q = DB::table('movimientos_inventario as m')
            ->join('productos as p', 'p.id_producto', '=', 'm.id_producto')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->where('m.id_empresa', $idEmpresa)
            ->where('m.eliminado', 0)
            ->where('m.tipo', 'salida')
            ->whereDate('m.fecha', '>=', $fechaInicio)
            ->whereDate('m.fecha', '<=', $fechaFin)
            ->where(function ($w) {
                $w->where('m.tolerancia_aplicada', '>', 0)
                  ->orWhere('m.merma_libras_grabada', '>', 0);
            })
            ->select(
                'f.nombre as familia',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                DB::raw('COUNT(*) as cortes'),
                DB::raw('SUM(COALESCE(m.tolerancia_aplicada, 0)) as merma_metros'),
                DB::raw('SUM(COALESCE(m.merma_libras_grabada, 0)) as merma_libras'),
                DB::raw($this->exprCosto() . ' as costo')
            );
        $groupCols = ['f.nombre', 'p.codigo', 'p.descripcion', 'p.milimetros', 'p.pulgadas', 'p.precio_unitario_bodega'];
        if (Schema::hasColumn('familias', 'costo')) {
            $groupCols[] = 'f.costo';
        }
        $q->groupBy($groupCols);

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }

        $rowsDB = $q->orderByDesc('merma_libras')->get();

        $filas = [];
        $totCortes = 0; $totMts = 0.0; $totLbs = 0.0; $totCosto = 0.0;
        foreach ($rowsDB as $r) {
            $c = (int) $r->cortes;
            $m = (float) $r->merma_metros;
            $lb = (float) $r->merma_libras;
            $cu = (float) $r->costo;
            $val = $lb * $cu;
            $filas[] = [
                'familia'      => $r->familia,
                'codigo'       => $r->codigo,
                'producto'     => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'cortes'       => $c,
                'merma_metros' => round($m, 4),
                'merma_libras' => round($lb, 2),
                'costo'        => round($cu, 4),
                'costo_merma'  => round($val, 2),
            ];
            $totCortes += $c; $totMts += $m; $totLbs += $lb; $totCosto += $val;
        }

        return [
            'titulo'    => 'Reporte de Tolerancia por Corte',
            'subtitulo' => 'Período del ' . Carbon::parse($fechaInicio)->format('d/m/Y') . ' al ' . Carbon::parse($fechaFin)->format('d/m/Y'),
            'kpis'      => [
                ['label' => 'Cortes con Tolerancia', 'value' => number_format($totCortes), 'color' => '#60a5fa'],
                ['label' => 'Tolerancia Metros', 'value' => number_format($totMts, 4) . ' m', 'color' => '#fbbf24'],
                ['label' => 'Tolerancia Libras', 'value' => number_format($totLbs, 2) . ' lb', 'color' => '#a78bfa'],
                ['label' => 'Costo Tolerancia USD', 'value' => '$' . number_format($totCosto, 2), 'color' => '#f87171'],
            ],
            'columnas'  => [
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 24],
                ['key' => 'codigo', 'label' => 'Código', 'format' => 'center', 'width' => 13],
                ['key' => 'producto', 'label' => 'Producto / Medidas', 'format' => 'text', 'width' => 40],
                ['key' => 'cortes', 'label' => 'N° Cortes', 'format' => 'int', 'width' => 11],
                ['key' => 'merma_metros', 'label' => 'Tolerancia (m)', 'format' => 'number', 'width' => 14],
                ['key' => 'merma_libras', 'label' => 'Tolerancia (lb)', 'format' => 'number', 'width' => 14],
                ['key' => 'costo', 'label' => 'Costo ($/lb)', 'format' => 'currency', 'width' => 13],
                ['key' => 'costo_merma', 'label' => 'Costo Tolerancia ($)', 'format' => 'currency', 'width' => 18],
            ],
            'filas'        => $filas,
            'fila_totales' => [
                'cortes'       => $totCortes,
                'merma_metros' => round($totMts, 4),
                'merma_libras' => round($totLbs, 2),
                'costo_merma'  => round($totCosto, 2),
            ],
        ];
    }

    /**
     * 5. HOJA DE CONTEO FÍSICO (TOMA DE INVENTARIO)
     */
    private function reporteConteoFisico(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $idUbicacion = $request->input('id_ubicacion');

        $q = DB::table('piezas as pz')
            ->join('productos as p', 'p.id_producto', '=', 'pz.id_producto')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->leftJoin('lotes as l', 'l.id_lote', '=', 'pz.id_lote')
            ->leftJoin('ubicaciones as u', 'u.id_ubicacion', '=', 'p.id_ubicacion')
            ->where('pz.id_empresa', $idEmpresa)
            ->where('pz.eliminado', 0)
            ->where('pz.cantidad_metros_actual', '>', 0.001)
            ->select(
                DB::raw("COALESCE(u.nombre, 'Sin Ubicación') as ubicacion"),
                'f.nombre as familia',
                'p.codigo as cod_producto',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'l.codigo as lote',
                'pz.codigo as pieza',
                'pz.cantidad_metros_actual as metros'
            );

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }
        if ($idUbicacion) {
            $q->where('p.id_ubicacion', $idUbicacion);
        }

        $rowsDB = $q->orderBy('ubicacion')->orderBy('f.nombre')->orderBy('p.codigo')->orderBy('pz.codigo')->get();

        $filas = [];
        $totMts = 0.0;
        foreach ($rowsDB as $r) {
            $m = (float) $r->metros;
            $filas[] = [
                'ubicacion'     => $r->ubicacion,
                'familia'       => $r->familia,
                'cod_producto'  => $r->cod_producto,
                'producto'      => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'lote'          => $r->lote ?? '-',
                'pieza'         => $r->pieza,
                'metros'        => round($m, 4),
                'conteo_fisico' => '',
                'observaciones' => '',
            ];
            $totMts += $m;
        }

        return [
            'titulo'    => 'Hoja de Conteo Físico — Toma de Inventario',
            'subtitulo' => 'Ordenado por Ubicación → Calidad → Producto → Pieza (solo piezas activas)',
            'kpis'      => [
                ['label' => 'Piezas a Contar', 'value' => number_format(count($filas)), 'color' => '#38bdf8'],
                ['label' => 'Metros en Sistema', 'value' => number_format($totMts, 2) . ' m', 'color' => '#34d399'],
            ],
            'columnas'  => [
                ['key' => 'ubicacion', 'label' => 'Ubicación', 'format' => 'center', 'width' => 13],
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 20],
                ['key' => 'cod_producto', 'label' => 'Código', 'format' => 'center', 'width' => 12],
                ['key' => 'producto', 'label' => 'Producto / Medidas', 'format' => 'text', 'width' => 34],
                ['key' => 'lote', 'label' => 'Lote', 'format' => 'center', 'width' => 10],
                ['key' => 'pieza', 'label' => 'Pieza', 'format' => 'center', 'width' => 22],
                ['key' => 'metros', 'label' => 'Sistema (m)', 'format' => 'number', 'width' => 12],
                ['key' => 'conteo_fisico', 'label' => 'Físico (m)', 'format' => 'center', 'width' => 13],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'format' => 'text', 'width' => 22],
            ],
            'filas'        => $filas,
            'fila_totales' => [
                'metros' => round($totMts, 4),
            ],
        ];
    }

    /**
     * 6. MATERIAL SIN MOVIMIENTO (BAJA ROTACIÓN)
     */
    private function reporteSinMovimiento(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $diasSinMov = max(1, (int) $request->input('dias_sin_mov', 60));
        $fechaCorte = now()->subDays($diasSinMov)->format('Y-m-d H:i:s');

        $ultimaSalidaSub = DB::table('movimientos_inventario')
            ->select('id_producto', DB::raw('MAX(fecha) as ultima_salida'))
            ->where('id_empresa', $idEmpresa)
            ->where('eliminado', 0)
            ->where('tipo', 'salida')
            ->groupBy('id_producto');

        $q = DB::table('productos as p')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->leftJoinSub($ultimaSalidaSub, 'us', 'us.id_producto', '=', 'p.id_producto')
            ->where('p.id_empresa', $idEmpresa)
            ->where('p.eliminado', 0)
            ->where('p.stock_metros', '>', 0)
            ->where(function ($w) use ($fechaCorte) {
                $w->whereNull('us.ultima_salida')
                  ->orWhere('us.ultima_salida', '<', $fechaCorte);
            })
            ->select(
                'f.nombre as familia',
                'p.codigo',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                DB::raw('COALESCE(p.stock_metros, 0) as metros'),
                DB::raw('COALESCE(p.peso_total_libras, 0) as libras'),
                DB::raw($this->exprCosto() . ' as costo'),
                'us.ultima_salida'
            );

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }

        $rowsDB = $q->get();

        $filas = [];
        $totMts = 0.0; $totLbs = 0.0; $totVal = 0.0;
        foreach ($rowsDB as $r) {
            $m = (float) $r->metros;
            $lb = (float) $r->libras;
            $val = $lb * (float) $r->costo;
            $diasTxt = $r->ultima_salida
                ? (int) Carbon::parse($r->ultima_salida)->diffInDays(now()) . ' días'
                : 'Sin salidas';
            $filas[] = [
                'familia'       => $r->familia,
                'codigo'        => $r->codigo,
                'producto'      => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'metros'        => round($m, 4),
                'libras'        => round($lb, 2),
                'valor_total'   => round($val, 2),
                'ultima_salida' => $r->ultima_salida ? Carbon::parse($r->ultima_salida)->format('d/m/Y') : 'Nunca',
                'dias_sin_mov'  => $diasTxt,
            ];
            $totMts += $m; $totLbs += $lb; $totVal += $val;
        }

        // Ordenar por mayor capital inmovilizado
        usort($filas, fn($a, $b) => $b['valor_total'] <=> $a['valor_total']);

        return [
            'titulo'    => 'Material sin Movimiento (Baja Rotación)',
            'subtitulo' => "Productos con existencia y sin salidas en los últimos {$diasSinMov} días (ordenado por mayor valor inmovilizado)",
            'kpis'      => [
                ['label' => 'Productos Inmovilizados', 'value' => number_format(count($filas)), 'color' => '#fbbf24'],
                ['label' => 'Metros', 'value' => number_format($totMts, 2) . ' m', 'color' => '#60a5fa'],
                ['label' => 'Libras', 'value' => number_format($totLbs, 2) . ' lb', 'color' => '#a78bfa'],
                ['label' => 'Capital Inmovilizado', 'value' => '$' . number_format($totVal, 2), 'color' => '#f87171'],
            ],
            'columnas'  => [
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 24],
                ['key' => 'codigo', 'label' => 'Código', 'format' => 'center', 'width' => 13],
                ['key' => 'producto', 'label' => 'Producto / Medidas', 'format' => 'text', 'width' => 38],
                ['key' => 'metros', 'label' => 'Metros', 'format' => 'number', 'width' => 13],
                ['key' => 'libras', 'label' => 'Libras', 'format' => 'number', 'width' => 13],
                ['key' => 'valor_total', 'label' => 'Valor ($)', 'format' => 'currency', 'width' => 15],
                ['key' => 'ultima_salida', 'label' => 'Última Salida', 'format' => 'center', 'width' => 14],
                ['key' => 'dias_sin_mov', 'label' => 'Inactividad', 'format' => 'center', 'width' => 14],
            ],
            'filas'        => $filas,
            'fila_totales' => [
                'metros'      => round($totMts, 4),
                'libras'      => round($totLbs, 2),
                'valor_total' => round($totVal, 2),
            ],
        ];
    }

    /**
     * 7. REPORTE DE AJUSTES DE INVENTARIO (AUDITORÍA DE ENTRADAS Y SALIDAS MANUALES)
     */
    private function reporteAjustes(int $idEmpresa, Request $request): array
    {
        $idFamilia = $request->input('id_familia');
        $tipoAjuste = $request->input('tipo_ajuste');
        $fechaInicio = $request->input('fecha_inicio') ?: now()->startOfMonth()->format('Y-m-d');
        $fechaFin = $request->input('fecha_fin') ?: now()->format('Y-m-d');

        $tiposFiltro = in_array($tipoAjuste, ['ajuste_entrada', 'ajuste_salida'], true)
            ? [$tipoAjuste]
            : ['ajuste_entrada', 'ajuste_salida'];

        $q = DB::table('movimientos_inventario as m')
            ->join('productos as p', 'p.id_producto', '=', 'm.id_producto')
            ->join('familias as f', 'f.id_familia', '=', 'p.id_familia')
            ->leftJoin('piezas as pz', 'pz.id_pieza', '=', 'm.id_pieza')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'm.id_usuario')
            ->where('m.id_empresa', $idEmpresa)
            ->where('m.eliminado', 0)
            ->whereIn('m.tipo', $tiposFiltro)
            ->whereDate('m.fecha', '>=', $fechaInicio)
            ->whereDate('m.fecha', '<=', $fechaFin)
            ->select(
                'm.fecha',
                'm.tipo',
                'f.nombre as familia',
                'p.codigo as cod_producto',
                'p.descripcion',
                'p.milimetros',
                'p.pulgadas',
                'pz.codigo as pieza',
                'm.cantidad as metros',
                'm.peso as libras',
                'm.precio_unitario_bodega as costo_mov',
                DB::raw($this->exprCosto() . ' as costo_prod'),
                'u.nombre as u_nombre',
                'u.apellidos as u_apellidos',
                'u.username as u_username',
                'm.comentario'
            );

        if ($idFamilia) {
            $q->where('p.id_familia', $idFamilia);
        }

        $rowsDB = $q->orderByDesc('m.fecha')->orderByDesc('m.id_movimiento')->get();

        $filas = [];
        $cantEnt = 0; $valEnt = 0.0;
        $cantSal = 0; $valSal = 0.0;
        $netoMts = 0.0; $netoLbs = 0.0; $netoUsd = 0.0;

        foreach ($rowsDB as $r) {
            $esEntrada = ($r->tipo === 'ajuste_entrada');
            $signo = $esEntrada ? 1 : -1;
            $m = abs((float) $r->metros) * $signo;
            $lb = abs((float) $r->libras) * $signo;
            $costo = (float) ($r->costo_mov > 0 ? $r->costo_mov : $r->costo_prod);
            $impacto = $lb * $costo;

            if ($esEntrada) {
                $cantEnt++;
                $valEnt += abs($impacto);
            } else {
                $cantSal++;
                $valSal += abs($impacto);
            }

            $netoMts += $m;
            $netoLbs += $lb;
            $netoUsd += $impacto;

            $usuarioTxt = trim(($r->u_nombre ?? '') . ' ' . ($r->u_apellidos ?? ''));
            if ($usuarioTxt === '') {
                $usuarioTxt = $r->u_username ?? 'Sistema';
            }

            $filas[] = [
                'fecha'        => $r->fecha ? Carbon::parse($r->fecha)->format('d/m/Y H:i') : '-',
                'tipo_label'   => $esEntrada ? 'ENTRADA' : 'SALIDA',
                'familia'      => $r->familia,
                'cod_producto' => $r->cod_producto,
                'producto'     => $this->formatoProducto($r->descripcion, $r->milimetros, $r->pulgadas),
                'pieza'        => $r->pieza ?? '-',
                'metros'       => round($m, 4),
                'libras'       => round($lb, 2),
                'impacto_usd'  => round($impacto, 2),
                'usuario'      => $usuarioTxt,
                'comentario'   => $r->comentario ?? '-',
            ];
        }

        return [
            'titulo'    => 'Reporte de Ajustes de Inventario',
            'subtitulo' => 'Período del ' . Carbon::parse($fechaInicio)->format('d/m/Y') . ' al ' . Carbon::parse($fechaFin)->format('d/m/Y'),
            'kpis'      => [
                ['label' => 'Total Ajustes', 'value' => number_format(count($filas)), 'color' => '#38bdf8'],
                ['label' => "Entradas ({$cantEnt})", 'value' => '+$' . number_format($valEnt, 2), 'color' => '#34d399'],
                ['label' => "Salidas ({$cantSal})", 'value' => '-$' . number_format($valSal, 2), 'color' => '#f87171'],
                ['label' => 'Impacto Neto USD', 'value' => ($netoUsd >= 0 ? '+$' : '-$') . number_format(abs($netoUsd), 2), 'color' => $netoUsd >= 0 ? '#34d399' : '#f87171'],
            ],
            'columnas'  => [
                ['key' => 'fecha', 'label' => 'Fecha', 'format' => 'center', 'width' => 16],
                ['key' => 'tipo_label', 'label' => 'Tipo', 'format' => 'center', 'width' => 11],
                ['key' => 'familia', 'label' => 'Calidad', 'format' => 'text', 'width' => 20],
                ['key' => 'cod_producto', 'label' => 'Código', 'format' => 'center', 'width' => 12],
                ['key' => 'producto', 'label' => 'Producto', 'format' => 'text', 'width' => 30],
                ['key' => 'pieza', 'label' => 'Pieza', 'format' => 'center', 'width' => 20],
                ['key' => 'metros', 'label' => 'Metros', 'format' => 'number', 'width' => 12],
                ['key' => 'libras', 'label' => 'Libras', 'format' => 'number', 'width' => 12],
                ['key' => 'impacto_usd', 'label' => 'Impacto ($)', 'format' => 'currency', 'width' => 14],
                ['key' => 'usuario', 'label' => 'Usuario', 'format' => 'text', 'width' => 18],
                ['key' => 'comentario', 'label' => 'Motivo / Comentario', 'format' => 'text', 'width' => 28],
            ],
            'filas'        => $filas,
            'fila_totales' => [
                'metros'      => round($netoMts, 4),
                'libras'      => round($netoLbs, 2),
                'impacto_usd' => round($netoUsd, 2),
            ],
        ];
    }

    private function formatoProducto(?string $desc, $mm, $plg): string
    {
        $txt = trim((string) $desc);
        $mmNum = floatval($mm ?? 0);
        $plgStr = trim((string) ($plg ?? ''));
        $partes = [];
        if ($mmNum > 0) {
            $partes[] = $mmNum . ' mm';
        }
        if ($plgStr !== '' && $plgStr !== '-') {
            $partes[] = $plgStr . ' plg';
        }
        if (!empty($partes) && !str_contains(mb_strtolower($txt), mb_strtolower($partes[0]))) {
            $txt .= ' (' . implode(' / ', $partes) . ')';
        }
        return $txt;
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int) (($index - 1) / 26);
        }
        return $letter ?: 'A';
    }
}
