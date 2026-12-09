<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class SimpleXlsx
{
    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * @param  list<list<string|int|float|null>>  $rows
     */
    public static function write(string $path, array $rows): void
    {
        $sheetRows = '';

        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $cells = '';

            foreach (array_values($row) as $colIndex => $value) {
                $column = self::columnName($colIndex);
                $ref = $column.$excelRow;
                $text = htmlspecialchars((string) ($value ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cells .= '<c r="'.$ref.'" t="inlineStr"><is><t>'.$text.'</t></is></c>';
            }

            $sheetRows .= '<row r="'.$excelRow.'">'.$cells.'</row>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="'.self::NS.'">'
            .'<sheetData>'.$sheetRows.'</sheetData></worksheet>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="'.self::NS.'" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Siswa" sheetId="1" r:id="rId1"/></sheets></workbook>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create XLSX file.');
        }

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRelsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    /**
     * @return list<list<string>>
     */
    public static function read(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to read XLSX file.');
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);

                if (is_string($name) && preg_match('#^xl/worksheets/[^/]+\.xml$#', $name) === 1) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }

        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();

        if (! is_string($sheetXml) || $sheetXml === '') {
            throw new RuntimeException('Worksheet not found in XLSX file.');
        }

        $sharedStrings = self::parseSharedStrings(is_string($sharedStringsXml) ? $sharedStringsXml : '');
        $sheet = self::loadSpreadsheetXml($sheetXml);

        if ($sheet === null) {
            throw new RuntimeException('Invalid worksheet XML.');
        }

        $rows = [];

        foreach ($sheet->sheetData->row ?? [] as $row) {
            $cells = [];

            foreach ($row->c ?? [] as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = self::columnIndexFromRef($ref);
                $cells[$colIndex] = self::cellValue($cell, $sharedStrings);
            }

            if ($cells === []) {
                continue;
            }

            ksort($cells);
            $max = max(array_keys($cells));
            $normalized = [];

            for ($i = 0; $i <= $max; $i++) {
                $normalized[] = $cells[$i] ?? '';
            }

            $rows[] = $normalized;
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private static function parseSharedStrings(string $xml): array
    {
        if ($xml === '') {
            return [];
        }

        $shared = self::loadSpreadsheetXml($xml);

        if ($shared === null) {
            return [];
        }

        $values = [];

        foreach ($shared->si ?? [] as $item) {
            $values[] = self::collectTextNodes($item);
        }

        return $values;
    }

    /**
     * @param  list<string>  $sharedStrings
     */
    private static function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 'inlineStr') {
            return self::collectTextNodes($cell);
        }

        if ($type === 's') {
            $index = (int) ((string) $cell->v);

            return $sharedStrings[$index] ?? '';
        }

        return trim((string) ($cell->v ?? ''));
    }

    private static function collectTextNodes(SimpleXMLElement $node): string
    {
        $value = '';

        foreach ($node->xpath('.//*[local-name()="t"]') ?: [] as $text) {
            $value .= (string) $text;
        }

        return $value;
    }

    private static function loadSpreadsheetXml(string $xml): ?SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);

        // Excel worksheets often declare extra namespaces (mc, x14ac) and
        // attributes like mc:Ignorable. Strip declarations, prefixed attrs,
        // and prefixed wrapper tags so SimpleXML can parse the core sheet.
        $cleaned = preg_replace('/\sxmlns(:\w+)?="[^"]*"/i', '', $xml) ?? $xml;
        $cleaned = preg_replace('/\s[\w.-]+:[\w.-]+="[^"]*"/', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/<\/?[\w.-]+:[\w.-]+(?:\s[^>]*)?>/', '', $cleaned) ?? $cleaned;

        $element = simplexml_load_string($cleaned);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $element instanceof SimpleXMLElement ? $element : null;
    }

    private static function columnName(int $index): string
    {
        $name = '';
        $n = $index;

        while ($n >= 0) {
            $name = chr(65 + ($n % 26)).$name;
            $n = intdiv($n, 26) - 1;
        }

        return $name;
    }

    private static function columnIndexFromRef(string $ref): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($ref), $matches);
        $letters = $matches[1] ?? 'A';
        $index = 0;

        foreach (str_split($letters) as $char) {
            $index = ($index * 26) + (ord($char) - 64);
        }

        return $index - 1;
    }
}
