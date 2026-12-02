<?php

namespace Tests\Feature;

use App\Models\AdvanceAttachment;
use App\Models\AdvanceSettlement;
use App\Models\AdvanceSettlementAttachment;
use App\Models\AdvanceSettlementItem;
use App\Models\AdvanceSettlementItemAdjustment;
use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\OperationalAdvance;
use App\Models\Role;
use App\Models\Subcategory;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\FinancialReportPackageExporter;
use App\Services\MinimalPdfExporter;
use App\Services\SpreadsheetNumber;
use App\Services\XlsxExporter;
use Database\Seeders\AccessControlSeeder;
use DOMDocument;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use ZipArchive;

class FinancialReportingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
        $this->freezeTime();
    }

    public function test_report_widgets_use_the_shared_template_for_each_report_role(): void
    {
        foreach (['petugas_sarpras', 'driver', 'keuangan_sarpras', 'kepala_sarpras', 'divisi_keuangan'] as $roleName) {
            $user = User::factory()->create();
            $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

            $response = $this->actingAs($user)
                ->get(route('reports.financial'))
                ->assertOk()
                ->assertSee('data-report-widget="expenses"', false)
                ->assertSee('data-report-widget="metric"', false);

            if ($user->can('cashflow.view')) {
                $response->assertSee('data-report-widget="cashflow"', false);
            } else {
                $response->assertDontSee('data-report-widget="cashflow"', false);
            }

            if ($user->can('operational_advances.report') || $user->can('operational_advances.view') || $user->can('operational_advances.view_own')) {
                $response->assertSee('data-report-widget="advances"', false);
            } else {
                $response->assertDontSee('data-report-widget="advances"', false);
            }
        }
    }

    public function test_dashboard_reconciles_cash_and_expense_without_counting_advance_payout_as_expense(): void
    {
        [$finance, $recipient, $account, $category, $advance] = $this->accountedAdvance();
        $normalExpense = Transaction::factory()->create([
            'type' => 'expense',
            'occurred_at' => now(),
            'description' => 'Belanja operasional biasa',
            'responsible_user_id' => $recipient->id,
            'source_cash_account_id' => $account->id,
            'total_amount' => '500.00',
            'status' => 'posted',
            'created_by' => $recipient->id,
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $normalExpense->id,
            'category_id' => $category->id,
            'subtotal' => '500.00',
            'unit_price' => '500.00',
            'quantity' => '1.0000',
        ]);
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $normalExpense->id,
            'kind' => 'expense',
            'direction' => 'out',
            'amount' => '500.00',
            'created_by' => $finance->id,
            'occurred_at' => now(),
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($finance)->get(route('dashboard', [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
        ]));

        $response->assertOk()
            ->assertSee('Akun kas')
            ->assertSee('rounded-card border border-border-subtle', false)
            ->assertSee('Kas masuk')
            ->assertSee('Kas keluar')
            ->assertSee('Pengeluaran terverifikasi')
            ->assertSee('Bon belum selesai')
            ->assertSee('Aktivitas terbaru')
            ->assertSee('Kotak tugas')
            ->assertSee('Keuangan Sarpras')
            ->assertSee('−Rp 500')
            ->assertSee('Rp 1.500')
            ->assertSee('Rp 1.300');
        $summary = $response->viewData('summary');
        $this->assertSame('1500.00', $summary['summary']['cash_out']);
        $this->assertSame('1300.00', $summary['summary']['expense_total']);
        $this->assertCount(2, $summary['accounts']['items']);
    }

    public function test_last_dashboard_period_is_remembered_in_the_authenticated_session(): void
    {
        [$finance] = $this->accountedAdvance();

        $this->actingAs($finance)->get(route('dashboard', ['date_from' => '2026-05-01', 'date_to' => '2026-05-20']))
            ->assertViewHas('filters', ['date_from' => '2026-05-01', 'date_to' => '2026-05-20'])
            ->assertSee('aria-label="Pilih periode"', false)
            ->assertSee('data-period-picker', false)
            ->assertSee('dashboard-period-date-from')
            ->assertSee('dashboard-period-date-to')
            ->assertSee('data-popover-mobile="sheet"', false);

        $this->get(route('dashboard'))->assertViewHas('filters', [
            'date_from' => '2026-05-01',
            'date_to' => '2026-05-20',
        ]);
    }

    public function test_dashboard_all_period_uses_shared_picker_and_includes_older_movements(): void
    {
        [$finance, , $account] = $this->accountedAdvance();
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'kind' => 'income',
            'direction' => 'in',
            'amount' => '75.00',
            'created_by' => $finance->id,
            'occurred_at' => now()->subMonth()->startOfMonth(),
            'recorded_at' => now()->subMonth()->startOfMonth(),
        ]);

        $response = $this->actingAs($finance)->get(route('dashboard', ['period' => 'all']))
            ->assertOk()
            ->assertSee('Periode: Semua periode')
            ->assertSee('Semua periode')
            ->assertSee('dashboard-period-date-from')
            ->assertSee('dashboard-period-date-to')
            ->assertSee('data-period-picker', false)
            ->assertViewHas('filters', [
                'date_from' => null,
                'date_to' => now()->toDateString(),
                'period' => 'all',
            ]);

        $this->assertSame('75.00', $response->viewData('summary')['summary']['cash_in']);
    }

    public function test_reversed_and_replacement_payout_are_reported_at_the_net_corrected_amount(): void
    {
        [$finance, , $account, , $advance] = $this->accountedAdvance();
        $original = Transaction::query()->where('operational_advance_id', $advance->id)->firstOrFail();
        $originalMovement = CashMovement::query()->where('transaction_id', $original->id)->firstOrFail();
        $original->forceFill(['status' => 'reversed'])->save();
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $original->id,
            'kind' => 'reversal',
            'direction' => 'in',
            'amount' => '1000.00',
            'idempotency_key' => 'report-reversal:'.$advance->public_id,
            'reversal_of_id' => $originalMovement->id,
            'created_by' => $finance->id,
            'occurred_at' => now(),
            'recorded_at' => now(),
        ]);
        $replacement = Transaction::factory()->create([
            'type' => 'advance_payout',
            'occurred_at' => now(),
            'description' => 'Pencairan pengganti',
            'responsible_user_id' => $advance->responsible_user_id,
            'source_cash_account_id' => $account->id,
            'destination_cash_account_id' => null,
            'payment_method_id' => null,
            'operational_advance_id' => $advance->id,
            'total_amount' => '950.00',
            'status' => 'posted',
            'created_by' => $finance->id,
            'reversal_of_id' => $original->id,
        ]);
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $replacement->id,
            'kind' => 'advance_payout',
            'direction' => 'out',
            'amount' => '950.00',
            'idempotency_key' => 'report-replacement:'.$advance->public_id,
            'created_by' => $finance->id,
            'occurred_at' => now(),
            'recorded_at' => now(),
        ]);

        $response = $this->actingAs($finance)->get(route('reports.financial'));
        $response->assertOk()->assertViewHas('cash_event_totals', fn (array $totals): bool => $totals['advance_payout'] === '950.00');
    }

    public function test_report_filters_and_excel_pdf_exports_use_the_same_authorized_dataset(): void
    {
        [$finance, $recipient, $account, $category, $advance] = $this->accountedAdvance();
        $subcategory = Subcategory::query()->where('category_id', $category->id)->firstOrFail();
        $normalExpense = Transaction::factory()->create([
            'type' => 'expense',
            'occurred_at' => now(),
            'description' => 'Belanja dalam filter status bon',
            'responsible_user_id' => $recipient->id,
            'source_cash_account_id' => $account->id,
            'total_amount' => '75.00',
            'status' => 'posted',
            'created_by' => $finance->id,
        ]);
        TransactionItem::factory()->create([
            'transaction_id' => $normalExpense->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'activity_id' => $advance->activity_id,
            'subtotal' => '75.00',
            'unit_price' => '75.00',
            'quantity' => '1.0000',
        ]);
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $normalExpense->id,
            'kind' => 'expense',
            'direction' => 'out',
            'amount' => '75.00',
            'created_by' => $finance->id,
            'occurred_at' => now(),
            'recorded_at' => now(),
        ]);
        $filters = [
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'person_user_id' => $recipient->id,
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'activity_id' => $advance->activity_id,
            'cash_account_id' => $account->id,
            'advance_status' => 'return_due',
        ];

        $screen = $this->actingAs($finance)->get(route('reports.financial', $filters));
        $screen->assertOk()
            ->assertSee('Pertanggungjawaban bon')
            ->assertSee($category->name)
            ->assertSee('Rp 800')
            ->assertSee('min-h-11 w-full rounded-xl border border-slate-300', false)
            ->assertSee('grid gap-3 p-3 2xl:hidden', false)
            ->assertSee('hidden 2xl:block overflow-x-auto', false)
            ->assertSee('aria-label="Tabel arus kas aktual"', false)
            ->assertSee('aria-label="Tabel pengeluaran aktual"', false)
            ->assertSee('aria-label="Tabel ringkasan bon"', false);
        $this->assertTrue($finance->can('transactions.view'));
        $this->assertTrue($finance->can('operational_advances.report'));
        $this->assertSame('return_due', $advance->fresh()->status);
        $this->assertSame('875.00', $screen->viewData('expense_total'));

        $excel = $this->get(route('reports.financial.export', ['format' => 'excel', ...$filters]));
        $excel->assertDownload('laporan-keuangan-'.$filters['date_from'].'-'.$filters['date_to'].'.xlsx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $xlsxPath = $excel->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($xlsxPath, ZipArchive::CHECKCONS) === true);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertIsString($sheet);
        $this->assertStringContainsString('800.00', $sheet);
        $this->assertMatchesRegularExpression('/<c r="K8" s="2"><v>75(?:\.00)?<\/v><\/c>/', $sheet);
        $this->assertStringContainsString($category->name, $sheet);
        $this->assertStringNotContainsString('1.000.00', $sheet);
        $this->assertIsString($zip->getFromName('xl/styles.xml'));
        $this->assertIsString($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $xml = new DOMDocument;
        $this->assertTrue($xml->loadXML($sheet, LIBXML_NONET));
        $this->assertGreaterThan(0, (new \DOMXPath($xml))->query('//*[local-name()="c"][@s="1"]')?->length ?? 0);
        $zip->close();
        @unlink($xlsxPath);

        $pdf = $this->get(route('reports.financial.export', ['format' => 'pdf', ...$filters]));
        $pdf->assertDownload('laporan-keuangan-'.$filters['date_from'].'-'.$filters['date_to'].'.pdf')
            ->assertHeader('Content-Type', 'application/pdf');
        $pdfBytes = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);
        $this->assertStringContainsString('startxref', $pdfBytes);
        $this->assertStringEndsWith('%%EOF', $pdfBytes);
        $this->assertStringContainsString('/MediaBox [0 0 842 595]', $pdfBytes);
        $this->assertStringContainsString('Laporan Keuangan Operasional', iconv('Windows-1252', 'UTF-8//IGNORE', $pdfBytes) ?: '');
        $this->assertPdfTextContains($pdfBytes, 'Perlengkapan');
        $this->assertPdfTextContains($pdfBytes, 'Rp 800');
    }

    public function test_exporters_preserve_typed_cells_and_generate_readable_multipage_pdf(): void
    {
        $xlsxPath = app(XlsxExporter::class)->create([[
            '=HYPERLINK("https://example.test","formula")',
            '+1+1',
            'Kas & <operasional> Rp 1.000',
            new SpreadsheetNumber('1234.50'),
            now(),
            '000123',
            "Safe\0 text",
        ]]);

        try {
            $zip = new ZipArchive;
            $this->assertSame(true, $zip->open($xlsxPath, ZipArchive::CHECKCONS));
            $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
            $this->assertIsString($sheet);
            $this->assertStringNotContainsString('<f', $sheet);
            $this->assertStringContainsString('t="inlineStr"', $sheet);
            $this->assertStringContainsString('Kas &amp; &lt;operasional&gt;', $sheet);
            $this->assertStringContainsString('<c r="D1" s="2"><v>1234.50</v></c>', $sheet);
            $this->assertStringContainsString('<c r="E1" s="1"><v>', $sheet);
            $this->assertStringContainsString('000123', $sheet);
            $xml = new DOMDocument;
            $this->assertTrue($xml->loadXML($sheet, LIBXML_NONET));
            $this->assertTrue($zip->locateName('xl/styles.xml') !== false);
            $zip->close();
        } finally {
            @unlink($xlsxPath);
        }

        $rows = [['Kolom A', 'Kolom B']];
        for ($index = 1; $index <= 140; $index++) {
            $rows[] = ['Pertanggungjawaban Rp 1.000.000', 'Kegiatan operasional Indonesia '.$index.' '.str_repeat('rincian ', 18)];
        }
        $pdfBytes = app(MinimalPdfExporter::class)->make('Laporan operasional', $rows);
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);
        $this->assertStringEndsWith('%%EOF', $pdfBytes);
        preg_match('/\/Count (\d+)/', $pdfBytes, $pageCount);
        $this->assertGreaterThanOrEqual(3, (int) ($pageCount[1] ?? 0));
        $this->assertGreaterThanOrEqual(3, substr_count($pdfBytes, '(Kolom A | Kolom B) Tj'));

        $pdfPath = tempnam(sys_get_temp_dir(), 'spendcheck-pdf-audit-');
        $this->assertNotFalse($pdfPath);
        try {
            file_put_contents($pdfPath, $pdfBytes);
            $pdftotext = (new ExecutableFinder)->find('pdftotext');
            if ($pdftotext !== null) {
                $process = new Process([$pdftotext, '-enc', 'UTF-8', $pdfPath, '-']);
                $process->run();
                $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
                $text = $process->getOutput();
                $this->assertStringContainsString('Laporan operasional', $text);
                $this->assertStringContainsString('Rp 1.000.000', $text);
                $this->assertStringContainsString('Kegiatan operasional Indonesia', $text);
                $this->assertGreaterThanOrEqual(3, substr_count($text, 'Kolom A'));
                $this->assertGreaterThanOrEqual(2, substr_count($text, "\f"));
            }
        } finally {
            @unlink($pdfPath);
        }
    }

    public function test_exports_can_package_multiple_transaction_and_bon_attachments_without_duplicates(): void
    {
        [$finance, , , , $advance] = $this->accountedAdvance();
        Storage::fake('local');
        $payout = Transaction::query()->where('operational_advance_id', $advance->id)->firstOrFail();
        $files = [
            ['name' => 'bukti-a.jpg', 'path' => 'transactions/a.jpg', 'contents' => 'image-one'],
            ['name' => 'bukti-b.png', 'path' => 'transactions/b.png', 'contents' => 'image-two'],
            ['name' => 'salinan-a.jpg', 'path' => 'transactions/copy.jpg', 'contents' => 'image-one'],
            ['name' => 'bukti-c.heic', 'path' => 'transactions/c.heic', 'contents' => 'image-heic'],
        ];
        foreach ($files as $file) {
            Storage::disk('local')->put($file['path'], $file['contents']);
            TransactionAttachment::factory()->create([
                'transaction_id' => $payout->id,
                'original_name' => $file['name'],
                'disk' => 'local',
                'path' => $file['path'],
                'mime_type' => match (pathinfo($file['name'], PATHINFO_EXTENSION)) {
                    'png' => 'image/png', 'heic' => 'image/heic', default => 'image/jpeg',
                },
                'size_bytes' => strlen($file['contents']),
                'checksum' => hash('sha256', $file['contents']),
                'uploaded_by' => $finance->id,
            ]);
        }
        TransactionAttachment::factory()->create([
            'transaction_id' => $payout->id,
            'original_name' => 'bukti-hilang.pdf',
            'disk' => 'local',
            'path' => 'transactions/missing.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 10,
            'checksum' => hash('sha256', 'missing-file'),
            'uploaded_by' => $finance->id,
        ]);

        $advancePath = 'operational-advances/request/bon.pdf';
        Storage::disk('local')->put($advancePath, 'advance-evidence');
        AdvanceAttachment::factory()->create([
            'operational_advance_id' => $advance->id,
            'original_name' => 'bon.pdf',
            'disk' => 'local',
            'path' => $advancePath,
            'mime_type' => 'application/pdf',
            'size_bytes' => 16,
            'checksum' => hash('sha256', 'advance-evidence'),
            'uploaded_by' => $finance->id,
        ]);
        $item = AdvanceSettlementItem::query()->whereHas('settlement', fn ($query) => $query->where('operational_advance_id', $advance->id))->firstOrFail();
        $settlementPath = 'operational-advances/settlement/item.pdf';
        Storage::disk('local')->put($settlementPath, 'settlement-evidence');
        AdvanceSettlementAttachment::factory()->create([
            'advance_settlement_item_id' => $item->id,
            'original_name' => 'nota.pdf',
            'disk' => 'local',
            'path' => $settlementPath,
            'mime_type' => 'application/pdf',
            'size_bytes' => 19,
            'checksum' => hash('sha256', 'settlement-evidence'),
            'uploaded_by' => $finance->id,
        ]);

        $filters = ['date_from' => now()->toDateString(), 'date_to' => now()->toDateString(), 'include_attachments' => 1];
        $excelResponse = $this->actingAs($finance)->get(route('reports.financial.export', ['format' => 'excel', ...$filters]));
        $excelResponse->assertDownload('laporan-keuangan-'.$filters['date_from'].'-'.$filters['date_to'].'-dengan-lampiran.zip');
        $excelPath = tempnam(sys_get_temp_dir(), 'spendcheck-export-test-');
        file_put_contents($excelPath, $excelResponse->streamedContent());
        $outerZip = new ZipArchive;
        $this->assertSame(true, $outerZip->open($excelPath, ZipArchive::CHECKCONS));
        $this->assertNotFalse($outerZip->getFromName('Laporan.xlsx'));
        $manifest = (string) $outerZip->getFromName('Daftar-lampiran.txt');
        preg_match_all('/^(L-\d{3}) \|/m', $manifest, $manifestReferences);
        $this->assertCount(6, $manifestReferences[1], 'Every distinct file, including a missing one, gets a stable reference.');
        $attachmentFiles = array_values(array_filter(array_map(fn (int $index): string => $outerZip->getNameIndex($index) ?: '', range(0, $outerZip->numFiles - 1)), fn (string $name): bool => str_starts_with($name, 'Lampiran/')));
        $this->assertCount(5, $attachmentFiles, 'Duplicate checksums should share one archive entry, while the other originals stay included.');
        $xlsxContents = $outerZip->getFromName('Laporan.xlsx');
        $this->assertIsString($xlsxContents);
        $xlsxPath = tempnam(sys_get_temp_dir(), 'spendcheck-xlsx-test-');
        file_put_contents($xlsxPath, $xlsxContents);
        $innerZip = new ZipArchive;
        $this->assertSame(true, $innerZip->open($xlsxPath, ZipArchive::CHECKCONS));
        $worksheet = (string) $innerZip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<hyperlinks>', $worksheet);
        $relationships = (string) $innerZip->getFromName('xl/worksheets/_rels/sheet1.xml.rels');
        $this->assertStringContainsString('Lampiran', $relationships);
        foreach ($manifestReferences[1] as $reference) {
            $this->assertStringContainsString($reference, $worksheet);
            $hasFile = collect($attachmentFiles)->contains(fn (string $name): bool => str_starts_with($name, 'Lampiran/'.$reference.'/'));
            $this->assertTrue($hasFile || $reference === 'L-004', 'Each reference must point to a file or a missing-file warning.');
        }
        $innerZip->close();
        $outerZip->close();
        @unlink($xlsxPath);
        @unlink($excelPath);

        $pdfResponse = $this->get(route('reports.financial.export', ['format' => 'pdf', ...$filters]));
        $pdfResponse->assertDownload('laporan-keuangan-'.$filters['date_from'].'-'.$filters['date_to'].'-dengan-lampiran.zip');
        $pdfPath = tempnam(sys_get_temp_dir(), 'spendcheck-pdf-package-test-');
        file_put_contents($pdfPath, $pdfResponse->streamedContent());
        $pdfZip = new ZipArchive;
        $this->assertSame(true, $pdfZip->open($pdfPath, ZipArchive::CHECKCONS));
        $this->assertNotFalse($pdfZip->getFromName('Laporan.pdf'));
        $this->assertStringContainsString('belum dapat menggabungkan bukti', $pdfZip->getFromName('Peringatan.txt'));
        $warnings = (string) $pdfZip->getFromName('Peringatan.txt');
        $this->assertStringContainsString('bukti-hilang.pdf', $warnings);
        $this->assertStringContainsString('bukti-c.heic', $warnings);
        $reportPdf = (string) $pdfZip->getFromName('Laporan.pdf');
        foreach ($manifestReferences[1] as $reference) {
            $this->assertStringContainsString($reference, $reportPdf);
            $hasFile = false;
            for ($index = 0; $index < $pdfZip->numFiles; $index++) {
                $name = $pdfZip->getNameIndex($index) ?: '';
                $hasFile = $hasFile || str_starts_with($name, 'Lampiran/'.$reference.'/');
            }
            $this->assertTrue($hasFile || str_contains($warnings, $reference), 'Each PDF reference must point to a packaged file or a warning.');
        }
        $this->assertCount(5, array_filter(array_map(fn (int $index): string => $pdfZip->getNameIndex($index) ?: '', range(0, $pdfZip->numFiles - 1)), fn (string $name): bool => str_starts_with($name, 'Lampiran/')));
        $pdfZip->close();
        @unlink($pdfPath);
    }

    public function test_attachment_export_keeps_private_bon_files_within_the_requesters_scope(): void
    {
        [, $driver, , , $ownAdvance] = $this->accountedAdvance();
        Storage::fake('local');
        $otherAdvance = OperationalAdvance::factory()->create([
            'requester_user_id' => User::factory()->create()->id,
            'responsible_user_id' => User::factory()->create()->id,
            'created_by' => User::factory()->create()->id,
            'status' => 'settled',
        ]);
        foreach ([[$ownAdvance, 'milik-sendiri.pdf'], [$otherAdvance, 'rahasia.pdf']] as [$advance, $name]) {
            $path = 'operational-advances/'.$advance->id.'/'.$name;
            Storage::disk('local')->put($path, $name);
            AdvanceAttachment::factory()->create([
                'operational_advance_id' => $advance->id,
                'original_name' => $name,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size_bytes' => strlen($name),
                'checksum' => hash('sha256', $name),
                'uploaded_by' => $driver->id,
            ]);
        }

        $response = $this->actingAs($driver)->get(route('reports.financial.export', [
            'format' => 'excel',
            'date_from' => now()->subMonth()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
            'include_attachments' => 1,
        ]));
        $response->assertDownload();
        $archivePath = tempnam(sys_get_temp_dir(), 'spendcheck-scope-test-');
        file_put_contents($archivePath, $response->streamedContent());
        $archive = new ZipArchive;
        $this->assertSame(true, $archive->open($archivePath, ZipArchive::CHECKCONS));
        $names = [];
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $names[] = $archive->getNameIndex($index);
        }
        $this->assertTrue(collect($names)->contains(fn (string $name): bool => str_contains($name, 'milik-sendiri.pdf')));
        $this->assertFalse(collect($names)->contains(fn (string $name): bool => str_contains($name, 'rahasia.pdf')));
        $this->assertStringNotContainsString('rahasia.pdf', (string) $archive->getFromName('Daftar-lampiran.txt'));
        $archive->close();
        @unlink($archivePath);
    }

    public function test_large_attachment_package_keeps_all_bytes_and_multipage_pdf(): void
    {
        Storage::fake('local');
        $contents = str_repeat('evidence-', 700_000);
        $path = 'transactions/large/evidence.pdf';
        Storage::disk('local')->put($path, $contents);
        $rows = [['Bagian', 'Tanggal', 'Jenis', 'Referensi', 'Uraian', 'Orang', 'Akun/Kategori', 'Kegiatan', 'Kas Masuk', 'Kas Keluar', 'Realisasi Beban', 'Sisa Pengembalian', 'Kewajiban Pembayaran', 'Jatuh Tempo', 'Hari Terlambat', 'Referensi lampiran']];
        for ($index = 1; $index <= 180; $index++) {
            $rows[] = ['Arus kas', now(), 'expense', 'EXP/'.$index, 'Rincian transaksi '.$index.' '.str_repeat('operasional ', 16), 'Petugas', 'Tunai', 'Kegiatan', '', new SpreadsheetNumber('100.00'), '', '', '', '', '', 'L-001'];
        }
        $pdfContents = app(MinimalPdfExporter::class)->make('Laporan multipage', $rows);
        preg_match('/\/Count (\d+)/', $pdfContents, $pageCount);
        $this->assertGreaterThan(1, (int) ($pageCount[1] ?? 0));
        $reportPath = tempnam(sys_get_temp_dir(), 'spendcheck-large-report-');
        file_put_contents($reportPath, $pdfContents);
        $package = null;
        try {
            $package = app(FinancialReportPackageExporter::class)->create('pdf', $reportPath, [[
                'reference' => 'L-001',
                'original_name' => 'evidence.pdf',
                'archive_path' => 'Lampiran/L-001/evidence.pdf',
                'disk' => 'local',
                'path' => $path,
                'mime_type' => 'application/pdf',
                'size_bytes' => strlen($contents),
                'transaction_number' => 'EXP/2026/0001',
                'date' => now(),
                'description' => 'Bukti besar',
                'amount' => '100.00',
                'responsible' => 'Petugas',
            ]]);
            $archive = new ZipArchive;
            $this->assertSame(true, $archive->open($package['path'], ZipArchive::CHECKCONS));
            $stat = $archive->statName('Lampiran/L-001/evidence.pdf');
            $this->assertSame(strlen($contents), $stat['size'] ?? null);
            $this->assertStringContainsString('/Count '.($pageCount[1] ?? '2'), (string) $archive->getFromName('Laporan.pdf'));
            $archive->close();
        } finally {
            if ($package !== null) {
                app(FinancialReportPackageExporter::class)->cleanup($package['directory']);
            }
            @unlink($reportPath);
        }
    }

    public function test_financial_report_is_denied_to_admin_system_and_own_bon_data_stays_scoped(): void
    {
        [$finance, $recipient, , , $advance] = $this->accountedAdvance();
        $admin = $this->userWithRole('admin_system');
        $this->actingAs($admin)->get(route('reports.financial'))->assertForbidden();
        $this->get(route('reports.financial.export', ['format' => 'excel']))->assertForbidden();
        $adminDashboard = $this->get(route('dashboard'));
        $adminDashboard->assertOk()->assertViewHas('summary', fn (array $summary): bool => $summary['visibility']['cashflow'] === false);
        $adminDashboard->assertDontSee('Saldo saat ini')->assertDontSee('Total saldo seluruh akun kas');
        $this->assertSame([], $adminDashboard->viewData('summary')['accounts']['items']->all());

        $driver = $this->userWithRole('driver');
        $otherAdvance = OperationalAdvance::factory()->create([
            'requester_user_id' => $finance->id,
            'responsible_user_id' => $finance->id,
            'created_by' => $finance->id,
            'status' => 'settled',
        ]);
        $ownAdvance = OperationalAdvance::factory()->create([
            'requester_user_id' => $driver->id,
            'responsible_user_id' => $driver->id,
            'created_by' => $driver->id,
            'status' => 'settled',
        ]);
        $response = $this->actingAs($driver)->get(route('reports.financial', [
            'date_from' => now()->subMonth()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
        ]));
        $response->assertOk()->assertDontSee($advance->number)->assertDontSee($otherAdvance->number);
        $ownExport = $this->get(route('reports.financial.export', [
            'format' => 'excel',
            'date_from' => now()->subMonth()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
        ]));
        $ownExport->assertDownload();
        $zip = new ZipArchive;
        $this->assertSame(true, $zip->open($ownExport->baseResponse->getFile()->getPathname(), ZipArchive::CHECKCONS));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString($ownAdvance->number, $sheet);
        $this->assertStringNotContainsString($advance->number, $sheet);
        $this->assertStringNotContainsString($otherAdvance->number, $sheet);
        $zip->close();
        @unlink($xlsxPath);
        $this->assertSame($recipient->id, $advance->responsible_user_id);
    }

    public function test_financial_report_sections_stay_inside_the_main_content_landmark(): void
    {
        $finance = $this->userWithRole('keuangan_sarpras');

        $response = $this->actingAs($finance)->get(route('reports.financial'));
        $response->assertOk();

        $document = new DOMDocument;
        $previousLibxmlState = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);

        $xpath = new \DOMXPath($document);
        foreach (['Arus kas aktual', 'Pengeluaran aktual', 'Ringkasan bon'] as $heading) {
            $section = $xpath->query('//main[@id="main-content"]/section[.//h2[normalize-space(.) = "'.$heading.'"]]');

            $this->assertSame(1, $section?->length, $heading.' must remain inside the main content landmark.');
        }
    }

    public function test_invalid_export_filter_is_rejected_before_export_file_creation(): void
    {
        [$finance] = $this->accountedAdvance();
        $exporter = $this->mock(XlsxExporter::class);
        $exporter->shouldNotReceive('create');

        $response = $this->actingAs($finance)->get(route('reports.financial.export', [
            'format' => 'excel',
            'date_from' => now()->toDateString(),
            'date_to' => now()->toDateString(),
            'type' => '=HYPERLINK("https://example.test")',
        ]));

        $response->assertSessionHasErrors('type');
    }

    public function test_dashboard_query_count_stays_bounded_for_multiple_advances(): void
    {
        [$finance, $recipient] = $this->accountedAdvance();
        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->actingAs($finance)->get(route('dashboard'))->assertOk();
        $baseline = count($queries);
        OperationalAdvance::factory()->count(30)->create([
            'requester_user_id' => $recipient->id,
            'responsible_user_id' => $recipient->id,
            'created_by' => $recipient->id,
            'status' => 'disbursed',
        ]);
        $queries = [];
        $this->get(route('dashboard'))->assertOk();

        $this->assertLessThanOrEqual($baseline + 4, count($queries), 'Query count grew with the number of bon records: '.implode("\n", $queries));
    }

    public function test_dashboard_task_inbox_and_activity_follow_scope_and_multi_role_permissions(): void
    {
        [$finance, $driver, $account, , $ownAdvance] = $this->accountedAdvance();
        $otherAdvance = OperationalAdvance::factory()->create([
            'requester_user_id' => $finance->id,
            'responsible_user_id' => $finance->id,
            'created_by' => $finance->id,
            'status' => 'submitted',
        ]);

        $response = $this->actingAs($driver)->get(route('dashboard'));
        $response->assertOk()->assertSee('Selesaikan bon')->assertSee($ownAdvance->number)->assertDontSee($otherAdvance->number);
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['task_inbox']['count']);
        $this->assertFalse($summary['visibility']['cashflow']);
        $this->assertSame(['advance-'.$ownAdvance->public_id], array_column($summary['activities'], 'key'));

        $driver->roles()->attach(Role::query()->where('name', 'keuangan_sarpras')->firstOrFail());
        $driver->unsetRelation('roles');
        $multiRoleResponse = $this->actingAs($driver)->get(route('dashboard'));
        $multiRoleResponse->assertOk()->assertViewHas('summary', fn (array $summary): bool => $summary['visibility']['cashflow'] === true);
        $this->assertNotEmpty($multiRoleResponse->viewData('summary')['accounts']['items']);
    }

    public function test_dashboard_includes_submitted_transaction_created_by_current_reviewer(): void
    {
        $finance = $this->userWithRole('keuangan_sarpras');
        $transaction = Transaction::factory()->create([
            'type' => 'expense',
            'description' => 'Transaksi perlu diperiksa',
            'status' => 'submitted',
            'submitted_at' => now(),
            'created_by' => $finance->id,
        ]);

        $response = $this->actingAs($finance)->get(route('dashboard'));

        $response->assertOk();
        $summary = $response->viewData('summary');
        $this->assertSame(1, $summary['task_inbox']['count']);
        $this->assertSame('Periksa transaksi', $summary['task_inbox']['items'][0]['action']);
        $this->assertSame($transaction->number, $summary['task_inbox']['items'][0]['reference']);
    }

    /** @return array{User, User, CashAccount, Category, OperationalAdvance} */
    private function accountedAdvance(): array
    {
        $finance = $this->userWithRole('keuangan_sarpras');
        $recipient = $this->userWithRole('driver');
        $account = CashAccount::factory()->create(['name' => 'Kas Operasional']);
        $category = Category::factory()->create(['name' => 'Perlengkapan']);
        $subcategory = Subcategory::factory()->create(['category_id' => $category->id]);
        $advance = OperationalAdvance::factory()->create([
            'requester_user_id' => $recipient->id,
            'responsible_user_id' => $recipient->id,
            'created_by' => $recipient->id,
            'status' => 'return_due',
            'requested_amount' => '1000.00',
            'approved_amount' => '1000.00',
            'disbursed_amount' => '1000.00',
            'disbursed_at' => now(),
        ]);
        $payout = Transaction::factory()->create([
            'type' => 'advance_payout',
            'occurred_at' => now(),
            'description' => 'Pencairan bon fixture',
            'responsible_user_id' => $recipient->id,
            'source_cash_account_id' => $account->id,
            'destination_cash_account_id' => null,
            'payment_method_id' => null,
            'operational_advance_id' => $advance->id,
            'total_amount' => '1000.00',
            'status' => 'posted',
            'created_by' => $finance->id,
        ]);
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $payout->id,
            'kind' => 'advance_payout',
            'direction' => 'out',
            'amount' => '1000.00',
            'idempotency_key' => 'report-payout:'.$advance->public_id,
            'created_by' => $finance->id,
            'occurred_at' => now(),
            'recorded_at' => now(),
        ]);
        $batch = AdvanceSettlement::factory()->create([
            'operational_advance_id' => $advance->id,
            'batch_number' => 1,
            'status' => 'completed',
            'submitted_by' => $recipient->id,
            'submitted_at' => now(),
        ]);
        $item = AdvanceSettlementItem::factory()->create([
            'advance_settlement_id' => $batch->id,
            'occurred_at' => now(),
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'activity_id' => $advance->activity_id,
            'amount' => '850.00',
            'review_status' => 'accepted',
            'submitted_by' => $recipient->id,
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);
        $group = (string) Str::uuid7();
        AdvanceSettlementItemAdjustment::factory()->create([
            'adjustment_group_id' => $group,
            'advance_settlement_item_id' => $item->id,
            'kind' => 'reversal',
            'status' => 'approved',
            'occurred_at' => now(),
            'amount_delta' => '-850.00',
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'activity_id' => $advance->activity_id,
            'created_by' => $finance->id,
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);
        AdvanceSettlementItemAdjustment::factory()->create([
            'adjustment_group_id' => $group,
            'advance_settlement_item_id' => $item->id,
            'kind' => 'replacement',
            'status' => 'approved',
            'occurred_at' => now(),
            'amount_delta' => '800.00',
            'description' => 'Koreksi nominal',
            'category_id' => $category->id,
            'subcategory_id' => $subcategory->id,
            'activity_id' => $advance->activity_id,
            'created_by' => $finance->id,
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);

        return [$finance, $recipient, $account, $category, $advance];
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());

        return $user;
    }

    private function assertPdfTextContains(string $pdfBytes, string $expected): void
    {
        $pdftotext = (new ExecutableFinder)->find('pdftotext');
        if ($pdftotext === null) {
            return;
        }

        $pdfPath = tempnam(sys_get_temp_dir(), 'spendcheck-pdf-check-');
        $this->assertNotFalse($pdfPath);
        try {
            file_put_contents($pdfPath, $pdfBytes);
            $process = new Process([$pdftotext, '-enc', 'UTF-8', $pdfPath, '-']);
            $process->run();
            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
            $this->assertStringContainsString($expected, $process->getOutput());
        } finally {
            @unlink($pdfPath);
        }
    }
}
