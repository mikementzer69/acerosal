<?php

namespace App\Http\Controllers\Iva;

use App\Http\Controllers\Controller;
use App\Http\Requests\Iva\GuardarEmisorDteRequest;
use App\Services\DteClientService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmisorDteController extends Controller
{
    protected DteClientService $dteClient;

    public function __construct(DteClientService $dteClient)
    {
        $this->dteClient = $dteClient;
    }

    /**
     * Listado de Emisores DTE registrados en Facturación Electrónica.
     */
    public function index()
    {
        $empresas = DB::table('empresas')
            ->where('inactivo', 0)
            ->whereNull('deleted_at')
            ->orderBy('id_empresa')
            ->get()
            ->keyBy('id_empresa');

        $respuesta = $this->dteClient->obtenerEmisores();
        $emisores = [];
        $errorConexion = null;

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            $emisores = $respuesta['data'] ?? [];
        } else {
            $errorConexion = $respuesta['message'] ?? 'No se pudo conectar con Facturación Electrónica.';
        }

        return view('iva.emisores.index', compact('emisores', 'empresas', 'errorConexion'));
    }

    /**
     * Formulario para registrar un nuevo Emisor DTE (ej. AceroNopa).
     */
    public function create()
    {
        $catalogos = $this->cargarCatalogos();
        $emisor = null;

        return view('iva.emisores.form', array_merge($catalogos, compact('emisor')));
    }

    /**
     * Guarda un nuevo Emisor DTE en factura_electronica (incluyendo archivo .crt opcional).
     */
    public function store(GuardarEmisorDteRequest $request)
    {
        $payload = $this->construirPayload($request);
        $respuesta = $this->dteClient->crearEmisor($payload);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.emisores.index')
                ->with('success', $respuesta['message'] ?? 'Emisor DTE creado correctamente.');
        }

        return back()
            ->withInput($request->except(['mh_password', 'certificate_password', 'mail_password']))
            ->with('error', $respuesta['message'] ?? 'No se pudo crear el emisor DTE.');
    }

    /**
     * Formulario para editar un Emisor DTE existente.
     */
    public function edit(int $id)
    {
        $respuesta = $this->dteClient->obtenerEmisor($id);
        if (empty($respuesta['success']) || empty($respuesta['data'])) {
            return redirect()
                ->route('iva.emisores.index')
                ->with('error', $respuesta['message'] ?? 'Emisor DTE no encontrado.');
        }

        $emisor = $respuesta['data'];
        $catalogos = $this->cargarCatalogos();

        return view('iva.emisores.form', array_merge($catalogos, compact('emisor')));
    }

    /**
     * Actualiza un Emisor DTE existente.
     */
    public function update(GuardarEmisorDteRequest $request, int $id)
    {
        $payload = $this->construirPayload($request);
        $respuesta = $this->dteClient->actualizarEmisor($id, $payload);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.emisores.index')
                ->with('success', $respuesta['message'] ?? 'Emisor DTE actualizado correctamente.');
        }

        return back()
            ->withInput($request->except(['mh_password', 'certificate_password', 'mail_password']))
            ->with('error', $respuesta['message'] ?? 'No se pudo actualizar el emisor DTE.');
    }

    /**
     * Prueba el certificado .crt (firma RS512) y la autenticación real contra Hacienda (JSON para modal).
     */
    public function probar(int $id)
    {
        $respuesta = $this->dteClient->probarEmisor($id);

        return response()->json($respuesta);
    }

    /**
     * Envía un correo de prueba usando el SMTP propio del emisor (JSON para modal).
     */
    public function probarCorreo(Request $request, int $id)
    {
        $validated = $request->validate([
            'correo_destino' => ['nullable', 'email', 'max:150'],
        ]);

        $respuesta = $this->dteClient->probarCorreoEmisor($id, $validated['correo_destino'] ?? null);

        return response()->json($respuesta);
    }

    /**
     * Limpia el token en caché de Hacienda para este emisor.
     */
    public function limpiarToken(int $id)
    {
        $respuesta = $this->dteClient->limpiarTokenEmisor($id);

        if (!empty($respuesta['success']) && $respuesta['success'] === true) {
            return redirect()
                ->route('iva.emisores.index')
                ->with('success', $respuesta['message'] ?? 'Token limpiado correctamente.');
        }

        return redirect()
            ->route('iva.emisores.index')
            ->with('error', $respuesta['message'] ?? 'No se pudo limpiar el token.');
    }

    protected function construirPayload(GuardarEmisorDteRequest $request): array
    {
        $data = $request->validated();
        unset($data['certificado_crt']);

        if ($request->hasFile('certificado_crt') && $request->file('certificado_crt')->isValid()) {
            $contenido = file_get_contents($request->file('certificado_crt')->getRealPath());
            $data['certificado_crt_base64'] = base64_encode((string)$contenido);
        }

        return $data;
    }

    protected function cargarCatalogos(): array
    {
        $empresas = DB::table('empresas')
            ->where('inactivo', 0)
            ->whereNull('deleted_at')
            ->orderBy('id_empresa')
            ->get();

        $departamentos = DB::table('erp_departamentos')
            ->orderBy('depto_codigodte')
            ->get();

        $municipios = DB::table('erp_municipios')
            ->orderBy('muni_nombre')
            ->get();

        $giros = DB::table('cliente_gironegocio')
            ->where('estado', 1)
            ->orderBy('codigo')
            ->get();

        $tiposEstablecimiento = [
            '01' => '01 - Sucursal / Agencia',
            '02' => '02 - Casa Matriz',
            '04' => '04 - Bodega',
            '07' => '07 - Predio y/o Patio',
            '20' => '20 - Otro',
        ];

        return compact('empresas', 'departamentos', 'municipios', 'giros', 'tiposEstablecimiento');
    }
}
