<?php

namespace App\Services\Contabilidad;

use App\Models\Cuenta;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class CatalogoCuentasImportService
{
    /**
     * Lee un archivo .xlsx o .csv y devuelve la estructura normalizada lista para previsualizar o importar.
     */
    public function parsearArchivo(string $rutaArchivo, string $extension = 'xlsx'): array
    {
        $ext = strtolower($extension);
        $filasCrudas = ($ext === 'csv' || $ext === 'txt')
            ? $this->leerCsv($rutaArchivo)
            : $this->leerXlsxCatalogo($rutaArchivo);

        $cuentas = [];
        $codigosVistos = [];
        $duplicados = [];
        $errores = [];
        $resumenTipos = [
            'activo' => 0,
            'pasivo' => 0,
            'patrimonio' => 0,
            'costo' => 0,
            'gasto' => 0,
            'ingreso' => 0,
            'cierre' => 0,
        ];
        $movSi = 0;
        $movNo = 0;
        $conSaldoIgnorado = 0;

        foreach ($filasCrudas as $numFila => $r) {
            $codigo = trim((string) ($r[0] ?? ''));
            $nombre = trim((string) ($r[1] ?? ''));
            $tipoRaw = trim((string) ($r[2] ?? ''));
            $padreRaw = trim((string) ($r[3] ?? ''));
            $movRaw = strtoupper(trim((string) ($r[4] ?? '')));
            $saldoDebe = (float) ($r[5] ?? 0);
            $saldoHaber = (float) ($r[6] ?? 0);

            if ($codigo === '' && $nombre === '') {
                continue;
            }

            // Saltar encabezados y filas descriptivas del formato
            $codLower = mb_strtolower($codigo, 'UTF-8');
            if (
                str_contains($codLower, 'catálogo') ||
                str_contains($codLower, 'catalogo') ||
                str_contains($codLower, 'pegue') ||
                str_contains($codLower, 'código') ||
                str_contains($codLower, 'codigo')
            ) {
                continue;
            }

            if ($codigo === '' || $nombre === '') {
                $errores[] = "Fila {$numFila}: falta código o nombre de cuenta.";
                continue;
            }

            if (mb_strlen($codigo) > 30) {
                $errores[] = "Fila {$numFila}: el código '{$codigo}' excede 30 caracteres.";
                continue;
            }

            if (isset($codigosVistos[$codigo])) {
                $duplicados[] = "Fila {$numFila}: código duplicado '{$codigo}' ({$nombre}).";
                continue;
            }
            $codigosVistos[$codigo] = true;

            $tipo = $this->resolverTipo($codigo, $tipoRaw);
            $codigoPadre = ($padreRaw === '' || $padreRaw === '0') ? null : $padreRaw;
            $esMovimiento = in_array($movRaw, ['SI', 'SÍ', 'S', '1', 'TRUE', 'YES'], true);

            if ($saldoDebe > 0 || $saldoHaber > 0) {
                $conSaldoIgnorado++;
            }

            $resumenTipos[$tipo] = ($resumenTipos[$tipo] ?? 0) + 1;
            $esMovimiento ? $movSi++ : $movNo++;

            $cuentas[] = [
                'codigo' => $codigo,
                'nombre' => $nombre,
                'tipo' => $tipo,
                'tipo_excel' => $tipoRaw,
                'codigo_padre' => $codigoPadre,
                'es_movimiento' => $esMovimiento,
            ];
        }

        // Validar padres huérfanos
        $huerfanos = [];
        foreach ($cuentas as $c) {
            if ($c['codigo_padre'] !== null && !isset($codigosVistos[$c['codigo_padre']])) {
                $huerfanos[] = "Cuenta {$c['codigo']} apunta a padre '{$c['codigo_padre']}' que no está en el archivo.";
            }
        }

        return [
            'cuentas' => $cuentas,
            'resumen' => [
                'total' => count($cuentas),
                'movimiento_si' => $movSi,
                'agrupacion_no' => $movNo,
                'por_tipo' => $resumenTipos,
                'con_saldo_ignorado' => $conSaldoIgnorado,
            ],
            'duplicados' => $duplicados,
            'huerfanos' => $huerfanos,
            'errores' => $errores,
        ];
    }

    /**
     * Importa el catálogo de cuentas para la empresa indicada dentro de una transacción.
     */
    public function importar(array $cuentas, int $idEmpresa): array
    {
        return DB::transaction(function () use ($cuentas, $idEmpresa) {
            $creadas = 0;
            $actualizadas = 0;
            $mapaIds = [];

            // Cargar IDs existentes para evitar consultas por fila
            $existentes = Cuenta::withoutGlobalScope('empresa')
                ->where('idEmpresa', $idEmpresa)
                ->pluck('id', 'codigo')
                ->toArray();

            // Pasada 1: crear / actualizar todas las cuentas (parent_id se enlaza en pasada 2)
            foreach ($cuentas as $c) {
                $codigo = (string) $c['codigo'];
                $datos = [
                    'idEmpresa' => $idEmpresa,
                    'codigo' => $codigo,
                    'nombre' => (string) $c['nombre'],
                    'tipo' => (string) $c['tipo'],
                    'es_movimiento' => !empty($c['es_movimiento']),
                    'activo' => true,
                ];

                if (isset($existentes[$codigo])) {
                    DB::table('cuentas')
                        ->where('id', $existentes[$codigo])
                        ->update([
                            'nombre' => $datos['nombre'],
                            'tipo' => $datos['tipo'],
                            'es_movimiento' => $datos['es_movimiento'] ? 1 : 0,
                            'activo' => 1,
                            'updated_at' => now(),
                        ]);
                    $mapaIds[$codigo] = (int) $existentes[$codigo];
                    $actualizadas++;
                } else {
                    $idNuevo = DB::table('cuentas')->insertGetId([
                        'idEmpresa' => $idEmpresa,
                        'codigo' => $datos['codigo'],
                        'nombre' => $datos['nombre'],
                        'tipo' => $datos['tipo'],
                        'parent_id' => null,
                        'es_movimiento' => $datos['es_movimiento'] ? 1 : 0,
                        'activo' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $mapaIds[$codigo] = (int) $idNuevo;
                    $creadas++;
                }
            }

            // Pasada 2: enlazar parent_id usando (idEmpresa, codigo)
            $enlazadas = 0;
            foreach ($cuentas as $c) {
                $codigo = (string) $c['codigo'];
                $codPadre = $c['codigo_padre'] ?? null;
                $idHijo = $mapaIds[$codigo] ?? null;
                if (!$idHijo) {
                    continue;
                }
                $idPadre = ($codPadre !== null && isset($mapaIds[$codPadre])) ? $mapaIds[$codPadre] : null;
                if ($idPadre === $idHijo) {
                    $idPadre = null;
                }
                DB::table('cuentas')
                    ->where('id', $idHijo)
                    ->where('idEmpresa', $idEmpresa)
                    ->update(['parent_id' => $idPadre]);
                if ($idPadre !== null) {
                    $enlazadas++;
                }
            }

            return [
                'creadas' => $creadas,
                'actualizadas' => $actualizadas,
                'enlazadas' => $enlazadas,
                'total' => $creadas + $actualizadas,
            ];
        });
    }

    /**
     * Mapea el tipo contable de forma consistente con El Salvador:
     * 1* -> activo | 2* -> pasivo | 3* -> patrimonio
     * 41* -> costo | 4* -> gasto | 5* -> ingreso | 6* -> cierre
     */
    private function resolverTipo(string $codigo, string $tipoRaw): string
    {
        $t = mb_strtolower(trim($tipoRaw), 'UTF-8');

        if (in_array($t, ['activo', 'pasivo', 'patrimonio', 'ingreso', 'costo', 'gasto', 'cierre'], true)) {
            return $t;
        }
        if ($t === 'capital') {
            return 'patrimonio';
        }

        if (str_starts_with($codigo, '1')) {
            return 'activo';
        }
        if (str_starts_with($codigo, '2')) {
            return 'pasivo';
        }
        if (str_starts_with($codigo, '3')) {
            return 'patrimonio';
        }
        if (str_starts_with($codigo, '41')) {
            return 'costo';
        }
        if (str_starts_with($codigo, '4')) {
            return 'gasto';
        }
        if (str_starts_with($codigo, '5')) {
            return 'ingreso';
        }
        if (str_starts_with($codigo, '6')) {
            return 'cierre';
        }

        return 'activo';
    }

    private function leerXlsxCatalogo(string $rutaArchivo): array
    {
        $zip = new ZipArchive();
        if ($zip->open($rutaArchivo) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        try {
            $strings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $sx = @simplexml_load_string($ssXml);
                if ($sx && isset($sx->si)) {
                    foreach ($sx->si as $si) {
                        if (isset($si->t)) {
                            $strings[] = (string) $si->t;
                        } else {
                            $txt = '';
                            foreach ($si->r as $r) {
                                $txt .= (string) $r->t;
                            }
                            $strings[] = $txt;
                        }
                    }
                }
            }

            $wbXml = $zip->getFromName('xl/workbook.xml');
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($wbXml === false || $relsXml === false) {
                throw new \RuntimeException('El archivo Excel no tiene una estructura válida.');
            }

            $wb = simplexml_load_string($wbXml);
            $rels = simplexml_load_string($relsXml);
            $relMap = [];
            foreach ($rels->Relationship as $rel) {
                $relMap[(string) $rel['Id']] = (string) $rel['Target'];
            }

            $sheets = [];
            foreach ($wb->sheets->sheet as $sh) {
                $rid = (string) $sh->attributes('r', true)['id'];
                $target = ltrim($relMap[$rid] ?? '', '/');
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $sheets[] = [
                    'name' => (string) $sh['name'],
                    'target' => $target,
                ];
            }

            if (empty($sheets)) {
                throw new \RuntimeException('El archivo Excel no contiene hojas.');
            }

            // Buscar pestaña "Catalogo" / "Catálogo", o usar la 2da pestaña si existe, o la 1ra
            $seleccionada = null;
            foreach ($sheets as $sh) {
                $norm = mb_strtolower($sh['name'], 'UTF-8');
                if (str_contains($norm, 'catalogo') || str_contains($norm, 'catálogo')) {
                    $seleccionada = $sh;
                    break;
                }
            }
            if (!$seleccionada) {
                $seleccionada = $sheets[1] ?? $sheets[0];
            }

            $sheetXmlStr = $zip->getFromName($seleccionada['target']);
            if ($sheetXmlStr === false) {
                throw new \RuntimeException("No se pudo leer la hoja '{$seleccionada['name']}'.");
            }

            $xml = simplexml_load_string($sheetXmlStr);
            $filas = [];
            $numFila = 0;

            foreach ($xml->sheetData->row as $row) {
                $numFila++;
                $r = [];
                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $ci = $this->colIndex($ref);
                    $t = (string) $c['t'];
                    $v = isset($c->v) ? (string) $c->v : '';
                    if ($t === 's') {
                        $v = $strings[(int) $v] ?? '';
                    } elseif ($t === 'inlineStr' && isset($c->is->t)) {
                        $v = (string) $c->is->t;
                    }
                    $r[$ci] = $v;
                }
                $filas[$numFila] = $r;
            }

            return $filas;
        } finally {
            $zip->close();
        }
    }

    private function leerCsv(string $rutaArchivo): array
    {
        $filas = [];
        $handle = fopen($rutaArchivo, 'r');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo leer el archivo CSV.');
        }

        // Detectar delimitador (; o ,)
        $primeraLinea = fgets($handle) ?: '';
        $delim = (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) ? ';' : ',';
        rewind($handle);

        $num = 0;
        while (($data = fgetcsv($handle, 0, $delim)) !== false) {
            $num++;
            $filas[$num] = $data;
        }
        fclose($handle);
        return $filas;
    }

    private function colIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/', strtoupper($ref), $m)) {
            return 0;
        }
        $n = 0;
        $len = strlen($m[1]);
        for ($i = 0; $i < $len; $i++) {
            $n = $n * 26 + (ord($m[1][$i]) - 64);
        }
        return $n - 1;
    }
}
