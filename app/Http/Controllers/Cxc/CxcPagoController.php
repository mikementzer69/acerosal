<?php

namespace App\Http\Controllers\Cxc;

use App\Http\Controllers\Controller;
use App\Models\Cxc\CxcCuenta;
use App\Models\Cxc\CxcPago;
use App\Models\Cxc\CxcPagoDetalle;
use App\Models\Inventario\Cliente;
use App\Services\Cxc\CxcService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class CxcPagoController extends Controller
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
     * Historial y Reporte de Recibos de Cobro.
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $reporte = $this->cxcService->construirReporteCobros($request->all(), $idEmpresa);
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $formasPago = CxcPago::FORMAS_PAGO;

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $coleccionPagos = $reporte['pagos'];
        $slice = $coleccionPagos->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $pagosPaginados = new LengthAwarePaginator(
            $slice,
            $coleccionPagos->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('cxc.pagos.index', compact('reporte', 'pagosPaginados', 'perPage', 'clientes', 'formasPago'));
    }

    /**
     * Pantalla de Caja de Cobros / Nuevo Recibo (Individual o Multi-Factura FIFO).
     */
    public function create(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $formasPago = CxcPago::FORMAS_PAGO;
        $tiposAplicacion = CxcPagoDetalle::TIPOS_APLICACION;
        $reciboSugerido = $this->cxcService->generarSiguienteNumeroRecibo($idEmpresa);

        $cuentasBancarias = \Illuminate\Support\Facades\Schema::hasTable('bancos_cuentas')
            ? \App\Models\Bancos\BancoCuenta::where('id_empresa', $idEmpresa)
                ->where('activa', 1)
                ->orderByRaw("CASE WHEN tipo_cuenta IN ('CORRIENTE','AHORRO') THEN 0 ELSE 1 END")
                ->orderBy('nombre_banco')
                ->get()
            : collect();

        $idCxcPreseleccionada = null;
        $idClientePreseleccionado = $request->filled('id_cliente') ? (int) $request->id_cliente : null;

        if ($request->filled('id_cxc')) {
            $cuentaRef = CxcCuenta::where('id_empresa', $idEmpresa)->find((int) $request->id_cxc);
            if ($cuentaRef) {
                $idCxcPreseleccionada = (int) $cuentaRef->id_cxc;
                $idClientePreseleccionado = (int) $cuentaRef->id_cliente;
            }
        }

        return view('cxc.pagos.create', compact(
            'clientes',
            'formasPago',
            'tiposAplicacion',
            'reciboSugerido',
            'cuentasBancarias',
            'idClientePreseleccionado',
            'idCxcPreseleccionada'
        ));
    }

    /**
     * Procesa y aplica un Recibo de Cobro a una o varias facturas.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_cliente'                     => 'required|integer|exists:clientes,id_cliente',
            'fecha_pago'                     => 'required|date',
            'forma_pago'                     => 'required|string|max:10',
            'id_cuenta_bancaria'             => 'nullable|integer',
            'banco'                          => 'nullable|string|max:100',
            'referencia'                     => 'nullable|string|max:100',
            'observaciones'                  => 'nullable|string|max:500',
            'aplicaciones'                   => 'required|array|min:1',
            'aplicaciones.*.id_cxc'          => 'required|integer',
            'aplicaciones.*.monto_aplicado'  => 'nullable|numeric|min:0',
            'aplicaciones.*.tipo_aplicacion' => 'nullable|string|in:ABONO,RETENCION_1_IVA,DESCUENTO',
        ]);

        try {
            $pago = $this->cxcService->registrarPago(
                $request->only(['id_cliente', 'fecha_pago', 'forma_pago', 'id_cuenta_bancaria', 'banco', 'referencia', 'observaciones', 'numero_recibo']),
                $request->input('aplicaciones', []),
                $this->idEmpresa(),
                $this->idUsuario()
            );

            $asiento = app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->registrarDesdeCxcPago($pago);
            $msgAsiento = $asiento ? " | Partida Borrador: {$asiento->numero_partida}" : '';

            return redirect()
                ->route('cxc.pagos.show', $pago->id_pago)
                ->with('success', "Recibo {$pago->numero_recibo} registrado exitosamente por \$" . number_format($pago->monto_total, 2) . '.' . $msgAsiento);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Ficha de un Recibo de Cobro con detalle de aplicación y opciones de PDF / Anulación.
     */
    public function show($id)
    {
        $idEmpresa = $this->idEmpresa();
        $pago = CxcPago::with(['cliente', 'usuario', 'anulador', 'detalles.cuenta', 'cuentaBancaria', 'movimientoBanco', 'remesa'])
            ->where('id_empresa', $idEmpresa)
            ->findOrFail($id);

        $empresa = $this->cxcService->obtenerDatosEmpresa($idEmpresa);
        $saldoActualCliente = $this->cxcService->obtenerSaldoCliente((int) $pago->id_cliente, $idEmpresa);

        return view('cxc.pagos.show', compact('pago', 'empresa', 'saldoActualCliente'));
    }

    /**
     * Descarga / visualiza el Recibo de Caja en PDF.
     */
    public function reciboPdf($id)
    {
        $idEmpresa = $this->idEmpresa();
        $pago = CxcPago::with(['cliente', 'usuario', 'anulador', 'detalles.cuenta', 'cuentaBancaria', 'movimientoBanco', 'remesa'])
            ->where('id_empresa', $idEmpresa)
            ->findOrFail($id);

        $empresa = $this->cxcService->obtenerDatosEmpresa($idEmpresa);
        $saldoActualCliente = $this->cxcService->obtenerSaldoCliente((int) $pago->id_cliente, $idEmpresa);

        $filename = "Recibo_Cobro_{$pago->numero_recibo}.pdf";

        return Pdf::loadView('cxc.pdf.recibo_pago', compact('pago', 'empresa', 'saldoActualCliente'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download($filename);
    }

    /**
     * Anula un Recibo de Cobro restaurando los saldos de las facturas asociadas.
     */
    public function anular(Request $request, $id)
    {
        $request->validate([
            'motivo_anulacion' => 'required|string|min:5|max:255',
        ], [
            'motivo_anulacion.required' => 'El motivo de anulación es obligatorio.',
            'motivo_anulacion.min'      => 'Describa el motivo con al menos 5 caracteres.',
        ]);

        try {
            $pago = $this->cxcService->anularPago(
                (int) $id,
                $request->motivo_anulacion,
                $this->idEmpresa(),
                $this->idUsuario()
            );

            app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->anularAsiento(
                $pago->id_asiento ? (int) $pago->id_asiento : null,
                $this->idEmpresa(),
                $request->motivo_anulacion
            );

            return redirect()
                ->route('cxc.pagos.show', $pago->id_pago)
                ->with('success', "Recibo {$pago->numero_recibo} anulado. Los saldos de las facturas han sido restablecidos.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Exporta el Reporte de Cobros del período en PDF.
     */
    public function exportPdf(Request $request)
    {
        $reporte = $this->cxcService->construirReporteCobros($request->all(), $this->idEmpresa());
        $fIni = str_replace('-', '', $reporte['filtros']['fecha_inicio']);
        $fFin = str_replace('-', '', $reporte['filtros']['fecha_fin']);

        return Pdf::loadView('cxc.pdf.reporte_cobros', compact('reporte'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download("Reporte_Cobros_CxC_{$fIni}_{$fFin}.pdf");
    }

    /**
     * Exporta el Reporte de Cobros del período en Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $reporte = $this->cxcService->construirReporteCobros($request->all(), $this->idEmpresa());
        $exporter = new SimpleXlsxExporter();

        $empresa = $reporte['empresa'];
        $f = $reporte['filtros'];
        $rows = [];
        $merges = ['A1:H1', 'A2:H2', 'A3:H3'];

        $rows[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $rows[] = [['v' => "REPORTE DE COBROS Y RECIBOS DE CAJA ({$f['fecha_inicio_fmt']} AL {$f['fecha_fin_fmt']})", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $rows[] = [['v' => "Generado el: {$reporte['generado_hora']} | Valores en USD", 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $rows[] = [];

        $rows[] = [
            ['v' => 'Recibo N°', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Fecha Pago', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Código', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Forma de Pago', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Banco / Referencia', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Facturas Aplicadas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto Cobrado ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($reporte['pagos'] as $p) {
            $docs = $p->detalles->map(fn($d) => $d->cuenta?->numero_documento ?: ('#' . $d->id_cxc))->implode(', ');
            $refFull = trim(($p->banco ? $p->banco . ' ' : '') . ($p->referencia ?? ''));
            $reciboLbl = $p->numero_recibo . ($p->estado === 'ANULADO' ? ' (ANULADO)' : '');
            $montoVal = $p->estado === 'ANULADO' ? 0.00 : round((float) $p->monto_total, 2);

            $rows[] = [
                ['v' => $reciboLbl, 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p->fecha_pago?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p->cliente?->codigo ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $p->cliente?->nombre ?? '', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $p->forma_pago_texto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $refFull ?: '-', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $docs, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $montoVal, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $totRow = count($rows) + 1;
        $rows[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTAL COBRADO EN EL PERÍODO', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $reporte['totales']['total_cobrado'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $merges[] = "A{$totRow}:G{$totRow}";

        $rows[] = [];
        $secRow = count($rows) + 1;
        $rows[] = [
            ['v' => 'RESUMEN POR FORMA DE PAGO', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_SECTION_HDR],
        ];
        $merges[] = "A{$secRow}:C{$secRow}";

        $rows[] = [
            ['v' => 'Forma de Pago', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Recibos', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto Total ($)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($reporte['resumen_formas'] as $rf) {
            $rows[] = [
                ['v' => $rf['etiqueta'], 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $rf['cantidad'], 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
                ['v' => $rf['monto'], 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Cobros CxC', [16, 13, 13, 36, 28, 22, 28, 16], $rows, $merges);

        $fIni = str_replace('-', '', $f['fecha_inicio']);
        $fFin = str_replace('-', '', $f['fecha_fin']);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"Reporte_Cobros_CxC_{$fIni}_{$fFin}.xlsx\"",
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
