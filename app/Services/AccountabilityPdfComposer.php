<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use setasign\Fpdi\Fpdi;

class AccountabilityPdfComposer
{
    private const MAX_PAGES = 250;

    public function __construct(private AccountabilityPdfLayoutPlanner $planner) {}

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  list<array<string, mixed>>  $attachments
     * @param  array<string, mixed>  $summary
     * @return array{pdf: ?string, pages: int, group_pages: array<string, int>}
     */
    public function compose(array $groups, array $attachments, array $summary, string $layout): array
    {
        $summary['layout_label'] = $layout === 'full' ? 'Lengkap' : 'Ringkas dan adaptif';
        $evidenceByReference = collect($attachments)->keyBy('reference')->all();
        $groups = $this->planner->plan($groups, $evidenceByReference, $layout);
        $firstPass = $this->render($groups, $evidenceByReference, $summary, []);
        if ($firstPass['pages'] > self::MAX_PAGES) {
            return ['pdf' => null, 'pages' => $firstPass['pages'], 'group_pages' => $firstPass['group_pages']];
        }

        $links = [];
        foreach ($firstPass['group_pages'] as $key => $page) {
            $links[$key] = $page;
        }
        $final = $this->render($groups, $evidenceByReference, $summary, $links);
        if ($final['pages'] !== $firstPass['pages'] || $final['group_pages'] !== $firstPass['group_pages']) {
            return ['pdf' => null, 'pages' => $final['pages'], 'group_pages' => $final['group_pages']];
        }

        return $final;
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  array<string, array<string, mixed>>  $evidence
     * @param  array<string, mixed>  $summary
     * @param  array<string, int>  $groupTargets
     * @return array{pdf: string, pages: int, group_pages: array<string, int>}
     */
    private function render(array $groups, array $evidence, array $summary, array $groupTargets): array
    {
        $pdf = new AccountabilityReportFpdi;
        $pdf->AliasNbPages();
        $pdf->SetAutoPageBreak(false);
        $indexLinks = [];
        foreach ($groups as $group) {
            $indexLinks[$group['key']] = $pdf->AddLink();
            $pdf->SetLink($indexLinks[$group['key']], 0, $groupTargets[$group['key']] ?? 1);
        }

        $this->summary($pdf, $groups, $summary, $groupTargets, $indexLinks);
        $summaryPage = 1;
        $groupPages = [];
        $pdf->AddPage('P', 'A4');
        $y = 18;
        $backLink = $pdf->AddLink();
        $pdf->SetLink($backLink, 0, $summaryPage);

        foreach ($groups as $group) {
            $firstEvidence = $group['context_evidence'][0]
                ?? $group['evidence'][0]
                ?? collect($group['items'] ?? [])->flatMap(fn (array $item): array => $item['evidence'] ?? [])->first();
            $metadataHeight = (float) ($group['metadata_height'] ?? 45);
            $firstEvidenceHeight = $this->estimatedEvidenceHeight($firstEvidence, $group['layout_mode']);
            $firstBlockHeight = match ($group['layout_mode']) {
                'side-by-side' => 20 + max((float) ($group['side_metadata_height'] ?? $metadataHeight), $firstEvidenceHeight),
                'grid' => 20 + min(220, $metadataHeight) + min(180, $firstEvidenceHeight),
                default => 20 + min(232, $metadataHeight) + min(220, $firstEvidenceHeight),
            };
            if (in_array($group['kind'] ?? '', ['advance', 'reimbursement'], true)) {
                $firstBlockHeight = 20 + min(232, $metadataHeight) + 13 + min(220, $firstEvidenceHeight);
                if (($group['items'] ?? []) !== [] && ($group['context_evidence'] ?? []) === []) {
                    $firstBlockHeight += 13;
                }
            }
            $available = 280 - $y;
            if (($firstBlockHeight <= 262 && $available < $firstBlockHeight) || $available < 48) {
                $pdf->AddPage('P', 'A4');
                $y = 18;
            }

            $groupPages[$group['key']] = $pdf->PageNo();
            $this->groupHeading($pdf, $group, $backLink, $y);
            $y += 16;

            if (in_array($group['kind'] ?? '', ['advance', 'reimbursement'], true)) {
                $contextEvidence = $group['context_evidence'] ?? [];
                $firstContext = $contextEvidence[0] ?? null;
                $sideContext = $firstContext !== null
                    && in_array($firstContext['render_mode'] ?? '', ['image/jpeg', 'image/png'], true);
                if ($sideContext) {
                    $metadataStart = $y;
                    $proofHeight = $this->imageDisplayHeight($firstContext, 48, 150)
                        + $this->evidenceLabelHeight($firstContext, 88) + 8;
                    $cardHeight = max((float) ($group['side_metadata_height'] ?? 200), $proofHeight, 38);
                    if ($cardHeight <= 150) {
                        $metadataEnd = $this->metadata($pdf, $group['metadata'], 12, $metadataStart, 88, $group);
                        $cardHeight = max($cardHeight, $metadataEnd - $metadataStart);
                        $this->evidenceCard($pdf, $firstContext, 104, $metadataStart, 94, $cardHeight, (string) $group['number'], 48);
                        $y = $metadataStart + $cardHeight + 4;
                        array_shift($contextEvidence);
                    } else {
                        $y = $this->metadata($pdf, $group['metadata'], 12, $y, 186, $group) + 3;
                    }
                } else {
                    $y = $this->metadata($pdf, $group['metadata'], 12, $y, 186, $group) + 3;
                }
                foreach ($contextEvidence as $index => $item) {
                    $y = $this->contextEvidence($pdf, $group, $item, $y, $index + 1, count($group['context_evidence']), $backLink);
                }
                foreach ($group['items'] as $index => $item) {
                    $y = $this->itemSubgroup($pdf, $group, $item, $y, $index + 1, $backLink);
                }
                if (($group['items'] ?? []) === [] && ($group['context_evidence'] ?? []) === []) {
                    $this->placeholder($pdf, 12, $y, 186, 22, 'Tidak ada rincian atau dokumen bukti yang tersedia untuk grup ini.');
                    $y += 26;
                }
            } elseif ($group['layout_mode'] === 'side-by-side') {
                $y = $this->sideBySide($pdf, $group, $evidence, $y, $backLink);
            } elseif ($group['layout_mode'] === 'grid') {
                $y = $this->grid($pdf, $group, $evidence, $y, $backLink);
            } else {
                $y = $this->metadata($pdf, $group['metadata'], 12, $y, 186, $group) + 5;
                if (($group['evidence'] ?? []) === []) {
                    $this->placeholder($pdf, 12, $y, 186, 25, 'Tidak ada dokumen bukti untuk grup ini.');
                    $y += 31;
                } else {
                    foreach ($group['evidence'] as $evidenceIndex => $item) {
                        if ($evidenceIndex > 0 && $group['layout_mode'] === 'full') {
                            $pdf->AddPage('P', 'A4');
                            $y = 18;
                            $y = $this->continuationHeading($pdf, $group, $item, $evidenceIndex + 1, $backLink, $y);
                        }
                        $y = $this->evidence($pdf, $group, $item, $y, $evidenceIndex + 1, count($group['evidence']), $backLink);
                    }
                }
            }
            $y += 8;
        }

        $content = $pdf->Output('S');

        return ['pdf' => $content, 'pages' => $pdf->PageNo(), 'group_pages' => $groupPages];
    }

    /** @param list<array<string, mixed>> $groups
     * @param  array<string, mixed>  $summary
     * @param  array<string, int>  $targets
     * @param  array<string, int>  $links
     */
    private function summary(AccountabilityReportFpdi $pdf, array $groups, array $summary, array $targets, array $links): void
    {
        $pdf->AddPage('P', 'A4');
        $y = $this->summaryHeading($pdf, $summary, true);
        $this->summaryTableHeader($pdf, $y);
        $y += 8;

        foreach ($groups as $group) {
            $lines = $this->wrap($pdf, (string) $group['description'], 66, 8.5);
            $offset = 0;
            while ($offset < count($lines)) {
                if ($y > 265) {
                    $pdf->AddPage('P', 'A4');
                    $y = $this->summaryHeading($pdf, $summary, false);
                    $this->summaryTableHeader($pdf, $y);
                    $y += 8;
                }
                $availableLines = max(1, (int) floor((268 - $y) / 4.5));
                $rowLines = array_slice($lines, $offset, $availableLines);
                $rowHeight = max(8, count($rowLines) * 4.5 + 2);
                $pdf->SetDrawColor(226, 232, 229);
                $pdf->Line(12, $y + $rowHeight, 198, $y + $rowHeight);
                $pdf->SetFont('Arial', '', 8);
                $pdf->SetTextColor(30, 41, 37);
                $pdf->SetXY(12, $y);
                $pdf->Cell(8, 5, (string) $group['sequence']);
                $pdf->SetXY(20, $y);
                $pdf->Cell(22, 5, $this->text($offset === 0 ? (string) $group['date'] : ''));
                $pdf->SetXY(42, $y);
                $targetPage = $targets[$group['key']] ?? null;
                $pdf->Cell(42, 5, $this->fit($pdf, $offset === 0 ? (string) $group['number'] : '', 42), 0, 0, 'L', false, $links[$group['key']] ?? 0);
                $pdf->SetXY(84, $y);
                $pdf->MultiCell(66, 4.5, implode("\n", $rowLines), 0, 'L');
                $pdf->SetXY(151, $y);
                $pdf->Cell(32, 5, $this->text($offset === 0 ? $this->money((string) $group['total']) : ''), 0, 0, 'R');
                $pdf->SetXY(184, $y);
                $pdf->Cell(14, 5, $this->text($offset === 0 && $targetPage ? (string) $targetPage : '—'), 0, 0, 'R');
                $y += $rowHeight;
                $offset += count($rowLines);
            }
        }

        if ($groups === []) {
            $pdf->SetFont('Arial', '', 9);
            $pdf->SetTextColor(85, 95, 90);
            $pdf->SetXY(12, $y + 4);
            $pdf->Cell(186, 6, $this->text('Tidak ada pertanggungjawaban pada periode dan filter ini.'));
            $y += 14;
        }

        if ($y > 262) {
            $pdf->AddPage('P', 'A4');
            $y = $this->summaryHeading($pdf, $summary, false);
        }
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(20, 55, 34);
        $pdf->SetXY(12, $y + 4);
        $pdf->Cell(138, 7, $this->text('Total realisasi beban dalam dataset terfilter'));
        $pdf->Cell(48, 7, $this->text($this->money((string) $summary['realized_total'])), 0, 0, 'R');
        $pdf->SetY($y + 14);
        $pdf->SetFont('Arial', '', 7.5);
        $pdf->SetTextColor(80, 90, 85);
        $pdf->MultiCell(186, 4.3, $this->text('Dokumen bukti: '.$summary['document_count'].' · Gagal dimuat: '.$summary['failed_count']), 0, 'L');
        if ($summary['failed_count'] > 0) {
            $pdf->SetTextColor(150, 65, 30);
            $pdf->MultiCell(186, 4.3, $this->text('PERINGATAN: PDF ini mencantumkan placeholder untuk bukti yang gagal dimuat. Gunakan Arsip transaksi untuk memeriksa file asli.'), 0, 'L');
        }
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(95, 105, 100);
        $pdf->MultiCell(186, 4, $this->text('Diekspor '.$this->dateTime($summary['exported_at']).' oleh '.$summary['exported_by']), 0, 'L');
        $pdf->SetY(min(270, $pdf->GetY() + 3));
    }

    /** @param array<string, mixed> $summary */
    private function summaryHeading(AccountabilityReportFpdi $pdf, array $summary, bool $first): float
    {
        $pdf->SetXY(12, 9);
        $pdf->SetFont('Arial', '', 7);
        $pdf->SetTextColor(100, 110, 105);
        $pdf->Cell(100, 4, $this->text($summary['organization']));
        $pdf->SetXY(12, 18);
        $pdf->SetFont('Arial', 'B', $first ? 15 : 11);
        $pdf->SetTextColor(25, 40, 32);
        $pdf->Cell(186, 7, $this->text($first ? 'Laporan Pertanggungjawaban' : 'Laporan Pertanggungjawaban · lanjutan'));
        $pdf->SetXY(12, 27);
        $pdf->SetFont('Arial', '', 8.5);
        $section = filled($summary['section'] ?? null) ? ' · '.$summary['section'] : '';
        $pdf->Cell(186, 5, $this->text('Bagian Sarana Prasarana'.$section));
        $pdf->SetXY(12, 33);
        $period = $this->date($summary['period_from']).' – '.$this->date($summary['period_to']);
        $pdf->Cell(186, 5, $this->text('Periode '.$period.' · Layout '.($summary['layout_label'] ?? 'Ringkas dan adaptif')));

        if ($first) {
            $pdf->SetXY(12, 40);
            $filterText = $summary['filters'] === [] ? 'Filter tambahan: tidak ada' : 'Filter aktif: '.implode(', ', $summary['filters']);
            $pdf->SetTextColor(95, 105, 100);
            $pdf->SetFont('Arial', '', 7.5);
            $pdf->MultiCell(186, 4.2, $this->text($filterText), 0, 'L');
            $metrics = [
                ['Total realisasi beban', $this->money((string) $summary['realized_total'])],
                ['Grup transaksi', (int) $summary['group_count'] === 0 ? '0 grup' : (string) $summary['group_count']],
                ['Dokumen berhasil dimuat', (int) ($summary['loaded_document_count'] ?? $summary['document_count']) === 0
                    ? '0 dokumen'
                    : (string) ($summary['loaded_document_count'] ?? $summary['document_count'])],
                ['Item wajib tanpa bukti lengkap', (int) ($summary['incomplete_evidence_item_count'] ?? 0) === 0
                    ? '0 item'
                    : (string) $summary['incomplete_evidence_item_count']],
            ];
            $metricY = max(50, $pdf->GetY() + 2);
            foreach ($metrics as $index => [$label, $value]) {
                $x = 12 + ($index % 2) * 94;
                $y = $metricY + intdiv($index, 2) * 13;
                $pdf->SetFillColor(246, 248, 246);
                $pdf->SetDrawColor(226, 232, 229);
                $pdf->Rect($x, $y, 90, 11, 'DF');
                $pdf->SetXY($x + 3, $y + 1.4);
                $pdf->SetFont('Arial', '', 6.8);
                $pdf->SetTextColor(100, 110, 105);
                $pdf->Cell(84, 3.3, $this->text($label));
                $pdf->SetXY($x + 3, $y + 5);
                $pdf->SetFont('Arial', 'B', 8.5);
                $pdf->SetTextColor(30, 50, 38);
                $pdf->Cell(84, 4, $this->text($value));
            }

            return $metricY + 31;
        }

        return 42;
    }

    private function summaryTableHeader(AccountabilityReportFpdi $pdf, float $y): void
    {
        $pdf->SetFillColor(239, 243, 240);
        $pdf->SetDrawColor(215, 224, 218);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->SetTextColor(45, 60, 50);
        $columns = [[12, 8, '#'], [20, 22, 'Tanggal'], [42, 42, 'Nomor transaksi'], [84, 66, 'Uraian'], [151, 32, 'Nominal'], [184, 14, 'Hal.']];
        foreach ($columns as [$x, $width, $label]) {
            $pdf->SetXY($x, $y);
            $pdf->Cell($width, 7, $this->text($label), 'B', 0, $label === 'Nominal' || $label === 'Hal.' ? 'R' : 'L', true);
        }
    }

    /** @param array<string, mixed> $group */
    private function groupHeading(AccountabilityReportFpdi $pdf, array $group, int $backLink, float $y): void
    {
        $pdf->SetXY(12, $y);
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->SetTextColor(27, 51, 36);
        $pdf->Cell(126, 6, $this->text($group['sequence'].'. '.$group['title']));
        $pdf->SetXY(154, $y + 1);
        $pdf->SetFont('Arial', 'U', 7.5);
        $pdf->SetTextColor(37, 105, 62);
        $pdf->Cell(44, 5, $this->text('Kembali ke ringkasan'), 0, 0, 'R', false, $backLink);
        $pdf->SetXY(12, $y + 7);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->SetTextColor(25, 43, 32);
        $pdf->Cell(128, 7, $this->text($group['number']));
        $pdf->SetXY(140, $y + 7);
        $pdf->SetFont('Arial', 'B', 12);
        $pdf->SetTextColor(16, 92, 48);
        $pdf->Cell(58, 7, $this->text($this->money((string) ($group['total'] ?? '0'))), 0, 0, 'R');
        $pdf->SetDrawColor(205, 215, 208);
        $pdf->Line(12, $y + 16, 198, $y + 16);
    }

    /** @param array<string, mixed> $group */
    private function continuationHeading(AccountabilityReportFpdi $pdf, array $group, array $item, int $number, int $backLink, float $y): float
    {
        $this->groupHeading($pdf, $group, $backLink, $y);
        $pdf->SetXY(12, $y + 19);
        $pdf->SetFont('Arial', '', 7.5);
        $pdf->SetTextColor(85, 95, 90);
        $label = 'Lanjutan bukti · '.($item['original_name'] ?? 'dokumen');
        $lines = $this->wrap($pdf, $label, 184, 7.5);
        $pdf->SetXY(12, $y + 19);
        $pdf->MultiCell(186, 4.2, implode("\n", $lines), 0, 'L');

        return max($y + 19 + count($lines) * 4.2, $pdf->GetY()) + 2;
    }

    /** @param list<array{0: string, 1: string}> $metadata
     * @param  array<string, mixed>  $group
     */
    private function metadata(AccountabilityReportFpdi $pdf, array $metadata, float $x, float $y, float $width, array $group): float
    {
        $labelWidth = 44.0;
        $valueWidth = $width - $labelWidth;
        foreach ($metadata as [$label, $value]) {
            if (in_array($group['kind'] ?? '', ['advance', 'reimbursement'], true) && str_starts_with($label, 'Item ')) {
                continue;
            }
            if ($label === 'Uraian' && $this->singleItemMatchesGroup($group)) {
                continue;
            }
            $labelLines = $this->wrap($pdf, (string) $label, $labelWidth - 2, 7.1);
            $valueLines = $this->wrap($pdf, (string) $value, $valueWidth - 2, 7.7);
            $lineHeight = 4.3;
            $height = max(count($labelLines), count($valueLines)) * $lineHeight + 2;
            if ($y + $height > 270) {
                $pdf->AddPage('P', 'A4');
                $y = 18;
                $this->compactContinuationHeading($pdf, $group, $y);
                $y += 10;
            }
            $pdf->SetFont('Arial', '', 7.1);
            $pdf->SetTextColor(105, 115, 108);
            $pdf->SetXY($x, $y);
            $pdf->MultiCell($labelWidth - 2, $lineHeight, implode("\n", $labelLines), 0, 'L');
            $labelEnd = $pdf->GetY();
            $pdf->SetFont('Arial', 'B', 7.7);
            $pdf->SetTextColor(35, 45, 38);
            $pdf->SetXY($x + $labelWidth, $y);
            $pdf->MultiCell($valueWidth - 2, $lineHeight, implode("\n", $valueLines), 0, 'L');
            $y = max($labelEnd, $pdf->GetY()) + 2;
        }

        return $y;
    }

    /** @param array<string, mixed> $group */
    private function sideBySide(AccountabilityReportFpdi $pdf, array $group, array $evidence, float $y, int $backLink): float
    {
        $item = $group['evidence'][0] ?? null;
        $proofHeight = $item ? $this->imageDisplayHeight($item, 48, 82) + $this->evidenceLabelHeight($item, 88) + 8 : 34;
        $height = max((float) ($group['side_metadata_height'] ?? 34), $proofHeight, 38);
        if ($y + $height > 270) {
            $pdf->AddPage('P', 'A4');
            $y = 18;
            $this->groupHeading($pdf, $group, $backLink, $y);
            $y += 16;
        }
        $metadataEnd = $this->metadata($pdf, $group['metadata'], 12, $y, 88, $group);
        $boxTop = $y;
        $this->evidenceCard($pdf, $item, 104, $boxTop, 94, $height, (string) ($group['number'] ?? ''), 48);

        return max($metadataEnd, $boxTop + $height) + 4;
    }

    /** @param array<string, mixed> $group */
    private function grid(AccountabilityReportFpdi $pdf, array $group, array $evidence, float $y, int $backLink): float
    {
        $y = $this->metadata($pdf, $group['metadata'], 12, $y, 186, $group) + 5;
        foreach (array_chunk($group['evidence'], 2) as $rowIndex => $items) {
            $heights = array_map(fn (array $item): float => $this->imageDisplayHeight($item, 82, 92) + 9, $items);
            $rowHeight = max([38.0, ...$heights]);
            if ($y + $rowHeight > 270) {
                $pdf->AddPage('P', 'A4');
                $y = 18;
                $y = $this->continuationHeading($pdf, $group, $items[0], ($rowIndex * 2) + 1, $backLink, $y);
            }
            foreach ($items as $column => $item) {
                $x = 12 + $column * 94;
                $this->evidenceCard($pdf, $item, $x, $y, 90, $rowHeight, $group['number']);
            }
            $y += $rowHeight + 4;
        }

        return $y;
    }

    /** @param array<string, mixed> $group
     * @param  array<string, mixed>  $item
     */
    private function itemSubgroup(AccountabilityReportFpdi $pdf, array $group, array $item, float $y, int $sequence, int $backLink): float
    {
        $evidence = $item['evidence'] ?? [];
        $showItemHeading = ! $this->singleItemMatchesGroup($group);
        $descriptionLines = $showItemHeading ? $this->wrap($pdf, (string) ($item['description'] ?? 'Rincian'), 137, 9) : [];
        $headingHeight = max(6.5, count($descriptionLines) * 4.6) + 8;
        $proofHeight = $this->estimatedEvidenceHeight($evidence[0] ?? null, 'full');
        if ($y + $headingHeight + $proofHeight > 270 && $headingHeight + $proofHeight <= 258 && $y > 24) {
            $pdf->AddPage('P', 'A4');
            $y = 18;
            $y = $this->continuationHeading($pdf, $group, $evidence[0] ?? [], $sequence, $backLink, $y);
        }

        if ($showItemHeading) {
            $pdf->SetXY(12, $y);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetTextColor(32, 48, 37);
            $pdf->MultiCell(140, 4.6, implode("\n", $descriptionLines), 0, 'L');
            $pdf->SetXY(154, $y);
            $pdf->SetFont('Arial', 'B', 9);
            $pdf->SetTextColor(16, 92, 48);
            $pdf->Cell(44, 5, $this->text($this->money((string) ($item['amount'] ?? '0'))), 0, 0, 'R');
            $y += max(count($descriptionLines) * 4.6, 5) + 1;
        }
        $pdf->SetFont('Arial', '', 7.4);
        $pdf->SetTextColor(98, 108, 101);
        $pdf->SetXY(12, $y);
        $status = (string) ($item['status'] ?? 'Status tidak tersedia');
        $date = (string) ($item['date'] ?? '-');
        $pdf->Cell(186, 4, $this->text($item['type_label'].' · '.$status.' · '.$date));
        $y += 6;

        if ($evidence === [] && ($item['evidence_required'] ?? false)) {
            $this->placeholder($pdf, 12, $y, 186, 20, 'BUKTI WAJIB BELUM TERSEDIA untuk item ini.');

            return $y + 24;
        }
        if ($evidence === []) {
            return $y + 2;
        }

        foreach ($evidence as $evidenceIndex => $proof) {
            $proof['context_label'] = $item['type_label'];
            $y = $this->evidence($pdf, $group, $proof, $y, $evidenceIndex + 1, count($evidence), $backLink);
        }

        return $y + 2;
    }

    /** @param array<string, mixed> $group
     * @param  array<string, mixed>  $item
     */
    private function contextEvidence(AccountabilityReportFpdi $pdf, array $group, array $item, float $y, int $index, int $count, int $backLink): float
    {
        $label = (string) ($item['context_label'] ?? 'Dokumen pendukung');
        $height = $this->estimatedEvidenceHeight($item, 'full') + 4;
        if ($y + $height > 270 && $height <= 258 && $y > 24) {
            $pdf->AddPage('P', 'A4');
            $y = 18;
            $y = $this->continuationHeading($pdf, $group, $item, $index, $backLink, $y);
        }
        $pdf->SetFont('Arial', 'B', 7.6);
        $pdf->SetTextColor(84, 96, 87);
        $pdf->SetXY(12, $y);
        $pdf->Cell(186, 4.2, $this->text($label.' · '.$index.' dari '.$count));

        return $this->evidence($pdf, $group, $item, $y + 5, $index, $count, $backLink);
    }

    /** @param array<string, mixed> $group
     * @param  array<string, mixed>  $item
     */
    private function evidence(AccountabilityReportFpdi $pdf, array $group, array $item, float $y, int $index, int $count, int $backLink): float
    {
        if (in_array($item['render_mode'] ?? null, ['image/jpeg', 'image/png'], true)) {
            $height = $this->imageDisplayHeight($item, 178, min(196, 270 - $y - 11)) + 10;
            if ($y + $height > 270) {
                $pdf->AddPage('P', 'A4');
                $y = 18;
                $y = $this->continuationHeading($pdf, $group, $item, $index, $backLink, $y);
                $height = $this->imageDisplayHeight($item, 178, 195) + 10;
            }
            $this->evidenceCard($pdf, $item, 12, $y, 186, $height, $group['number']);

            return $y + $height + 4;
        }

        if (in_array($item['render_mode'] ?? null, ['application/pdf'], true) && is_file((string) ($item['staged_path'] ?? ''))) {
            try {
                $sourcePages = $pdf->setSourceFile($item['staged_path']);
            } catch (\Throwable) {
                $item['failure_reason'] = 'PDF tidak dapat diuraikan';
                $this->placeholder($pdf, 12, $y, 186, 36, $item['failure_reason'].' · '.($item['original_name'] ?? ''));

                return $y + 42;
            }
            for ($page = 1; $page <= $sourcePages; $page++) {
                if ($page > 1 || $y + 95 > 270) {
                    $pdf->AddPage('P', 'A4');
                    $y = 18;
                    $y = $this->continuationHeading($pdf, $group, $item, $index, $backLink, $y);
                }
                $pdf->SetFont('Arial', '', 7.5);
                $pdf->SetTextColor(85, 95, 90);
                $pdf->SetXY(12, $y);
                $context = filled($item['context_label'] ?? null) ? $item['context_label'].' · ' : '';
                $label = 'Bukti '.$index.' dari '.$count.' · Halaman dokumen '.$page.' dari '.$sourcePages.' · '.$context.($item['original_name'] ?? '');
                $labelLines = $this->wrap($pdf, $label, 184, 7.5);
                $pdf->SetXY(12, $y);
                $pdf->MultiCell(186, 4.2, implode("\n", $labelLines), 0, 'L');
                $y = max($y + (count($labelLines) * 4.2), $pdf->GetY()) + 2;
                $template = $pdf->importPage($page);
                $size = $pdf->getTemplateSize($template);
                $boxHeight = max(45, min(224, 270 - $y));
                $this->drawTemplate($pdf, $template, (float) $size['width'], (float) $size['height'], 12, $y, 186, $boxHeight);
                $y += $boxHeight + 6;
            }

            return $y;
        }

        $height = 36.0;
        if ($y + $height > 270) {
            $pdf->AddPage('P', 'A4');
            $y = 18;
            $y = $this->continuationHeading($pdf, $group, $item, $index, $backLink, $y);
        }
        $this->evidenceCard($pdf, $item, 12, $y, 186, $height, $group['number']);

        return $y + $height + 5;
    }

    /** @param array<string, mixed>|null $item */
    private function evidenceCard(AccountabilityReportFpdi $pdf, ?array $item, float $x, float $y, float $width, float $height, string $number, ?float $maximumImageWidth = null): void
    {
        $pdf->SetDrawColor(210, 220, 213);
        $pdf->SetFillColor(249, 250, 249);
        $pdf->Rect($x, $y, $width, $height, 'DF');
        if ($item === null || filled($item['failure_reason'] ?? null) || ! is_file((string) ($item['staged_path'] ?? ''))) {
            $reason = $item['failure_reason'] ?? 'Berkas bukti tidak tersedia';
            $name = $item['original_name'] ?? 'Dokumen bukti';
            $this->placeholder($pdf, $x + 3, $y + 3, $width - 6, $height - 6, $number.' · '.$name.' · '.$reason);

            return;
        }
        $pdf->SetFont('Arial', 'B', 7.2);
        $pdf->SetTextColor(45, 60, 50);
        $pdf->SetXY($x + 3, $y + 2);
        $context = filled($item['context_label'] ?? null) ? $item['context_label'].' · ' : '';
        $labelLines = $this->wrap($pdf, $context.(string) ($item['original_name'] ?? 'Bukti'), $width - 6, 7.2);
        $pdf->MultiCell($width - 6, 4.1, implode("\n", $labelLines), 0, 'L');
        $imageTop = $y + 7 + count($labelLines) * 4.1;
        if (! in_array($item['render_mode'] ?? null, ['image/jpeg', 'image/png'], true)) {
            $this->placeholder($pdf, $x + 3, $imageTop, $width - 6, max(8, $y + $height - 3 - $imageTop), 'Dokumen PDF dibuka pada halaman lanjutan berikutnya.');

            return;
        }
        $image = @getimagesize((string) $item['staged_path']);
        if ($image === false || $image[0] < 1 || $image[1] < 1) {
            $this->placeholder($pdf, $x + 3, $imageTop, $width - 6, max(8, $y + $height - 3 - $imageTop), 'Gambar bukti tidak dapat ditampilkan.');

            return;
        }
        $imageBoxWidth = min($width - 8, $maximumImageWidth ?? ($width - 8));
        $imageX = $x + (($width - $imageBoxWidth) / 2);
        $this->drawImage($pdf, (string) $item['staged_path'], (int) $image[2], (int) $image[0], (int) $image[1], $imageX, $imageTop, $imageBoxWidth, max(10, $y + $height - 3 - $imageTop));
    }

    private function drawImage(AccountabilityReportFpdi $pdf, string $path, int $type, int $imageWidth, int $imageHeight, float $x, float $y, float $width, float $height): void
    {
        $scale = min($width / $imageWidth, $height / $imageHeight);
        $drawWidth = $imageWidth * $scale;
        $drawHeight = $imageHeight * $scale;
        $format = match ($type) {
            IMAGETYPE_JPEG => 'JPG', IMAGETYPE_PNG => 'PNG', default => null,
        };
        if ($format !== null) {
            $pdf->Image($path, $x + (($width - $drawWidth) / 2), $y + (($height - $drawHeight) / 2), $drawWidth, $drawHeight, $format);
        }
    }

    /** @param array<string, mixed>|null $item */
    private function estimatedEvidenceHeight(?array $item, string $layout): float
    {
        if ($item === null) {
            return 0;
        }
        if (in_array($item['render_mode'] ?? '', ['image/jpeg', 'image/png'], true)) {
            $availableWidth = $layout === 'side-by-side' ? 60 : 178;

            return $this->imageDisplayHeight($item, $availableWidth, 196) + 10;
        }

        return ($item['render_mode'] ?? '') === 'application/pdf' ? 115 : 42;
    }

    /** @param array<string, mixed> $item */
    private function imageDisplayHeight(array $item, float $width, float $maximumHeight): float
    {
        $imageWidth = (int) ($item['width_px'] ?? 0);
        $imageHeight = (int) ($item['height_px'] ?? 0);
        if (($imageWidth < 1 || $imageHeight < 1) && is_file((string) ($item['staged_path'] ?? ''))) {
            $dimensions = @getimagesize((string) $item['staged_path']);
            if ($dimensions !== false) {
                $imageWidth = (int) $dimensions[0];
                $imageHeight = (int) $dimensions[1];
            }
        }
        if ($imageWidth < 1 || $imageHeight < 1) {
            return min(40, $maximumHeight);
        }

        return max(24, min($maximumHeight, $width * $imageHeight / $imageWidth));
    }

    /** @param array<string, mixed> $item */
    private function evidenceLabelHeight(array $item, float $width): float
    {
        return max(4.1, count($this->wrap($this->measurementPdf(), (string) ($item['context_label'] ?? '').' '.(string) ($item['original_name'] ?? 'Bukti'), $width, 7.2)) * 4.1);
    }

    private function measurementPdf(): AccountabilityReportFpdi
    {
        static $pdf;
        if (! $pdf instanceof AccountabilityReportFpdi) {
            $pdf = new AccountabilityReportFpdi('P', 'mm', 'A4');
            $pdf->SetFont('Arial', '', 7.2);
        }

        return $pdf;
    }

    private function drawTemplate(AccountabilityReportFpdi $pdf, string|int $template, float $width, float $height, float $x, float $y, float $boxWidth, float $boxHeight): void
    {
        $scale = min($boxWidth / $width, $boxHeight / $height);
        $drawWidth = $width * $scale;
        $drawHeight = $height * $scale;
        $pdf->SetDrawColor(215, 223, 217);
        $pdf->Rect($x, $y, $boxWidth, $boxHeight);
        $pdf->useTemplate($template, $x + (($boxWidth - $drawWidth) / 2), $y + (($boxHeight - $drawHeight) / 2), $drawWidth, $drawHeight);
    }

    private function placeholder(AccountabilityReportFpdi $pdf, float $x, float $y, float $width, float $height, string $message): void
    {
        $pdf->SetDrawColor(224, 184, 137);
        $pdf->SetFillColor(255, 250, 242);
        $pdf->Rect($x, $y, $width, $height, 'DF');
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->SetTextColor(130, 75, 27);
        $pdf->SetXY($x + 3, $y + 3);
        $pdf->MultiCell($width - 6, 4.5, $this->text($message), 0, 'L');
    }

    /** @param array<string, mixed> $group */
    private function compactContinuationHeading(AccountabilityReportFpdi $pdf, array $group, float $y): void
    {
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->SetTextColor(35, 50, 40);
        $pdf->SetXY(12, $y);
        $pdf->Cell(186, 6, $this->text('Lanjutan '.$group['number']));
    }

    private function wrap(AccountabilityReportFpdi $pdf, string $value, float $width, float $fontSize): array
    {
        $pdf->SetFont('Arial', '', $fontSize);
        $value = preg_replace('/\s+/', ' ', trim($this->text($value))) ?? '';
        $words = preg_split('/\s+/', trim($value)) ?: [];
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            if ($pdf->GetStringWidth($word) > $width) {
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                $fragment = '';
                foreach (str_split($word) as $character) {
                    if ($fragment !== '' && $pdf->GetStringWidth($fragment.$character) > $width) {
                        $lines[] = $fragment;
                        $fragment = '';
                    }
                    $fragment .= $character;
                }
                $line = $fragment;

                continue;
            }
            $candidate = $line === '' ? $word : $line.' '.$word;
            if ($line !== '' && $pdf->GetStringWidth($candidate) > $width) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        if ($line !== '' || $lines === []) {
            $lines[] = $line;
        }

        return $lines;
    }

    private function fit(AccountabilityReportFpdi $pdf, string $value, float $width): string
    {
        $text = $this->text($value);
        while ($text !== '' && $pdf->GetStringWidth($text) > $width - 1) {
            $text = substr($text, 0, -1);
        }

        return $text === $this->text($value) ? $text : rtrim($text).'...';
    }

    private function text(string $value): string
    {
        return iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: '';
    }

    private function money(string $amount): string
    {
        return "Rp\u{00A0}".number_format((float) $amount, 0, ',', '.');
    }

    /** @param array<string, mixed> $group */
    private function singleItemMatchesGroup(array $group): bool
    {
        $items = $group['items'] ?? [];
        if (count($items) !== 1 || ($group['correction'] ?? null) !== null) {
            return false;
        }

        $item = $items[0];
        if (($item['corrections'] ?? []) !== []) {
            return false;
        }

        return trim((string) ($group['description'] ?? '')) === trim((string) ($item['description'] ?? ''))
            && BigDecimal::of((string) ($group['total'] ?? '0'))->isEqualTo((string) ($item['amount'] ?? '0'));
    }

    private function date(mixed $value): string
    {
        return CarbonImmutable::parse($value)->locale('id')->translatedFormat('d M Y');
    }

    private function dateTime(mixed $value): string
    {
        return CarbonImmutable::parse($value)->locale('id')->translatedFormat('d M Y H:i');
    }
}

final class AccountabilityReportFpdi extends Fpdi
{
    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(105, 115, 108);
        $this->Cell(0, 5, 'Halaman '.$this->PageNo().' dari {nb}', 0, 0, 'C');
    }
}
