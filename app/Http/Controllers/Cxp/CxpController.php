<?php

namespace App\Http\Controllers\Cxp;

use App\Http\Controllers\Controller;
use App\Models\Cxp\CxpCuenta;
use App\Models\Cxp\CxpPago;
use App\Models\Inventario\Proveedor;
use App\Services\Cxp\CxpService;
use Illuminate\Http\Request;

class CxpController extends Controller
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

    protected function idUsuario(): ?int
    {
        $id = auth()->id() ?? session('idUsuario');
        return $id ? (int) $id : null;
    }

    /**
     * Dashboard y Cartera de Cuentas por Pagar (Proveedores y Gastos).
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $hoy = now()->toDateString();

        $abiertas = CxpCuenta::where('id_empresa', $idEmpresa)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->get(['id_cxp', 'id_proveedor', 'saldo_pendiente', 'fecha_vencimiento']);

        $totalPagar = 0.0;
        $totalVencido = 0.0;
        $docsVencidos = 0;
        $provsMora = [];
        $vence7Dias = 0.0;
        $lim7 = now()->addDays(7)->toDateString();

        foreach ($abiertas as $c) {
            $s = (float) $c->saldo_pendiente;
            $totalPagar += $s;
            $fv = $c->fecha_vencimiento?->toDateString();
            if ($fv && $fv < $hoy) {
                $totalVencido += $s;
                $docsVencidos++;
                $provsMora[$c->id_proveedor] = true;
            } elseif ($fv && $fv <= $lim7) {
                $vence7Dias += $s;
            }
        }

        $pagadoMes = (float) CxpPago::where('id_empresa', $idEmpresa)
            ->where('estado', 'APLICADO')
            ->whereBetween('fecha_pago', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('monto_total');

        $kpis = [
            'total_pagar'     => round($totalPagar, 2),
            'total_vigente'   => round(max(0, $totalPagar - $totalVencido), 2),
            'total_vencido'   => round($totalVencido, 2),
            'vence_7_dias'    => round($vence7Dias, 2),
            'docs_abiertos'   => $abiertas->count(),
            'docs_vencidos'   => $docsVencidos,
            'provs_mora'      => count($provsMora),
            'pagado_mes'      => round($pagadoMes, 2),
        ];

        $estadoFiltro = strtoupper(trim((string) $request->input('estado', 'ABIERTAS')));
        $query = CxpCuenta::with('proveedor')->where('id_empresa', $idEmpresa);

        if ($estadoFiltro === 'ABIERTAS') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])->where('saldo_pendiente', '>', 0.004);
        } elseif ($estadoFiltro === 'VENCIDAS') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])->where('saldo_pendiente', '>', 0.004)->whereDate('fecha_vencimiento', '<', $hoy);
        } elseif ($estadoFiltro === 'AL_DIA') {
            $query->whereNotIn('estado', ['ANULADA', 'PAGADA'])->where('saldo_pendiente', '>', 0.004)->whereDate('fecha_vencimiento', '>=', $hoy);
        } elseif (in_array($estadoFiltro, ['PAGADA', 'ANULADA'], true)) {
            $query->where('estado', $estadoFiltro);
        }

        if ($request->filled('id_proveedor')) {
            $query->where('id_proveedor', (int) $request->id_proveedor);
        }
        if ($request->filled('categoria_gasto')) {
            $query->where('categoria_gasto', trim((string) $request->categoria_gasto));
        }
        if ($request->filled('busqueda')) {
            $b = trim((string) $request->busqueda);
            $query->where(function ($q) use ($b) {
                $q->where('numero_documento', 'LIKE', "%{$b}%")
                  ->orWhere('observaciones', 'LIKE', "%{$b}%")
                  ->orWhereHas('proveedor', fn($qp) => $qp->where('nombre', 'LIKE', "%{$b}%"));
            });
        }

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50, 100], true) ? (int) $request->per_page : 15;
        $cuentas = $query->orderBy('fecha_vencimiento', 'asc')
            ->orderBy('id_cxp', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $categorias = CxpCuenta::CATEGORIAS_GASTO;

        return view('cxp.index', compact(
            'cuentas',
            'kpis',
            'proveedores',
            'categorias',
            'estadoFiltro',
            'perPage'
        ));
    }

    /**
     * Sincroniza compras de inventario pendientes hacia CxP.
     */
    public function sincronizarCompras(Request $request)
    {
        $dias = max(0, min(365, (int) $request->input('dias_credito', 30)));
        try {
            $res = $this->cxpService->sincronizarDesdeCompras($this->idEmpresa(), $this->idUsuario(), $dias);
            return redirect()->route('cxp.index')
                ->with('success', "Sincronización de compras completada: {$res['importadas']} compra(s) nueva(s) agregadas a CxP (de {$res['revisadas']} revisadas).");
        } catch (\Throwable $e) {
            return back()->with('error', 'Error al sincronizar compras: ' . $e->getMessage());
        }
    }

    /**
     * Formulario para registrar factura de gasto, compra o saldo inicial por pagar.
     */
    public function createCargo(Request $request)
    {
        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $tiposDoc = CxpCuenta::TIPOS_DOCUMENTO;
        $categorias = CxpCuenta::CATEGORIAS_GASTO;
        $proveedorPreseleccionado = $request->filled('id_proveedor') ? (int) $request->id_proveedor : null;

        return view('cxp.cargos.create', compact(
            'proveedores',
            'tiposDoc',
            'categorias',
            'proveedorPreseleccionado'
        ));
    }

    /**
     * Guarda una nueva factura por pagar.
     */
    public function storeCargo(Request $request)
    {
        $validated = $request->validate([
            'id_proveedor'      => 'required|integer|exists:proveedores,id_proveedor',
            'origen'            => 'required|in:COMPRA,GASTO,SALDO_INICIAL,MANUAL',
            'tipo_documento'    => 'required|string|max:20',
            'numero_documento'  => 'required|string|max:60',
            'fecha_emision'     => 'required|date',
            'dias_credito'      => 'nullable|integer|min:0|max:3650',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha_emision',
            'categoria_gasto'   => 'nullable|string|max:80',
            'monto_original'    => 'required|numeric|min:0.01',
            'saldo_pendiente'   => 'nullable|numeric|min:0.01|lte:monto_original',
            'observaciones'     => 'nullable|string|max:500',
        ]);

        try {
            $cta = $this->cxpService->registrarCargo($validated, $this->idEmpresa(), $this->idUsuario());
            return redirect()->route('cxp.index')
                ->with('success', "Documento por pagar {$cta->numero_documento} registrado por \$" . number_format($cta->saldo_pendiente, 2) . '.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Anula una factura por pagar (si no tiene egresos aplicados).
     */
    public function anularCuenta(Request $request, $id)
    {
        $request->validate(['motivo_anulacion' => 'required|string|min:5|max:255']);
        try {
            $this->cxpService->anularCuenta((int) $id, $request->motivo_anulacion, $this->idEmpresa(), $this->idUsuario());
            return back()->with('success', 'Documento por pagar anulado correctamente.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Endpoint AJAX: devuelve facturas pendientes FIFO de un proveedor para la pantalla de pago.
     */
    public function facturasPendientesAjax($idProveedor)
    {
        $idEmpresa = $this->idEmpresa();
        $facturas = CxpCuenta::where('id_empresa', $idEmpresa)
            ->where('id_proveedor', (int) $idProveedor)
            ->whereNotIn('estado', ['ANULADA', 'PAGADA'])
            ->where('saldo_pendiente', '>', 0.004)
            ->orderBy('fecha_vencimiento', 'asc')
            ->orderBy('id_cxp', 'asc')
            ->get()
            ->map(function (CxpCuenta $c) {
                $mora = $c->diasMora();
                return [
                    'id_cxp'            => $c->id_cxp,
                    'numero_documento'  => $c->numero_documento,
                    'tipo_label'        => $c->tipo_label,
                    'categoria_gasto'   => $c->categoria_gasto,
                    'fecha_emision'     => $c->fecha_emision?->format('d/m/Y') ?? '',
                    'fecha_vencimiento' => $c->fecha_vencimiento?->format('d/m/Y') ?? '',
                    'vencida'           => $mora > 0,
                    'dias_mora'         => $mora,
                    'monto_original'    => round((float) $c->monto_original, 2),
                    'saldo_pendiente'   => round((float) $c->saldo_pendiente, 2),
                ];
            });

        return response()->json([
            'status'      => 'success',
            'saldo_total' => $this->cxpService->obtenerSaldoProveedor((int) $idProveedor, $idEmpresa),
            'facturas'    => $facturas,
        ]);
    }
}
