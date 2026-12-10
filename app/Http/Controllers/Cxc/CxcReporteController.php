<?php

namespace App\Http\Controllers\Cxc;

use App\Http\Controllers\Controller;
use App\Models\Inventario\Cliente;
use App\Services\Cxc\CxcService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CxcReporteController extends Controller
{
    protected CxcService $cxcService;

    public function __construct(CxcService $cxcService)
    {
        $this->cxcService = $cxcService;
    }

    protected function idEmpresa(): int
    {
        return (int) (session('idEmpresa') ?: 1);
    }

    /**
     * Vista interactiva de Antigüedad de Saldos (Aging Report: Al día, 1-30, 31-60, 61-90, +90 días).
     */
    public function antiguedad(Request $request)
    {
        $reporte = $this->cxcService->construirReporteAntiguedad($request->all(), $this->idEmpresa());
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $vendedores = DB::table('usuarios')->where('inactivo', 0)->orderBy('nombre')->get(['id_usuario', 'nombre', 'apellidos']);

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $todosClientes = $reporte['clientes'];
        $slice = array_slice($todosClientes, ($currentPage - 1) * $perPage, $perPage);

        $clientesPaginados = new LengthAwarePaginator(
            $slice,
            count($todosClientes),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('cxc.reportes.antiguedad', compact('reporte', 'clientesPaginados', 'perPage', 'clientes', 'vendedores'));
    }

    /**
     * Exporta el Reporte de Antigüedad de Saldos en PDF horizontal.
     */
    public function antiguedadPdf(Request $request)
    {
        $reporte = $this->cxcService->construirReporteAntiguedad($request->all(), $this->idEmpresa());
        $corte = str_replace('-', '', $reporte['filtros']['fecha_corte']);
        $incluirDetalle = $request->boolean('incluir_detalle', true);

        return Pdf::loadView('cxc.pdf.antiguedad_saldos', compact('reporte', 'incluirDetalle'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download("Antiguedad_Saldos_CxC_{$corte}.pdf");
    }

    /**
     * Exporta el Reporte de Antigüedad de Saldos en Excel (.xlsx) con 2 hojas:
     * Hoja 1: Resumen consolidado por Cliente
     * Hoja 2: Detalle Factura por Factura con días de mora
     */
    public function antiguedadExcel(Request $request)
    {
        $reporte = $this->cxcService->construirReporteAntiguedad($request->all(), $this->idEmpresa());
        $exporter = new SimpleXlsxExporter();

        $empresa = $reporte['empresa'];
        $f = $reporte['filtros'];
        $tot = $reporte['totales'];

        // ==========================================
        // HOJA 1: RESUMEN POR CLIENTE
        // ==========================================
        $r1 = [];
        $m1 = ['A1:J1', 'A2:J2', 'A3:J3'];

        $r1[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => "REPORTE DE ANTIGÜEDAD DE SALDOS AL {$f['fecha_corte_fmt']}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Generado el: {$reporte['generado_hora']} | Expresado en USD", 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];

        $r1[] = [
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Máx. Mora', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Corriente (Al día)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '1 - 30 Días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '31 - 60 Días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '61 - 90 Días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Más de 90 Días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Total ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($reporte['clientes'] as $cli) {
            $r1[] = [
                ['v' => $cli['codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $cli['nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $cli['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $cli['max_mora'] . ' d', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $cli['corriente'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cli['d1_30'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cli['d31_60'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cli['d61_90'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cli['d90_mas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $cli['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $t1 = count($r1) + 1;
        $r1[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTAL CARTERA POR COBRAR', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tot['cantidad_docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tot['corriente'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tot['d1_30'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tot['d31_60'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tot['d61_90'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tot['d90_mas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tot['total_cartera'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m1[] = "A{$t1}:B{$t1}";

        $exporter->addSheet('Antiguedad por Cliente', [13, 38, 9, 12, 17, 15, 15, 15, 16, 17], $r1, $m1);

        // ==========================================
        // HOJA 2: DETALLE DE DOCUMENTOS
        // ==========================================
        $r2 = [];
        $m2 = ['A1:J1', 'A2:J2'];
        $r2[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [['v' => "DETALLE DE FACTURAS PENDIENTES AL {$f['fecha_corte_fmt']}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r2[] = [];

        $r2[] = [
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Emisión', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vencimiento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Días Mora', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vendedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto Original', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Abonos / NC', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Pendiente', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($reporte['clientes'] as $cli) {
            foreach ($cli['documentos'] as $doc) {
                $r2[] = [
                    ['v' => $cli['codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                    ['v' => $cli['nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                    ['v' => $doc['numero_documento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                    ['v' => $doc['fecha_emision'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                    ['v' => $doc['fecha_vencimiento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                    ['v' => $doc['dias_mora'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                    ['v' => $doc['vendedor'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                    ['v' => $doc['monto_original'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                    ['v' => $doc['monto_abonado'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                    ['v' => $doc['saldo_pendiente'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ];
            }
        }

        $exporter->addSheet('Detalle Facturas', [13, 36, 16, 13, 13, 11, 24, 16, 15, 16], $r2, $m2);

        $corte = str_replace('-', '', $f['fecha_corte']);
        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"Antiguedad_Saldos_CxC_{$corte}.xlsx\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Vista de Estado de Cuenta por Cliente (selector de cliente + facturas abiertas + auxiliar de movimientos).
     */
    public function estadoCuenta(Request $request, ?int $idCliente = null)
    {
        $idCli = $idCliente ?: ($request->filled('id_cliente') ? (int) $request->id_cliente : null);
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;

        $estado = null;
        $facturasPaginadas = null;
        $movimientosPaginados = null;

        if ($idCli) {
            $estado = $this->cxcService->construirEstadoCuentaCliente($idCli, $request->all(), $this->idEmpresa());

            $pageFact = LengthAwarePaginator::resolveCurrentPage('page_facturas');
            $colFact = $estado['facturas_pendientes'];
            $facturasPaginadas = new LengthAwarePaginator(
                $colFact->slice(($pageFact - 1) * $perPage, $perPage)->values(),
                $colFact->count(),
                $perPage,
                $pageFact,
                ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'page_facturas']
            );

            $pageMov = LengthAwarePaginator::resolveCurrentPage('page_movs');
            $arrMov = $estado['movimientos'];
            $movimientosPaginados = new LengthAwarePaginator(
                array_slice($arrMov, ($pageMov - 1) * $perPage, $perPage),
                count($arrMov),
                $perPage,
                $pageMov,
                ['path' => $request->url(), 'query' => $request->query(), 'pageName' => 'page_movs']
            );
        }

        return view('cxc.reportes.estado_cuenta', compact(
            'clientes',
            'estado',
            'idCli',
            'perPage',
            'facturasPaginadas',
            'movimientosPaginados'
        ));
    }

    /**
     * Exporta el Estado de Cuenta de un cliente en PDF formal para envío al cliente.
     */
    public function estadoCuentaPdf(Request $request, int $idCliente)
    {
        $estado = $this->cxcService->construirEstadoCuentaCliente($idCliente, $request->all(), $this->idEmpresa());
        $cod = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($estado['cliente']->codigo ?: $idCliente));

        return Pdf::loadView('cxc.pdf.estado_cuenta', compact('estado'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download("Estado_Cuenta_{$cod}_" . now()->format('Ymd') . '.pdf');
    }

    /**
     * Exporta el Estado de Cuenta de un cliente en Excel (.xlsx).
     */
    public function estadoCuentaExcel(Request $request, int $idCliente)
    {
        $estado = $this->cxcService->construirEstadoCuentaCliente($idCliente, $request->all(), $this->idEmpresa());
        $exporter = new SimpleXlsxExporter();

        $emp = $estado['empresa'];
        $cli = $estado['cliente'];
        $cred = $estado['credito'];
        $f = $estado['filtros'];

        // Hoja 1: Facturas Pendientes
        $r1 = [];
        $m1 = ['A1:G1', 'A2:G2', 'A3:G3'];
        $r1[] = [['v' => $emp['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => "ESTADO DE CUENTA — {$cli->codigo} | {$cli->nombre}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Límite Crédito: \$" . number_format($cred['limite_credito'], 2) . " | Plazo: {$cred['dias_credito']} días | Saldo Actual: \$" . number_format($cred['saldo_total'], 2), 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];

        $r1[] = [
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Emisión', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vencimiento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Días Mora', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto Original', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Abonado / NC', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Pendiente', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($estado['facturas_pendientes'] as $fp) {
            $r1[] = [
                ['v' => $fp->numero_documento, 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $fp->fecha_emision?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $fp->fecha_vencimiento?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $fp->dias_mora, 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => round((float) $fp->monto_original, 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round((float) $fp->monto_abonado + (float) $fp->monto_notas_credito, 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => round((float) $fp->saldo_pendiente, 2), 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $t1 = count($r1) + 1;
        $r1[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'SALDO TOTAL PENDIENTE', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $cred['saldo_total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m1[] = "A{$t1}:F{$t1}";

        $exporter->addSheet('Facturas Pendientes', [18, 14, 14, 12, 17, 17, 18], $r1, $m1);

        // Hoja 2: Auxiliar Histórico de Movimientos
        $r2 = [];
        $m2 = ['A1:F1', 'A2:F2'];
        $r2[] = [['v' => $emp['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [['v' => "HISTORIAL DE MOVIMIENTOS ({$f['fecha_inicio_fmt']} AL {$f['fecha_fin_fmt']}) — {$cli->nombre}", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r2[] = [];

        $r2[] = [
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Referencia', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Concepto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cargo ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Abono ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        $r2[] = [
            ['v' => $f['fecha_inicio_fmt'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'SALDO ANT.', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => 'Saldo anterior al período consultado', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => 0.00, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ['v' => $estado['saldo_inicial'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];

        foreach ($estado['movimientos'] as $mov) {
            $r2[] = [
                ['v' => $mov['fecha'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $mov['referencia'] ?: '-', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $mov['concepto'] ?: $mov['tipo_movimiento'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $mov['cargo'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $mov['abono'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $mov['saldo'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Auxiliar Movimientos', [13, 18, 48, 15, 15, 16], $r2, $m2);

        $cod = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($cli->codigo ?: $idCliente));
        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"Estado_Cuenta_{$cod}_" . now()->format('Ymd') . ".xlsx\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
