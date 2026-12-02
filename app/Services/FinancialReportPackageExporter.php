<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class FinancialReportPackageExporter
{
    /** @param list<array<string, mixed>> $attachments
     * @param  list<string>  $warnings
     * @return array{path: string, directory: string}
     */
    public function create(string $format, ?string $reportPath, array $attachments, array $warnings = [], ?string $reportContents = null): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekspor dengan lampiran memerlukan dukungan ZIP pada server.');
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

        $reportName = $format === 'pdf' ? 'Laporan.pdf' : 'Laporan.xlsx';
        $archivePath = $directory.DIRECTORY_SEPARATOR.'Laporan-dan-lampiran.zip';
        $estimate = $reportPath !== null ? (filesize($reportPath) ?: 0) : strlen($reportContents ?? '');
        foreach ($attachments as $attachment) {
            $estimate += (int) ($attachment['size_bytes'] ?? 0);
        }
        $available = disk_free_space($directory);
        if (is_float($available) && $available < ($estimate * 2.2) + (8 * 1024 * 1024)) {
            $this->cleanup($directory);
            throw new RuntimeException('Ruang penyimpanan sementara tidak cukup untuk membuat ekspor.');
        }

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $this->cleanup($directory);
            throw new RuntimeException('Arsip ekspor tidak dapat dibuat.');
        }

        try {
            $stagedReport = $directory.DIRECTORY_SEPARATOR.$reportName;
            $reportCopied = $reportPath !== null
                ? copy($reportPath, $stagedReport)
                : file_put_contents($stagedReport, $reportContents ?? '', LOCK_EX) !== false;
            if (! $reportCopied || ! $zip->addFile($stagedReport, $reportName)) {
                throw new RuntimeException('Laporan utama tidak dapat ditambahkan ke arsip.');
            }
            @chmod($stagedReport, 0600);
            $manifest = [
                'LAMPIRAN LAPORAN KEUANGAN',
                'Setiap referensi L-xxx mengarah ke berkas asli di folder Lampiran.',
                '',
            ];
            if ($format === 'pdf') {
                $warnings[] = 'Server belum dapat menggabungkan bukti ke PDF. Laporan PDF dan seluruh bukti asli disediakan dalam ZIP ini.';
            }

            foreach ($attachments as $index => $attachment) {
                $reference = (string) $attachment['reference'];
                $name = (string) $attachment['original_name'];
                $metadata = $reference.' | '.$attachment['transaction_number'].' | '.$this->formatDate($attachment['date'])
                    .' | '.$attachment['description'].' | '.$this->formatAmount((string) $attachment['amount'])
                    .' | '.($attachment['responsible'] ?: '—');
                $manifest[] = $metadata;

                if ($attachment['disk'] !== 'local') {
                    $warnings[] = $reference.' ('.$name.'): berkas bukan pada penyimpanan privat aplikasi, sehingga tidak disalin.';

                    continue;
                }

                $source = Storage::disk($attachment['disk']);
                if (! $source->exists($attachment['path'])) {
                    $warnings[] = $reference.' ('.$name.'): berkas sumber tidak ditemukan.';

                    continue;
                }
                $stagePath = $directory.DIRECTORY_SEPARATOR.'source-'.$index;
                $input = $source->readStream($attachment['path']);
                if (! is_resource($input)) {
                    $warnings[] = $reference.' ('.$name.'): berkas sumber tidak dapat dibaca.';

                    continue;
                }
                $output = fopen($stagePath, 'wb');
                if (! is_resource($output)) {
                    fclose($input);
                    throw new RuntimeException('File sementara lampiran tidak dapat dibuat.');
                }
                $copiedBytes = stream_copy_to_stream($input, $output);
                fclose($input);
                fclose($output);
                @chmod($stagePath, 0600);
                if ($copiedBytes === false) {
                    @unlink($stagePath);
                    throw new RuntimeException('Berkas '.$reference.' gagal disalin ke ekspor.');
                }
                if ((filesize($stagePath) ?: 0) !== (int) $attachment['size_bytes']) {
                    @unlink($stagePath);
                    $warnings[] = $reference.' ('.$name.'): ukuran berkas berubah saat disalin; berkas ini dilewati.';

                    continue;
                }
                if (! $zip->addFile($stagePath, $attachment['archive_path'])) {
                    throw new RuntimeException('Lampiran '.$reference.' tidak dapat ditambahkan ke arsip.');
                }

                if (in_array($attachment['mime_type'], ['image/heic', 'image/heif'], true)) {
                    $warnings[] = $reference.' ('.$name.'): server tidak memiliki alat untuk mengubah HEIC; berkas asli disertakan.';
                } elseif (! in_array($attachment['mime_type'], ['image/jpeg', 'image/png', 'application/pdf'], true)) {
                    $warnings[] = $reference.' ('.$name.'): format mungkin tidak dapat ditampilkan, berkas asli tetap disertakan.';
                }
            }

            if ($warnings !== []) {
                if (! $zip->addFromString('Peringatan.txt', "PERINGATAN EKSPOR\n\n- ".implode("\n- ", array_values(array_unique($warnings)))."\n")) {
                    throw new RuntimeException('Daftar peringatan ekspor tidak dapat ditulis.');
                }
            }
            if (! $zip->addFromString('Daftar-lampiran.txt', implode("\n", $manifest)."\n")) {
                throw new RuntimeException('Daftar lampiran tidak dapat ditulis.');
            }
            if (! $zip->close()) {
                throw new RuntimeException('Arsip ekspor tidak dapat diselesaikan.');
            }

            foreach (glob($directory.DIRECTORY_SEPARATOR.'source-*') ?: [] as $stagedFile) {
                @unlink($stagedFile);
            }

            return ['path' => $archivePath, 'directory' => $directory];
        } catch (\Throwable $exception) {
            $zip->close();
            $this->cleanup($directory);
            throw $exception;
        }
    }

    public function cleanup(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        foreach (glob($directory.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if (is_dir($path)) {
                $this->cleanup($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }

    private function formatDate(mixed $date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('d/m/Y H:i');
        }

        return (string) $date;
    }

    private function formatAmount(string $amount): string
    {
        $negative = str_starts_with($amount, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($amount, '-'), 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $whole) ?? $whole;
        $fraction = rtrim(str_pad($fraction, 2, '0'), '0');

        return ($negative ? '-Rp ' : 'Rp ').$whole.($fraction !== '' ? ','.$fraction : '');
    }
}
