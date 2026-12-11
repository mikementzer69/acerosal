<?php

namespace App\Http\Controllers\Cxc;

use App\Http\Controllers\Controller;
use App\Models\Cxc\CxcCuenta;
use App\Models\Cxc\CxcPromesaPago;
use App\Models\Inventario\Cliente;
use App\Services\Cxc\CxcService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CxcCashFlowController extends Controller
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

    protected function idUsuario(): ?int
    {
        $id = auth()->id() ?? session('idUsuario');
        return $id ? (int) $id : null;
    }

    /**
     * Dashboard de Proyección de Flujo de Efectivo (Cash Flow), Próximos a Vencer y Agenda de Promesas.
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $datos = $this->cxcService->construirCashFlowYAlertas($request->all(), $idEmpresa);

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50], true) ? (int) $request->per_page : 10;

        $paginarArray = function (array $items, string $pageName) use ($perPage, $request) {
            $page = LengthAwarePaginator::resolveCurrentPage($pageName);
            return new LengthAwarePaginator(
                array_slice($items, ($page - 1) * $perPage, $perPage),
                count($items),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query(), 'pageName' => $pageName]
            );
        };

        $vencerPaginados = $paginarArray($datos['proximos_vencer'], 'page_vencer');
        $agendaPaginada = $paginarArray($datos['promesas_agenda'], 'page_agenda');
        $incumplidasPaginadas = $paginarArray($datos['promesas_incumplidas'], 'page_incumplidas');

        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $vendedores = DB::table('usuarios')->where('inactivo', 0)->orderBy('nombre')->get(['id_usuario', 'nombre', 'apellidos']);
        $canales = CxcPromesaPago::CANALES;

        // Listado liviano de facturas abiertas para el selector rápido del modal "Nueva Promesa"
        $cuentasAbiertas = CxcCuenta::with('cliente')
            ->where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_vencimiento', 'asc')
            ->limit(400)
            ->get(['id_cxc', 'id_cliente', 'numero_documento', 'fecha_vencimiento', 'saldo_pendiente']);

        return view('cxc.cash_flow.index', compact(
            'datos',
            'vencerPaginados',
            'agendaPaginada',
            'incumplidasPaginadas',
            'perPage',
            'clientes',
            'vendedores',
            'canales',
            'cuentasAbiertas'
        ));
    }

    /**
     * Bitácora completa y paginada de todas las Promesas de Pago registradas.
     */
    public function promesas(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $hoyStr = now()->toDateString();

        // Sincronizar incumplidas al día
        DB::table('cxc_promesas_pago')
            ->where('id_empresa', $idEmpresa)
            ->whereIn('estado', ['PENDIENTE', 'PARCIAL'])
            ->whereDate('fecha_promesa', '<', $hoyStr)
            ->whereRaw('(monto_prometido - monto_cumplido) > 0.004')
            ->update(['estado' => 'INCUMPLIDA', 'updated_at' => now()]);

        $estadoFiltro = strtoupper(trim((string) $request->input('estado', 'TODAS')));
        $query = CxcPromesaPago::with(['cliente', 'cuenta', 'usuario', 'pagoCumplimiento'])
            ->where('id_empresa', $idEmpresa);

        if (in_array($estadoFiltro, ['PENDIENTE', 'PARCIAL', 'CUMPLIDA', 'INCUMPLIDA', 'CANCELADA'], true)) {
            $query->where('estado', $estadoFiltro);
        } elseif ($estadoFiltro === 'ACTIVAS') {
            $query->whereIn('estado', ['PENDIENTE', 'PARCIAL']);
        }

        if ($request->filled('id_cliente')) {
            $query->where('id_cliente', (int) $request->id_cliente);
        }
        if ($request->filled('canal')) {
            $query->where('canal', trim((string) $request->canal));
        }
        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_promesa', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_promesa', '<=', $request->fecha_fin);
        }

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;
        $promesas = $query->orderBy('fecha_promesa', 'desc')
            ->orderBy('id_promesa', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $canales = CxcPromesaPago::CANALES;

        return view('cxc.cash_flow.promesas', compact(
            'promesas',
            'estadoFiltro',
            'perPage',
            'clientes',
            'canales'
        ));
    }

    /**
     * Registra o reprograma una Promesa de Pago sobre una factura abierta.
     */
    public function storePromesa(Request $request)
    {
        $validated = $request->validate([
            'id_cxc'                => 'required|integer|exists:cxc_cuentas,id_cxc',
            'fecha_promesa'         => 'required|date',
            'monto_prometido'       => 'required|numeric|min:0.01',
            'contacto_cliente'      => 'nullable|string|max:150',
            'canal'                 => 'required|string|max:30',
            'observaciones'         => 'nullable|string|max:500',
            'reemplazar_anteriores' => 'nullable',
        ]);

        $validated['reemplazar_anteriores'] = $request->boolean('reemplazar_anteriores', false);

        try {
            $promesa = $this->cxcService->registrarPromesaPago(
                $validated,
                $this->idEmpresa(),
                $this->idUsuario()
            );

            return back()->with(
                'success',
                'Promesa de pago registrada para el ' . $promesa->fecha_promesa?->format('d/m/Y')
                . ' por $' . number_format($promesa->monto_prometido, 2) . '.'
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Cancela una Promesa de Pago pendiente.
     */
    public function cancelarPromesa($id)
    {
        try {
            $this->cxcService->cancelarPromesaPago((int) $id, $this->idEmpresa());
            return back()->with('success', 'Promesa de pago cancelada correctamente.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Exporta el Reporte de Proyección de Cash Flow y Alertas en PDF.
     */
    public function exportPdf(Request $request)
    {
        $datos = $this->cxcService->construirCashFlowYAlertas($request->all(), $this->idEmpresa());

        return Pdf::loadView('cxc.pdf.cash_flow', compact('datos'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download('Proyeccion_CashFlow_CxC_' . now()->format('Ymd') . '.pdf');
    }

    /**
     * Exporta la Proyección de Cash Flow, Próximos a Vencer y Promesas en Excel (.xlsx) con 3 hojas.
     */
    public function exportExcel(Request $request)
    {
        $datos = $this->cxcService->construirCashFlowYAlertas($request->all(), $this->idEmpresa());
        $exporter = new SimpleXlsxExporter();

        $emp = $datos['empresa'];
        $k = $datos['kpis'];
        $tf = $datos['totales_flujo'];
        $modoLbl = strtoupper($datos['filtros']['agrupacion']);

        // ==========================================
        // HOJA 1: PROYECCIÓN DE CASH FLOW
        // ==========================================
        $r1 = [];
        $m1 = ['A1:G1', 'A2:G2', 'A3:G3'];
        $r1[] = [['v' => $emp['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => "PROYECCIÓN DE FLUJO DE EFECTIVO (CASH FLOW {$modoLbl}) — VENCIMIENTOS VS PROMESAS DE PAGO", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Generado: {$datos['generado_hora']} | Cartera Total: \$" . number_format($k['cartera_total'], 2) . " | Mora sin Promesa (En Riesgo): \$" . number_format($k['mora_sin_promesa_monto'], 2), 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];

        $r1[] = [
            ['v' => 'Período', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Rango de Fechas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Flujo Teórico (Por Vencimiento)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Comprometido (Promesas Activas)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vigente sin Promesa', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cash Flow Proyectado Real ($)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Variación vs Teórico ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($datos['periodos'] as $p) {
            $r1[] = [
                ['v' => $p['etiqueta'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p['rango_fmt'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p['teorico_vencimiento'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['comprometido_promesas'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['vigente_sin_promesa'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['flujo_ajustado'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $p['diferencia'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $t1 = count($r1) + 1;
        $r1[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTAL PROYECTADO EN HORIZONTE', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $tf['teorico_vencimiento'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tf['comprometido_promesas'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tf['vigente_sin_promesa'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tf['flujo_ajustado'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $tf['diferencia'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $m1[] = "A{$t1}:B{$t1}";

        $exporter->addSheet('Proyeccion Cash Flow', [18, 25, 22, 22, 20, 24, 20], $r1, $m1);

        // ==========================================
        // HOJA 2: PRÓXIMOS A VENCER
        // ==========================================
        $r2 = [];
        $m2 = ['A1:G1', 'A2:G2'];
        $r2[] = [['v' => $emp['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [['v' => "ALERTAS PREVENTIVAS: FACTURAS PRÓXIMAS A VENCER (PRÓXIMOS {$datos['filtros']['dias_alerta']} DÍAS)", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r2[] = [];

        $r2[] = [
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Vencimiento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Días Restantes', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Promesa Registrada', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Pendiente ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($datos['proximos_vencer'] as $pv) {
            $promTxt = $pv['promesa_activa']
                ? ($pv['promesa_activa']['fecha_fmt'] . ' ($' . number_format($pv['promesa_activa']['monto'], 2) . ')')
                : 'Sin promesa';

            $r2[] = [
                ['v' => $pv['numero_documento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pv['cliente_codigo'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pv['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pv['fecha_vencimiento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pv['dias_para_vencer'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $promTxt, 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pv['saldo_pendiente'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Proximos a Vencer', [18, 13, 36, 14, 15, 22, 18], $r2, $m2);

        // ==========================================
        // HOJA 3: PROMESAS ACTIVAS E INCUMPLIDAS
        // ==========================================
        $r3 = [];
        $m3 = ['A1:G1', 'A2:G2'];
        $r3[] = [['v' => $emp['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r3[] = [['v' => 'AGENDA DE PROMESAS DE PAGO ACTIVAS E INCUMPLIDAS', 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r3[] = [];

        $r3[] = [
            ['v' => 'Estado', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Fecha Prometida', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Canal / Contacto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Observaciones', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto Prometido ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($datos['promesas_incumplidas'] as $pi) {
            $r3[] = [
                ['v' => "INCUMPLIDA ({$pi['dias_atraso']}d)", 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pi['fecha_promesa'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pi['numero_documento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pi['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => trim($pi['canal'] . ($pi['contacto_cliente'] ? ' - ' . $pi['contacto_cliente'] : '')), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pi['observaciones'] ?: '-', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pi['monto_prometido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        foreach ($datos['promesas_agenda'] as $pa) {
            $r3[] = [
                ['v' => 'VIGENTE', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pa['fecha_promesa'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pa['numero_documento'], 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $pa['cliente_nombre'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => trim($pa['canal'] . ($pa['contacto_cliente'] ? ' - ' . $pa['contacto_cliente'] : '')), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pa['observaciones'] ?: '-', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $pa['monto_prometido'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Agenda Promesas', [18, 15, 18, 36, 26, 32, 18], $r3, $m3);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Proyeccion_CashFlow_CxC_' . now()->format('Ymd') . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
