<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use setasign\Fpdi\Fpdi;

class FinancialAuditPdfComposer
{
    private const MAX_OUTPUT_PAGES = 250;

    private const INDEX_ENTRIES_PER_PAGE = 28;

    /**
     * @param  list<list<mixed>>  $rows
     * @param  list<array<string, mixed>>  $evidence
     */
    public function compose(array $rows, array $evidence, string $directory): ?string
    {
        $evidence = $this->addDisplayCodes($evidence);
        $period = $this->period($rows);
        $displayByReference = collect($evidence)->mapWithKeys(fn (array $item): array => [(string) $item['reference'] => $item['display_code']])->all();
        $sections = $this->sections($rows, $displayByReference);
        $sectionPaths = [];
        $sectionPageCounts = [];

        foreach ($sections as $key => $section) {
            $path = $directory.DIRECTORY_SEPARATOR.'section-'.$key.'.pdf';
            $this->writeSection($path, $section['title'], $period, $section['headers'], $section['rows'], $section['widths']);
            $probe = new Fpdi;
            $sectionPaths[$key] = $path;
            $sectionPageCounts[$key] = $probe->setSourceFile($path);
        }

        $indexPages = (int) ceil(count($evidence) / self::INDEX_ENTRIES_PER_PAGE);
        $evidencePages = array_sum(array_column($evidence, 'page_count'));
        $totalPages = 1 + array_sum($sectionPageCounts) + $indexPages + $evidencePages;
        if ($totalPages > self::MAX_OUTPUT_PAGES) {
            return null;
        }

        $sectionTargets = [];
        $nextPage = 2;
        foreach ($sections as $key => $section) {
            $sectionTargets[$key] = $nextPage;
            $nextPage += $sectionPageCounts[$key];
        }
        $indexStart = $nextPage;
        $evidenceStart = $indexStart + $indexPages;

        $pageOffset = 0;
        $displayByReference = [];
        foreach ($evidence as &$item) {
            $item['target_page'] = $evidenceStart + $pageOffset;
            $displayByReference[(string) $item['reference']] = $item['display_code'].' h. '.$item['target_page'];
            $pageOffset += (int) $item['page_count'];
        }
        unset($item);
        $sections = $this->sections($rows, $displayByReference);
        foreach ($sections as $key => $section) {
            $this->writeSection($sectionPaths[$key], $section['title'], $period, $section['headers'], $section['rows'], $section['widths']);
            $probe = new Fpdi;
            if ($probe->setSourceFile($sectionPaths[$key]) !== $sectionPageCounts[$key]) {
                return null;
            }
        }

        $pdf = new FinancialAuditPdfFpdi;
        $pdf->AliasNbPages();
        $sectionLinks = [];
        foreach ($sections as $key => $section) {
            $sectionLinks[$key] = $pdf->AddLink();
            $pdf->SetLink($sectionLinks[$key], 0, $sectionTargets[$key]);
        }
        $indexLink = $pdf->AddLink();
        $pdf->SetLink($indexLink, 0, $indexStart);

        $evidenceLinks = [];
        $evidenceLinksByReference = [];
        foreach ($evidence as $index => $item) {
            $link = $pdf->AddLink();
            $pdf->SetLink($link, 0, (int) $item['target_page']);
            $evidenceLinks[$index] = $link;
            $evidenceLinksByReference[(string) $item['reference']] = $link;
        }

        $this->addCover($pdf, $rows, $period, count($evidence), $sections, $sectionTargets, $sectionLinks, $indexStart, $indexLink, $evidenceStart);

        foreach ($sectionPaths as $key => $path) {
            $section = $sections[$key];
            $pageCount = $pdf->setSourceFile($path);
            for ($page = 1; $page <= $pageCount; $page++) {
                $template = $pdf->importPage($page);
                $pdf->AddPage('P', 'A4');
                $pdf->useTemplate($template, 0, 0, 210, 297);
                $this->pageLabel($pdf, $pdf->PageNo());
                foreach ($section['evidence_references'] as $rowIndex => $references) {
                    if (intdiv($rowIndex, 33) !== $page - 1 || $references === []) {
                        continue;
                    }
                    $link = $evidenceLinksByReference[$references[0]] ?? null;
                    if ($link === null) {
                        continue;
                    }
                    $lastColumn = count($section['widths']) - 1;
                    $x = 6 + array_sum(array_slice($section['widths'], 0, $lastColumn));
                    $y = 41 + (($rowIndex % 33) * 7);
                    $pdf->Link($x, $y, $section['widths'][$lastColumn], 7, $link);
                }
            }
        }

        $this->addEvidenceIndex($pdf, $evidence, $period, $evidenceLinks, $indexLink);
        $this->addEvidencePages($pdf, $evidence, $evidenceLinks, $indexLink);

        return $pdf->Output('S');
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @param  array<string, string>  $codesByReference
     * @return array<string, array{title: string, headers: list<string>, rows: list<list<string>>, evidence_references: list<list<string>>, widths: list<float>}>
     */
    private function sections(array $rows, array $codesByReference): array
    {
        $cashRows = [];
        $cashEvidenceReferences = [];
        $expenseRows = [];
        $expenseEvidenceReferences = [];
        $advanceRows = [];

        foreach (array_slice($rows, 1) as $row) {
            if (($row[0] ?? '') === 'Arus kas') {
                $references = array_values(array_filter(explode(', ', (string) ($row[15] ?? ''))));
                $cashRows[] = [
                    $this->date($row[1] ?? null),
                    (string) ($row[3] ?? ''),
                    filled($row[8] ?? null) ? 'Masuk' : 'Keluar',
                    (string) ($row[4] ?? ''),
                    (string) ($row[6] ?? ''),
                    $this->money(filled($row[8] ?? null) ? $row[8] : ($row[9] ?? '')),
                    implode(', ', array_map(fn (string $reference): string => $codesByReference[$reference] ?? $reference, $references)),
                ];
                $cashEvidenceReferences[] = $references;
            } elseif (($row[0] ?? '') === 'Realisasi beban') {
                $references = array_values(array_filter(explode(', ', (string) ($row[15] ?? ''))));
                $codes = array_map(fn (string $reference): string => $codesByReference[$reference] ?? $reference, $references);
                $expenseRows[] = [
                    $this->date($row[1] ?? null),
                    (string) ($row[3] ?? ''),
                    (string) ($row[4] ?? ''),
                    $this->money($row[10] ?? ''),
                    implode(', ', $codes),
                ];
                $expenseEvidenceReferences[] = $references;
            } elseif (($row[0] ?? '') === 'Kewajiban bon') {
                $advanceRows[] = [
                    (string) ($row[3] ?? ''),
                    $this->date($row[1] ?? null),
                    (string) ($row[2] ?? ''),
                    (string) ($row[4] ?? ''),
                    $this->money($row[10] ?? ''),
                    $this->money($row[11] ?? ''),
                    $this->money($row[12] ?? ''),
                ];
            }
        }

        return [
            'cashflow' => ['title' => 'Rincian arus kas', 'headers' => ['Tanggal', 'Transaksi', 'Arah', 'Uraian', 'Akun kas', 'Nominal', 'Bukti'], 'rows' => $cashRows, 'evidence_references' => $cashEvidenceReferences, 'widths' => [18, 30, 14, 54, 27, 23, 32]],
            'expenses' => ['title' => 'Realisasi beban', 'headers' => ['Tanggal', 'Transaksi', 'Uraian', 'Nominal', 'Bukti'], 'rows' => $expenseRows, 'evidence_references' => $expenseEvidenceReferences, 'widths' => [18, 30, 72, 22, 56]],
            'advances' => ['title' => 'Posisi bon dan kewajiban', 'headers' => ['Nomor bon', 'Tanggal', 'Status', 'Tujuan', 'Beban', 'Sisa', 'Kewajiban'], 'rows' => $advanceRows, 'evidence_references' => array_fill(0, count($advanceRows), []), 'widths' => [30, 20, 24, 67, 23, 18, 16]],
        ];
    }

    /** @param list<array<string, mixed>> $evidence
     * @return list<array<string, mixed>>
     */
    private function addDisplayCodes(array $evidence): array
    {
        $transactionNumbers = [];
        $attachmentCounts = [];
        $attachmentTotals = [];

        foreach ($evidence as $item) {
            $number = (string) ($item['transaction_number'] ?? '');
            $attachmentTotals[$number] = ($attachmentTotals[$number] ?? 0) + 1;
        }

        foreach ($evidence as &$item) {
            $number = (string) ($item['transaction_number'] ?? '');
            if (! isset($transactionNumbers[$number])) {
                $transactionNumbers[$number] = count($transactionNumbers) + 1;
            }
            $attachmentCounts[$number] = ($attachmentCounts[$number] ?? 0) + 1;
            $item['display_code'] = 'B-'.str_pad((string) $transactionNumbers[$number], 3, '0', STR_PAD_LEFT)
                .($attachmentTotals[$number] > 1 ? '.'.$attachmentCounts[$number] : '');
        }
        unset($item);

        return $evidence;
    }

    /** @param list<list<mixed>> $rows */
    private function period(array $rows): string
    {
        foreach (array_slice($rows, 1) as $row) {
            if (($row[0] ?? '') === 'Ringkasan' && ($row[4] ?? '') === 'Periode') {
                return (string) ($row[5] ?? '');
            }
        }

        return '';
    }

    /** @param list<list<mixed>> $rows
     * @return array{kas masuk: string, kas keluar: string, realisasi beban: string}
     */
    private function summary(array $rows): array
    {
        $summary = ['kas masuk' => 'Rp 0', 'kas keluar' => 'Rp 0', 'realisasi beban' => 'Rp 0'];
        foreach (array_slice($rows, 1) as $row) {
            if (($row[0] ?? '') !== 'Ringkasan') {
                continue;
            }
            $label = strtolower((string) ($row[4] ?? ''));
            $value = match ($label) {
                'kas masuk' => $row[8] ?? '0',
                'kas keluar' => $row[9] ?? '0',
                'realisasi beban' => $row[10] ?? '0',
                default => null,
            };
            if ($value !== null && isset($summary[$label])) {
                $summary[$label] = $this->money($value, true);
            }
        }

        return $summary;
    }

    /** @param list<array<string, mixed>> $sections
     * @param  array<string, int>  $sectionTargets
     * @param  array<string, int>  $sectionLinks
     */
    private function addCover(FinancialAuditPdfFpdi $pdf, array $rows, string $period, int $evidenceCount, array $sections, array $sectionTargets, array $sectionLinks, int $indexStart, int $indexLink, int $evidenceStart): void
    {
        $pdf->AddPage('P', 'A4');
        $this->pageLabel($pdf, 1);
        $pdf->SetTextColor(50, 50, 50);
        $pdf->SetFont('Arial', '', 9);
        $pdf->SetXY(15, 18);
        $pdf->Cell(90, 5, $this->text('Laporan audit terintegrasi'));
        $pdf->Cell(90, 5, $this->text('SpendCheck'), 0, 1, 'R');
        $pdf->SetFont('Arial', 'B', 15);
        $pdf->SetXY(15, 31);
        $pdf->Cell(180, 9, $this->text('LAPORAN KEUANGAN OPERASIONAL'), 0, 1, 'C');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(180, 6, $this->text('Periode '.$period), 0, 1, 'C');
        $pdf->SetDrawColor(210, 216, 219);
        $pdf->Line(15, 52, 195, 52);

        $summary = $this->summary($rows);
        $cards = [
            ['Kas masuk', $summary['kas masuk']],
            ['Kas keluar', $summary['kas keluar']],
            ['Realisasi beban', $summary['realisasi beban']],
            ['Jumlah bukti', $evidenceCount.' dokumen'],
        ];
        foreach ($cards as $index => [$label, $value]) {
            $x = 15 + (($index % 2) * 92);
            $y = 60 + (intdiv($index, 2) * 25);
            $pdf->SetFillColor(255, 255, 255);
            $pdf->Rect($x, $y, 88, 20, 'DF');
            $pdf->SetFont('Arial', '', 8);
            $pdf->SetXY($x + 3, $y + 3);
            $pdf->Cell(82, 4, $this->text($label));
            $pdf->SetFont('Arial', 'B', 10);
            $pdf->SetXY($x + 3, $y + 10);
            $pdf->Cell(82, 5, $this->text($value));
        }

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetXY(15, 118);
        $pdf->Cell(180, 7, $this->text('Daftar isi'), 0, 1);
        $toc = [
            ['Ringkasan keuangan', 1, null],
            ...array_map(fn (string $key, array $section): array => [$section['title'], $sectionTargets[$key], $sectionLinks[$key]], array_keys($sections), array_values($sections)),
            ['Indeks bukti transaksi', $indexStart, $indexLink],
            ['Lampiran bukti transaksi', $evidenceStart, $evidenceCount > 0 ? $pdf->AddLink() : null],
        ];
        $evidenceLinkIndex = count($toc) - 1;
        if ($evidenceCount > 0) {
            $pdf->SetLink($toc[$evidenceLinkIndex][2], 0, $evidenceStart);
        }
        $pdf->SetFont('Arial', '', 8);
        $y = 127;
        foreach ($toc as [$label, $targetPage, $link]) {
            $pdf->SetXY(15, $y);
            $pdf->Cell(160, 7, $this->text($label), 0, 0, 'L', false, $link ?? '');
            $pdf->Cell(20, 7, (string) $targetPage, 0, 1, 'R');
            $y += 8;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $evidence
     * @param  list<int>  $links
     */
    private function addEvidenceIndex(FinancialAuditPdfFpdi $pdf, array $evidence, string $period, array $links, int $indexLink): void
    {
        $entryIndex = 0;
        $indexPages = (int) ceil(count($evidence) / self::INDEX_ENTRIES_PER_PAGE);
        for ($page = 0; $page < $indexPages; $page++) {
            $pdf->AddPage('P', 'A4');
            $this->pageLabel($pdf, $pdf->PageNo());
            $pdf->SetXY(15, 20);
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->Cell(150, 8, $this->text('Indeks bukti transaksi'));
            $pdf->SetFont('Arial', '', 8);
            $pdf->SetXY(15, 29);
            $pdf->Cell(180, 6, $this->text('Periode '.$period), 0, 1);
            $pdf->SetFillColor(239, 243, 244);
            $pdf->SetXY(15, 40);
            $pdf->Cell(30, 7, $this->text('Kode'), 1, 0, 'L', true);
            $pdf->Cell(44, 7, $this->text('Nomor transaksi'), 1, 0, 'L', true);
            $pdf->Cell(75, 7, $this->text('Berkas'), 1, 0, 'L', true);
            $pdf->Cell(31, 7, $this->text('Hal.'), 1, 1, 'R', true);
            $y = 47;
            $stop = min(count($evidence), $entryIndex + self::INDEX_ENTRIES_PER_PAGE);
            for (; $entryIndex < $stop; $entryIndex++) {
                $item = $evidence[$entryIndex];
                $targetPage = $pdf->PageNo() + $indexPages - $page + array_sum(array_column(array_slice($evidence, 0, $entryIndex), 'page_count'));
                $pdf->SetXY(15, $y);
                $pdf->SetFont('Arial', '', 7);
                $pdf->Cell(30, 7, $this->text($item['display_code']), 1, 0, 'L', false, $links[$entryIndex]);
                $pdf->Cell(44, 7, $this->fit($pdf, (string) $item['transaction_number'], 44), 1, 0, 'L', false, $links[$entryIndex]);
                $pdf->Cell(75, 7, $this->fit($pdf, (string) $item['original_name'], 75), 1, 0, 'L', false, $links[$entryIndex]);
                $pdf->Cell(31, 7, (string) $targetPage, 1, 1, 'R', false, $links[$entryIndex]);
                $pdf->SetLink($links[$entryIndex], 0, $targetPage);
                $y += 7;
            }
        }
    }

    /** @param list<array<string, mixed>> $evidence
     * @param  list<int>  $links
     */
    private function addEvidencePages(FinancialAuditPdfFpdi $pdf, array $evidence, array $links, int $indexLink): void
    {
        foreach ($evidence as $evidenceIndex => $item) {
            if ($item['mime_type'] === 'application/pdf') {
                $sourcePages = $pdf->setSourceFile($item['staged_path']);
                for ($sourcePage = 1; $sourcePage <= $sourcePages; $sourcePage++) {
                    $template = $pdf->importPage($sourcePage);
                    $pdf->AddPage('P', 'A4');
                    if ($sourcePage === 1) {
                        $pdf->SetLink($links[$evidenceIndex], 0, $pdf->PageNo());
                    }
                    [$left, $top, $width, $height] = $this->evidencePage($pdf, $item, $sourcePage, $sourcePages, $indexLink);
                    $size = $pdf->getTemplateSize($template);
                    $scale = min($width / $size['width'], $height / $size['height']);
                    $drawWidth = $size['width'] * $scale;
                    $drawHeight = $size['height'] * $scale;
                    $pdf->useTemplate($template, $left + (($width - $drawWidth) / 2), $top + (($height - $drawHeight) / 2), $drawWidth, $drawHeight);
                }
            } else {
                $pdf->AddPage('P', 'A4');
                $pdf->SetLink($links[$evidenceIndex], 0, $pdf->PageNo());
                [$left, $top, $width, $height] = $this->evidencePage($pdf, $item, 1, 1, $indexLink);
                $image = @getimagesize($item['staged_path']);
                if ($image !== false && $image[0] > 0 && $image[1] > 0) {
                    $scale = min($width / $image[0], $height / $image[1]);
                    $drawWidth = $image[0] * $scale;
                    $drawHeight = $image[1] * $scale;
                    $type = $item['mime_type'] === 'image/png' ? 'PNG' : 'JPG';
                    $pdf->Image($item['staged_path'], $left + (($width - $drawWidth) / 2), $top + (($height - $drawHeight) / 2), $drawWidth, $drawHeight, $type);
                }
            }
        }
    }

    /** @param array<string, mixed> $item
     * @return array{float, float, float, float}
     */
    private function evidencePage(FinancialAuditPdfFpdi $pdf, array $item, int $sourcePage, int $sourcePages, int $indexLink): array
    {
        $this->pageLabel($pdf, $pdf->PageNo(), false);
        $pdf->SetFont('Arial', 'U', 8);
        $pdf->SetTextColor(30, 75, 145);
        $pdf->SetXY(150, 8);
        $pdf->Cell(45, 5, $this->text('Kembali ke indeks'), 0, 0, 'R', false, $indexLink);
        $pdf->SetTextColor(40, 40, 40);
        $pdf->SetFont('Arial', 'B', 14);
        $pdf->SetXY(15, 19);
        $pdf->Cell(180, 8, $this->text($item['display_code']), 0, 1);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(180, 6, $this->text('Bukti transaksi '.strtolower($this->transactionKind((string) $item['transaction_number']))), 0, 1);
        $pdf->SetDrawColor(205, 211, 214);
        $pdf->Line(15, 36, 195, 36);
        $this->metadataRow($pdf, 'Nomor transaksi', (string) $item['transaction_number'], 40);
        $this->metadataRow($pdf, 'Tanggal', $this->date($item['date'] ?? null), 48);
        $this->metadataRow($pdf, 'Uraian', (string) ($item['description'] ?? ''), 56);
        $this->metadataRow($pdf, 'Nominal transaksi', $this->money($item['amount'] ?? ''), 64);
        $this->metadataRow($pdf, 'Akun kas', (string) ($item['cash_account'] ?? '-'), 72);
        $this->metadataRow($pdf, 'Nama file asli', (string) ($item['original_name'] ?? ''), 80);
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(100, 100, 100);
        $pdf->SetXY(15, 90);
        $pdf->Cell(180, 5, $this->text('Bukti '.$sourcePage.' dari '.$sourcePages), 0, 1);
        $pdf->SetDrawColor(190, 198, 204);
        $pdf->Rect(12, 98, 186, 175);

        return [16, 102, 178, 167];
    }

    private function metadataRow(FinancialAuditPdfFpdi $pdf, string $label, string $value, float $y): void
    {
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(115, 115, 115);
        $pdf->SetXY(15, $y);
        $pdf->Cell(45, 6, $this->text($label));
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetTextColor(45, 45, 45);
        $pdf->Cell(135, 6, $this->fit($pdf, $value, 135));
    }

    /** @param list<string> $headers
     * @param  list<list<string>>  $rows
     * @param  list<float>  $widths
     */
    private function writeSection(string $path, string $title, string $period, array $headers, array $rows, array $widths): void
    {
        $pdf = new \FPDF('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $startPage = function () use ($pdf, $title, $period, $headers, $widths): void {
            $pdf->AddPage();
            $pdf->SetFont('Arial', 'B', 12);
            $pdf->SetTextColor(35, 35, 35);
            $pdf->SetXY(12, 19);
            $pdf->Cell(186, 7, $this->text($title), 0, 1);
            $pdf->SetFont('Arial', '', 8);
            $pdf->Cell(186, 5, $this->text('Periode '.$period), 0, 1);
            $pdf->SetFillColor(239, 243, 244);
            $pdf->SetFont('Arial', 'B', 6);
            $x = 6.0;
            foreach ($headers as $index => $header) {
                $pdf->SetXY($x, 34);
                $pdf->Cell($widths[$index], 7, $this->fit($pdf, $header, $widths[$index]), 1, 0, 'L', true);
                $x += $widths[$index];
            }
        };

        $startPage();
        $y = 41.0;
        if ($rows === []) {
            $rows = [['Tidak ada data pada periode ini.', ...array_fill(0, count($headers) - 1, '')]];
        }
        $pdf->SetFont('Arial', '', 6);
        foreach ($rows as $row) {
            if ($y > 270) {
                $startPage();
                $y = 41.0;
                $pdf->SetFont('Arial', '', 6);
            }
            $x = 6.0;
            foreach ($widths as $index => $width) {
                $pdf->SetXY($x, $y);
                $pdf->Cell($width, 7, $this->fit($pdf, (string) ($row[$index] ?? ''), $width - 1), 1);
                $x += $width;
            }
            $y += 7;
        }
        $content = $pdf->Output('S');
        if (file_put_contents($path, $content, LOCK_EX) === false) {
            throw new \RuntimeException('Bagian laporan PDF tidak dapat disimpan sementara.');
        }
    }

    private function pageLabel(FinancialAuditPdfFpdi $pdf, int $page, bool $includeApp = true): void
    {
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(105, 105, 105);
        $pdf->SetXY(12, 8);
        $pdf->Cell(60, 4, $this->text('HALAMAN '.$page));
        if ($includeApp) {
            $pdf->SetXY(160, 8);
            $pdf->Cell(38, 4, $this->text('SpendCheck'), 0, 0, 'R');
        }
    }

    private function fit(FinancialAuditPdfFpdi|\FPDF $pdf, string $value, float $width): string
    {
        $text = $this->text($value);
        $maximum = max(1, $width - 2);
        while ($text !== '' && $pdf->GetStringWidth($text) > $maximum) {
            $text = substr($text, 0, -1);
        }

        return $text === $this->text($value) ? $text : rtrim($text).'...';
    }

    private function money(mixed $value, bool $includeCurrency = false): string
    {
        $number = $value instanceof SpreadsheetNumber ? $value->value : trim((string) $value);
        if ($number === '') {
            return '';
        }
        $formatted = number_format((float) $number, 2, ',', '.');
        $formatted = rtrim(rtrim($formatted, '0'), ',');

        return ($includeCurrency ? 'Rp ' : '').$formatted;
    }

    private function date(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        try {
            return CarbonImmutable::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    private function transactionKind(string $number): string
    {
        return match (true) {
            str_starts_with($number, 'EXP/') => 'pengeluaran',
            str_starts_with($number, 'INC/') => 'pemasukan',
            str_starts_with($number, 'BON/') => 'bon operasional',
            str_starts_with($number, 'RB/') => 'reimburse mandiri',
            default => 'keuangan',
        };
    }

    private function text(string $value): string
    {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);

        return is_string($converted) ? $converted : '';
    }
}

final class FinancialAuditPdfFpdi extends Fpdi
{
    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(105, 105, 105);
        $this->Cell(0, 5, 'Halaman '.$this->PageNo().' dari {nb}', 0, 0, 'C');
    }
}
