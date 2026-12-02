<?php

namespace App\Services;

use DateTimeInterface;
use RuntimeException;
use ZipArchive;

class XlsxExporter
{
    /** @param list<list<mixed>> $rows */
    public function create(array $rows, ?string $temporaryDirectory = null): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekspor Excel memerlukan ekstensi PHP zip.');
        }

        if ($temporaryDirectory !== null && ! is_dir($temporaryDirectory) && ! mkdir($temporaryDirectory, 0700, true) && ! is_dir($temporaryDirectory)) {
            throw new RuntimeException('Folder sementara ekspor Excel tidak dapat dibuat.');
        }
        if ($temporaryDirectory !== null) {
            @chmod($temporaryDirectory, 0700);
        }
        $path = tempnam($temporaryDirectory ?? sys_get_temp_dir(), 'spendcheck-xlsx-');
        if ($path === false) {
            throw new RuntimeException('File sementara ekspor Excel tidak dapat dibuat.');
        }
        @chmod($path, 0600);

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($path);
            throw new RuntimeException('Arsip XLSX tidak dapat dibuat.');
        }
        try {
            $hyperlinks = [];
            foreach ([
                '[Content_Types].xml' => $this->contentTypes(),
                '_rels/.rels' => $this->rootRelationships(),
                'xl/workbook.xml' => $this->workbook(),
                'xl/_rels/workbook.xml.rels' => $this->workbookRelationships(),
                'xl/styles.xml' => $this->styles(),
                'xl/worksheets/sheet1.xml' => $this->worksheet($rows, $hyperlinks),
            ] as $name => $contents) {
                if (! $zip->addFromString($name, $contents)) {
                    throw new RuntimeException('Bagian XLSX tidak dapat ditulis.');
                }
            }
            if ($hyperlinks !== []) {
                if (! $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->worksheetRelationships($hyperlinks))) {
                    throw new RuntimeException('Tautan bukti pada XLSX tidak dapat ditulis.');
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException('Arsip XLSX tidak dapat diselesaikan.');
            }
        } catch (\Throwable $exception) {
            $zip->close();
            @unlink($path);
            throw $exception;
        }

        return $path;
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
    }

    private function rootRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRelationships(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="2"><numFmt numFmtId="164" formatCode="dd/mm/yyyy hh:mm"/><numFmt numFmtId="165" formatCode="&quot;Rp&quot; #,##0.00;[Red]-&quot;Rp&quot; #,##0.00"/></numFmts><fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /** @param list<list<mixed>> $rows
     * @param  list<array{cell: string, target: string}>  $hyperlinks
     */
    private function worksheet(array $rows, array &$hyperlinks): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheetData>';
        foreach ($rows as $rowNumber => $row) {
            $excelRow = $rowNumber + 1;
            $xml .= '<row r="'.$excelRow.'">';
            foreach ($row as $columnNumber => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $reference = $this->columnName($columnNumber + 1).$excelRow;
                if ($value instanceof DateTimeInterface) {
                    $date = \DateTimeImmutable::createFromInterface($value);
                    $epoch = new \DateTimeImmutable('1899-12-30 00:00:00', $date->getTimezone());
                    $serial = ($date->getTimestamp() - $epoch->getTimestamp()) / 86400;
                    $xml .= '<c r="'.$reference.'" s="1"><v>'.rtrim(rtrim(number_format($serial, 8, '.', ''), '0'), '.').'</v></c>';

                    continue;
                }
                if ($value instanceof SpreadsheetNumber) {
                    if (preg_match('/^-?\d+(\.\d+)?$/D', $value->value) !== 1) {
                        throw new RuntimeException('Nilai angka ekspor Excel tidak valid.');
                    }
                    $xml .= '<c r="'.$reference.'" s="2"><v>'.$value->value.'</v></c>';

                    continue;
                }
                if ($value instanceof SpreadsheetHyperlink) {
                    $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t>'.$this->escapeXmlText($value->label).'</t></is></c>';
                    $hyperlinks[] = ['cell' => $reference, 'target' => $value->target];

                    continue;
                }
                if (is_int($value) || (is_float($value) && is_finite($value))) {
                    $xml .= '<c r="'.$reference.'"><v>'.$value.'</v></c>';

                    continue;
                }
                $value = (string) $value;
                $xml .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$this->escapeXmlText($value).'</t></is></c>';
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';
        if ($hyperlinks !== []) {
            $xml .= '<hyperlinks>';
            foreach ($hyperlinks as $index => $hyperlink) {
                $xml .= '<hyperlink ref="'.$hyperlink['cell'].'" r:id="rId'.($index + 1).'"/>';
            }
            $xml .= '</hyperlinks>';
        }

        return $xml.'</worksheet>';
    }

    /** @param list<array{cell: string, target: string}> $hyperlinks */
    private function worksheetRelationships(array $hyperlinks): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($hyperlinks as $index => $hyperlink) {
            $xml .= '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/hyperlink" Target="'.$this->escapeXmlText($hyperlink['target']).'" TargetMode="External"/>';
        }

        return $xml.'</Relationships>';
    }

    private function escapeXmlText(string $value): string
    {
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $number = intdiv($number - 1, 26);
        }

        return $name;
    }
}
