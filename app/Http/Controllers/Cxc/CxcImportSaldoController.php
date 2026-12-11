<?php

namespace App\Http\Controllers\Cxc;

use App\Http\Controllers\Controller;
use App\Services\Cxc\CxcSaldoInicialImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CxcImportSaldoController extends Controller
{
    protected CxcSaldoInicialImportService $importService;

    public function __construct(CxcSaldoInicialImportService $importService)
    {
        $this->importService = $importService;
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
     * Pantalla principal de Carga Masiva de Saldos Iniciales (Excel .xlsx / CSV).
     */
    public function index()
    {
        return view('cxc.cargos.importar', [
            'analisis'      => null,
            'token'         => null,
            'nombreArchivo' => null,
            'camposDestino' => CxcSaldoInicialImportService::CAMPOS_DESTINO,
            'filtroEstado'  => 'TODAS',
        ]);
    }

    /**
     * Descarga la plantilla oficial en Excel (.xlsx) con 2 hojas (Formato + Catálogo de Clientes).
     */
    public function descargarPlantilla()
    {
        $binario = $this->importService->generarPlantillaExcel($this->idEmpresa());

        return response($binario, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="Plantilla_Saldos_Iniciales_CxC_' . now()->format('Ymd') . '.xlsx"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    /**
     * Sube un archivo (.xlsx / .csv) o re-analiza uno ya cargado al ajustar hoja, fila de encabezados o mapeo.
     */
    public function previsualizar(Request $request)
    {
        $this->limpiarTemporalesAntiguos();

        $token = trim((string) $request->input('token', ''));
        $meta = null;

        if ($request->hasFile('archivo')) {
            $request->validate([
                'archivo' => 'required|file|max:10240',
            ], [
                'archivo.required' => 'Seleccione un archivo Excel (.xlsx) o CSV para continuar.',
                'archivo.max'      => 'El archivo no debe superar 10 MB.',
            ]);

            $file = $request->file('archivo');
            $ext = strtolower((string) $file->getClientOriginalExtension());
            if (!in_array($ext, ['xlsx', 'csv', 'txt'], true)) {
                return redirect()->route('cxc.cargos.importar')
                    ->with('error', "Formato no soportado (.{$ext}). Suba un archivo Excel (.xlsx) o CSV (.csv).");
            }

            $dir = storage_path('app/cxc_imports');
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            $token = bin2hex(random_bytes(16));
            $destPath = $dir . DIRECTORY_SEPARATOR . $token . '.' . $ext;
            $file->move($dir, $token . '.' . $ext);

            $meta = [
                'path'          => $destPath,
                'ext'           => $ext,
                'original_name' => $file->getClientOriginalName(),
            ];
            session(["cxc_import_file_{$token}" => $meta]);
        } elseif ($token !== '' && preg_match('/^[a-f0-9]{32}$/', $token)) {
            $meta = session("cxc_import_file_{$token}");
        }

        if (!$meta || empty($meta['path']) || !is_file($meta['path'])) {
            return redirect()->route('cxc.cargos.importar')
                ->with('error', 'La sesión del archivo temporal expiró. Por favor suba nuevamente el archivo Excel/CSV.');
        }

        $opciones = [
            'sheet_index'                => (int) $request->input('sheet_index', 0),
            'header_row'                 => $request->has('header_row') && $request->input('header_row') !== '' ? (int) $request->input('header_row') : null,
            'mapeo'                      => $request->has('mapeo') && !$request->hasFile('archivo') ? $request->input('mapeo') : null,
            'crear_clientes_faltantes'   => $request->boolean('crear_clientes_faltantes', false),
            'actualizar_credito_cliente' => $request->boolean('actualizar_credito_cliente', false),
            'omitir_duplicados'          => $request->has('token') ? $request->boolean('omitir_duplicados', true) : true,
            'tipo_defecto'               => (string) $request->input('tipo_defecto', '03'),
            'fecha_corte'                => (string) $request->input('fecha_corte', now()->toDateString()),
        ];

        // Si cambió de hoja o fila de encabezados, volver a auto-mapear columnas
        if ($request->boolean('reset_mapeo', false)) {
            $opciones['mapeo'] = null;
        }

        try {
            $analisis = $this->importService->analizarArchivo(
                $meta['path'],
                $meta['ext'],
                $this->idEmpresa(),
                $opciones
            );

            return view('cxc.cargos.importar', [
                'analisis'      => $analisis,
                'token'         => $token,
                'nombreArchivo' => $meta['original_name'],
                'camposDestino' => CxcSaldoInicialImportService::CAMPOS_DESTINO,
                'filtroEstado'  => strtoupper((string) $request->input('filtro_estado', 'TODAS')),
            ]);
        } catch (\Throwable $e) {
            return redirect()->route('cxc.cargos.importar')
                ->with('error', 'No se pudo procesar el archivo: ' . $e->getMessage());
        }
    }

    /**
     * Confirma e importa transaccionalmente todas las filas válidas del archivo previsualizado.
     */
    public function confirmar(Request $request)
    {
        $token = trim((string) $request->input('token', ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return redirect()->route('cxc.cargos.importar')
                ->with('error', 'Token de carga inválido. Suba nuevamente el archivo.');
        }

        $meta = session("cxc_import_file_{$token}");
        if (!$meta || empty($meta['path']) || !is_file($meta['path'])) {
            return redirect()->route('cxc.cargos.importar')
                ->with('error', 'El archivo temporal expiró. Por favor suba el archivo nuevamente.');
        }

        $opciones = [
            'sheet_index'                => (int) $request->input('sheet_index', 0),
            'header_row'                 => $request->has('header_row') && $request->input('header_row') !== '' ? (int) $request->input('header_row') : null,
            'mapeo'                      => $request->input('mapeo', []),
            'crear_clientes_faltantes'   => $request->boolean('crear_clientes_faltantes', false),
            'actualizar_credito_cliente' => $request->boolean('actualizar_credito_cliente', false),
            'omitir_duplicados'          => $request->boolean('omitir_duplicados', true),
            'tipo_defecto'               => (string) $request->input('tipo_defecto', '03'),
            'fecha_corte'                => (string) $request->input('fecha_corte', now()->toDateString()),
        ];

        try {
            $res = $this->importService->ejecutarImportacion(
                $meta['path'],
                $meta['ext'],
                $this->idEmpresa(),
                $this->idUsuario(),
                $opciones
            );

            @unlink($meta['path']);
            session()->forget("cxc_import_file_{$token}");

            $msg = "Carga masiva completada: {$res['importados']} documento(s) importados por un saldo total de $"
                . number_format($res['total_saldo_cargado'], 2) . '.';

            if ($res['clientes_creados'] > 0) {
                $msg .= " Clientes nuevos creados: {$res['clientes_creados']}.";
            }
            if ($res['clientes_actualizados'] > 0) {
                $msg .= " Condiciones de crédito actualizadas: {$res['clientes_actualizados']}.";
            }
            if ($res['duplicadas_omitidas'] > 0) {
                $msg .= " Duplicados omitidos: {$res['duplicadas_omitidas']}.";
            }
            if ($res['errores_omitidos'] > 0) {
                $msg .= " Filas con error omitidas: {$res['errores_omitidos']}.";
            }

            return redirect()->route('cxc.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('cxc.cargos.importar')
                ->with('error', 'Error durante la importación (no se guardó ningún registro parcial): ' . $e->getMessage());
        }
    }

    /**
     * Elimina archivos temporales de importaciones previas con más de 2 horas de antigüedad.
     */
    protected function limpiarTemporalesAntiguos(): void
    {
        $dir = storage_path('app/cxc_imports');
        if (!is_dir($dir)) {
            return;
        }
        $limite = time() - 7200;
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            if (is_file($f) && @filemtime($f) < $limite) {
                @unlink($f);
            }
        }
    }
}
