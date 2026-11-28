<?php

namespace App\Http\Controllers\Iva;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iva\GuardarCorrelativoRequest;
use App\Models\Inventario\Empresa;
use App\Services\DteClientService;
use Illuminate\Http\Request;

class CorrelativoDteController extends Controller
{
    protected DteClientService $dteClient;

    public function __construct(DteClientService $dteClient)
    {
        $this->dteClient = $dteClient;
    }

    /**
     * Listado y mantenimiento de correlativos DTE por empresa y año.
     */
    public function index(Request $request)
    {
        $idEmpresa = (int)(session('idEmpresa') ?: 1);
        $anioActual = (int)now()->format('Y');
        $anio = (int)$request->input('anio', $anioActual);
        if ($anio < 2020 || $anio > 2100) {
            $anio = $anioActual;
        }

        $empresa = Empresa::where('id_empresa', $idEmpresa)->first();
        $respuesta = $this->dteClient->obtenerCorrelativos($idEmpresa, $anio);

        $errorConexion = null;
        $correlativos = [];
        $emisor = null;
        $tiposDte = [
            '01' => 'Factura (Consumidor Final)',
            '03' => 'Comprobante de Crédito Fiscal (CCF)',
            '04' => 'Nota de Remisión',
            '05' => 'Nota de Crédito',
            '06' => 'Nota de Débito',
            '11' => 'Factura de Exportación',
            '14' => 'Factura de Sujeto Excluido',
        ];

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            $correlativos = $respuesta['data'] ?? [];
            $emisor = $respuesta['emisor'] ?? null;
            $tiposDte = $respuesta['tipos_dte'] ?? $tiposDte;
        } else {
            $errorConexion = $respuesta['message'] ?? 'No se pudo conectar al servicio de Facturación Electrónica.';
        }

        $aniosDisponibles = range($anioActual - 1, $anioActual + 2);

        return view('iva.correlativos.index', compact(
            'empresa',
            'emisor',
            'correlativos',
            'tiposDte',
            'anio',
            'anioActual',
            'aniosDisponibles',
            'errorConexion'
        ));
    }

    /**
     * Crea o actualiza un registro de correlativo DTE.
     */
    public function store(GuardarCorrelativoRequest $request)
    {
        $idEmpresa = (int)(session('idEmpresa') ?: 1);
        $data = $request->validated();
        $data['id_empresa'] = $idEmpresa;

        $respuesta = $this->dteClient->guardarCorrelativo($data);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.correlativos.index', ['anio' => $data['anio']])
                ->with('success', $respuesta['message'] ?? 'Correlativo guardado correctamente.');
        }

        return redirect()
            ->route('iva.correlativos.index', ['anio' => $data['anio']])
            ->with('error', $respuesta['message'] ?? 'No se pudo guardar el correlativo.');
    }

    /**
     * Actualiza un correlativo DTE existente.
     */
    public function update(GuardarCorrelativoRequest $request, int $id)
    {
        $idEmpresa = (int)(session('idEmpresa') ?: 1);
        $data = $request->validated();
        $data['id_empresa'] = $idEmpresa;

        $respuesta = $this->dteClient->actualizarCorrelativo($id, $data);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.correlativos.index', ['anio' => $data['anio']])
                ->with('success', $respuesta['message'] ?? 'Correlativo actualizado correctamente.');
        }

        return redirect()
            ->route('iva.correlativos.index', ['anio' => $data['anio']])
            ->with('error', $respuesta['message'] ?? 'No se pudo actualizar el correlativo.');
    }

    /**
     * Inicializa o reinicia a 0 (próximo = 1) los correlativos de todos los tipos DTE para un año.
     */
    public function inicializarAnio(Request $request)
    {
        $validated = $request->validate([
            'anio'      => ['required', 'integer', 'min:2020', 'max:2100'],
            'reiniciar' => ['nullable', 'boolean'],
        ]);

        $idEmpresa = (int)(session('idEmpresa') ?: 1);
        $reiniciar = $request->boolean('reiniciar', false);

        $respuesta = $this->dteClient->inicializarAnioCorrelativos($idEmpresa, (int)$validated['anio'], $reiniciar);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.correlativos.index', ['anio' => $validated['anio']])
                ->with('success', $respuesta['message'] ?? 'Año inicializado correctamente.');
        }

        return redirect()
            ->route('iva.correlativos.index', ['anio' => $validated['anio']])
            ->with('error', $respuesta['message'] ?? 'No se pudo inicializar el año.');
    }
}
