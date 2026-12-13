<?php

namespace App\Http\Controllers\Cxc;

use App\Http\Controllers\Controller;
use App\Models\Cxc\CxcCuenta;
use App\Models\Cxc\CxcPago;
use App\Models\Inventario\Cliente;
use App\Services\Cxc\CxcService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CxcController extends Controller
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
     * Panel Principal de Cartera y Dashboard de Cuentas por Cobrar.
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $hoy = now()->toDateString();

        // KPIs globales de la empresa activa
        $cuentasAbiertas = CxcCuenta::where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->get(['id_cxc', 'id_cliente', 'fecha_vencimiento', 'saldo_pendiente']);

        $carteraTotal = 0.00;
        $carteraVencida = 0.00;
        $docsVencidos = 0;
        $clientesConMora = [];

        foreach ($cuentasAbiertas as $ca) {
            $saldo = round((float) $ca->saldo_pendiente, 2);
            $carteraTotal += $saldo;
            if ($ca->fecha_vencimiento && $ca->fecha_vencimiento->toDateString() < $hoy) {
                $carteraVencida += $saldo;
                $docsVencidos++;
                $clientesConMora[$ca->id_cliente] = true;
            }
        }

        $cobradoMes = (float) CxcPago::where('id_empresa', $idEmpresa)
            ->where('estado', 'APLICADO')
            ->whereBetween('fecha_pago', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('monto_total');

        $kpis = [
            'cartera_total'      => round($carteraTotal, 2),
            'cartera_vigente'    => round(max(0, $carteraTotal - $carteraVencida), 2),
            'cartera_vencida'    => round($carteraVencida, 2),
            'docs_abiertos'      => $cuentasAbiertas->count(),
            'docs_vencidos'      => $docsVencidos,
            'clientes_mora'      => count($clientesConMora),
            'cobrado_mes'        => round($cobradoMes, 2),
            'porcentaje_vencida' => $carteraTotal > 0 ? round(($carteraVencida / $carteraTotal) * 100, 1) : 0.0,
        ];

        // Filtros de listado
        $estadoFiltro = strtoupper(trim((string) $request->input('estado', 'ABIERTAS')));
        $query = CxcCuenta::with(['cliente', 'vendedor', 'promesasActivas'])
            ->where('id_empresa', $idEmpresa);

        if ($estadoFiltro === 'ABIERTAS') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                  ->where('saldo_pendiente', '>', 0.004);
        } elseif ($estadoFiltro === 'VENCIDAS') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                  ->where('saldo_pendiente', '>', 0.004)
                  ->whereDate('fecha_vencimiento', '<', $hoy);
        } elseif ($estadoFiltro === 'AL_DIA') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])
                  ->where('saldo_pendiente', '>', 0.004)
                  ->whereDate('fecha_vencimiento', '>=', $hoy);
        } elseif (in_array($estadoFiltro, ['PENDIENTE', 'PARCIAL', 'PAGADA', 'ANULADA'], true)) {
            $query->where('estado', $estadoFiltro);
        }

        if ($request->filled('id_cliente')) {
            $query->where('id_cliente', (int) $request->id_cliente);
        }

        if ($request->filled('id_vendedor')) {
            $query->where('id_vendedor', (int) $request->id_vendedor);
        }

        if ($request->filled('tipo_dte')) {
            $query->where('tipo_dte', trim((string) $request->tipo_dte));
        }

        if ($request->filled('busqueda')) {
            $busq = trim((string) $request->busqueda);
            $query->where(function ($q) use ($busq) {
                $q->where('numero_documento', 'LIKE', "%{$busq}%")
                  ->orWhere('dte_numero_control', 'LIKE', "%{$busq}%")
                  ->orWhere('dte_codigo_generacion', 'LIKE', "%{$busq}%")
                  ->orWhereHas('cliente', function ($qc) use ($busq) {
                      $qc->where('nombre', 'LIKE', "%{$busq}%")
                         ->orWhere('codigo', 'LIKE', "%{$busq}%")
                         ->orWhere('nit', 'LIKE', "%{$busq}%");
                  });
            });
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_emision', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_emision', '<=', $request->fecha_fin);
        }

        $orden = strtolower(trim((string) $request->input('orden', 'cliente_fecha')));
        if (!in_array($orden, ['cliente_fecha', 'vencimiento', 'mayor_saldo', 'emision_desc'], true)) {
            $orden = 'cliente_fecha';
        }

        if ($orden === 'cliente_fecha') {
            $query->orderBy(
                Cliente::select('nombre')->whereColumn('clientes.id_cliente', 'cxc_cuentas.id_cliente')->limit(1),
                'asc'
            )
            ->orderBy('fecha_emision', 'asc')
            ->orderBy('fecha_vencimiento', 'asc')
            ->orderBy('id_cxc', 'asc');
        } elseif ($orden === 'mayor_saldo') {
            $query->orderBy('saldo_pendiente', 'desc')
                ->orderBy('fecha_vencimiento', 'asc');
        } elseif ($orden === 'emision_desc') {
            $query->orderBy('fecha_emision', 'desc')
                ->orderBy('id_cxc', 'desc');
        } else {
            $query->orderBy('fecha_vencimiento', 'asc')
                ->orderBy('id_cxc', 'desc');
        }

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;
        $cuentas = $query->paginate($perPage)
            ->withQueryString();

        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $vendedores = DB::table('usuarios')->where('inactivo', 0)->orderBy('nombre')->get(['id_usuario', 'nombre', 'apellidos']);
        $tiposDocumento = CxcCuenta::TIPOS_DOCUMENTO;

        return view('cxc.index', compact(
            'cuentas',
            'kpis',
            'clientes',
            'vendedores',
            'tiposDocumento',
            'estadoFiltro',
            'orden',
            'perPage'
        ));
    }

    /**
     * Sincroniza ventas a crédito, notas de crédito e invalidaciones desde el API DTE.
     */
    public function sincronizarDte(Request $request)
    {
        $request->validate([
            'sync_inicio' => 'nullable|date',
            'sync_fin'    => 'nullable|date|after_or_equal:sync_inicio',
        ]);

        $fechaInicio = $request->filled('sync_inicio')
            ? Carbon::parse($request->sync_inicio)->toDateString()
            : now()->subDays(60)->toDateString();

        $fechaFin = $request->filled('sync_fin')
            ? Carbon::parse($request->sync_fin)->toDateString()
            : now()->toDateString();

        $res = $this->cxcService->sincronizarDesdeDte(
            $this->idEmpresa(),
            $fechaInicio,
            $fechaFin,
            $this->idUsuario(),
            $request->boolean('incluir_pendientes')
        );

        if (!$res['ok']) {
            return redirect()->route('cxc.index')->with('error', $res['mensaje']);
        }

        $msg = $res['mensaje'];
        if (!empty($res['alertas'])) {
            $msg .= ' Avisos: ' . implode(' | ', array_slice($res['alertas'], 0, 3));
        }

        return redirect()->route('cxc.index')->with('success', $msg);
    }

    /**
     * Formulario para registrar Saldo Inicial Histórico o Cargo Manual.
     */
    public function createCargo(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $clientes = Cliente::where('estado', '!=', 'ELIMINADO')->orderBy('nombre')->get();
        $vendedores = DB::table('usuarios')->where('inactivo', 0)->orderBy('nombre')->get(['id_usuario', 'nombre', 'apellidos']);
        $documentoSugerido = $this->cxcService->generarSiguienteDocumentoManual($idEmpresa, 'INI');
        $clientePreseleccionado = $request->filled('id_cliente') ? (int) $request->id_cliente : null;

        return view('cxc.cargos.create', compact(
            'clientes',
            'vendedores',
            'documentoSugerido',
            'clientePreseleccionado'
        ));
    }

    /**
     * Guarda un Saldo Inicial Histórico o Cargo Manual.
     */
    public function storeCargo(Request $request)
    {
        $validated = $request->validate([
            'id_cliente'         => 'required|integer|exists:clientes,id_cliente',
            'id_vendedor'        => 'nullable|integer',
            'origen'             => 'required|in:SALDO_INICIAL,MANUAL',
            'tipo_dte'           => 'required|string|max:10',
            'numero_documento'   => 'required|string|max:50',
            'dte_numero_control' => 'nullable|string|max:45',
            'fecha_emision'      => 'required|date',
            'dias_credito'       => 'nullable|integer|min:0|max:3650',
            'fecha_vencimiento'  => 'nullable|date|after_or_equal:fecha_emision',
            'monto_original'     => 'required|numeric|min:0.01',
            'saldo_pendiente'    => 'nullable|numeric|min:0.01|lte:monto_original',
            'observaciones'      => 'nullable|string|max:500',
        ], [
            'saldo_pendiente.lte' => 'El saldo pendiente actual no puede ser mayor al monto original del documento.',
        ]);

        try {
            $cuenta = $this->cxcService->registrarCargoManual(
                $validated,
                $this->idEmpresa(),
                $this->idUsuario()
            );

            return redirect()
                ->route('cxc.cuentas.show', $cuenta->id_cxc)
                ->with('success', "Documento {$cuenta->numero_documento} registrado exitosamente con saldo de \$" . number_format($cuenta->saldo_pendiente, 2) . '.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'No se pudo registrar el documento: ' . $e->getMessage());
        }
    }

    /**
     * Ficha detallada de una Factura / Cuenta por Cobrar específica.
     */
    public function showCuenta($id)
    {
        $idEmpresa = $this->idEmpresa();
        $cuenta = CxcCuenta::with([
            'cliente',
            'vendedor',
            'ordenDespacho',
            'detallesPago.pago.usuario',
            'movimientos.usuario',
            'promesas.usuario',
            'promesas.pagoCumplimiento',
        ])
            ->where('id_empresa', $idEmpresa)
            ->findOrFail($id);

        $empresa = $this->cxcService->obtenerDatosEmpresa($idEmpresa);

        return view('cxc.cuentas.show', compact('cuenta', 'empresa'));
    }

    /**
     * Anula un cargo manual o saldo inicial (si no posee recibos activos).
     */
    public function anularCuenta(Request $request, $id)
    {
        $request->validate([
            'motivo_anulacion' => 'required|string|min:5|max:255',
        ], [
            'motivo_anulacion.required' => 'Debe indicar el motivo de la anulación.',
            'motivo_anulacion.min'      => 'El motivo debe tener al menos 5 caracteres.',
        ]);

        try {
            $cuenta = $this->cxcService->anularCuentaManual(
                (int) $id,
                $request->motivo_anulacion,
                $this->idEmpresa(),
                $this->idUsuario()
            );

            return redirect()
                ->route('cxc.cuentas.show', $cuenta->id_cxc)
                ->with('success', "El documento {$cuenta->numero_documento} fue anulado correctamente.");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Endpoint AJAX para el Semáforo Visual de Crédito en Orden de Despacho y Cobros.
     */
    public function estadoCreditoAjax($idCliente)
    {
        try {
            $datos = $this->cxcService->obtenerEstadoCreditoCliente((int) $idCliente, $this->idEmpresa());
            return response()->json(['status' => 'success', 'data' => $datos]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Endpoint AJAX con las facturas pendientes de un cliente ordenadas por antigüedad (FIFO).
     */
    public function facturasPendientesAjax($idCliente)
    {
        $idEmpresa = $this->idEmpresa();
        $hoy = now()->startOfDay();

        $facturas = CxcCuenta::with('vendedor')
            ->where('id_empresa', $idEmpresa)
            ->where('id_cliente', (int) $idCliente)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_vencimiento', 'asc')
            ->orderBy('fecha_emision', 'asc')
            ->orderBy('id_cxc', 'asc')
            ->get()
            ->map(function (CxcCuenta $c) use ($hoy) {
                $mora = $c->diasMora($hoy);
                return [
                    'id_cxc'             => $c->id_cxc,
                    'numero_documento'   => $c->numero_documento,
                    'tipo_dte'           => $c->tipo_dte,
                    'tipo_label'         => $c->tipo_dte_label,
                    'dte_numero_control' => $c->dte_numero_control,
                    'fecha_emision'      => $c->fecha_emision?->format('d/m/Y') ?? '',
                    'fecha_vencimiento'  => $c->fecha_vencimiento?->format('d/m/Y') ?? '',
                    'dias_credito'       => $c->dias_credito,
                    'dias_mora'          => $mora,
                    'vencida'            => $mora > 0,
                    'monto_original'     => round((float) $c->monto_original, 2),
                    'monto_abonado'      => round((float) $c->monto_abonado + (float) $c->monto_notas_credito, 2),
                    'saldo_pendiente'    => round((float) $c->saldo_pendiente, 2),
                    'retencion_sugerida' => ($c->tipo_dte === '03' && (float) $c->monto_gravado >= 100.00)
                        ? round((float) $c->monto_gravado * 0.01, 2)
                        : 0.00,
                ];
            });

        $credito = $this->cxcService->obtenerEstadoCreditoCliente((int) $idCliente, $idEmpresa);

        return response()->json([
            'status'   => 'success',
            'credito'  => $credito,
            'facturas' => $facturas,
        ]);
    }
}
