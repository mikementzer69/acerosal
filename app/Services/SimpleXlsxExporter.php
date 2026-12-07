<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Generador nativo de archivos Excel (.xlsx / OpenXML) sin dependencias externas.
 * Soporta múltiples hojas, celdas combinadas, anchos de columna y estilos contables.
 */
class SimpleXlsxExporter
{
    public const STYLE_NORMAL       = 0;
    public const STYLE_TITLE        = 1;
    public const STYLE_SUBTITLE     = 2;
    public const STYLE_TH           = 3;
    public const STYLE_TD_LEFT      = 4;
    public const STYLE_TD_CENTER    = 5;
    public const STYLE_TD_CURRENCY  = 6;
    public const STYLE_TD_INT       = 7;
    public const STYLE_TD_PERCENT   = 8;
    public const STYLE_TOTAL_LABEL  = 9;
    public const STYLE_TOTAL_CURR   = 10;
    public const STYLE_TOTAL_INT    = 11;
    public const STYLE_TOTAL_PCT    = 12;
    public const STYLE_SECTION_HDR  = 13;
    public const STYLE_TD_DEC4      = 14;
    public const STYLE_TOTAL_DEC4   = 15;

    /** @var array<int, array{name:string, cols:array<int,float>, rows:array<int,array>, merges:array<int,string>}> */
    protected array $sheets = [];

    /**
     * Agrega una hoja al libro Excel.
     *
     * @param string $name Nombre de la pestaña (máx. 31 chars)
     * @param array<int, float> $colWidths Anchos por columna
     * @param array<int, array<int, array{v:mixed, s?:int, t?:string}>> $rows Filas de celdas
     * @param array<int, string> $merges Rangos combinados ej. ['A1:K1']
     */
    public function addSheet(string $name, array $colWidths, array $rows, array $merges = []): self
    {
        $cleanName = preg_replace('/[\\\\\/\?\*\[\]\:]/', '', $name) ?: 'Hoja';
        $cleanName = mb_substr($cleanName, 0, 31, 'UTF-8');

        $this->sheets[] = [
            'name'   => $cleanName,
            'cols'   => array_values($colWidths),
            'rows'   => $rows,
            'merges' => $merges,
        ];

        return $this;
    }

    /**
     * Construye el archivo .xlsx en memoria y devuelve su contenido binario.
     */
    public function generateBinary(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip (ZipArchive) no está disponible para exportar .xlsx.');
        }

        if (empty($this->sheets)) {
            $this->addSheet('Reporte', [20], []);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('No se pudo crear archivo temporal para Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('No se pudo inicializar el paquete .xlsx.');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($this->sheets as $index => $sheet) {
            $sheetNum = $index + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->buildSheetXml($sheet));
        }

        $zip->close();

        $binary = (string)file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    protected function buildContentTypesXml(): string
    {
        $sheetOverrides = '';
        foreach ($this->sheets as $index => $sheet) {
            $n = $index + 1;
            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $sheetOverrides
            . '</Types>';
    }

    protected function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected function buildWorkbookXml(): string
    {
        $sheetsXml = '';
        foreach ($this->sheets as $index => $sheet) {
            $n = $index + 1;
            $nameEsc = $this->esc($sheet['name']);
            $sheetsXml .= '<sheet name="' . $nameEsc . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    protected function buildWorkbookRelsXml(): string
    {
        $rels = '';
        $count = count($this->sheets);
        foreach ($this->sheets as $index => $sheet) {
            $n = $index + 1;
            $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }
        $stylesRid = $count + 1;
        $rels .= '<Relationship Id="rId' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    protected function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="4">'
            . '<numFmt numFmtId="164" formatCode="$#,##0.00;($#,##0.00);&quot;-&quot;"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '<numFmt numFmtId="166" formatCode="0.00%"/>'
            . '<numFmt numFmtId="167" formatCode="#,##0.0000"/>'
            . '</numFmts>'
            . '<fonts count="6">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF334155"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            . '<font><sz val="9"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Arial"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="4">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF1E293B"/></left>'
            . '<right style="thin"><color rgb="FF1E293B"/></right>'
            . '<top style="thin"><color rgb="FF1E293B"/></top>'
            . '<bottom style="thin"><color rgb="FF1E293B"/></bottom>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF94A3B8"/></left>'
            . '<right style="thin"><color rgb="FF94A3B8"/></right>'
            . '<top style="medium"><color rgb="FF0F172A"/></top>'
            . '<bottom style="double"><color rgb="FF0F172A"/></bottom>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="16">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="5" fillId="3" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="5" fillId="3" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="166" fontId="5" fillId="3" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="167" fontId="4" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="167" fontId="5" fillId="3" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    protected function buildSheetXml(array $sheet): string
    {
        $colsXml = '';
        if (!empty($sheet['cols'])) {
            $colsXml = '<cols>';
            foreach ($sheet['cols'] as $i => $width) {
                $colIdx = $i + 1;
                $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . number_format((float)$width, 2, '.', '') . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '<sheetData>';
        foreach ($sheet['rows'] as $rowIndex => $cells) {
            $rowNum = $rowIndex + 1;
            $rowsXml .= '<row r="' . $rowNum . '">';
            foreach ($cells as $colIndex => $cell) {
                $colLetter = $this->colLetter($colIndex + 1);
                $ref = $colLetter . $rowNum;
                $style = (int)($cell['s'] ?? self::STYLE_NORMAL);
                $val = $cell['v'] ?? '';
                $type = $cell['t'] ?? (is_numeric($val) && !is_string($val) ? 'n' : 's');

                if ($type === 'n' && $val !== '' && $val !== null) {
                    $numVal = number_format((float)$val, 6, '.', '');
                    $numVal = rtrim(rtrim($numVal, '0'), '.');
                    if ($numVal === '' || $numVal === '-0') {
                        $numVal = '0';
                    }
                    $rowsXml .= '<c r="' . $ref . '" s="' . $style . '"><v>' . $numVal . '</v></c>';
                } else {
                    $strVal = $this->esc((string)$val);
                    $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . $strVal . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }
        $rowsXml .= '</sheetData>';

        $mergesXml = '';
        if (!empty($sheet['merges'])) {
            $mergesXml = '<mergeCells count="' . count($sheet['merges']) . '">';
            foreach ($sheet['merges'] as $range) {
                $mergesXml .= '<mergeCell ref="' . $this->esc($range) . '"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . $rowsXml
            . $mergesXml
            . '</worksheet>';
    }

    protected function colLetter(int $colNum): string
    {
        $letter = '';
        while ($colNum > 0) {
            $mod = ($colNum - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $colNum = (int)(($colNum - $mod) / 26);
        }
        return $letter;
    }

    protected function esc(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
