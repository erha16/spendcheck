<?php

namespace App\Services;

use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use setasign\Fpdi\Fpdi;

class MergedFinancialReportPdfExporter
{
    private const MAX_ATTACHMENTS = 100;

    private const MAX_ATTACHMENT_BYTES = 33_554_432;

    private const MAX_IMPORTED_PAGES = 100;

    /**
     * Returns null when the evidence cannot safely be merged; callers can then preserve the ZIP fallback.
     *
     * @param  list<array<string, mixed>>  $attachments
     * @param  list<list<mixed>>  $rows
     */
    public function merge(array $rows, array $attachments, ?array &$reconciliation = null): ?string
    {
        $reconciliation = [
            'expected_attachments' => count($attachments),
            'embedded_attachments' => 0,
            'failed_attachments' => count($attachments),
            'unmapped_attachments' => 0,
        ];
        $this->assertEvidenceMapping($rows, $attachments, $reconciliation);

        if ($attachments === [] || count($attachments) > self::MAX_ATTACHMENTS) {
            return null;
        }

        $attachmentBytes = array_sum(array_map(fn (array $attachment): int => (int) ($attachment['size_bytes'] ?? 0), $attachments));
        if ($attachmentBytes > self::MAX_ATTACHMENT_BYTES) {
            return null;
        }

        if (! function_exists('get_magic_quotes_runtime')) {
            require_once app_path('Support/fpdf_compat.php');
        }

        $root = storage_path('app/private/exports');
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Folder sementara ekspor tidak dapat disiapkan.');
        }
        @chmod($root, 0700);
        $freeBytes = disk_free_space($root);
        if (is_float($freeBytes) && $freeBytes < ($attachmentBytes * 1.5) + (8 * 1024 * 1024)) {
            return null;
        }
        $directory = $root.DIRECTORY_SEPARATOR.bin2hex(random_bytes(16));
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Folder sementara ekspor tidak dapat dibuat.');
        }

        try {
            $evidence = [];
            $totalPages = 0;
            foreach ($attachments as $index => $attachment) {
                if (($attachment['available'] ?? false) !== true
                    || ($attachment['disk'] ?? null) !== 'local'
                    || ! in_array($attachment['mime_type'] ?? '', ['image/jpeg', 'image/png', 'application/pdf'], true)) {
                    return null;
                }

                $storage = Storage::disk('local');
                if (! $storage->exists((string) $attachment['path'])) {
                    return null;
                }
                $source = $storage->readStream((string) $attachment['path']);
                if (! is_resource($source)) {
                    return null;
                }
                $stagedPath = $directory.DIRECTORY_SEPARATOR.'evidence-'.$index;
                $destination = fopen($stagedPath, 'wb');
                if (! is_resource($destination)) {
                    fclose($source);
                    throw new RuntimeException('Berkas sementara bukti tidak dapat dibuat.');
                }
                $copiedBytes = stream_copy_to_stream($source, $destination, self::MAX_ATTACHMENT_BYTES + 1);
                fclose($source);
                fclose($destination);
                @chmod($stagedPath, 0600);
                if ($copiedBytes === false || $copiedBytes !== (int) $attachment['size_bytes']) {
                    return null;
                }

                $type = (string) $attachment['mime_type'];
                if ($type === 'application/pdf') {
                    try {
                        $probe = new Fpdi;
                        $pages = $probe->setSourceFile($stagedPath);
                    } catch (\Throwable) {
                        return null;
                    }
                    if ($pages < 1) {
                        return null;
                    }
                    $totalPages += $pages;
                } else {
                    $image = @getimagesize($stagedPath);
                    $expectedType = $type === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
                    if ($image === false || $image[2] !== $expectedType || ($image[0] * $image[1]) > 16_000_000) {
                        return null;
                    }
                    $pages = 1;
                    $totalPages++;
                }

                if ($totalPages > self::MAX_IMPORTED_PAGES) {
                    return null;
                }
                $evidence[] = [...$attachment, 'staged_path' => $stagedPath, 'page_count' => $pages];
            }

            try {
                $merged = app(FinancialAuditPdfComposer::class)->compose($rows, $evidence, $directory);
                if ($merged !== null) {
                    $reconciliation['embedded_attachments'] = count($evidence);
                    $reconciliation['failed_attachments'] = 0;
                }

                return $merged;
            } catch (FinancialEvidenceMappingException $exception) {
                throw $exception;
            } catch (\Throwable) {
                return null;
            }
        } finally {
            $this->removeDirectory($directory);
        }
    }

    /**
     * @param  list<list<mixed>>  $rows
     * @param  list<array<string, mixed>>  $groups
     * @param  list<array<string, mixed>>  $attachments
     * @param  array<string, mixed>  $summary
     * @return array{pdf: ?string, pages: int, reconciliation: array{expected: int, rendered: int, failed: int, unmapped: int}, reason: ?string}
     */
    public function accountabilityPdf(array $rows, array $groups, array $attachments, array $summary, string $layout): array
    {
        $reconciliation = ['expected' => count($attachments), 'rendered' => 0, 'failed' => 0, 'unmapped' => 0];
        $groupTotal = '0.00';
        foreach ($groups as $group) {
            $groupTotal = (string) BigDecimal::of($groupTotal)->plus((string) ($group['period_realized'] ?? '0.00'))->toScale(2);
        }
        if (! BigDecimal::of($groupTotal)->isEqualTo((string) ($summary['realized_total'] ?? '0.00'))) {
            return ['pdf' => null, 'pages' => 0, 'reconciliation' => $reconciliation, 'reason' => 'financial_reconciliation'];
        }

        $mappingCheck = [
            'expected_attachments' => count($attachments),
            'embedded_attachments' => 0,
            'failed_attachments' => count($attachments),
            'unmapped_attachments' => 0,
        ];
        $this->assertEvidenceMapping($rows, $attachments, $mappingCheck);
        $reconciliation['unmapped'] = $mappingCheck['unmapped_attachments'];

        if (count($attachments) > self::MAX_ATTACHMENTS) {
            return ['pdf' => null, 'pages' => 0, 'reconciliation' => $reconciliation, 'reason' => 'attachment_limit'];
        }

        $attachmentBytes = array_sum(array_map(fn (array $attachment): int => (int) ($attachment['size_bytes'] ?? 0), $attachments));
        if ($attachmentBytes > self::MAX_ATTACHMENT_BYTES) {
            return ['pdf' => null, 'pages' => 0, 'reconciliation' => $reconciliation, 'reason' => 'byte_limit'];
        }
        if (! $this->memoryBudgetAllows($attachmentBytes, count($attachments))) {
            return ['pdf' => null, 'pages' => 0, 'reconciliation' => $reconciliation, 'reason' => 'memory_limit'];
        }

        if (! function_exists('get_magic_quotes_runtime')) {
            require_once app_path('Support/fpdf_compat.php');
        }
        $root = storage_path('app/private/exports');
        if (! is_dir($root) && ! mkdir($root, 0700, true) && ! is_dir($root)) {
            throw new RuntimeException('Folder sementara ekspor tidak dapat disiapkan.');
        }
        @chmod($root, 0700);
        $directory = $root.DIRECTORY_SEPARATOR.bin2hex(random_bytes(16));
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Folder sementara ekspor tidak dapat dibuat.');
        }

        try {
            $prepared = [];
            $importedPages = 0;
            foreach ($attachments as $index => $attachment) {
                $item = [...$attachment, 'render_mode' => null, 'staged_path' => null, 'failure_reason' => null];
                if (($attachment['available'] ?? false) !== true) {
                    $item['failure_reason'] = $this->safeFailure($attachment['warning'] ?? null, 'Berkas tidak tersedia');
                    $prepared[] = $item;

                    continue;
                }
                if (($attachment['disk'] ?? null) !== 'local') {
                    $item['failure_reason'] = 'Lokasi berkas bukan penyimpanan privat aplikasi';
                    $prepared[] = $item;

                    continue;
                }
                $mime = (string) ($attachment['mime_type'] ?? '');
                if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                    $item['failure_reason'] = 'Format berkas tidak didukung untuk ditampilkan dalam PDF';
                    $prepared[] = $item;

                    continue;
                }

                $storage = Storage::disk('local');
                if (! $storage->exists((string) $attachment['path'])) {
                    $item['failure_reason'] = 'File asli tidak ditemukan';
                    $prepared[] = $item;

                    continue;
                }
                $source = $storage->readStream((string) $attachment['path']);
                if (! is_resource($source)) {
                    $item['failure_reason'] = 'File asli tidak dapat dibaca';
                    $prepared[] = $item;

                    continue;
                }
                $stagedPath = $directory.DIRECTORY_SEPARATOR.'evidence-'.$index;
                $destination = fopen($stagedPath, 'wb');
                if (! is_resource($destination)) {
                    fclose($source);
                    throw new RuntimeException('File sementara lampiran tidak dapat dibuat.');
                }
                $copiedBytes = stream_copy_to_stream($source, $destination, self::MAX_ATTACHMENT_BYTES + 1);
                fclose($source);
                fclose($destination);
                @chmod($stagedPath, 0600);
                if ($copiedBytes === false || $copiedBytes !== (int) ($attachment['size_bytes'] ?? -1)) {
                    $item['failure_reason'] = 'Ukuran file asli tidak sesuai catatan lampiran';
                    $prepared[] = $item;

                    continue;
                }

                if ($mime === 'application/pdf') {
                    try {
                        $probe = new Fpdi;
                        $pageCount = $probe->setSourceFile($stagedPath);
                        if ($pageCount < 1) {
                            throw new RuntimeException('PDF tidak memiliki halaman yang dapat dibaca.');
                        }
                    } catch (\Throwable) {
                        $item['failure_reason'] = 'PDF rusak atau tidak dapat diuraikan';
                        @unlink($stagedPath);
                        $prepared[] = $item;

                        continue;
                    }
                    $item['page_count'] = $pageCount;
                    $item['render_mode'] = 'application/pdf';
                    $importedPages += $pageCount;
                } else {
                    $image = @getimagesize($stagedPath);
                    $expected = $mime === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
                    if ($image === false || $image[0] < 1 || $image[1] < 1 || $image[2] !== $expected) {
                        $item['failure_reason'] = 'Isi gambar rusak atau jenis file tidak sesuai';
                        @unlink($stagedPath);
                        $prepared[] = $item;

                        continue;
                    }
                    if ($image[0] * $image[1] > 16_000_000) {
                        $item['failure_reason'] = 'Resolusi gambar melewati batas 16 megapiksel';
                        @unlink($stagedPath);
                        $prepared[] = $item;

                        continue;
                    }
                    $item['width_px'] = $image[0];
                    $item['height_px'] = $image[1];
                    $item['render_mode'] = $mime;
                    $item['page_count'] = 1;
                    $importedPages++;
                }

                $item['staged_path'] = $stagedPath;
                $prepared[] = $item;
                if ($importedPages > self::MAX_IMPORTED_PAGES) {
                    return ['pdf' => null, 'pages' => 0, 'reconciliation' => $reconciliation, 'reason' => 'imported_page_limit'];
                }
            }

            $failed = count(array_filter($prepared, fn (array $item): bool => filled($item['failure_reason'] ?? null)));
            $rendered = count($prepared) - $failed;
            $summary['document_count'] = count($attachments);
            $summary['loaded_document_count'] = $rendered;
            $summary['failed_count'] = $failed;
            foreach ($groups as &$group) {
                $group['evidence'] = collect($group['evidence_references'] ?? [])
                    ->map(fn (string $reference): ?array => collect($prepared)->firstWhere('reference', $reference))
                    ->filter()->values()->all();
                $group['context_evidence'] = collect($group['context_evidence'] ?? [])
                    ->map(fn (array $item): ?array => collect($prepared)->firstWhere('reference', $item['reference'] ?? null))
                    ->filter()->values()->all();
                foreach ($group['items'] as &$reportItem) {
                    $reportItem['evidence'] = collect($reportItem['evidence'] ?? [])
                        ->map(fn (array $item): ?array => collect($prepared)->firstWhere('reference', $item['reference'] ?? null))
                        ->filter()->values()->all();
                    $reportItem['evidence_complete'] = ! ($reportItem['evidence_required'] ?? false)
                        || ($reportItem['evidence'] !== [] && collect($reportItem['evidence'])->every(fn (array $item): bool => empty($item['failure_reason'])));
                }
                unset($reportItem);
            }
            unset($group);

            $result = app(AccountabilityPdfComposer::class)->compose($groups, $prepared, $summary, $layout);
            $reconciliation = ['expected' => count($attachments), 'rendered' => $rendered, 'failed' => $failed, 'unmapped' => 0];
            if ($result['pdf'] === null) {
                return ['pdf' => null, 'pages' => $result['pages'], 'reconciliation' => $reconciliation, 'reason' => 'output_page_limit'];
            }

            return ['pdf' => $result['pdf'], 'pages' => $result['pages'], 'reconciliation' => $reconciliation, 'reason' => null];
        } finally {
            $this->removeDirectory($directory);
        }
    }

    private function memoryBudgetAllows(int $attachmentBytes, int $attachmentCount): bool
    {
        $limit = trim((string) ini_get('memory_limit'));
        if ($limit === '' || $limit === '-1') {
            return true;
        }
        $unit = strtolower(substr($limit, -1));
        $value = (float) $limit;
        $limitBytes = match ($unit) {
            'g' => (int) ($value * 1024 * 1024 * 1024),
            'm' => (int) ($value * 1024 * 1024),
            'k' => (int) ($value * 1024),
            default => (int) $value,
        };
        $estimate = memory_get_usage(true) + ($attachmentBytes * 2.5) + ($attachmentCount * 128 * 1024) + (16 * 1024 * 1024);

        return $estimate < $limitBytes;
    }

    private function safeFailure(mixed $reason, string $fallback): string
    {
        $text = trim(strip_tags((string) $reason));

        return $text === '' ? $fallback : mb_substr($text, 0, 160);
    }

    /** @param list<list<mixed>> $rows
     * @param  list<array<string, mixed>>  $attachments
     * @param  array{expected_attachments: int, embedded_attachments: int, failed_attachments: int, unmapped_attachments: int}  $reconciliation
     */
    private function assertEvidenceMapping(array $rows, array $attachments, array &$reconciliation): void
    {
        $evidenceReferences = [];
        foreach ($attachments as $attachment) {
            $reference = (string) ($attachment['reference'] ?? '');
            if ($reference === '' || isset($evidenceReferences[$reference])) {
                $reconciliation['unmapped_attachments']++;

                continue;
            }
            $evidenceReferences[$reference] = true;
        }

        $reportReferences = [];
        foreach (array_slice($rows, 1) as $row) {
            foreach (array_filter(explode(', ', (string) ($row[15] ?? ''))) as $reference) {
                $reportReferences[$reference] = true;
            }
        }

        $unmapped = array_diff_key($evidenceReferences, $reportReferences);
        $unknown = array_diff_key($reportReferences, $evidenceReferences);
        $reconciliation['unmapped_attachments'] += count($unmapped) + count($unknown);
        if ($reconciliation['unmapped_attachments'] > 0 || count($evidenceReferences) !== count($attachments)) {
            throw new FinancialEvidenceMappingException('PDF audit evidence mapping is inconsistent.');
        }
    }

    private function removeDirectory(string $directory): void
    {
        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            @unlink($path);
        }
        @rmdir($directory);
    }
}
