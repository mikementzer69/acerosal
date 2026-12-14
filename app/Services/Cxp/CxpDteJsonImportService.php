<?php

namespace App\Services\Cxp;

use App\Models\Cxp\CxpCuenta;
use App\Models\Inventario\Proveedor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

class CxpDteJsonImportService
{
    public const CARPETA_SERVIDOR_REL = 'app/dte_compras';

    protected CxpService $cxpService;

    public function __construct(CxpService $cxpService)
    {
        $this->cxpService = $cxpService;
    }

    /**
     * Devuelve la ruta absoluta de la carpeta de entrada de JSON DTE en el servidor (la crea si no existe).
     */
    public function obtenerCarpetaServidor(): string
    {
        $dir = storage_path(self::CARPETA_SERVIDOR_REL);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /**
     * Cuenta cuántos archivos .json están esperando en la carpeta del servidor.
     */
    public function contarJsonsEnCarpetaServidor(): int
    {
        $dir = $this->obtenerCarpetaServidor();
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [];
        return count($files);
    }

    /**
     * Extrae archivos .json desde una subida múltiple (.json y/o .zip) hacia un lote temporal seguro.
     *
     * @param array<int, \Illuminate\Http\UploadedFile> $uploadedFiles
     */
    public function prepararLoteSubido(array $uploadedFiles): array
    {
        $token = bin2hex(random_bytes(16));
        $dir = storage_path('app/cxp_dte_batches/' . $token);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $guardados = 0;
        foreach ($uploadedFiles as $uf) {
            if (!$uf || !$uf->isValid()) {
                continue;
            }
            $ext = strtolower((string) $uf->getClientOriginalExtension());
            $origName = $uf->getClientOriginalName();

            if ($ext === 'json') {
                $rawContent = (string) @file_get_contents($uf->getRealPath());
                $decodedBundle = json_decode($rawContent, true);

                // Soportar paquete unificado del navegador (permite subir 100, 300+ JSONs en 1 solo envío sin límite max_file_uploads de PHP)
                if (is_array($decodedBundle) && !empty($decodedBundle['__acerosal_dte_bundle__']) && is_array($decodedBundle['files'] ?? null)) {
                    foreach ($decodedBundle['files'] as $item) {
                        $itemName = basename((string) ($item['name'] ?? 'dte.json'));
                        $itemBody = (string) ($item['content'] ?? '');
                        if (trim($itemBody) === '') {
                            continue;
                        }
                        $safeName = str_pad((string) (++$guardados), 4, '0', STR_PAD_LEFT) . '_' . preg_replace('/[^A-Za-z0-9._\-]/', '_', $itemName);
                        file_put_contents($dir . DIRECTORY_SEPARATOR . $safeName, $itemBody);
                    }
                } else {
                    $safeName = str_pad((string) (++$guardados), 4, '0', STR_PAD_LEFT) . '_' . preg_replace('/[^A-Za-z0-9._\-]/', '_', $origName);
                    $uf->move($dir, $safeName);
                }
            } elseif ($ext === 'zip' && class_exists(ZipArchive::class)) {
                $zip = new ZipArchive();
                if ($zip->open($uf->getRealPath()) === true) {
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entryName = $zip->getNameIndex($i);
                        if (!$entryName || str_ends_with($entryName, '/') || str_contains($entryName, '__MACOSX')) {
                            continue;
                        }
                        if (strtolower(pathinfo($entryName, PATHINFO_EXTENSION)) !== 'json') {
                            continue;
                        }
                        $content = $zip->getFromIndex($i);
                        if ($content !== false && trim($content) !== '') {
                            $base = basename($entryName);
                            $safeName = str_pad((string) (++$guardados), 4, '0', STR_PAD_LEFT) . '_' . preg_replace('/[^A-Za-z0-9._\-]/', '_', $base);
                            file_put_contents($dir . DIRECTORY_SEPARATOR . $safeName, $content);
                        }
                    }
                    $zip->close();
                }
            }
        }

        if ($guardados === 0) {
            @rmdir($dir);
            throw new \RuntimeException('No se encontró ningún archivo .json válido en los archivos cargados.');
        }

        return [
            'token'    => $token,
            'dir'      => $dir,
            'cantidad' => $guardados,
        ];
    }

    /**
     * Analiza todos los archivos .json de una carpeta (sea carpeta fija del servidor o lote subido)
     * SIN guardar aún en base de datos.
     */
    public function analizarCarpeta(
        string $directorio,
        int $idEmpresa,
        array $opciones = []
    ): array {
        if (!is_dir($directorio)) {
            throw new \RuntimeException('La carpeta de archivos JSON DTE no existe.');
        }

        $soloCredito = array_key_exists('solo_credito', $opciones) ? (bool) $opciones['solo_credito'] : false;
        $crearProveedores = array_key_exists('crear_proveedores', $opciones) ? (bool) $opciones['crear_proveedores'] : true;
        $diasCreditoDefecto = max(0, (int) ($opciones['dias_credito_defecto'] ?? 30));
        $categoriaDefecto = trim((string) ($opciones['categoria_gasto'] ?? 'Inventario / Acero')) ?: 'Inventario / Acero';

        $archivos = glob($directorio . DIRECTORY_SEPARATOR . '*.json') ?: [];
        sort($archivos);

        $cat = $this->cargarCatalogos($idEmpresa);
        $vistosLote = [];
        $provsNuevos = [];
        $filas = [];

        $resumen = [
            'total_archivos'     => count($archivos),
            'validos'            => 0,
            'duplicados'         => 0,
            'omitidos_condicion' => 0,
            'errores'            => 0,
            'proveedores_nuevos' => 0,
            'total_gravado'      => 0.00,
            'total_exento'       => 0.00,
            'total_iva'          => 0.00,
            'total_pagar'        => 0.00,
        ];

        foreach ($archivos as $path) {
            $nombreArch = basename($path);
            $raw = (string) @file_get_contents($path);
            $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

            $json = json_decode($raw, true);
            if (!is_array($json)) {
                $resumen['errores']++;
                $filas[] = $this->filaError($nombreArch, $path, 'El archivo no es un JSON válido.');
                continue;
            }

            // Soportar wrapper dteJson (string o array) usado por algunos emisores
            $sello = $json['selloRecibido']
                ?? ($json['respuestaMh']['selloRecibido'] ?? null)
                ?? ($json['sello_recibido'] ?? null);

            if (isset($json['dteJson'])) {
                $inner = is_string($json['dteJson']) ? json_decode($json['dteJson'], true) : $json['dteJson'];
                if (is_array($inner)) {
                    $json = $inner;
                }
            }

            $ident = $json['identificacion'] ?? null;
            $res = $json['resumen'] ?? null;
            if (!is_array($ident) || !is_array($res)) {
                $resumen['errores']++;
                $filas[] = $this->filaError($nombreArch, $path, 'Estructura JSON no corresponde a un DTE oficial del MH (falta identificacion o resumen).');
                continue;
            }

            $tipoDte = str_pad(trim((string) ($ident['tipoDte'] ?? '')), 2, '0', STR_PAD_LEFT);
            $uuid = strtoupper(trim((string) ($ident['codigoGeneracion'] ?? '')));
            $numControl = trim((string) ($ident['numeroControl'] ?? ''));
            $fecEmiRaw = trim((string) ($ident['fecEmi'] ?? ''));

            if ($uuid === '' && $numControl === '') {
                $resumen['errores']++;
                $filas[] = $this->filaError($nombreArch, $path, 'El DTE no contiene codigoGeneracion ni numeroControl.');
                continue;
            }

            // En DTE 14 (Sujeto Excluido) el proveedor viene en sujetoExcluido; en los demás viene en emisor
            $emisor = ($tipoDte === '14' && is_array($json['sujetoExcluido'] ?? null))
                ? $json['sujetoExcluido']
                : ($json['emisor'] ?? []);

            $provNombre = trim((string) ($emisor['nombre'] ?? ($emisor['nombreComercial'] ?? '')));
            $provNit = trim((string) ($emisor['nit'] ?? ($emisor['numDocumento'] ?? '')));
            $provNrc = trim((string) ($emisor['nrc'] ?? ''));
            $provDir = is_array($emisor['direccion'] ?? null)
                ? trim((string) ($emisor['direccion']['complemento'] ?? ''))
                : trim((string) ($emisor['direccion'] ?? ''));

            // Extraer montos fiscales
            $gravado = round((float) ($res['totalGravada'] ?? ($res['totalCompra'] ?? 0)), 2);
            $exento = round((float) (($res['totalExenta'] ?? 0) + ($res['totalNoSuj'] ?? 0)), 2);
            $iva = round((float) ($res['totalIva'] ?? 0), 2);

            // En CCF (03), ND (06) y NC (05) el IVA 13% viene dentro de resumen.tributos (codigo "20")
            if ($iva <= 0.004 && is_array($res['tributos'] ?? null)) {
                foreach ($res['tributos'] as $trib) {
                    $codT = (string) ($trib['codigo'] ?? '');
                    if ($codT === '20') {
                        $iva = round($iva + (float) ($trib['valor'] ?? 0), 2);
                    }
                }
            }

            $retPerc = round((float) (($res['ivaPerci1'] ?? 0) - ($res['ivaRete1'] ?? 0) - ($res['reteRenta'] ?? 0)), 2);
            $totalPagar = round((float) ($res['totalPagar'] ?? ($res['montoTotalOperacion'] ?? ($gravado + $exento + $iva))), 2);

            $condicionOp = (int) ($res['condicionOperacion'] ?? 1);
            $diasCredito = $this->extraerDiasCredito($res, $condicionOp, $diasCreditoDefecto);

            try {
                $fechaEmision = $fecEmiRaw !== '' ? Carbon::parse($fecEmiRaw)->startOfDay() : now()->startOfDay();
            } catch (\Throwable $e) {
                $fechaEmision = now()->startOfDay();
            }
            $fechaVenc = $fechaEmision->copy()->addDays($diasCredito);

            $tipoDocCxp = match ($tipoDte) {
                '03'    => 'CCF',
                '01'    => 'FAC',
                '06'    => 'ND',
                '11'    => 'IMPORT',
                '14'    => 'RECIBO',
                '05'    => 'NC',
                default => 'FAC',
            };

            $numDocCorto = $this->formatearNumeroDocumentoCorto($tipoDocCxp, $numControl, $uuid);

            // Buscar proveedor en catálogo
            $provMatch = $this->buscarProveedorEnCatalogo($provNombre, $provNit, $provNrc, $cat);
            $estadoFila = 'VALIDO';
            $motivo = '';

            // Validaciones
            if ($tipoDte === '05') {
                $estadoFila = 'OMITIDO';
                $motivo = 'Nota de Crédito (05): no se carga como deuda positiva en CxP.';
                $resumen['omitidos_condicion']++;
            } elseif ($totalPagar <= 0.004) {
                $estadoFila = 'ERROR';
                $motivo = 'El monto totalPagar del DTE es $0.00.';
                $resumen['errores']++;
            } elseif ($soloCredito && $condicionOp !== 2) {
                $estadoFila = 'OMITIDO';
                $motivo = 'DTE al Contado (condicionOperacion = 1) omitido por filtro "Solo Crédito".';
                $resumen['omitidos_condicion']++;
            } elseif (($uuid !== '' && isset($cat['uuids_existentes'][$uuid])) || ($numControl !== '' && isset($cat['controles_existentes'][strtoupper($numControl)]))) {
                $estadoFila = 'DUPLICADO';
                $motivo = 'Ya fue importado anteriormente en CxP (mismo UUID / N° Control).';
                $resumen['duplicados']++;
            } elseif ($uuid !== '' && isset($vistosLote[$uuid])) {
                $estadoFila = 'DUPLICADO';
                $motivo = "Archivo duplicado dentro del mismo lote ({$vistosLote[$uuid]}).";
                $resumen['duplicados']++;
            } elseif (!$provMatch && !$crearProveedores) {
                $estadoFila = 'ERROR';
                $motivo = "Proveedor no encontrado en catálogo: {$provNombre}";
                $resumen['errores']++;
            } else {
                if ($uuid !== '') {
                    $vistosLote[$uuid] = $nombreArch;
                }
                if (!$provMatch) {
                    $provsNuevos[mb_strtoupper($provNombre, 'UTF-8')] = true;
                    $motivo = 'Se creará proveedor automáticamente';
                }
                $resumen['validos']++;
                $resumen['total_gravado'] = round($resumen['total_gravado'] + $gravado, 2);
                $resumen['total_exento'] = round($resumen['total_exento'] + $exento, 2);
                $resumen['total_iva'] = round($resumen['total_iva'] + $iva, 2);
                $resumen['total_pagar'] = round($resumen['total_pagar'] + $totalPagar, 2);
            }

            $filas[] = [
                'archivo'               => $nombreArch,
                'path'                  => $path,
                'estado'                => $estadoFila,
                'motivo'                => $motivo,
                'tipo_dte'              => $tipoDte,
                'tipo_documento'        => $tipoDocCxp,
                'numero_documento'      => $numDocCorto,
                'dte_codigo_generacion' => $uuid,
                'dte_numero_control'    => $numControl,
                'dte_sello_recibido'    => $sello ? (string) $sello : null,
                'condicion_operacion'   => $condicionOp,
                'condicion_texto'       => $condicionOp === 2 ? 'Crédito' : ($condicionOp === 1 ? 'Contado' : 'Otro'),
                'fecha_emision'         => $fechaEmision->toDateString(),
                'fecha_emision_fmt'     => $fechaEmision->format('d/m/Y'),
                'dias_credito'          => $diasCredito,
                'fecha_vencimiento'     => $fechaVenc->toDateString(),
                'fecha_venc_fmt'        => $fechaVenc->format('d/m/Y'),
                'proveedor_id'          => $provMatch?->id_proveedor,
                'proveedor_nombre'      => $provMatch?->nombre ?: ($provNombre ?: 'PROVEEDOR DTE'),
                'proveedor_nit'         => $provNit,
                'proveedor_nrc'         => $provNrc,
                'proveedor_direccion'   => $provDir,
                'proveedor_nuevo'       => !$provMatch && $estadoFila === 'VALIDO',
                'categoria_gasto'       => $categoriaDefecto,
                'monto_gravado'         => $gravado,
                'monto_exento'          => $exento,
                'monto_iva'             => $iva,
                'monto_ret_perc'        => $retPerc,
                'total_pagar'           => $totalPagar,
            ];
        }

        $resumen['proveedores_nuevos'] = count($provsNuevos);

        return [
            'opciones' => [
                'solo_credito'         => $soloCredito,
                'crear_proveedores'    => $crearProveedores,
                'dias_credito_defecto' => $diasCreditoDefecto,
                'categoria_gasto'      => $categoriaDefecto,
            ],
            'resumen'  => $resumen,
            'filas'    => $filas,
        ];
    }

    /**
     * Importa transaccionalmente todos los DTE JSON válidos hacia cxp_cuentas + cxp_movimientos.
     * Si $moverProcesados = true (carpeta fija del servidor), mueve los .json importados a procesados/.
     */
    public function ejecutarImportacion(
        string $directorio,
        int $idEmpresa,
        ?int $idUsuario,
        array $opciones = [],
        bool $moverProcesados = false
    ): array {
        $analisis = $this->analizarCarpeta($directorio, $idEmpresa, $opciones);
        $validos = array_values(array_filter($analisis['filas'], fn($f) => $f['estado'] === 'VALIDO'));

        if (empty($validos)) {
            throw new \RuntimeException('No hay archivos JSON DTE válidos nuevos para importar.');
        }

        $importados = 0;
        $provsCreados = 0;
        $totalMonto = 0.00;
        $cacheNuevosProv = [];
        $archivosProcesados = [];

        DB::transaction(function () use (
            $validos,
            $idEmpresa,
            $idUsuario,
            &$importados,
            &$provsCreados,
            &$totalMonto,
            &$cacheNuevosProv,
            &$archivosProcesados
        ) {
            foreach ($validos as $f) {
                $idProv = $f['proveedor_id'];

                if (!$idProv) {
                    $key = $this->normNombre($f['proveedor_nombre']);
                    if (isset($cacheNuevosProv[$key])) {
                        $idProv = $cacheNuevosProv[$key];
                    } else {
                        $nuevo = $this->crearProveedorDesdeDte($f);
                        $idProv = (int) $nuevo->id_proveedor;
                        $cacheNuevosProv[$key] = $idProv;
                        $provsCreados++;
                    }
                }

                $this->cxpService->registrarCargo([
                    'id_proveedor'          => $idProv,
                    'origen'                => 'DTE_JSON',
                    'tipo_documento'        => $f['tipo_documento'],
                    'numero_documento'      => $f['numero_documento'],
                    'dte_codigo_generacion' => $f['dte_codigo_generacion'],
                    'dte_numero_control'    => $f['dte_numero_control'],
                    'dte_sello_recibido'    => $f['dte_sello_recibido'],
                    'condicion_operacion'   => $f['condicion_operacion'],
                    'fecha_emision'         => $f['fecha_emision'],
                    'dias_credito'          => $f['dias_credito'],
                    'fecha_vencimiento'     => $f['fecha_vencimiento'],
                    'categoria_gasto'       => $f['categoria_gasto'],
                    'monto_gravado'         => $f['monto_gravado'],
                    'monto_exento'          => $f['monto_exento'],
                    'monto_iva'             => $f['monto_iva'],
                    'monto_ret_perc'        => $f['monto_ret_perc'],
                    'monto_original'        => $f['total_pagar'],
                    'saldo_pendiente'       => $f['total_pagar'],
                    'observaciones'         => "Importado desde JSON DTE ({$f['archivo']}) — {$f['condicion_texto']}",
                ], $idEmpresa, $idUsuario);

                $importados++;
                $totalMonto = round($totalMonto + (float) $f['total_pagar'], 2);
                $archivosProcesados[] = $f['path'];
            }
        });

        // Mover archivos procesados a subcarpeta procesados/ si provienen de la carpeta fija del servidor
        if ($moverProcesados && !empty($archivosProcesados)) {
            $destDir = $directorio . DIRECTORY_SEPARATOR . 'procesados';
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0775, true);
            }
            foreach ($archivosProcesados as $srcPath) {
                if (is_file($srcPath)) {
                    @rename($srcPath, $destDir . DIRECTORY_SEPARATOR . basename($srcPath));
                }
            }
        }

        return [
            'importados'          => $importados,
            'proveedores_creados' => $provsCreados,
            'duplicados_omitidos' => $analisis['resumen']['duplicados'],
            'errores_omitidos'    => $analisis['resumen']['errores'],
            'total_monto'         => $totalMonto,
        ];
    }

    // =========================================================================
    // UTILIDADES INTERNAS
    // =========================================================================

    protected function filaError(string $archivo, string $path, string $motivo): array
    {
        return [
            'archivo'               => $archivo,
            'path'                  => $path,
            'estado'                => 'ERROR',
            'motivo'                => $motivo,
            'tipo_dte'              => '--',
            'tipo_documento'        => '--',
            'numero_documento'      => '---',
            'dte_codigo_generacion' => '',
            'dte_numero_control'    => '',
            'dte_sello_recibido'    => null,
            'condicion_operacion'   => 0,
            'condicion_texto'       => '---',
            'fecha_emision'         => null,
            'fecha_emision_fmt'     => '---',
            'dias_credito'          => 0,
            'fecha_vencimiento'     => null,
            'fecha_venc_fmt'        => '---',
            'proveedor_id'          => null,
            'proveedor_nombre'      => '---',
            'proveedor_nit'         => '',
            'proveedor_nrc'         => '',
            'proveedor_direccion'   => '',
            'proveedor_nuevo'       => false,
            'categoria_gasto'       => '',
            'monto_gravado'         => 0.00,
            'monto_exento'          => 0.00,
            'monto_iva'             => 0.00,
            'monto_ret_perc'        => 0.00,
            'total_pagar'           => 0.00,
        ];
    }

    protected function extraerDiasCredito(array $resumen, int $condicionOp, int $defecto): int
    {
        if ($condicionOp === 1) {
            return 0;
        }
        $pagos = $resumen['pagos'] ?? [];
        if (is_array($pagos) && !empty($pagos[0])) {
            $plazo = (string) ($pagos[0]['plazo'] ?? '');
            $periodo = (int) ($pagos[0]['periodo'] ?? 0);
            if ($periodo > 0) {
                return match ($plazo) {
                    '01'    => $periodo,
                    '02'    => $periodo * 30,
                    '03'    => $periodo * 365,
                    default => $periodo,
                };
            }
        }
        return $defecto;
    }

    protected function formatearNumeroDocumentoCorto(string $tipoDoc, string $numControl, string $uuid): string
    {
        if ($numControl !== '') {
            // DTE-03-M001P001-000000000000123 -> CCF-123 (o mantener los últimos dígitos significativos)
            $partes = explode('-', $numControl);
            $ult = end($partes);
            if ($ult !== false && ctype_digit($ult)) {
                $num = ltrim($ult, '0') ?: '0';
                return "{$tipoDoc}-{$num}";
            }
            return mb_substr($numControl, 0, 50, 'UTF-8');
        }
        return $tipoDoc . '-' . substr($uuid, 0, 8);
    }

    protected function cargarCatalogos(int $idEmpresa): array
    {
        $proveedores = Proveedor::activos()->get();
        $porNombre = [];
        $porDoc = [];

        foreach ($proveedores as $p) {
            $k = $this->normNombre((string) $p->nombre);
            if ($k !== '') {
                $porNombre[$k] = $p;
            }
            foreach (['nit', 'nrc'] as $col) {
                if (isset($p->{$col}) && $p->{$col}) {
                    $clean = preg_replace('/[^A-Za-z0-9]/', '', strtoupper((string) $p->{$col}));
                    if ($clean !== '') {
                        $porDoc[$clean] = $p;
                    }
                }
            }
        }

        $uuids = [];
        $controles = [];
        if (Schema::hasColumn('cxp_cuentas', 'dte_codigo_generacion')) {
            $existentes = CxpCuenta::where('id_empresa', $idEmpresa)
                ->where('estado', '!=', 'ANULADA')
                ->get(['dte_codigo_generacion', 'dte_numero_control']);
            foreach ($existentes as $e) {
                if (!empty($e->dte_codigo_generacion)) {
                    $uuids[strtoupper(trim((string) $e->dte_codigo_generacion))] = true;
                }
                if (!empty($e->dte_numero_control)) {
                    $controles[strtoupper(trim((string) $e->dte_numero_control))] = true;
                }
            }
        }

        return [
            'por_nombre'           => $porNombre,
            'por_doc'              => $porDoc,
            'uuids_existentes'     => $uuids,
            'controles_existentes' => $controles,
        ];
    }

    protected function buscarProveedorEnCatalogo(string $nombre, string $nit, string $nrc, array $cat): ?Proveedor
    {
        foreach ([$nit, $nrc] as $doc) {
            $clean = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($doc));
            if ($clean !== '' && isset($cat['por_doc'][$clean])) {
                return $cat['por_doc'][$clean];
            }
        }
        $k = $this->normNombre($nombre);
        return ($k !== '' && isset($cat['por_nombre'][$k])) ? $cat['por_nombre'][$k] : null;
    }

    protected function crearProveedorDesdeDte(array $f): Proveedor
    {
        $attrs = [
            'nombre'    => mb_substr(trim((string) $f['proveedor_nombre']), 0, 150, 'UTF-8'),
            'origen'    => 'Nacional',
            'direccion' => mb_substr(trim((string) ($f['proveedor_direccion'] ?: 'El Salvador')), 0, 250, 'UTF-8'),
            'nit'       => $f['proveedor_nit'] ?: null,
            'nrc'       => $f['proveedor_nrc'] ?: null,
            'eliminado' => 0,
        ];

        $cols = Schema::getColumnListing('proveedores');
        $filtrado = array_intersect_key($attrs, array_flip($cols));

        return Proveedor::create($filtrado);
    }

    protected function normNombre(string $txt): string
    {
        $txt = mb_strtoupper(trim($txt), 'UTF-8');
        $txt = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], $txt);
        $txt = preg_replace('/[^A-Z0-9\s]/', ' ', $txt) ?? '';
        return trim(preg_replace('/\s+/', ' ', $txt) ?? '');
    }
}
