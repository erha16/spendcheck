<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeInterface;

class MinimalPdfExporter
{
    /** @param list<list<mixed>> $rows */
    public function make(string $title, array $rows): string
    {
        if (($rows[0][0] ?? null) === 'Bagian' && ($rows[0][1] ?? null) === 'Tanggal') {
            return $this->makeFinancialReport($title, $rows);
        }

        $header = isset($rows[0]) ? $this->rowText($rows[0]) : '';
        $pageLines = [];
        $currentPage = [];
        if ($title !== '') {
            $currentPage[] = $this->toPdfText($title);
        }
        $currentPage[] = 'SpendCheck - Laporan keuangan operasional';
        $currentPage[] = '';
        if ($header !== '') {
            $currentPage[] = $this->toPdfText($header);
        }
        foreach (array_slice($rows, 1) as $row) {
            $rowLines = array_map(
                fn (string $line): string => $this->toPdfText($line),
                explode("\n", wordwrap($this->rowText($row), 112, "\n", true)),
            );
            if (count($currentPage) + count($rowLines) > 55) {
                $pageLines[] = $currentPage;
                $currentPage = $header !== '' ? [$this->toPdfText($header)] : [];
            }
            if (count($rowLines) > 54) {
                foreach (array_chunk($rowLines, 54) as $rowPageIndex => $rowPage) {
                    if ($rowPageIndex > 0) {
                        $pageLines[] = $currentPage;
                        $currentPage = $header !== '' ? [$this->toPdfText($header)] : [];
                    }
                    $currentPage = [...$currentPage, ...$rowPage];
                    if ($rowPageIndex < count(array_chunk($rowLines, 54)) - 1) {
                        $pageLines[] = $currentPage;
                        $currentPage = $header !== '' ? [$this->toPdfText($header)] : [];
                    }
                }
            } else {
                $currentPage = [...$currentPage, ...$rowLines];
            }
        }
        if ($currentPage !== [] || $pageLines === []) {
            $pageLines[] = $currentPage;
        }

        $objectCount = 3 + (count($pageLines) * 2);
        $objects = array_fill(1, $objectCount, '');
        $pageIds = [];
        foreach ($pageLines as $index => $page) {
            $pageId = 4 + ($index * 2);
            $contentId = $pageId + 1;
            $pageIds[] = $pageId.' 0 R';
            $stream = "BT\n/F1 8 Tf\n40 755 Td\n12 TL\n";
            foreach ($page as $line) {
                $stream .= '('.$this->escape($line).") Tj\nT*\n";
            }
            $stream .= 'ET';
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream";
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageIds).'] /Count '.count($pageIds).' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        $pdf = "%PDF-1.4\n%SpendCheck\n";
        $offsets = [0];
        for ($id = 1; $id <= $objectCount; $id++) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$objects[$id]."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".($objectCount + 1)."\n0000000000 65535 f \n";
        for ($id = 1; $id <= $objectCount; $id++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$id])."\n";
        }
        $pdf .= 'trailer << /Size '.($objectCount + 1).' /Root 1 0 R >>'."\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    /** @param list<list<mixed>> $rows */
    private function makeFinancialReport(string $title, array $rows): string
    {
        $pageWidth = 842;
        $margin = 36;
        $hasAttachmentColumn = in_array('Referensi lampiran', $rows[0] ?? [], true);
        $columnWidths = $hasAttachmentColumn
            ? [54, 56, 132, 120, 60, 60, 72, 160, 56]
            : [64, 72, 178, 150, 66, 66, 78, 96];
        $headers = ['Tanggal', 'Bagian', 'Referensi / uraian', 'Orang / akun / kegiatan', 'Kas masuk', 'Kas keluar', 'Realisasi beban', 'Sisa / kewajiban'];
        if ($hasAttachmentColumn) {
            $headers[] = 'Lampiran';
        }
        $summary = [];

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0) {
                continue;
            }
            if (($row[0] ?? '') === 'Ringkasan') {
                $label = (string) ($row[4] ?? '');
                $value = match ($label) {
                    'Kas masuk' => $row[8] ?? '',
                    'Kas keluar' => $row[9] ?? '',
                    'Realisasi beban' => $row[10] ?? '',
                    'Periode' => $row[5] ?? '',
                    default => '',
                };
                $summary[$label] = $this->displayValue($value);

                continue;
            }
        }

        $pages = [];
        $page = '';
        $y = 0;
        $startPage = function () use (&$pages, &$page, &$y, $title, $summary, $margin, $pageWidth, $columnWidths, $headers): void {
            if ($page !== '') {
                $pages[] = $page;
            }

            $page = $this->pdfText($margin, 558, $title, 17, true);
            $page .= $this->pdfText($margin, 541, 'SpendCheck  |  Periode '.($summary['Periode'] ?? ''), 9);

            $summaryLabels = ['Kas masuk', 'Kas keluar', 'Realisasi beban'];
            $cardWidth = 245;
            foreach ($summaryLabels as $index => $label) {
                $x = $margin + ($index * ($cardWidth + 12));
                $page .= '0.95 0.97 0.96 rg '.$x.' 493 '.$cardWidth.' 34 re f'."\n";
                $page .= $this->pdfText($x + 10, 513, $label, 8);
                $page .= $this->pdfText($x + 10, 499, $summary[$label] ?? 'Rp 0', 10, true);
            }

            $page .= $this->pdfLine($margin, 482, $pageWidth - $margin);
            $page .= $this->pdfText($margin, 465, 'Rincian laporan', 11, true);
            $this->appendTableHeader($page, $margin, 444, $columnWidths, $headers);
            $y = 428;
        };

        $startPage();
        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 0 || ($row[0] ?? '') === 'Ringkasan') {
                continue;
            }
            $details = array_filter([
                filled($row[5] ?? null) ? 'Orang: '.$this->displayValue($row[5]) : null,
                filled($row[6] ?? null) ? 'Akun/kategori: '.$this->displayValue($row[6]) : null,
                filled($row[7] ?? null) ? 'Kegiatan: '.$this->displayValue($row[7]) : null,
            ]);
            $obligations = array_filter([
                filled($row[11] ?? null) ? 'Sisa: '.$this->displayValue($row[11]) : null,
                filled($row[12] ?? null) ? 'Kewajiban: '.$this->displayValue($row[12]) : null,
                filled($row[13] ?? null) ? 'Jatuh tempo: '.$this->displayValue($row[13]) : null,
                filled($row[14] ?? null) ? 'Terlambat: '.$this->displayValue($row[14]).' hari' : null,
            ]);
            $cells = [
                $this->displayValue($row[1] ?? ''),
                $this->displayValue($row[0] ?? ''),
                trim($this->displayValue($row[3] ?? '').' - '.$this->displayValue($row[4] ?? ''), ' -'),
                implode(' | ', $details),
                $this->displayValue($row[8] ?? ''),
                $this->displayValue($row[9] ?? ''),
                $this->displayValue($row[10] ?? ''),
                implode(' | ', $obligations),
            ];
            if ($hasAttachmentColumn) {
                $cells[] = (string) ($row[15] ?? '');
            }
            $wrappedCells = [];
            foreach ($cells as $index => $cell) {
                $wrappedCells[] = $this->wrapText($cell, max(8, (int) floor($columnWidths[$index] / 4.3)));
            }
            $lineCount = max(array_map('count', $wrappedCells));
            $rowHeight = max(24, ($lineCount * 10) + 10);
            if ($y - $rowHeight < 36) {
                $startPage();
            }

            $x = $margin;
            foreach ($wrappedCells as $index => $lines) {
                foreach ($lines as $lineIndex => $line) {
                    $page .= $this->pdfText($x + 4, $y - 10 - ($lineIndex * 10), $line, 7.5);
                }
                $x += $columnWidths[$index];
            }
            $y -= $rowHeight;
            $page .= $this->pdfLine($margin, $y, $pageWidth - $margin, '0.88 0.91 0.90 RG');
            $y -= 2;
        }
        $pages[] = $page;

        unset($startPage, $page);

        return $this->buildPdf($pages, $pageWidth, 595);
    }

    /** @param list<float|int> $widths @param list<string> $headers */
    private function appendTableHeader(string &$page, int $x, int $y, array $widths, array $headers): void
    {
        $totalWidth = array_sum($widths);
        $page .= '0.94 0.96 0.97 rg '.$x.' '.($y - 8).' '.$totalWidth.' 20 re f'."\n";
        foreach ($headers as $index => $header) {
            $page .= $this->pdfText($x + 4, $y, $header, 7.5, true);
            $x += $widths[$index];
        }
    }

    private function displayValue(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            $value instanceof DateTimeInterface => CarbonImmutable::instance($value)->locale('id')->translatedFormat('d M Y H:i'),
            $value instanceof SpreadsheetNumber => $this->rupiah($value->value),
            default => (string) $value,
        };
    }

    /** @return list<string> */
    private function wrapText(string $text, int $maxCharacters): array
    {
        if ($text === '') {
            return [''];
        }

        return explode("\n", wordwrap($text, $maxCharacters, "\n", true));
    }

    private function pdfText(int|float $x, int|float $y, string $text, int|float $size = 9, bool $bold = false): string
    {
        $font = $bold ? 'F2' : 'F1';

        return '0 0 0 rg BT /'.$font.' '.$size.' Tf '.$x.' '.$y.' Td ('.$this->escape($this->toPdfText($text)).") Tj ET\n";
    }

    private function pdfLine(int|float $x, int|float $y, int|float $toX, string $color = '0.88 0.91 0.90 RG'): string
    {
        return $color.' '.$x.' '.$y.' m '.$toX.' '.$y." l S\n";
    }

    /** @param list<string> $pages */
    private function buildPdf(array &$pages, int $width, int $height): string
    {
        $pageCount = count($pages);
        $objectCount = 4 + ($pageCount * 2);
        $pageIds = [];
        for ($index = 0; $index < $pageCount; $index++) {
            $pageId = 5 + ($index * 2);
            $pageIds[] = $pageId.' 0 R';
        }

        $pdfStream = fopen('php://temp/maxmemory:2097152', 'w+b');
        if ($pdfStream === false) {
            throw new \RuntimeException('File sementara PDF tidak dapat dibuat.');
        }

        $write = static function (string $contents) use ($pdfStream): void {
            $length = strlen($contents);
            $written = 0;
            while ($written < $length) {
                $bytesWritten = fwrite($pdfStream, substr($contents, $written));
                if ($bytesWritten === false || $bytesWritten === 0) {
                    throw new \RuntimeException('File sementara PDF tidak dapat ditulis.');
                }
                $written += $bytesWritten;
            }
        };

        $write("%PDF-1.4\n%SpendCheck\n");
        $offsets = [0];
        $appendObject = static function (int $id, string $object) use ($pdfStream, &$offsets, $write): void {
            $offsets[$id] = ftell($pdfStream);
            $write($id." 0 obj\n".$object."\nendobj\n");
        };
        $appendObject(1, '<< /Type /Catalog /Pages 2 0 R >>');
        $appendObject(2, '<< /Type /Pages /Kids ['.implode(' ', $pageIds).'] /Count '.$pageCount.' >>');
        $appendObject(3, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
        $appendObject(4, '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
        foreach ($pages as $index => &$stream) {
            $pageId = 5 + ($index * 2);
            $contentId = $pageId + 1;
            $appendObject($pageId, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$width.' '.$height.'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>');
            $appendObject($contentId, '<< /Length '.strlen($stream).">>\nstream\n".$stream.'endstream');
            unset($pages[$index]);
        }
        unset($stream);
        $xrefOffset = ftell($pdfStream);
        $write("xref\n0 ".($objectCount + 1)."\n0000000000 65535 f \n");
        for ($id = 1; $id <= $objectCount; $id++) {
            $write(sprintf('%010d 00000 n ', $offsets[$id])."\n");
        }

        $write('trailer << /Size '.($objectCount + 1).' /Root 1 0 R >>');
        $write("\nstartxref\n".$xrefOffset."\n%%EOF");
        rewind($pdfStream);
        $pdf = stream_get_contents($pdfStream);
        fclose($pdfStream);
        if ($pdf === false) {
            throw new \RuntimeException('PDF sementara tidak dapat dibaca.');
        }

        return $pdf;
    }

    /** @param list<mixed> $row */
    private function rowText(array $row): string
    {
        return implode(' | ', array_map(fn (mixed $value): string => match (true) {
            $value === null => '',
            $value instanceof DateTimeInterface => CarbonImmutable::instance($value)->locale('id')->translatedFormat('d M Y H:i'),
            $value instanceof SpreadsheetNumber => $this->rupiah($value->value),
            default => (string) $value,
        }, $row));
    }

    private function rupiah(string $amount): string
    {
        $negative = str_starts_with($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($amount, '-'), 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) ?? $whole;
        $fraction = rtrim(str_pad($fraction, 2, '0'), '0');

        return ($negative ? '-Rp ' : 'Rp ').$whole.($fraction !== '' ? ','.$fraction : '');
    }

    private function toPdfText(string $text): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        if ($converted === false) {
            return preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        }

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $converted) ?? '';
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $text);
    }
}
