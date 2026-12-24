<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoMovimiento;
use App\Services\Bancos\BancoService;
use App\Services\Cxc\CxcService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BancoMovimientoController extends Controller
{
    protected BancoService $bancoService;

    public function __construct(BancoService $bancoService)
    {
        $this->bancoService = $bancoService;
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
     * Libro Auxiliar de Bancos y Caja (con filtros, paginación y modales de registro).
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();

        $cuentas = BancoCuenta::with('chequeraActiva')
            ->where('id_empresa', $idEmpresa)
            ->orderByRaw("CASE WHEN tipo_cuenta IN ('CORRIENTE','AHORRO') THEN 0 ELSE 1 END")
            ->orderBy('nombre_banco')
            ->get();

        $query = $this->construirQueryMovimientos($request, $idEmpresa);

        // Totales de los movimientos filtrados (solo aplicados)
        $totalesQuery = clone $query;
        $totales = $totalesQuery->where('estado', 'APLICADO')
            ->selectRaw("
                COALESCE(SUM(CASE WHEN tipo = 'INGRESO' THEN monto ELSE 0 END), 0) as ingresos,
                COALESCE(SUM(CASE WHEN tipo = 'EGRESO' THEN monto ELSE 0 END), 0) as egresos,
                COUNT(*) as cantidad
            ")
            ->first();

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 25;
        $movimientos = $query->orderBy('fecha', 'desc')
            ->orderBy('id_movimiento', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $cuentaSeleccionada = $request->filled('id_cuenta_bancaria')
            ? $cuentas->firstWhere('id_cuenta_bancaria', (int) $request->id_cuenta_bancaria)
            : null;

        $subtipos = BancoMovimiento::SUBTIPOS;

        return view('bancos.movimientos.index', compact(
            'cuentas',
            'cuentaSeleccionada',
            'movimientos',
            'totales',
            'subtipos',
            'perPage'
        ));
    }

    /**
     * Registra un movimiento manual (Ingreso, Egreso, Cheque, Comisión, Gasto Directo, Nota Débito/Crédito).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cuenta_bancaria'  => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria',
            'fecha'               => 'required|date',
            'tipo'                => 'required|in:INGRESO,EGRESO',
            'subtipo'             => 'required|string|max:35',
            'numero_documento'    => 'nullable|string|max:60',
            'beneficiario_origen' => 'nullable|string|max:180',
            'concepto'            => 'required|string|max:400',
            'monto'               => 'required|numeric|min:0.01',
        ]);

        $validated['origen_modulo'] = 'MANUAL';

        try {
            $mov = $this->bancoService->registrarMovimiento($validated, $this->idEmpresa(), $this->idUsuario());
            $asiento = app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->registrarDesdeBancoMovimiento($mov);
            $msgAsiento = $asiento ? " | Partida Borrador: {$asiento->numero_partida}" : '';
            return back()->with(
                'success',
                "Movimiento ({$mov->tipo}) registrado por \$" . number_format($mov->monto, 2)
                . ($mov->numero_documento ? " [Doc: {$mov->numero_documento}]" : '') . '.' . $msgAsiento
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Registra un Traspaso / Transferencia entre cuentas propias.
     */
    public function storeTraspaso(Request $request)
    {
        $validated = $request->validate([
            'id_cuenta_origen'  => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria',
            'id_cuenta_destino' => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria|different:id_cuenta_origen',
            'fecha'             => 'required|date',
            'monto'             => 'required|numeric|min:0.01',
            'referencia'        => 'nullable|string|max:60',
            'concepto'          => 'nullable|string|max:250',
        ]);

        try {
            $res = $this->bancoService->registrarTraspaso($validated, $this->idEmpresa(), $this->idUsuario());
            $asiento = app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->registrarDesdeTraspaso($res['egreso'], $res['ingreso']);
            $msgAsiento = $asiento ? " | Partida Borrador: {$asiento->numero_partida}" : '';
            return back()->with(
                'success',
                'Traspaso entre cuentas registrado correctamente por $' . number_format($res['egreso']->monto, 2) . '.' . $msgAsiento
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Actualiza el estado de un cheque emitido (EMITIDO -> ENTREGADO -> COBRADO).
     */
    public function actualizarCheque(Request $request, $id)
    {
        $request->validate([
            'estado_cheque' => 'required|in:EMITIDO,ENTREGADO,COBRADO',
        ]);

        try {
            $mov = $this->bancoService->actualizarEstadoCheque((int) $id, $request->estado_cheque, $this->idEmpresa());
            return back()->with('success', "Cheque {$mov->numero_documento} actualizado a estado {$mov->estado_cheque}.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Anula un movimiento bancario (si no está conciliado ni proviene de CxC/CxP).
     */
    public function anular(Request $request, $id)
    {
        $request->validate([
            'motivo_anulacion' => 'required|string|min:5|max:255',
        ]);

        try {
            $mov = $this->bancoService->anularMovimiento(
                (int) $id,
                $request->motivo_anulacion,
                $this->idEmpresa(),
                $this->idUsuario(),
                false
            );
            if (is_object($mov) && !empty($mov->id_asiento)) {
                app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->anularAsiento(
                    (int) $mov->id_asiento,
                    $this->idEmpresa(),
                    $request->motivo_anulacion
                );
            }
            return back()->with('success', 'Movimiento anulado y saldo bancario recalculado correctamente.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Exporta el Libro Auxiliar de Bancos filtrado a Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $movs = $this->construirQueryMovimientos($request, $idEmpresa)
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        $exporter = new SimpleXlsxExporter();
        $rows = [];
        $merges = ['A1:J1', 'A2:J2'];
        $rows[] = [['v' => 'LIBRO AUXILIAR DE BANCOS Y CAJA — ERP ACEROSAL', 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $rows[] = [['v' => 'Generado: ' . now()->format('d/m/Y H:i') . ' | Total registros: ' . $movs->count(), 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $rows[] = [];
        $rows[] = [
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cuenta Bancaria / Caja', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'N° Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Subtipo / Origen', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Beneficiario / Cliente', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Concepto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Ingreso (+)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Egreso (-)', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Saldo Posterior', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Estado', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        $sumIng = 0.00;
        $sumEgr = 0.00;
        foreach ($movs as $m) {
            $ing = ($m->tipo === 'INGRESO' && $m->estado === 'APLICADO') ? (float) $m->monto : 0.00;
            $egr = ($m->tipo === 'EGRESO' && $m->estado === 'APLICADO') ? (float) $m->monto : 0.00;
            $sumIng = round($sumIng + $ing, 2);
            $sumEgr = round($sumEgr + $egr, 2);

            $rows[] = [
                ['v' => $m->fecha?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => ($m->cuentaBancaria?->nombre_banco ?? '') . ' (' . ($m->cuentaBancaria?->numero_cuenta ?? '') . ')', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($m->numero_documento ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->subtipo_texto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($m->beneficiario_origen ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) $m->concepto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => $ing, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $egr, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => (float) $m->saldo_posterior, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
                ['v' => $m->estado . ($m->estado_cheque ? " ({$m->estado_cheque})" : ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ];
        }

        $tRow = count($rows) + 1;
        $rows[] = [
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'TOTALES APLICADOS', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => $sumIng, 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => $sumEgr, 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => round($sumIng - $sumEgr, 2), 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
        ];
        $merges[] = "A{$tRow}:F{$tRow}";

        $exporter->addSheet('Libro Bancos', [13, 28, 18, 22, 26, 40, 15, 15, 16, 16], $rows, $merges);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Libro_Bancos_' . now()->format('Ymd') . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Exporta el Libro Auxiliar de Bancos filtrado a PDF horizontal.
     */
    public function exportPdf(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $movimientos = $this->construirQueryMovimientos($request, $idEmpresa)
            ->orderBy('fecha', 'asc')
            ->orderBy('id_movimiento', 'asc')
            ->get();

        $cuentaSeleccionada = $request->filled('id_cuenta_bancaria')
            ? BancoCuenta::where('id_empresa', $idEmpresa)->find((int) $request->id_cuenta_bancaria)
            : null;

        $empresa = app(CxcService::class)->obtenerDatosEmpresa($idEmpresa);

        return Pdf::loadView('bancos.pdf.libro_bancos', compact('movimientos', 'cuentaSeleccionada', 'empresa'))
            ->setPaper('letter', 'landscape')
            ->setOption('isPhpEnabled', true)
            ->download('Libro_Bancos_' . now()->format('Ymd') . '.pdf');
    }

    protected function construirQueryMovimientos(Request $request, int $idEmpresa)
    {
        $query = BancoMovimiento::with(['cuentaBancaria', 'usuario'])
            ->where('id_empresa', $idEmpresa);

        if ($request->filled('id_cuenta_bancaria')) {
            $query->where('id_cuenta_bancaria', (int) $request->id_cuenta_bancaria);
        }
        if ($request->filled('tipo') && in_array(strtoupper($request->tipo), ['INGRESO', 'EGRESO'], true)) {
            $query->where('tipo', strtoupper($request->tipo));
        }
        if ($request->filled('subtipo')) {
            $query->where('subtipo', strtoupper(trim((string) $request->subtipo)));
        }
        if ($request->filled('origen_modulo')) {
            $query->where('origen_modulo', strtoupper(trim((string) $request->origen_modulo)));
        }
        if ($request->filled('estado') && in_array(strtoupper($request->estado), ['APLICADO', 'ANULADO'], true)) {
            $query->where('estado', strtoupper($request->estado));
        }
        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha', '<=', $request->fecha_fin);
        }
        if ($request->filled('busqueda')) {
            $b = trim((string) $request->busqueda);
            $query->where(function ($q) use ($b) {
                $q->where('numero_documento', 'LIKE', "%{$b}%")
                  ->orWhere('beneficiario_origen', 'LIKE', "%{$b}%")
                  ->orWhere('concepto', 'LIKE', "%{$b}%");
            });
        }

        return $query;
    }
}
