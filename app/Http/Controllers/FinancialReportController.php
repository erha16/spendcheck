<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\Category;
use App\Models\OperationalAdvanceStatus;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\FinancialReportAttachmentExporter;
use App\Services\FinancialReportPackageExporter;
use App\Services\FinancialReportService;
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
    ): BinaryFileResponse|Response|StreamedResponse {
        abort_unless(in_array($format, ['excel', 'pdf'], true), 404);
        abort_unless($reports->canView($request->user()), 403);
        $request->validate(['include_attachments' => ['sometimes', 'boolean']]);
        $filters = $this->filters($request, $period);
        $rows = $reports->exportRows($request->user(), $filters);
        $filename = 'laporan-keuangan-'.$filters['date_from'].'-'.$filters['date_to'];
        $includeAttachments = $request->boolean('include_attachments');
        $attachmentData = $includeAttachments ? $attachmentExporter->collect($request->user(), $rows, $filters) : null;

        if ($format === 'excel') {
            if ($attachmentData !== null) {
                $rows = $this->addSpreadsheetAttachmentLinks($attachmentData['rows'], $attachmentData['attachments']);
            }
            $path = $xlsx->create($rows, $includeAttachments ? storage_path('app/private/exports') : null);

            if ($includeAttachments) {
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
        $pdfContents = $pdf->make('Laporan Keuangan Operasional', $rows);
        if ($includeAttachments && $attachmentData['attachments'] !== []) {
            $package = $packageExporter->create('pdf', null, $attachmentData['attachments'], $attachmentData['warnings'], $pdfContents);

            return $this->packageDownload($package, $packageExporter, $filename.'-dengan-lampiran.zip');
        }

        return response($pdfContents, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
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
