<?php

namespace App\Http\Controllers\Cxp;

use App\Http\Controllers\Controller;
use App\Models\Cxp\CxpCuenta;
use App\Services\Cxp\CxpDteJsonImportService;
use Illuminate\Http\Request;

class CxpDteImportController extends Controller
{
    protected CxpDteJsonImportService $dteService;

    public function __construct(CxpDteJsonImportService $dteService)
    {
        $this->dteService = $dteService;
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
     * Pantalla principal de Importación Masiva de JSON DTE de Proveedores (CxP).
     */
    public function index()
    {
        $carpetaServidor = $this->dteService->obtenerCarpetaServidor();
        $pendientesServidor = $this->dteService->contarJsonsEnCarpetaServidor();
        $categorias = CxpCuenta::CATEGORIAS_GASTO;

        return view('cxp.dte.importar', [
            'carpetaServidor'    => $carpetaServidor,
            'pendientesServidor' => $pendientesServidor,
            'categorias'         => $categorias,
            'analisis'           => null,
            'modoFuente'         => null,
            'token'              => null,
        ]);
    }

    /**
     * Analiza y previsualiza archivos JSON DTE desde subida múltiple (.json / .zip) o desde la carpeta fija del servidor.
     */
    public function previsualizar(Request $request)
    {
        $this->limpiarLotesAntiguos();

        $modo = strtolower(trim((string) $request->input('modo', 'subir')));
        $token = trim((string) $request->input('token', ''));
        $directorio = null;

        try {
            if ($modo === 'carpeta') {
                $directorio = $this->dteService->obtenerCarpetaServidor();
                $token = '';
            } elseif ($request->hasFile('archivos')) {
                $lote = $this->dteService->prepararLoteSubido((array) $request->file('archivos'));
                $token = $lote['token'];
                $directorio = $lote['dir'];
                session(["cxp_dte_batch_{$token}" => $directorio]);
                $modo = 'subir';
            } elseif ($token !== '' && preg_match('/^[a-f0-9]{32}$/', $token)) {
                $directorio = session("cxp_dte_batch_{$token}");
                $modo = 'subir';
            }

            if (!$directorio || !is_dir($directorio)) {
                return redirect()->route('cxp.dte.importar')
                    ->with('error', 'Seleccione uno o más archivos .json / .zip o utilice la carpeta del servidor.');
            }

            $opciones = [
                'solo_credito'         => $request->boolean('solo_credito', false),
                'crear_proveedores'    => $request->has('crear_proveedores') ? $request->boolean('crear_proveedores') : true,
                'dias_credito_defecto' => (int) $request->input('dias_credito_defecto', 30),
                'categoria_gasto'      => (string) $request->input('categoria_gasto', 'Inventario / Acero'),
            ];

            $analisis = $this->dteService->analizarCarpeta($directorio, $this->idEmpresa(), $opciones);

            return view('cxp.dte.importar', [
                'carpetaServidor'    => $this->dteService->obtenerCarpetaServidor(),
                'pendientesServidor' => $this->dteService->contarJsonsEnCarpetaServidor(),
                'categorias'         => CxpCuenta::CATEGORIAS_GASTO,
                'analisis'           => $analisis,
                'modoFuente'         => $modo,
                'token'              => $token,
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('cxp.dte.importar')
                ->with('error', 'Error al analizar los archivos JSON DTE: ' . $e->getMessage());
        }
    }

    /**
     * Confirma e importa transaccionalmente los JSON DTE válidos hacia cxp_cuentas.
     */
    public function confirmar(Request $request)
    {
        $modo = strtolower(trim((string) $request->input('modo', 'subir')));
        $token = trim((string) $request->input('token', ''));
        $moverProcesados = false;
        $directorio = null;

        if ($modo === 'carpeta') {
            $directorio = $this->dteService->obtenerCarpetaServidor();
            $moverProcesados = true;
        } elseif ($token !== '' && preg_match('/^[a-f0-9]{32}$/', $token)) {
            $directorio = session("cxp_dte_batch_{$token}");
        }

        if (!$directorio || !is_dir($directorio)) {
            return redirect()->route('cxp.dte.importar')
                ->with('error', 'El lote de archivos JSON expiró. Por favor súbalos o escanee la carpeta nuevamente.');
        }

        $opciones = [
            'solo_credito'         => $request->boolean('solo_credito', false),
            'crear_proveedores'    => $request->boolean('crear_proveedores', true),
            'dias_credito_defecto' => (int) $request->input('dias_credito_defecto', 30),
            'categoria_gasto'      => (string) $request->input('categoria_gasto', 'Inventario / Acero'),
        ];

        try {
            $res = $this->dteService->ejecutarImportacion(
                $directorio,
                $this->idEmpresa(),
                $this->idUsuario(),
                $opciones,
                $moverProcesados
            );

            // Limpiar lote temporal si vino de subida del navegador
            if ($modo !== 'carpeta' && $token !== '') {
                $this->borrarDirectorio($directorio);
                session()->forget("cxp_dte_batch_{$token}");
            }

            $msg = "Importación JSON DTE completada: {$res['importados']} factura(s) agregadas a CxP por \$"
                . number_format($res['total_monto'], 2) . '.';
            if ($res['proveedores_creados'] > 0) {
                $msg .= " Proveedores nuevos creados: {$res['proveedores_creados']}.";
            }
            if ($res['duplicados_omitidos'] > 0) {
                $msg .= " Duplicados omitidos: {$res['duplicados_omitidos']}.";
            }
            if ($moverProcesados) {
                $msg .= ' Los archivos procesados se movieron a procesados/.';
            }

            return redirect()->route('cxp.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('cxp.dte.importar')
                ->with('error', 'Error al importar JSON DTE: ' . $e->getMessage());
        }
    }

    protected function limpiarLotesAntiguos(): void
    {
        $base = storage_path('app/cxp_dte_batches');
        if (!is_dir($base)) {
            return;
        }
        $limite = time() - 7200;
        foreach (glob($base . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (@filemtime($dir) < $limite) {
                $this->borrarDirectorio($dir);
            }
        }
    }

    protected function borrarDirectorio(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        @rmdir($dir);
    }
}
