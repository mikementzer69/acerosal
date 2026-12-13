<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Services\Bancos\BancoFlujoNetoService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BancoFlujoNetoController extends Controller
{
    protected BancoFlujoNetoService $flujoService;

    public function __construct(BancoFlujoNetoService $flujoService)
    {
        $this->flujoService = $flujoService;
    }

    protected function idEmpresa(): int
    {
        return (int) (session('idEmpresa') ?: 1);
    }

    public function index(Request $request)
    {
        $datos = $this->flujoService->construirFlujoNeto($request->all(), $this->idEmpresa());
        return view('bancos.flujo_neto.index', compact('datos'));
    }

    public function exportPdf(Request $request)
    {
        $datos = $this->flujoService->construirFlujoNeto($request->all(), $this->idEmpresa());

        return Pdf::loadView('bancos.pdf.flujo_neto', compact('datos'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download('Flujo_Efectivo_Neto_360_' . now()->format('Ymd') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $datos = $this->flujoService->construirFlujoNeto($request->all(), $this->idEmpresa());
        $k = $datos['kpis'];
        $t = $datos['totales'];
        $exporter = new SimpleXlsxExporter();

        $r1 = [];
        $m1 = ['A1:H1', 'A2:H2', 'A3:H3'];
        $r1[] = [['v' => $datos['empresa']['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => 'FLUJO DE EFECTIVO NETO CONSOLIDADO (TESORERÍA 360°): BANCOS + CxC - CxP', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Generado: {$datos['generado_hora']} | Saldo Disponible Hoy: \$" . number_format($k['saldo_disponible_hoy'], 2) . " | Saldo Final Proyectado: \$" . number_format($k['saldo_final_proyectado'], 2), 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];
        $r1[] = [
            ['v' => 'Período', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Rango Fechas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Inicial ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Entradas CxC (+)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Salidas CxP (-)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Flujo Neto Período', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Final Proyectado', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Alerta Liquidez', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($datos['periodos'] as $p) {
            $r1[] = [
                ['v' => $p['etiqueta'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p['rango_fmt'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p['saldo_inicial'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['entradas_cxc_total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['salidas_cxp_total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['flujo_neto'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['saldo_final_proyectado'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['alerta_liquidez'] ? 'DÉFICIT / ALERTA' : 'OK', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ];
        }

        $totRow = count($r1) + 1;
        $r1[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTALES DEL HORIZONTE', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $k['saldo_disponible_hoy'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['entradas_cxc'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['salidas_cxp'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['flujo_neto'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $k['saldo_final_proyectado'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
        ];
        $m1[] = "A{$totRow}:B{$totRow}";

        $exporter->addSheet('Flujo Neto 360', [18, 24, 17, 17, 17, 18, 20, 16], $r1, $m1);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Flujo_Efectivo_Neto_360_' . now()->format('Ymd') . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
