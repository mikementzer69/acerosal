<?php

namespace App\Http\Controllers\Cxp;

use App\Http\Controllers\Controller;
use App\Models\Cxp\CxpCuenta;
use App\Models\Inventario\Proveedor;
use App\Services\Cxp\CxpService;
use App\Services\SimpleXlsxExporter;
use Illuminate\Http\Request;

class CxpReporteController extends Controller
{
    protected CxpService $cxpService;

    public function __construct(CxpService $cxpService)
    {
        $this->cxpService = $cxpService;
    }

    protected function idEmpresa(): int
    {
        return (int) (session('idEmpresa') ?: 1);
    }

    public function antiguedad(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $reporte = $this->cxpService->construirAntiguedadSaldos($request->all(), $idEmpresa);
        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $categorias = CxpCuenta::CATEGORIAS_GASTO;

        return view('cxp.reportes.antiguedad', compact('reporte', 'proveedores', 'categorias'));
    }

    public function antiguedadExcel(Request $request)
    {
        $reporte = $this->cxpService->construirAntiguedadSaldos($request->all(), $this->idEmpresa());
        $exporter = new SimpleXlsxExporter();

        $rows = [];
        $merges = ['A1:H1', 'A2:H2'];
        $rows[] = [['v' => 'ANTIGÜEDAD DE SALDOS POR PAGAR (PROVEEDORES) — ERP ACEROSAL', 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $rows[] = [['v' => 'Fecha de corte: ' . $reporte['fecha_corte'] . ' | Generado: ' . now()->format('d/m/Y H:i'), 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $rows[] = [];
        $rows[] = [
            ['v' => 'Proveedor', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Docs', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vigente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '1-30 días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '31-60 días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '61-90 días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => '+90 días', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Total por Pagar', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($reporte['filas'] as $f) {
            $rows[] = [
                ['v' => $f['nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $f['docs'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $f['vigente'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $f['d1_30'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $f['d31_60'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $f['d61_90'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $f['d91_mas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $f['total'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $t = $reporte['totales'];
        $rows[] = [
            ['v' => 'TOTALES', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $t['docs'], 's' => SimpleXlsxExporter::STYLE_TOTAL_INT, 't' => 'n'],
            ['v' => $t['vigente'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['d1_30'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['d31_60'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['d61_90'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['d91_mas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $t['total'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];

        $exporter->addSheet('Antiguedad CxP', [38, 10, 15, 15, 15, 15, 15, 18], $rows, $merges);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Antiguedad_CxP_' . now()->format('Ymd') . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    public function estadoCuenta(Request $request, $idProveedor = null)
    {
        $idEmpresa = $this->idEmpresa();
        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $idProv = $idProveedor ? (int) $idProveedor : ($request->filled('id_proveedor') ? (int) $request->id_proveedor : null);

        $datos = $idProv
            ? $this->cxpService->construirEstadoCuentaProveedor($idProv, $request->all(), $idEmpresa)
            : null;

        return view('cxp.reportes.estado_cuenta', compact('proveedores', 'idProv', 'datos'));
    }
}
