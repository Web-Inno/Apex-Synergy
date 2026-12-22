<?php

namespace App\Services\Export;

use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ExcelExportService
{
    /**
     * Build and stream a native .xlsx workbook with one or more worksheets.
     *
     * @param  list<array{name: string, headers: list<string>, rows: list<list<mixed>>}>  $sheets
     */
    public function download(string $filename, array $sheets): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP zip extension is required for Excel (.xlsx) export.');
        }

        if ($sheets === []) {
            $sheets = [['name' => 'Sheet1', 'headers' => [], 'rows' => []]];
        }

        $normalizedSheets = [];
        $usedNames = [];
        foreach ($sheets as $index => $sheet) {
            $rawName = trim((string) ($sheet['name'] ?? 'Sheet'.($index + 1)));
            $cleanName = preg_replace('/[\[\]:*?\/\\\\]/', ' ', $rawName) ?: 'Sheet'.($index + 1);
            $cleanName = mb_substr(trim($cleanName), 0, 31) ?: 'Sheet'.($index + 1);
            if (in_array(mb_strtolower($cleanName), $usedNames, true)) {
                $suffix = ' '.($index + 1);
                $cleanName = mb_substr($cleanName, 0, 31 - mb_strlen($suffix)).$suffix;
            }
            $usedNames[] = mb_strtolower($cleanName);

            $normalizedSheets[] = [
                'name' => $cleanName,
                'headers' => array_values($sheet['headers'] ?? []),
                'rows' => array_values($sheet['rows'] ?? []),
            ];
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'huhu_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate temporary file for Excel export.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Unable to create Excel archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($normalizedSheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($normalizedSheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($normalizedSheets)));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        foreach ($normalizedSheets as $idx => $sheet) {
            $sheetNumber = $idx + 1;
            $zip->addFromString(
                "xl/worksheets/sheet{$sheetNumber}.xml",
                $this->worksheetXml($sheet['headers'], $sheet['rows'])
            );
        }

        $zip->close();

        $safeFilename = Str::endsWith(strtolower($filename), '.xlsx') ? $filename : "{$filename}.xlsx";

        return response()->download($tmpFile, $safeFilename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  list<array{name: string, headers: list<string>, rows: list<list<mixed>>}>  $sheets
     */
    private function workbookXml(array $sheets): string
    {
        $sheetNodes = '';
        foreach ($sheets as $idx => $sheet) {
            $id = $idx + 1;
            $sheetNodes .= '<sheet name="'.$this->escapeXml($sheet['name']).'" sheetId="'.$id.'" r:id="rId'.$id.'"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$sheetNodes.'</sheets>'
            .'</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId'.$styleId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$rels
            .'</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF171717"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function worksheetXml(array $headers, array $rows): string
    {
        $allRows = [];
        if ($headers !== []) {
            $allRows[] = ['is_header' => true, 'cells' => $headers];
        }
        foreach ($rows as $row) {
            $allRows[] = ['is_header' => false, 'cells' => array_values($row)];
        }

        $colWidths = [];
        foreach ($allRows as $entry) {
            foreach ($entry['cells'] as $colIdx => $value) {
                $len = mb_strlen($this->stringify($value));
                $colWidths[$colIdx] = min(50, max($colWidths[$colIdx] ?? 12, $len + 4));
            }
        }

        $colsXml = '';
        if ($colWidths !== []) {
            $colsXml = '<cols>';
            foreach ($colWidths as $colIdx => $width) {
                $colNum = $colIdx + 1;
                $colsXml .= '<col min="'.$colNum.'" max="'.$colNum.'" width="'.$width.'" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $sheetDataXml = '';
        foreach ($allRows as $rowIdx => $entry) {
            $rowNum = $rowIdx + 1;
            $sheetDataXml .= '<row r="'.$rowNum.'">';
            foreach ($entry['cells'] as $colIdx => $value) {
                $cellRef = $this->columnLetter($colIdx).$rowNum;
                $styleAttr = $entry['is_header'] ? ' s="1"' : '';

                if (! $entry['is_header'] && (is_int($value) || is_float($value))) {
                    $sheetDataXml .= '<c r="'.$cellRef.'" t="n"><v>'.$value.'</v></c>';
                    continue;
                }

                $text = $this->sanitizeFormula($this->stringify($value));
                $sheetDataXml .= '<c r="'.$cellRef.'"'.$styleAttr.' t="inlineStr"><is><t xml:space="preserve">'.$this->escapeXml($text).'</t></is></c>';
            }
            $sheetDataXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .$colsXml
            .'<sheetData>'.$sheetDataXml.'</sheetData>'
            .'</worksheet>';
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }

    private function sanitizeFormula(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    private function escapeXml(string $value): string
    {
        // Strip invalid XML 1.0 control characters before escaping.
        $cleaned = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
