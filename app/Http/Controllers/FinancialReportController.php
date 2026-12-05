<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\OperationalAdvanceStatus;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\AccountabilityReportDataset;
use App\Services\FinancialEvidenceMappingException;
use App\Services\FinancialReportAttachmentExporter;
use App\Services\FinancialReportPackageExporter;
use App\Services\FinancialReportService;
use App\Services\MergedFinancialReportPdfExporter;
use App\Services\MinimalPdfExporter;
use App\Services\ReportingPeriod;
use App\Services\SpreadsheetHyperlink;
use App\Services\XlsxExporter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinancialReportController extends Controller
{
    public function index(Request $request, FinancialReportService $reports, ReportingPeriod $period): View
    {
        abort_unless($reports->canView($request->user()), 403);
        $filters = $this->filters($request, $period);
        $data = $reports->report($request->user(), $filters);

        return view('reports.financial', [
            ...$data,
            'people' => $this->people($request->user()),
            'categories' => $request->user()->can('categories.view') ? Category::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'subcategories' => $request->user()->can('subcategories.view') ? Subcategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'category_id', 'name']) : collect(),
            'activities' => $request->user()->can('activities.view') ? Activity::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'cashAccounts' => $request->user()->can('cashflow.view') ? CashAccount::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'statuses' => OperationalAdvanceStatus::cases(),
            'types' => [
                'income' => 'Pemasukan', 'expense' => 'Pengeluaran', 'transfer' => 'Transfer',
                'advance_payout' => 'Pencairan bon', 'advance_settlement' => 'Pertanggungjawaban bon',
                'advance_adjustment' => 'Koreksi pertanggungjawaban', 'advance_return' => 'Pengembalian sisa',
                'advance_repay' => 'Pembayaran kekurangan', 'reimbursement' => 'Reimburse mandiri',
                'reimburse_pay' => 'Pembayaran reimburse', 'reversal' => 'Reversal', 'opening_balance' => 'Saldo awal',
            ],
        ]);
    }

    public function export(
        Request $request,
        string $format,
        FinancialReportService $reports,
        ReportingPeriod $period,
        XlsxExporter $xlsx,
        MinimalPdfExporter $pdf,
        FinancialReportAttachmentExporter $attachmentExporter,
        FinancialReportPackageExporter $packageExporter,
        MergedFinancialReportPdfExporter $mergedPdfExporter,
        AccountabilityReportDataset $accountabilityDataset,
    ): BinaryFileResponse|Response|StreamedResponse {
        abort_unless($reports->canView($request->user()), 403);
        $validator = Validator::make($request->query(), [
            'report_type' => ['sometimes', 'string', Rule::in(['financial', 'accountability', 'archive'])],
            'format' => ['sometimes', 'string', Rule::in(['pdf', 'xlsx'])],
            'include_attachments' => ['sometimes', 'boolean'],
            'attachment_mode' => ['sometimes', 'string', Rule::in(['none', 'merged', 'zip', 'originals'])],
            'evidence_layout' => ['sometimes', 'string', Rule::in(['adaptive', 'full'])],
        ]);
        $validator->after(function ($validator) use ($request, $format): void {
            $reportType = (string) $request->query('report_type', 'financial');
            $requestedFormat = (string) $request->query('format', $format === 'excel' ? 'xlsx' : $format);
            $mode = $request->query('attachment_mode');
            $legacyRequest = $request->query('report_type') === null;
            if ($reportType === 'accountability' && $requestedFormat !== 'pdf') {
                $validator->errors()->add('format', 'Laporan pertanggungjawaban hanya tersedia sebagai PDF.');
            }
            if ($reportType === 'accountability' && $mode !== null) {
                $validator->errors()->add('attachment_mode', 'Laporan pertanggungjawaban sudah menggabungkan bukti sesuai layout yang dipilih.');
            }
            if ($reportType === 'archive' && $mode !== null && ! in_array($mode, ['zip', 'originals'], true)) {
                $validator->errors()->add('attachment_mode', 'Arsip transaksi selalu menghasilkan file ZIP.');
            }
            if ($reportType === 'financial' && $requestedFormat === 'pdf'
                && ($mode === 'zip' || ($mode === 'originals' && ! $legacyRequest))) {
                $validator->errors()->add('attachment_mode', 'Pilih Arsip transaksi untuk mengunduh dokumen asli dalam ZIP.');
            }
            if ($reportType === 'financial' && $requestedFormat === 'xlsx' && $mode === 'merged') {
                $validator->errors()->add('attachment_mode', 'PDF audit gabungan hanya tersedia untuk format PDF.');
            }
            if ($reportType !== 'accountability' && $request->query('evidence_layout') !== null) {
                $validator->errors()->add('evidence_layout', 'Layout bukti hanya tersedia untuk laporan pertanggungjawaban.');
            }
        });
        $input = $validator->validate();
        $reportType = (string) ($input['report_type'] ?? 'financial');
        $format = (string) ($input['format'] ?? ($format === 'excel' ? 'xlsx' : $format));
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        $filters = $this->filters($request, $period);

        if ($reportType === 'accountability') {
            $layout = (string) ($input['evidence_layout'] ?? 'adaptive');
            $dataset = $accountabilityDataset->build($request->user(), $filters);
            $result = $mergedPdfExporter->accountabilityPdf(
                $dataset['rows'],
                $dataset['groups'],
                $dataset['attachments'],
                $dataset['summary'],
                $layout,
            );
            if ($result['pdf'] === null) {
                $message = match ($result['reason']) {
                    'financial_reconciliation' => 'Ekspor dihentikan karena total rincian tidak cocok dengan total realisasi pada laporan terfilter. Periksa data laporan sebelum mencoba lagi.',
                    'output_page_limit' => 'Layout laporan melewati batas aman 250 halaman atau penomoran tidak konsisten. Persempit filter atau gunakan Arsip transaksi.',
                    default => 'Ekspor PDF pertanggungjawaban melewati batas sumber daya. Gunakan jenis laporan Arsip transaksi (ZIP).',
                };
                abort(422, $message);
            }

            return response($result['pdf'], 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="laporan-pertanggungjawaban-'.$filters['date_from'].'-'.$filters['date_to'].'-'.$layout.'.pdf"',
            ]);
        }

        $rows = $reports->exportRows($request->user(), $filters);

        $filename = ($reportType === 'archive' ? 'arsip-transaksi-' : 'laporan-keuangan-').$filters['date_from'].'-'.$filters['date_to'];
        $legacyRequest = ! array_key_exists('report_type', $input);
        $attachmentMode = $input['attachment_mode'] ?? null;
        if ($reportType === 'archive') {
            $attachmentMode = 'zip';
        } elseif ($legacyRequest && $attachmentMode === null) {
            $attachmentMode = ($input['include_attachments'] ?? false)
                ? ($format === 'pdf' ? 'merged' : 'zip')
                : 'none';
        } else {
            $attachmentMode ??= 'none';
        }
        if ($attachmentMode === 'originals') {
            $attachmentMode = 'zip';
        }
        $includeAttachments = $attachmentMode !== 'none';
        $attachmentData = $includeAttachments ? $attachmentExporter->collect($request->user(), $rows, $filters) : null;
        abort_unless(($attachmentData['reconciliation']['unmapped_attachments'] ?? 0) === 0, 422, 'Ekspor dihentikan karena pemetaan bukti tidak konsisten.');

        if ($format === 'xlsx') {
            if ($attachmentData !== null) {
                $rows = $this->addSpreadsheetAttachmentLinks($attachmentData['rows'], $attachmentData['attachments']);
            }
            $path = $xlsx->create($rows, $includeAttachments ? storage_path('app/private/exports') : null);

            if ($attachmentMode === 'zip') {
                try {
                    $package = $packageExporter->create('excel', $path, $attachmentData['attachments'], $attachmentData['warnings']);
                } catch (\Throwable $exception) {
                    @unlink($path);
                    throw $exception;
                }
                @unlink($path);

                return $this->packageDownload($package, $packageExporter, $filename.'-dengan-lampiran.zip');
            }

            return response()->download($path, $filename.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        if ($attachmentData !== null) {
            $rows = $attachmentData['rows'];
        }
        if ($attachmentMode === 'merged' && $attachmentData['attachments'] !== []) {
            try {
                $mergedPdf = $mergedPdfExporter->merge($rows, $attachmentData['attachments']);
            } catch (FinancialEvidenceMappingException) {
                abort(422, 'Ekspor dihentikan karena pemetaan bukti tidak konsisten.');
            }
            if ($mergedPdf !== null) {
                return response($mergedPdf, 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="'.$filename.'-dengan-lampiran.pdf"',
                ]);
            }

            if (! $legacyRequest) {
                abort(422, 'PDF audit gabungan tidak dapat dibuat karena batas sumber daya atau bukti tidak didukung. Pilih Arsip transaksi untuk file ZIP.');
            }

            $pdfContents = $pdf->make('Laporan Keuangan Operasional', $rows);
            $package = $packageExporter->create('pdf', null, $attachmentData['attachments'], $attachmentData['warnings'], $pdfContents);

            return $this->packageDownload($package, $packageExporter, $filename.'-dengan-lampiran.zip');
        }

        if ($attachmentMode === 'zip') {
            $pdfContents = $pdf->make('Laporan Keuangan Operasional', $rows);
            $package = $packageExporter->create('pdf', null, $attachmentData['attachments'], $attachmentData['warnings'], $pdfContents);

            return $this->packageDownload($package, $packageExporter, $filename.'-dengan-lampiran.zip');
        }

        $pdfContents = $pdf->make('Laporan Keuangan Operasional', $rows);

        return response($pdfContents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.($attachmentMode === 'merged' ? '-dengan-lampiran' : '').'.pdf"',
        ]);
    }

    /** @param list<list<mixed>> $rows
     * @param  list<array<string, mixed>>  $attachments
     * @return list<list<mixed>>
     */
    private function addSpreadsheetAttachmentLinks(array $rows, array $attachments): array
    {
        $byReference = collect($attachments)->keyBy('reference');
        $maximumReferences = 0;
        foreach (array_slice($rows, 1) as $row) {
            $maximumReferences = max($maximumReferences, count(array_filter(explode(', ', (string) ($row[15] ?? '')))));
        }
        $maximumReferences = max(1, $maximumReferences);
        $rows[0] = [...array_slice($rows[0], 0, 15), ...array_map(fn (int $index): string => 'Referensi lampiran '.($index + 1), range(1, $maximumReferences))];

        foreach ($rows as $index => &$row) {
            if ($index === 0) {
                continue;
            }
            $references = array_values(array_filter(explode(', ', (string) ($row[15] ?? ''))));
            $row = array_slice($row, 0, 15);
            for ($referenceIndex = 0; $referenceIndex < $maximumReferences; $referenceIndex++) {
                $reference = $references[$referenceIndex] ?? '';
                $attachment = $byReference->get($reference);
                $row[] = $reference !== '' && $attachment && $attachment['available']
                    ? new SpreadsheetHyperlink($reference, '../../'.$attachment['archive_path'])
                    : $reference;
            }
        }
        unset($row);

        return $rows;
    }

    /** @param array{path: string, directory: string} $package */
    private function packageDownload(array $package, FinancialReportPackageExporter $exporter, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($package, $exporter): void {
            try {
                $stream = fopen($package['path'], 'rb');
                if (is_resource($stream)) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                $exporter->cleanup($package['directory']);
            }
        }, $filename, ['Content-Type' => 'application/zip']);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request, ReportingPeriod $period): array
    {
        $dates = $period->resolve($request);
        $input = [...$request->query(), ...$dates];
        $filters = Validator::make($input, [
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'person_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:subcategories,id'],
            'activity_id' => ['nullable', 'integer', 'exists:activities,id'],
            'cash_account_id' => ['nullable', 'integer', 'exists:cash_accounts,id'],
            'advance_status' => ['nullable', 'string', Rule::in(array_map(fn (OperationalAdvanceStatus $status): string => $status->value, OperationalAdvanceStatus::cases()))],
            'type' => ['nullable', 'string', Rule::in(['income', 'expense', 'transfer', 'advance_payout', 'advance_settlement', 'advance_adjustment', 'advance_return', 'advance_repay', 'reimbursement', 'reimburse_pay', 'reversal', 'opening_balance'])],
        ])->validate();

        return [...$dates, ...array_filter($filters, fn (mixed $value): bool => $value !== null && $value !== '')];
    }

    /** @return Collection<int, User> */
    private function people(User $user): Collection
    {
        if ($user->can('operational_advances.report') || $user->can('operational_advances.view') || ($user->can('transactions.view') && ! $user->hasRole('petugas_sarpras'))) {
            return User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        }

        return collect([$user]);
    }
}
