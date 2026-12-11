<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lector nativo sin dependencias externas para archivos Excel (.xlsx / OpenXML) y CSV (.csv / .txt).
 * - Soporta múltiples hojas en .xlsx
 * - Resuelve sharedStrings, inlineStr, fórmulas con valor cacheado y fechas seriales de Excel
 * - Detecta delimitador (coma, punto y coma o tab) y codificación UTF-8 / Windows-1252 en CSV
 */
class SimpleXlsxReader
{
    /**
     * Lee el listado de hojas y las filas de la hoja seleccionada (por índice 0-based).
     *
     * @return array{
     *   sheets: array<int, string>,
     *   sheet_index: int,
     *   sheet_name: string,
     *   rows: array<int, array<int, string>>
     * }
     */
    public function readFile(string $filePath, string $extension = '', int $sheetIndex = 0): array
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new RuntimeException('No se pudo leer el archivo cargado.');
        }

        $ext = strtolower(trim($extension ?: pathinfo($filePath, PATHINFO_EXTENSION)));

        if ($ext === 'xlsx') {
            return $this->readXlsx($filePath, $sheetIndex);
        }

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->readCsv($filePath);
        }

        throw new RuntimeException("Formato de archivo no soportado (.{$ext}). Utilice .xlsx o .csv.");
    }

    /**
     * Parsea un archivo .xlsx usando ZipArchive + SimpleXML.
     */
    protected function readXlsx(string $filePath, int $sheetIndex = 0): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip (ZipArchive) no está habilitada para leer archivos .xlsx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('El archivo .xlsx está dañado o no es un libro de Excel válido.');
        }

        try {
            $workbookXml = $zip->getFromName('xl/workbook.xml');
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

            if ($workbookXml === false) {
                throw new RuntimeException('Estructura .xlsx inválida: falta xl/workbook.xml.');
            }

            // Mapa de rId -> target path
            $relsMap = [];
            if ($relsXml !== false) {
                $rels = $this->parseXml($relsXml);
                foreach ($rels->children() as $rel) {
                    $attrs = $rel->attributes();
                    $id = (string) ($attrs['Id'] ?? '');
                    $target = (string) ($attrs['Target'] ?? '');
                    if ($id !== '' && $target !== '') {
                        $relsMap[$id] = ltrim($target, '/');
                    }
                }
            }

            // Lista de hojas del libro
            $wb = $this->parseXml($workbookXml);
            $wb->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $sheetsNodes = $wb->xpath('//main:sheets/main:sheet') ?: [];

            $sheetList = [];
            foreach ($sheetsNodes as $idx => $sNode) {
                $attrs = $sNode->attributes();
                $rAttrs = $sNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $name = (string) ($attrs['name'] ?? ('Hoja ' . ($idx + 1)));
                $rId = (string) ($rAttrs['id'] ?? '');
                $target = $relsMap[$rId] ?? ("worksheets/sheet" . ($idx + 1) . '.xml');
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . ltrim($target, '/');
                }
                $sheetList[] = [
                    'name'   => $name,
                    'target' => $target,
                ];
            }

            if (empty($sheetList)) {
                throw new RuntimeException('El libro de Excel no contiene hojas legibles.');
            }

            if ($sheetIndex < 0 || $sheetIndex >= count($sheetList)) {
                $sheetIndex = 0;
            }

            // Cargar sharedStrings.xml (si existe)
            $sharedStrings = [];
            $ssXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($ssXml !== false) {
                $ss = $this->parseXml($ssXml);
                foreach ($ss->children() as $si) {
                    $sharedStrings[] = $this->extractSharedString($si);
                }
            }

            // Identificar estilos que representan fechas (styles.xml)
            $dateStyleIndexes = [];
            $stylesXml = $zip->getFromName('xl/styles.xml');
            if ($stylesXml !== false) {
                $dateStyleIndexes = $this->extractDateStyleIndexes($stylesXml);
            }

            // Leer la hoja solicitada
            $selected = $sheetList[$sheetIndex];
            $sheetXml = $zip->getFromName($selected['target']);
            if ($sheetXml === false) {
                throw new RuntimeException("No se pudo leer la hoja '{$selected['name']}' dentro del archivo .xlsx.");
            }

            $rows = $this->parseSheetXml($sheetXml, $sharedStrings, $dateStyleIndexes);

            return [
                'sheets'      => array_column($sheetList, 'name'),
                'sheet_index' => $sheetIndex,
                'sheet_name'  => $selected['name'],
                'rows'        => $rows,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * Parsea un archivo CSV / TXT con autodetección de delimitador y codificación.
     */
    protected function readCsv(string $filePath): array
    {
        $raw = (string) file_get_contents($filePath);
        if (trim($raw) === '') {
            return [
                'sheets'      => ['CSV'],
                'sheet_index' => 0,
                'sheet_name'  => 'CSV',
                'rows'        => [],
            ];
        }

        // Quitar BOM UTF-8 si existe
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;

        // Convertir Windows-1252 / ISO-8859-1 a UTF-8 si no es UTF-8 válido
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }

        // Normalizar saltos de línea
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);

        // Detectar delimitador en las primeras líneas no vacías
        $linesSample = array_slice(array_filter(explode("\n", $raw), fn($l) => trim($l) !== ''), 0, 5);
        $sampleText = implode("\n", $linesSample);
        $delimiters = [',' => substr_count($sampleText, ','), ';' => substr_count($sampleText, ';'), "\t" => substr_count($sampleText, "\t")];
        arsort($delimiters);
        $delimiter = array_key_first($delimiters);
        if (($delimiters[$delimiter] ?? 0) === 0) {
            $delimiter = ',';
        }

        $tmp = fopen('php://temp', 'r+');
        fwrite($tmp, $raw);
        rewind($tmp);

        $rows = [];
        $maxCols = 0;
        while (($data = fgetcsv($tmp, 0, $delimiter)) !== false) {
            if ($data === [null]) {
                continue;
            }
            $clean = array_map(fn($v) => trim((string) ($v ?? '')), $data);
            if (implode('', $clean) === '') {
                continue;
            }
            $maxCols = max($maxCols, count($clean));
            $rows[] = $clean;
        }
        fclose($tmp);

        // Normalizar cantidad de columnas en todas las filas
        foreach ($rows as &$r) {
            while (count($r) < $maxCols) {
                $r[] = '';
            }
        }
        unset($r);

        return [
            'sheets'      => ['CSV'],
            'sheet_index' => 0,
            'sheet_name'  => 'CSV',
            'rows'        => $rows,
        ];
    }

    protected function parseXml(string $xmlString): SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($xml === false) {
            throw new RuntimeException('No se pudo interpretar el contenido XML del archivo Excel.');
        }

        return $xml;
    }

    protected function extractSharedString(SimpleXMLElement $si): string
    {
        if (isset($si->t)) {
            return (string) $si->t;
        }
        $text = '';
        foreach ($si->r as $run) {
            if (isset($run->t)) {
                $text .= (string) $run->t;
            }
        }
        return $text;
    }

    /**
     * Determina qué índices de estilo (atributo s="...") en cellXfs corresponden a formatos de fecha.
     *
     * @return array<int, bool>
     */
    protected function extractDateStyleIndexes(string $stylesXml): array
    {
        $styles = $this->parseXml($stylesXml);
        $styles->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // Formatos personalizados (numFmts)
        $customFormats = [];
        $numFmtNodes = $styles->xpath('//main:numFmts/main:numFmt') ?: [];
        foreach ($numFmtNodes as $nf) {
            $attrs = $nf->attributes();
            $id = (int) ($attrs['numFmtId'] ?? 0);
            $code = strtolower((string) ($attrs['formatCode'] ?? ''));
            $customFormats[$id] = $code;
        }

        // IDs estándar de fecha en OpenXML (14..22 y 45..47)
        $builtinDateIds = [14, 15, 16, 17, 18, 19, 20, 21, 22, 45, 46, 47];

        $dateStyleMap = [];
        $xfNodes = $styles->xpath('//main:cellXfs/main:xf') ?: [];
        foreach ($xfNodes as $idx => $xf) {
            $attrs = $xf->attributes();
            $numFmtId = (int) ($attrs['numFmtId'] ?? 0);
            $isDate = in_array($numFmtId, $builtinDateIds, true);

            if (!$isDate && isset($customFormats[$numFmtId])) {
                $code = preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $customFormats[$numFmtId]) ?? '';
                if (preg_match('/[ymd]/', $code) && !preg_match('/[#0]\.00/', $code)) {
                    $isDate = true;
                }
            }

            if ($isDate) {
                $dateStyleMap[$idx] = true;
            }
        }

        return $dateStyleMap;
    }

    /**
     * Extrae todas las filas no vacías de una hoja XML preservando posiciones exactas de columna.
     *
     * @param array<int, string> $sharedStrings
     * @param array<int, bool> $dateStyleIndexes
     * @return array<int, array<int, string>>
     */
    protected function parseSheetXml(string $sheetXml, array $sharedStrings, array $dateStyleIndexes): array
    {
        $sheet = $this->parseXml($sheetXml);
        $sheet->registerXPathNamespace('main', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $rowNodes = $sheet->xpath('//main:sheetData/main:row') ?: [];

        $rows = [];
        $maxCol = 0;

        foreach ($rowNodes as $rowNode) {
            $rowCells = [];
            $colCursor = 0;

            foreach ($rowNode->c as $cell) {
                $attrs = $cell->attributes();
                $ref = (string) ($attrs['r'] ?? '');
                $type = (string) ($attrs['t'] ?? '');
                $styleIdx = isset($attrs['s']) ? (int) $attrs['s'] : -1;

                if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                    $colIdx = $this->columnLettersToIndex($m[1]);
                } else {
                    $colIdx = $colCursor;
                }
                $colCursor = $colIdx + 1;

                $val = '';
                if ($type === 's') {
                    $ssIdx = (int) ((string) ($cell->v ?? -1));
                    $val = $sharedStrings[$ssIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $val .= (string) ($run->t ?? '');
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) ($cell->v ?? '0')) === '1' ? 'SI' : 'NO';
                } elseif ($type === 'str' || $type === 'e') {
                    $val = (string) ($cell->v ?? '');
                } else {
                    $rawVal = (string) ($cell->v ?? '');
                    if ($rawVal !== '' && is_numeric($rawVal) && isset($dateStyleIndexes[$styleIdx])) {
                        $val = $this->excelSerialToDateString((float) $rawVal);
                    } else {
                        $val = $rawVal;
                    }
                }

                $rowCells[$colIdx] = trim($val);
                if ($colIdx + 1 > $maxCol) {
                    $maxCol = $colIdx + 1;
                }
            }

            if (empty($rowCells)) {
                continue;
            }

            $dense = [];
            $hasContent = false;
            for ($i = 0; $i < $maxCol; $i++) {
                $v = $rowCells[$i] ?? '';
                if ($v !== '') {
                    $hasContent = true;
                }
                $dense[] = $v;
            }

            if ($hasContent) {
                $rows[] = $dense;
            }
        }

        // Asegurar mismo ancho de columnas en todas las filas
        foreach ($rows as &$r) {
            while (count($r) < $maxCol) {
                $r[] = '';
            }
        }
        unset($r);

        return $rows;
    }

    protected function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return $index - 1;
    }

    /**
     * Convierte un número serial de fecha de Excel (base 1899-12-30) a YYYY-MM-DD.
     */
    public static function excelSerialToDateString(float $serial): string
    {
        $days = (int) floor($serial);
        if ($days <= 0 || $days > 2958465) {
            return (string) $serial;
        }

        return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')->addDays($days)->format('Y-m-d');
    }
}
