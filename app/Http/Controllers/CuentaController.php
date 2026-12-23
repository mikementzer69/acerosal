<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Services\Contabilidad\CatalogoCuentasImportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CuentaController extends Controller
{
    public function index(Request $request)
    {
        $codigo = $request->input('codigo');
        $nombre = $request->input('nombre');
        $tipo   = $request->input('tipo');

        $query = Cuenta::with('parent');

        if ($codigo) {
            $query->where('codigo', 'like', "%{$codigo}%");
        }
        if ($nombre) {
            $query->where('nombre', 'like', "%{$nombre}%");
        }
        if ($tipo) {
            $query->where('tipo', $tipo);
        }

        $cuentas = $query->orderBy('codigo')->paginate(25)->withQueryString();

        return view('Cuentas.index', compact('cuentas', 'codigo', 'nombre', 'tipo'));
    }

    public function create()
    {
        $cuentas_padre = Cuenta::orderBy('codigo')->get();
        return view('Cuentas.create', compact('cuentas_padre'));
    }

    public function store(Request $request)
    {
        $idEmpresa = (int) session('idEmpresa');

        $validated = $request->validate([
            'codigo'    => [
                'required',
                'max:30',
                Rule::unique('cuentas', 'codigo')->where('idEmpresa', $idEmpresa),
            ],
            'nombre'    => 'required|max:255',
            'tipo'      => ['required', Rule::in(Cuenta::TIPOS)],
            'parent_id' => 'nullable|exists:cuentas,id',
        ]);

        $validated['es_movimiento'] = $request->has('es_movimiento') ? 1 : 0;
        $validated['activo']        = $request->has('activo') ? 1 : 0;
        $validated['idEmpresa']     = $idEmpresa;

        Cuenta::create($validated);

        return redirect()
            ->route('cuentas.index')
            ->with('msg', 'Cuenta creada con éxito.');
    }

    public function edit(Cuenta $cuenta)
    {
        $cuentas_padre = Cuenta::where('id', '!=', $cuenta->id)
            ->orderBy('codigo')
            ->get();

        return view('Cuentas.edit', compact('cuenta', 'cuentas_padre'));
    }

    public function update(Request $request, Cuenta $cuenta)
    {
        $idEmpresa = (int) session('idEmpresa');

        $validated = $request->validate([
            'codigo'    => [
                'required',
                'max:30',
                Rule::unique('cuentas', 'codigo')
                    ->where('idEmpresa', $idEmpresa)
                    ->ignore($cuenta->id),
            ],
            'nombre'    => 'required|max:255',
            'tipo'      => ['required', Rule::in(Cuenta::TIPOS)],
            'parent_id' => 'nullable|exists:cuentas,id',
        ]);

        $validated['es_movimiento'] = $request->has('es_movimiento') ? 1 : 0;
        $validated['activo']        = $request->has('activo') ? 1 : 0;

        $cuenta->update($validated);

        return redirect()
            ->route('cuentas.index')
            ->with('msg', 'Cuenta actualizada correctamente.');
    }

    public function destroy(Cuenta $cuenta)
    {
        $cuenta->delete();

        return redirect()
            ->route('cuentas.index')
            ->with('msg', 'Cuenta eliminada.');
    }

    // =========================================================================
    // CARGA MASIVA DE CATÁLOGO DE CUENTAS (.xlsx / .csv)
    // =========================================================================
    public function importarForm()
    {
        $idEmpresa = (int) session('idEmpresa');
        $nombreEmpresa = (string) (session('nombreEmpresa') ?: ("Empresa #{$idEmpresa}"));
        $totalActual = Cuenta::count();

        return view('Cuentas.importar', [
            'idEmpresa' => $idEmpresa,
            'nombreEmpresa' => $nombreEmpresa,
            'totalActual' => $totalActual,
            'preview' => null,
        ]);
    }

    public function previsualizarImportacion(Request $request, CatalogoCuentasImportService $service)
    {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx,csv,txt|max:10240',
        ]);

        $idEmpresa = (int) session('idEmpresa');
        $nombreEmpresa = (string) (session('nombreEmpresa') ?: ("Empresa #{$idEmpresa}"));
        $totalActual = Cuenta::count();

        try {
            $archivo = $request->file('archivo');
            $parsed = $service->parsearArchivo(
                $archivo->getRealPath(),
                $archivo->getClientOriginalExtension()
            );

            // Guardar temporalmente en sesión para confirmar sin re-subir el archivo
            session(['cuentas_import_preview' => [
                'id_empresa' => $idEmpresa,
                'nombre_archivo' => $archivo->getClientOriginalName(),
                'cuentas' => $parsed['cuentas'],
            ]]);

            return view('Cuentas.importar', [
                'idEmpresa' => $idEmpresa,
                'nombreEmpresa' => $nombreEmpresa,
                'totalActual' => $totalActual,
                'nombreArchivo' => $archivo->getClientOriginalName(),
                'preview' => $parsed,
            ]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Error al leer el archivo: ' . $e->getMessage());
        }
    }

    public function confirmarImportacion(CatalogoCuentasImportService $service)
    {
        $idEmpresa = (int) session('idEmpresa');
        $data = session('cuentas_import_preview');

        if (!$data || empty($data['cuentas'])) {
            return redirect()
                ->route('cuentas.importar')
                ->with('error', 'No hay ninguna previsualización activa. Por favor sube el archivo nuevamente.');
        }

        if ((int) ($data['id_empresa'] ?? 0) !== $idEmpresa) {
            session()->forget('cuentas_import_preview');
            return redirect()
                ->route('cuentas.importar')
                ->with('error', 'La empresa activa cambió desde la previsualización. Vuelve a subir el archivo.');
        }

        try {
            $res = $service->importar($data['cuentas'], $idEmpresa);
            session()->forget('cuentas_import_preview');

            return redirect()
                ->route('cuentas.index')
                ->with('msg', "Catálogo importado correctamente: {$res['creadas']} creadas, {$res['actualizadas']} actualizadas, {$res['enlazadas']} jerarquías padre-hijo enlazadas.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('cuentas.importar')
                ->with('error', 'No se pudo completar la importación: ' . $e->getMessage());
        }
    }
}
