<?php

namespace App\Services;

use FPDF;

class AccountabilityPdfLayoutPlanner
{
    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  array<string, array<string, mixed>>  $evidenceByReference
     * @return list<array<string, mixed>>
     */
    public function plan(array $groups, array $evidenceByReference, string $layout): array
    {
        $measure = new FPDF('P', 'mm', 'A4');
        $measure->SetFont('Arial', '', 8.5);

        foreach ($groups as &$group) {
            $evidence = collect($group['evidence_references'])
                ->map(fn (string $reference): ?array => $evidenceByReference[$reference] ?? null)
                ->filter()->values();
            $metadata = collect($group['metadata'] ?? [])
                ->reject(fn (array $item): bool => in_array($group['kind'] ?? '', ['advance', 'reimbursement'], true) && str_starts_with($item[0], 'Item '))
                ->values()->all();
            $metadataHeight = $this->metadataHeight($measure, $metadata, 134);
            $sideMetadataHeight = $this->metadataHeight($measure, $metadata, 42);
            $modes = array_column($evidence->all(), 'render_mode');
            $singleImage = $evidence->count() === 1 && in_array($modes[0] ?? '', ['image/jpeg', 'image/png'], true);
            $image = $singleImage ? $evidence->first() : null;
            $imageHeightAtSideWidth = $image && ($image['width_px'] ?? 0) > 0
                ? (($image['height_px'] / $image['width_px']) * 82)
                : 0;
            $hasLongMetadata = $sideMetadataHeight > 108
                || collect($metadata)->contains(fn (array $item): bool => mb_strlen($item[1]) > 105);
            $mode = match (true) {
                $layout === 'full' => 'full',
                $evidence->isEmpty() => 'metadata',
                $singleImage && ! $hasLongMetadata && $imageHeightAtSideWidth <= 150 => 'side-by-side',
                $evidence->count() === 2 && $evidence->every(fn (array $item): bool => in_array($item['render_mode'] ?? '', ['image/jpeg', 'image/png'], true)) && ! $hasLongMetadata => 'grid',
                default => 'stacked',
            };

            $group['layout_mode'] = $mode;
            $group['metadata_height'] = $metadataHeight;
            $group['side_metadata_height'] = $sideMetadataHeight;
            $group['evidence_count'] = $evidence->count();
        }
        unset($group);

        return $groups;
    }

    /** @param list<array{0: string, 1: string}> $metadata */
    private function metadataHeight(FPDF $pdf, array $metadata, float $valueWidth): float
    {
        $height = 0.0;
        foreach ($metadata as [$label, $value]) {
            $height += max($this->lineCount($pdf, $label, 42), $this->lineCount($pdf, $value, $valueWidth)) * 4.2 + 1.5;
        }

        return $height;
    }

    private function lineCount(FPDF $pdf, string $value, float $width): int
    {
        $pdfText = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value) ?: '';
        $words = preg_split('/\s+/', $pdfText) ?: [];
        $lines = 1;
        $line = '';
        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;
            if ($line !== '' && $pdf->GetStringWidth($candidate) > $width) {
                $lines++;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }

        return $lines;
    }
}
