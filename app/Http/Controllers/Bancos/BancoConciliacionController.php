<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Models\Bancos\BancoConciliacion;
use App\Models\Bancos\BancoCuenta;
use App\Services\Bancos\BancoConciliacionService;
use App\Services\Cxc\CxcService;
use App\Services\SimpleXlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BancoConciliacionController extends Controller
{
    protected BancoConciliacionService $concService;
    protected CxcService $cxcService;

    public function __construct(BancoConciliacionService $concService, CxcService $cxcService)
    {
        $this->concService = $concService;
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
     * Pantalla principal de Conciliación Bancaria (selector de cuenta/mes + cruce + cierre).
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();

        $cuentas = BancoCuenta::where('id_empresa', $idEmpresa)
            ->where('activa', 1)
            ->orderByRaw("CASE WHEN tipo_cuenta IN ('CORRIENTE','AHORRO') THEN 0 ELSE 1 END")
            ->orderBy('nombre_banco')
            ->get();

        $anio = (int) $request->input('anio', now()->year);
        $mes = (int) $request->input('mes', now()->month);
        if ($mes < 1 || $mes > 12) {
            $mes = (int) now()->month;
        }
        if ($anio < 2000 || $anio > 2100) {
            $anio = (int) now()->year;
        }

        $idCuenta = $request->filled('id_cuenta_bancaria')
            ? (int) $request->id_cuenta_bancaria
            : ($cuentas->first()?->id_cuenta_bancaria);

        $estado = null;
        if ($idCuenta) {
            $estado = $this->concService->obtenerEstadoConciliacion(
                $idCuenta,
                $anio,
                $mes,
                $idEmpresa,
                $this->idUsuario()
            );
        }

        $resultadoExtracto = session('conciliacion_extracto_resultado');

        $mesesNombres = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return view('bancos.conciliacion.index', compact(
            'cuentas',
            'idCuenta',
            'anio',
            'mes',
            'mesesNombres',
            'estado',
            'resultadoExtracto'
        ));
    }

    /**
     * Guarda el saldo según extracto y las marcas de movimientos conciliados.
     */
    public function guardarBorrador(Request $request)
    {
        $validated = $request->validate([
            'id_conciliacion'      => 'required|integer|exists:bancos_conciliaciones,id_conciliacion',
            'saldo_banco_extracto' => 'required|numeric',
            'ids_conciliados'      => 'nullable|array',
            'ids_conciliados.*'    => 'integer',
            'observaciones'        => 'nullable|string|max:500',
        ]);

        try {
            $conc = $this->concService->guardarBorrador(
                (int) $validated['id_conciliacion'],
                (float) $validated['saldo_banco_extracto'],
                (array) ($validated['ids_conciliados'] ?? []),
                $validated['observaciones'] ?? null,
                $this->idEmpresa()
            );

            $difTxt = abs($conc->diferencia) <= 0.01
                ? '¡Conciliación cuadrada ($0.00)! Ya puede cerrarla.'
                : 'Diferencia pendiente: $' . number_format($conc->diferencia, 2) . '.';

            return redirect()->route('bancos.conciliacion.index', [
                'id_cuenta_bancaria' => $conc->id_cuenta_bancaria,
                'anio'               => $conc->anio,
                'mes'                => $conc->mes,
            ])->with('success', "Avance guardado correctamente. {$difTxt}");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Sube un extracto bancario (.xlsx o .csv), realiza cruce automático y aplica coincidencias.
     */
    public function importarExtracto(Request $request)
    {
        $request->validate([
            'id_conciliacion' => 'required|integer|exists:bancos_conciliaciones,id_conciliacion',
            'archivo_extracto'=> 'required|file|max:10240',
        ]);

        $file = $request->file('archivo_extracto');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
            return back()->with('error', "Formato no soportado (.{$ext}). Suba un extracto en .xlsx o .csv.");
        }

        $conc = BancoConciliacion::where('id_empresa', $this->idEmpresa())
            ->findOrFail((int) $request->id_conciliacion);

        try {
            $res = $this->concService->cruzarExtractoArchivo(
                $file->getRealPath(),
                $ext,
                (int) $conc->id_conciliacion,
                $this->idEmpresa()
            );

            // Auto-guardar coincidencias detectadas si la conciliación está en BORRADOR
            if ($conc->estado === 'BORRADOR' && (!empty($res['matched_ids']) || $res['saldo_final_detectado'] !== null)) {
                $yaMarcados = $conc->movimientos()->pluck('id_movimiento')->all();
                $combinados = array_values(array_unique(array_merge($yaMarcados, $res['matched_ids'])));
                $saldoSug = $res['saldo_final_detectado'] !== null ? $res['saldo_final_detectado'] : $conc->saldo_banco_extracto;

                $this->concService->guardarBorrador(
                    (int) $conc->id_conciliacion,
                    (float) $saldoSug,
                    $combinados,
                    $conc->observaciones,
                    $this->idEmpresa()
                );
            }

            return redirect()->route('bancos.conciliacion.index', [
                'id_cuenta_bancaria' => $conc->id_cuenta_bancaria,
                'anio'               => $conc->anio,
                'mes'                => $conc->mes,
            ])
                ->with('conciliacion_extracto_resultado', $res)
                ->with(
                    'success',
                    "Extracto analizado ({$res['total_filas_extracto']} filas): {$res['matched_count']} movimiento(s) conciliados automáticamente y "
                    . count($res['sin_registro_erp']) . ' partida(s) del banco pendientes de registrar en ERP.'
                );
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo leer el extracto: ' . $e->getMessage());
        }
    }

    /**
     * Registra en 1 clic una comisión, interés o cargo/abono detectado en el extracto y lo concilia.
     */
    public function registrarAjusteRapido(Request $request)
    {
        $validated = $request->validate([
            'id_conciliacion'  => 'required|integer|exists:bancos_conciliaciones,id_conciliacion',
            'fecha'            => 'required|date',
            'tipo'             => 'required|in:INGRESO,EGRESO',
            'subtipo'          => 'required|string|max:35',
            'numero_documento' => 'nullable|string|max:60',
            'concepto'         => 'required|string|max:400',
            'monto'            => 'required|numeric|min:0.01',
        ]);

        try {
            $mov = $this->concService->registrarAjusteRapido(
                (int) $validated['id_conciliacion'],
                $validated,
                $this->idEmpresa(),
                $this->idUsuario()
            );

            $conc = BancoConciliacion::findOrFail((int) $validated['id_conciliacion']);

            return redirect()->route('bancos.conciliacion.index', [
                'id_cuenta_bancaria' => $conc->id_cuenta_bancaria,
                'anio'               => $conc->anio,
                'mes'                => $conc->mes,
            ])->with('success', "Ajuste bancario registrado y conciliado automáticamente por \$" . number_format($mov->monto, 2) . '.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Cierra oficialmente la conciliación bancaria (diferencia = $0.00).
     */
    public function cerrar($id)
    {
        try {
            $conc = $this->concService->cerrarConciliacion((int) $id, $this->idEmpresa(), $this->idUsuario());
            return redirect()->route('bancos.conciliacion.index', [
                'id_cuenta_bancaria' => $conc->id_cuenta_bancaria,
                'anio'               => $conc->anio,
                'mes'                => $conc->mes,
            ])->with('success', "Conciliación de {$conc->periodo_texto} CERRADA oficialmente.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reabre una conciliación cerrada.
     */
    public function reabrir($id)
    {
        try {
            $conc = $this->concService->reabrirConciliacion((int) $id, $this->idEmpresa());
            return redirect()->route('bancos.conciliacion.index', [
                'id_cuenta_bancaria' => $conc->id_cuenta_bancaria,
                'anio'               => $conc->anio,
                'mes'                => $conc->mes,
            ])->with('success', "Conciliación de {$conc->periodo_texto} reabierta en estado BORRADOR.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Genera el Acta de Conciliación Bancaria en PDF (imprimible para firma y archivo contable).
     */
    public function exportPdf($id)
    {
        $idEmpresa = $this->idEmpresa();
        $conc = BancoConciliacion::where('id_empresa', $idEmpresa)->findOrFail((int) $id);
        $estado = $this->concService->obtenerEstadoConciliacion(
            (int) $conc->id_cuenta_bancaria,
            (int) $conc->anio,
            (int) $conc->mes,
            $idEmpresa
        );
        $empresa = $this->cxcService->obtenerDatosEmpresa($idEmpresa);

        return Pdf::loadView('bancos.pdf.conciliacion', compact('estado', 'empresa'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download('Conciliacion_Bancaria_' . $conc->anio . '_' . str_pad((string) $conc->mes, 2, '0', STR_PAD_LEFT) . '.pdf');
    }

    /**
     * Exporta la Conciliación Bancaria a Excel (.xlsx) con 2 hojas (Resumen + Detalle en Tránsito y Conciliados).
     */
    public function exportExcel($id)
    {
        $idEmpresa = $this->idEmpresa();
        $conc = BancoConciliacion::where('id_empresa', $idEmpresa)->findOrFail((int) $id);
        $estado = $this->concService->obtenerEstadoConciliacion(
            (int) $conc->id_cuenta_bancaria,
            (int) $conc->anio,
            (int) $conc->mes,
            $idEmpresa
        );
        $empresa = $this->cxcService->obtenerDatosEmpresa($idEmpresa);
        $cta = $estado['cuenta'];

        $exporter = new SimpleXlsxExporter();

        // HOJA 1: Resumen de Conciliación
        $r1 = [];
        $m1 = ['A1:D1', 'A2:D2', 'A3:D3'];
        $r1[] = [['v' => $empresa['nombre'], 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r1[] = [['v' => "ACTA DE CONCILIACIÓN BANCARIA — {$conc->periodo_texto} (Al {$conc->fecha_corte->format('d/m/Y')})", 's' => SimpleXlsxExporter::STYLE_SUBTITLE]];
        $r1[] = [['v' => "Cuenta: {$cta->nombre_banco} | N° {$cta->numero_cuenta} ({$cta->tipo_texto}) | Estado: {$conc->estado}", 's' => SimpleXlsxExporter::STYLE_NORMAL]];
        $r1[] = [];
        $r1[] = [
            ['v' => 'Concepto de Conciliación', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Cant. Partidas', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Signo', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];
        $r1[] = [
            ['v' => 'Saldo Final según Estado de Cuenta del Banco', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => '=', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => (float) $conc->saldo_banco_extracto, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r1[] = [
            ['v' => 'Más: Depósitos / Ingresos en Tránsito', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => count($estado['depositos_transito']), 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
            ['v' => '(+)', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => (float) $conc->depositos_transito, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r1[] = [
            ['v' => 'Menos: Cheques / Egresos en Tránsito', 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
            ['v' => count($estado['cheques_transito']), 's' => SimpleXlsxExporter::STYLE_TD_INT, 't' => 'n'],
            ['v' => '(-)', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
            ['v' => (float) $conc->cheques_transito, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
        ];
        $r1[] = [
            ['v' => 'SALDO CONCILIADO (SEGÚN BANCO AJUSTADO)', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '=', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => (float) $estado['saldo_banco_ajustado'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $r1[] = [
            ['v' => 'SALDO SEGÚN LIBRO AUXILIAR DEL ERP AL CORTE', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '=', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => (float) $estado['saldo_libros_corte'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];
        $r1[] = [
            ['v' => 'DIFERENCIA POR CONCILIAR', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => '', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => 'Δ', 's' => SimpleXlsxExporter::STYLE_TOTAL_LABEL],
            ['v' => (float) $estado['diferencia'], 's' => SimpleXlsxExporter::STYLE_TOTAL_CURR, 't' => 'n'],
        ];

        $exporter->addSheet('Resumen Conciliacion', [46, 15, 10, 20], $r1, $m1);

        // HOJA 2: Partidas en Tránsito y Conciliadas
        $r2 = [];
        $m2 = ['A1:G1'];
        $r2[] = [['v' => "DETALLE DE PARTIDAS — {$cta->nombre_banco} ({$conc->periodo_texto})", 's' => SimpleXlsxExporter::STYLE_TITLE]];
        $r2[] = [];
        $r2[] = [
            ['v' => 'Clasificación', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Fecha', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Documento', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Tipo', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Beneficiario / Origen', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Concepto', 's' => SimpleXlsxExporter::STYLE_TH],
            ['v' => 'Monto (USD)', 's' => SimpleXlsxExporter::STYLE_TH],
        ];

        foreach ($estado['cheques_transito'] as $m) {
            $r2[] = [
                ['v' => 'EN TRÁNSITO (EGRESO)', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->fecha?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (string) ($m->numero_documento ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->subtipo_texto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($m->beneficiario_origen ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) $m->concepto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (float) $m->monto, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }
        foreach ($estado['depositos_transito'] as $m) {
            $r2[] = [
                ['v' => 'EN TRÁNSITO (INGRESO)', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->fecha?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (string) ($m->numero_documento ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->subtipo_texto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($m->beneficiario_origen ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) $m->concepto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (float) $m->monto, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }
        foreach ($estado['conciliados'] as $m) {
            $r2[] = [
                ['v' => 'CONCILIADO', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->fecha?->format('d/m/Y') ?? '', 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => (string) ($m->numero_documento ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_CENTER],
                ['v' => $m->subtipo_texto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) ($m->beneficiario_origen ?? ''), 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (string) $m->concepto, 's' => SimpleXlsxExporter::STYLE_TD_LEFT],
                ['v' => (float) $m->monto, 's' => SimpleXlsxExporter::STYLE_TD_CURRENCY, 't' => 'n'],
            ];
        }

        $exporter->addSheet('Detalle Partidas', [22, 13, 18, 22, 26, 40, 16], $r2, $m2);

        return response($exporter->generateBinary(), 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Conciliacion_Bancaria_' . $conc->anio . '_' . str_pad((string) $conc->mes, 2, '0', STR_PAD_LEFT) . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }
}
