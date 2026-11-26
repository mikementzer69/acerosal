<?php

namespace App\Http\Controllers;

use App\Models\Inventario\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::where('estado', '!=', 'ELIMINADO');

        // Lógica del buscador
        if ($request->has('busqueda') && $request->busqueda != '') {
            $busqueda = trim($request->busqueda);
            $query->where(function($q) use ($busqueda) {
                $q->where('codigo', 'like', "%$busqueda%")
                  ->orWhere('nombre', 'like', "%$busqueda%")
                  ->orWhere('documento', 'like', "%$busqueda%")
                  ->orWhere('nit', 'like', "%$busqueda%");
            });
        }

        // Usar paginate(10) en lugar de get() para que salgan los numeritos abajo
        $clientes = $query->orderBy('id_cliente', 'desc')->paginate(10);

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        // Generador de código automático: CLI-0001
        $lastId = Cliente::max('id_cliente') + 1;
        $codigoSugerido = 'CLI-' . str_pad($lastId, 5, '0', STR_PAD_LEFT);

        $giros = \Illuminate\Support\Facades\DB::table('cliente_gironegocio')->where('estado', 1)->get();
        $departamentos = \Illuminate\Support\Facades\DB::table('erp_departamentos')->orderBy('depto_nombre', 'asc')->get();
        $municipios = \Illuminate\Support\Facades\DB::table('erp_municipios')->orderBy('muni_nombre', 'asc')->get();

        return view('clientes.create', compact('codigoSugerido', 'giros', 'departamentos', 'municipios'));
    }

    public function store(Request $request)
    {
        // Pre-sanitizar: Si el campo solo contiene guiones o espacios (sin ningún dígito numérico), convertirlo a null
        $cleanInputs = [];
        foreach (['documento', 'nit', 'nrc', 'nite', 'pasaporte'] as $field) {
            if ($request->has($field)) {
                $raw = trim((string)$request->input($field));
                $digits = preg_replace('/\D/', '', $raw);
                if (empty($digits)) {
                    $cleanInputs[$field] = null;
                }
            }
        }
        if (!empty($cleanInputs)) {
            $request->merge($cleanInputs);
        }

        // Validaciones
        $request->validate([
            'codigo'             => ['nullable', 'string', 'max:50', 'unique:clientes,codigo'],
            'nombre'             => 'required|string|max:150',
            // DUI: 9 dígitos (00000000-0 o continuo) o NIT de 14 dígitos para empresas
            'documento'          => ['nullable', 'string', 'regex:/^(\d{8}-\d|\d{9}|\d{4}-\d{6}-\d{3}-\d|\d{14})$/'],
            // NIT: 14 dígitos empresas (0000-000000-000-0 o continuo) o 9 dígitos persona natural homologada (00000000-0 o continuo)
            'nit'                => ['nullable', 'string', 'regex:/^(\d{4}-\d{6}-\d{3}-\d|\d{14}|\d{8}-\d|\d{9})$/'],
            // NRC: 2 a 8 dígitos con o sin guion
            'nrc'                => ['nullable', 'string', 'regex:/^(\d{1,7}-\d|\d{2,8})$/'],
            'nite'               => 'nullable|string|max:50',
            'pasaporte'          => 'nullable|string|max:50',
            'origen'             => 'required|in:N,E',
            'tipo_contribuyente' => 'required|in:O,M,G,P',
            'id_giro'            => 'nullable|integer',
            'correo'             => 'nullable|email',
        ], [
            'codigo.unique'   => 'El código ingresado ya está registrado con otro cliente.',
            'documento.regex' => 'El formato del DUI debe ser de 9 dígitos (00000000-0).',
            'nit.regex'       => 'El formato del NIT debe ser de 14 dígitos para empresas (0000-000000-000-0) o de 9 dígitos para personas naturales (00000000-0).',
            'nrc.regex'       => 'El formato del NRC debe incluir el dígito verificador (ej. 123456-7).',
        ]);

        $data = $this->normalizarDatosCliente($request->all());

        if (empty(trim((string)($data['codigo'] ?? '')))) {
            $lastId = (Cliente::max('id_cliente') ?? 0) + 1;
            $data['codigo'] = 'CLI-' . str_pad($lastId, 5, '0', STR_PAD_LEFT);
        }

        // Crear Cliente
        Cliente::create([
            'codigo'             => $data['codigo'],
            'nombre'             => $data['nombre'],
            'nombre_comercial'   => $data['nombre_comercial'] ?? null,
            'tipo_cliente'       => $data['tipo_cliente'] ?? 'NATURAL',
            'documento'          => $data['documento'],
            'telefono'           => $data['telefono'] ?? null,
            'correo'             => $data['correo'] ?? null,
            'contacto_principal' => $data['contacto_principal'] ?? null,
            'direccion'          => $data['direccion'] ?? null,
            'ciudad'             => $data['ciudad'] ?? null,
            'departamento'       => $data['departamento'] ?? null,
            'pais'               => 'El Salvador', // Valor por defecto
            'limite_credito'     => $data['limite_credito'] ?? 0,
            'dias_credito'       => $data['dias_credito'] ?? 0,
            'estado'             => $data['estado'] ?? 'ACTIVO',
            'notas'              => $data['notas'] ?? '',
            'nit'                => $data['nit'],
            'nrc'                => $data['nrc'],
            'nite'               => $data['nite'] ?? null,
            'pasaporte'          => $data['pasaporte'] ?? null,
            'origen'             => $data['origen'],
            'tipo_contribuyente' => $data['tipo_contribuyente'],
            'id_giro'            => $data['id_giro'] ?? null,
            'exento'             => $request->has('exento') ? '1' : '0',
        ]);

        return redirect()->route('clientes.index')->with('success', 'Cliente "' . $data['nombre'] . '" registrado exitosamente.');
    }

    // Método para MOSTRAR el formulario
    public function edit($id)
    {
        $cliente = Cliente::findOrFail($id);
        $giros = \Illuminate\Support\Facades\DB::table('cliente_gironegocio')->where('estado', 1)->get();
        $departamentos = \Illuminate\Support\Facades\DB::table('erp_departamentos')->orderBy('depto_nombre', 'asc')->get();
        $municipios = \Illuminate\Support\Facades\DB::table('erp_municipios')->orderBy('muni_nombre', 'asc')->get();

        return view('clientes.edit', compact('cliente', 'giros', 'departamentos', 'municipios'));
    }

    // Método para GUARDAR los cambios
    public function update(Request $request, $id)
    {
        $cliente = Cliente::findOrFail($id);

        // Pre-sanitizar: Si el campo solo contiene guiones o espacios (sin ningún dígito numérico), convertirlo a null
        $cleanInputs = [];
        foreach (['documento', 'nit', 'nrc', 'nite', 'pasaporte'] as $field) {
            if ($request->has($field)) {
                $raw = trim((string)$request->input($field));
                $digits = preg_replace('/\D/', '', $raw);
                if (empty($digits)) {
                    $cleanInputs[$field] = null;
                }
            }
        }
        if (!empty($cleanInputs)) {
            $request->merge($cleanInputs);
        }

        $request->validate([
            'nombre'             => 'required|string|max:150',
            // DUI: 9 dígitos (00000000-0 o continuo) o NIT de 14 dígitos para empresas
            'documento'          => ['nullable', 'string', 'regex:/^(\d{8}-\d|\d{9}|\d{4}-\d{6}-\d{3}-\d|\d{14})$/'],
            // NIT: 14 dígitos empresas (0000-000000-000-0 o continuo) o 9 dígitos persona natural homologada (00000000-0 o continuo)
            'nit'                => ['nullable', 'string', 'regex:/^(\d{4}-\d{6}-\d{3}-\d|\d{14}|\d{8}-\d|\d{9})$/'],
            'nrc'                => ['nullable', 'string', 'regex:/^(\d{1,7}-\d|\d{2,8})$/'],
            'nite'               => 'nullable|string|max:50',
            'pasaporte'          => 'nullable|string|max:50',
            'origen'             => 'required|in:N,E',
            'tipo_contribuyente' => 'required|in:O,M,G,P',
            'id_giro'            => 'nullable|integer',
            // Código es opcional; si se ingresa, se valida que sea único ignorando al cliente actual
            'codigo'             => ['nullable', 'string', 'max:50', \Illuminate\Validation\Rule::unique('clientes', 'codigo')->ignore($cliente->id_cliente, 'id_cliente')],
        ], [
            'codigo.unique'   => 'El código ingresado ya está registrado con otro cliente.',
            'documento.regex' => 'El formato del DUI debe ser de 9 dígitos (00000000-0).',
            'nit.regex'       => 'El formato del NIT debe ser de 14 dígitos para empresas (0000-000000-000-0) o de 9 dígitos para personas naturales (00000000-0).',
            'nrc.regex'       => 'El formato del NRC debe incluir el dígito verificador (ej. 123456-7).',
        ]);

        $data = $this->normalizarDatosCliente($request->all());
        $data['exento'] = $request->has('exento') ? '1' : '0';

        // Si el código viene vacío, guardarlo como null (o conservar el que tenía si no se envió en el form)
        if (array_key_exists('codigo', $data)) {
            $data['codigo'] = trim((string)$data['codigo']) ?: null;
        }

        $cliente->update($data);

        // Si el usuario eligió "Guardar y Volver", redirigir a index; de lo contrario, permanecer en la vista de edición con mensaje de éxito
        if ($request->input('redirect_to') === 'index') {
            return redirect()->route('clientes.index')->with('success', 'Cliente "' . $cliente->nombre . '" actualizado correctamente.');
        }

        return redirect()->route('clientes.edit', $cliente->id_cliente)->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy($id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->update(['estado' => 'ELIMINADO']);

        return redirect()->route('clientes.index')->with('success', 'Cliente eliminado correctamente.');
    }

    /**
     * Normalizar formatos estándar de DUI, NIT y NRC
     */
    private function normalizarDatosCliente(array $data): array
    {
        $tipoCliente = strtoupper(trim((string)($data['tipo_cliente'] ?? '')));

        // 1. Normalizar Documento (DUI o NIT)
        if (!empty($data['documento'])) {
            $digitsDoc = preg_replace('/\D/', '', (string)$data['documento']);
            if (strlen($digitsDoc) === 9) {
                $data['documento'] = substr($digitsDoc, 0, 8) . '-' . substr($digitsDoc, 8, 1);
            } elseif (strlen($digitsDoc) === 14) {
                $data['documento'] = substr($digitsDoc, 0, 4) . '-' . substr($digitsDoc, 4, 6) . '-' . substr($digitsDoc, 10, 3) . '-' . substr($digitsDoc, 13, 1);
            } else {
                $data['documento'] = trim($data['documento']);
            }
        } else {
            $data['documento'] = null;
        }

        // 2. Normalizar NIT (Independiente: si el usuario lo borra o lo deja vacío, queda NULL)
        if (!empty($data['nit'])) {
            $digitsNit = preg_replace('/\D/', '', (string)$data['nit']);
            if (strlen($digitsNit) === 14) {
                $data['nit'] = substr($digitsNit, 0, 4) . '-' . substr($digitsNit, 4, 6) . '-' . substr($digitsNit, 10, 3) . '-' . substr($digitsNit, 13, 1);
            } elseif (strlen($digitsNit) === 9) {
                $data['nit'] = substr($digitsNit, 0, 8) . '-' . substr($digitsNit, 8, 1);
            } else {
                $data['nit'] = trim($data['nit']);
            }
        } else {
            $data['nit'] = null;
        }

        // Si es empresa jurídica y el documento está vacío pero el NIT existe, respaldar en documento por compatibilidad legacy
        if ($tipoCliente === 'JURIDICO' && empty($data['documento']) && !empty($data['nit'])) {
            $data['documento'] = $data['nit'];
        }

        // 3. Normalizar NRC
        if (!empty($data['nrc'])) {
            $digitsNrc = preg_replace('/\D/', '', (string)$data['nrc']);
            if (strlen($digitsNrc) >= 2 && strlen($digitsNrc) <= 8) {
                $data['nrc'] = substr($digitsNrc, 0, -1) . '-' . substr($digitsNrc, -1);
            } else {
                $data['nrc'] = trim($data['nrc']);
            }
        } else {
            $data['nrc'] = null;
        }

        return $data;
    }
}
