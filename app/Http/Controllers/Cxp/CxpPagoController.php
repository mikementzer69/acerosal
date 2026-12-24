<?php

namespace App\Http\Controllers\Cxp;

use App\Http\Controllers\Controller;
use App\Models\Bancos\BancoCuenta;
use App\Models\Cxp\CxpCuenta;
use App\Models\Cxp\CxpPago;
use App\Models\Cxp\CxpPagoDetalle;
use App\Models\Inventario\Proveedor;
use App\Services\Cxc\CxcService;
use App\Services\Cxp\CxpService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CxpPagoController extends Controller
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
     * Historial paginado de Comprobantes de Egreso / Pagos a Proveedores.
     */
    public function index(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $query = CxpPago::with(['proveedor', 'cuentaBancaria', 'usuario'])
            ->where('id_empresa', $idEmpresa);

        if ($request->filled('id_proveedor')) {
            $query->where('id_proveedor', (int) $request->id_proveedor);
        }
        if ($request->filled('forma_pago')) {
            $query->where('forma_pago', trim((string) $request->forma_pago));
        }
        if ($request->filled('fecha_inicio')) {
            $query->whereDate('fecha_pago', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $query->whereDate('fecha_pago', '<=', $request->fecha_fin);
        }

        $totalAplicado = (clone $query)->where('estado', 'APLICADO')->sum('monto_total');
        $totalBanco = (clone $query)->where('estado', 'APLICADO')->sum('monto_banco');

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50], true) ? (int) $request->per_page : 15;
        $pagos = $query->orderBy('fecha_pago', 'desc')
            ->orderBy('id_pago_cxp', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $formasPago = CxpPago::FORMAS_PAGO;

        return view('cxp.pagos.index', compact(
            'pagos',
            'totalAplicado',
            'totalBanco',
            'proveedores',
            'formasPago',
            'perPage'
        ));
    }

    /**
     * Formulario para emitir un Pago / Egreso a Proveedor (conectado a Bancos).
     */
    public function create(Request $request)
    {
        $idEmpresa = $this->idEmpresa();
        $proveedores = Proveedor::activos()->orderBy('nombre')->get();
        $formasPago = CxpPago::FORMAS_PAGO;
        $tiposAplicacion = CxpPagoDetalle::TIPOS_APLICACION;
        $egresoSugerido = $this->cxpService->generarSiguienteNumeroEgreso($idEmpresa);

        $cuentasBancarias = Schema::hasTable('bancos_cuentas')
            ? BancoCuenta::with('chequeraActiva')
                ->where('id_empresa', $idEmpresa)
                ->where('activa', 1)
                ->orderByRaw("CASE WHEN tipo_cuenta IN ('CORRIENTE','AHORRO') THEN 0 ELSE 1 END")
                ->orderBy('nombre_banco')
                ->get()
            : collect();

        $idCxpPreseleccionada = null;
        $idProveedorPreseleccionado = $request->filled('id_proveedor') ? (int) $request->id_proveedor : null;

        if ($request->filled('id_cxp')) {
            $ctaRef = CxpCuenta::where('id_empresa', $idEmpresa)->find((int) $request->id_cxp);
            if ($ctaRef) {
                $idCxpPreseleccionada = (int) $ctaRef->id_cxp;
                $idProveedorPreseleccionado = (int) $ctaRef->id_proveedor;
            }
        }

        return view('cxp.pagos.create', compact(
            'proveedores',
            'formasPago',
            'tiposAplicacion',
            'egresoSugerido',
            'cuentasBancarias',
            'idProveedorPreseleccionado',
            'idCxpPreseleccionada'
        ));
    }

    /**
     * Registra el Comprobante de Egreso, rebaja CxP y descuenta de Bancos/Caja.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_proveedor'                   => 'required|integer|exists:proveedores,id_proveedor',
            'fecha_pago'                     => 'required|date',
            'forma_pago'                     => 'required|string|max:25',
            'id_cuenta_bancaria'             => 'nullable|integer',
            'numero_cheque_ref'              => 'nullable|string|max:60',
            'observaciones'                  => 'nullable|string|max:500',
            'aplicaciones'                   => 'required|array|min:1',
            'aplicaciones.*.id_cxp'          => 'required|integer',
            'aplicaciones.*.monto_aplicado'  => 'nullable|numeric|min:0',
            'aplicaciones.*.tipo_aplicacion' => 'nullable|string',
        ]);

        try {
            $pago = $this->cxpService->registrarPago(
                $request->only(['id_proveedor', 'fecha_pago', 'forma_pago', 'id_cuenta_bancaria', 'numero_cheque_ref', 'observaciones', 'numero_egreso']),
                $request->input('aplicaciones', []),
                $this->idEmpresa(),
                $this->idUsuario()
            );

            $asiento = app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->registrarDesdeCxpPago($pago);
            $msgAsiento = $asiento ? " | Partida Borrador: {$asiento->numero_partida}" : '';

            return redirect()->route('cxp.pagos.show', $pago->id_pago_cxp)
                ->with('success', "Egreso {$pago->numero_egreso} registrado por \$" . number_format($pago->monto_total, 2) . ' (Desembolso banco: $' . number_format($pago->monto_banco, 2) . ').' . $msgAsiento);
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Ficha de un Comprobante de Egreso con enlace al movimiento bancario y opción de Voucher PDF.
     */
    public function show($id)
    {
        $idEmpresa = $this->idEmpresa();
        $pago = CxpPago::with(['proveedor', 'cuentaBancaria', 'movimientoBanco', 'usuario', 'anulador', 'detalles.cuenta'])
            ->where('id_empresa', $idEmpresa)
            ->findOrFail((int) $id);

        $saldoActualProveedor = $this->cxpService->obtenerSaldoProveedor((int) $pago->id_proveedor, $idEmpresa);

        return view('cxp.pagos.show', compact('pago', 'saldoActualProveedor'));
    }

    /**
     * Anula un Comprobante de Egreso (revierte CxP y Bancos).
     */
    public function anular(Request $request, $id)
    {
        $request->validate(['motivo_anulacion' => 'required|string|min:5|max:255']);
        try {
            $pago = $this->cxpService->anularPago((int) $id, $request->motivo_anulacion, $this->idEmpresa(), $this->idUsuario());
            if (is_object($pago) && !empty($pago->id_asiento)) {
                app(\App\Services\Contabilidad\PartidaAutomaticaService::class)->anularAsiento(
                    (int) $pago->id_asiento,
                    $this->idEmpresa(),
                    $request->motivo_anulacion
                );
            }
            return back()->with('success', 'Comprobante de egreso anulado y saldos de CxP/Bancos revertidos correctamente.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Descarga el Voucher de Cheque / Comprobante de Egreso en PDF.
     */
    public function comprobantePdf($id)
    {
        $idEmpresa = $this->idEmpresa();
        $pago = CxpPago::with(['proveedor', 'cuentaBancaria', 'usuario', 'detalles.cuenta'])
            ->where('id_empresa', $idEmpresa)
            ->findOrFail((int) $id);

        $empresa = app(CxcService::class)->obtenerDatosEmpresa($idEmpresa);

        return Pdf::loadView('cxp.pdf.comprobante_egreso', compact('pago', 'empresa'))
            ->setPaper('letter', 'portrait')
            ->setOption('isPhpEnabled', true)
            ->download("Comprobante_Egreso_{$pago->numero_egreso}.pdf");
    }
}
