<?php

namespace App\Http\Controllers\Bancos;

use App\Http\Controllers\Controller;
use App\Models\Bancos\BancoCuenta;
use App\Models\Bancos\BancoRemesa;
use App\Models\Cxc\CxcPago;
use App\Services\Bancos\BancoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BancoController extends Controller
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
     * Dashboard principal del Módulo de Bancos y Tesorería (Cuentas, Saldos en Vivo y Chequeras).
     */
    public function index()
    {
        $idEmpresa = $this->idEmpresa();
        $resumen = $this->bancoService->obtenerResumenDashboard($idEmpresa);
        $tiposCuenta = BancoCuenta::TIPOS_CUENTA;

        // Cuentas contables opcionales (si existe el catálogo contable)
        $cuentasContables = collect();
        if (Schema::hasTable('cuentas')) {
            $colEmp = Schema::hasColumn('cuentas', 'idEmpresa') ? 'idEmpresa' : (Schema::hasColumn('cuentas', 'empresa_id') ? 'empresa_id' : null);
            $q = DB::table('cuentas')->orderBy('codigo');
            if ($colEmp) {
                $q->where($colEmp, $idEmpresa);
            }
            $cuentasContables = $q->limit(300)->get(['id', 'codigo', 'nombre']);
        }

        return view('bancos.index', compact('resumen', 'tiposCuenta', 'cuentasContables'));
    }

    /**
     * Crea una nueva Cuenta Bancaria o Caja.
     */
    public function storeCuenta(Request $request)
    {
        $validated = $request->validate([
            'nombre_banco'        => 'required|string|max:100',
            'numero_cuenta'       => 'required|string|max:50',
            'alias'               => 'nullable|string|max:80',
            'tipo_cuenta'         => 'required|in:CORRIENTE,AHORRO,CAJA_GENERAL,CAJA_CHICA',
            'moneda'              => 'nullable|string|max:10',
            'titular'             => 'nullable|string|max:150',
            'saldo_inicial'       => 'nullable|numeric',
            'fecha_saldo_inicial' => 'required|date',
            'id_cuenta_contable'  => 'nullable|integer',
            'es_caja_defecto'     => 'nullable',
            'observaciones'       => 'nullable|string|max:300',
        ]);

        $validated['es_caja_defecto'] = $request->boolean('es_caja_defecto', false);

        try {
            $cta = $this->bancoService->crearCuenta($validated, $this->idEmpresa(), $this->idUsuario());
            return redirect()->route('bancos.index')
                ->with('success', "Cuenta '{$cta->nombre_banco} ({$cta->numero_cuenta})' creada correctamente con saldo inicial \$" . number_format($cta->saldo_inicial, 2) . '.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'No se pudo crear la cuenta: ' . $e->getMessage());
        }
    }

    /**
     * Actualiza una Cuenta Bancaria o Caja existente.
     */
    public function updateCuenta(Request $request, $id)
    {
        $validated = $request->validate([
            'nombre_banco'       => 'required|string|max:100',
            'numero_cuenta'      => 'required|string|max:50',
            'alias'              => 'nullable|string|max:80',
            'tipo_cuenta'        => 'required|in:CORRIENTE,AHORRO,CAJA_GENERAL,CAJA_CHICA',
            'titular'            => 'nullable|string|max:150',
            'id_cuenta_contable' => 'nullable|integer',
            'es_caja_defecto'    => 'nullable',
            'activa'             => 'nullable',
            'observaciones'      => 'nullable|string|max:300',
        ]);

        $validated['es_caja_defecto'] = $request->boolean('es_caja_defecto', false);
        $validated['activa'] = $request->boolean('activa', true);

        try {
            $cta = $this->bancoService->actualizarCuenta((int) $id, $validated, $this->idEmpresa());
            return redirect()->route('bancos.index')
                ->with('success', "Cuenta '{$cta->nombre_banco} ({$cta->numero_cuenta})' actualizada.");
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo actualizar la cuenta: ' . $e->getMessage());
        }
    }

    /**
     * Registra una nueva chequera para una cuenta bancaria.
     */
    public function storeChequera(Request $request)
    {
        $validated = $request->validate([
            'id_cuenta_bancaria' => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria',
            'serie'              => 'nullable|string|max:20',
            'numero_inicio'      => 'required|integer|min:1',
            'numero_fin'         => 'required|integer|gte:numero_inicio',
            'observaciones'      => 'nullable|string|max:255',
        ]);

        try {
            $ch = $this->bancoService->crearChequera($validated, $this->idEmpresa());
            return redirect()->route('bancos.index')
                ->with('success', "Chequera registrada del #{$ch->numero_inicio} al #{$ch->numero_fin} (disponibles: {$ch->disponibles}).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Gestión de Remesas de Caja General -> Banco (agrupación de recibos CxC en efectivo/cheque).
     */
    public function remesas(Request $request)
    {
        $idEmpresa = $this->idEmpresa();

        $cajas = BancoCuenta::where('id_empresa', $idEmpresa)
            ->where('activa', 1)
            ->whereIn('tipo_cuenta', ['CAJA_GENERAL', 'CAJA_CHICA'])
            ->orderByDesc('es_caja_defecto')
            ->orderBy('nombre_banco')
            ->get();

        $bancos = BancoCuenta::where('id_empresa', $idEmpresa)
            ->where('activa', 1)
            ->whereIn('tipo_cuenta', ['CORRIENTE', 'AHORRO'])
            ->orderBy('nombre_banco')
            ->get();

        $idsCajas = $cajas->pluck('id_cuenta_bancaria')->all();

        $recibosPendientes = collect();
        if (!empty($idsCajas) && Schema::hasColumn('cxc_pagos', 'id_remesa')) {
            $recibosPendientes = CxcPago::with(['cliente', 'cuentaBancaria', 'movimientoBanco'])
                ->where('id_empresa', $idEmpresa)
                ->where('estado', 'APLICADO')
                ->whereNull('id_remesa')
                ->whereIn('id_cuenta_bancaria', $idsCajas)
                ->orderBy('fecha_pago', 'asc')
                ->orderBy('id_pago', 'asc')
                ->get();
        }

        $perPage = in_array((int) $request->per_page, [10, 15, 25, 50], true) ? (int) $request->per_page : 15;
        $remesas = BancoRemesa::with(['cuentaOrigen', 'cuentaDestino', 'usuario'])
            ->where('id_empresa', $idEmpresa)
            ->orderBy('fecha_remesa', 'desc')
            ->orderBy('id_remesa', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return view('bancos.remesas.index', compact(
            'cajas',
            'bancos',
            'recibosPendientes',
            'remesas',
            'perPage'
        ));
    }

    /**
     * Registra una nueva Remesa Bancaria desde Caja hacia Banco.
     */
    public function storeRemesa(Request $request)
    {
        $validated = $request->validate([
            'id_cuenta_origen'  => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria',
            'id_cuenta_destino' => 'required|integer|exists:bancos_cuentas,id_cuenta_bancaria|different:id_cuenta_origen',
            'fecha_remesa'      => 'required|date',
            'numero_boleta'     => 'nullable|string|max:60',
            'ids_recibos'       => 'nullable|array',
            'ids_recibos.*'     => 'integer',
            'monto_manual'      => 'nullable|numeric|min:0',
            'observaciones'     => 'nullable|string|max:350',
        ]);

        try {
            $rem = $this->bancoService->registrarRemesaCaja($validated, $this->idEmpresa(), $this->idUsuario());
            return redirect()->route('bancos.remesas.index')
                ->with('success', "Remesa {$rem->numero_remesa} registrada por \$" . number_format($rem->monto_total, 2) . " ({$rem->cantidad_recibos} recibo(s) agrupados).");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
