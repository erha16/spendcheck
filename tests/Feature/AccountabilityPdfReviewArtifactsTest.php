<?php

namespace Tests\Feature;

use App\Models\AdvanceAttachment;
use App\Models\AdvanceSettlement;
use App\Models\AdvanceSettlementAttachment;
use App\Models\AdvanceSettlementItem;
use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\OperationalAdvance;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimAttachment;
use App\Models\ReimbursementClaimItem;
use App\Models\ReimbursementClaimStatus;
use App\Models\ReimbursementClaimSubmission;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use App\Models\TransactionItem;
use App\Models\User;
use App\Services\AccountabilityPdfComposer;
use App\Services\AccountabilityPdfLayoutPlanner;
use App\Services\AccountabilityReportDataset;
use App\Services\AdvanceSettlementWorkflow;
use App\Services\MergedFinancialReportPdfExporter;
use App\Services\OperationalAdvanceDisbursementService;
use App\Services\OperationalAdvanceReconciliationService;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use setasign\Fpdi\Fpdi;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AccountabilityPdfReviewArtifactsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.name', 'SpendCheck');
        $this->seed(AccessControlSeeder::class);
        $this->freezeTime();
        Storage::fake('local');
    }

    public function test_ten_transaction_adaptive_and_full_review_pdfs_have_real_destinations(): void
    {
        [$finance, $driver, $account, $category] = $this->reportActors('UAT Review');
        $date = now()->subDays(2)->toDateString();
        for ($index = 1; $index <= 10; $index++) {
            $number = 'EXP/REVIEW/'.str_pad((string) $index, 4, '0', STR_PAD_LEFT);
            $description = $index === 1
                ? 'Belanja operasional nomor 1 untuk perbaikan dan pengadaan perlengkapan kegiatan administrasi kantor sarana prasarana yang memerlukan uraian panjang agar pembungkusan teks dan tinggi kartu diuji dengan data representatif'
                : 'Belanja operasional nomor '.$index;
            $transaction = $this->expense($finance, $driver, $account, $category, $number, '519500.00', $date, $description);
            $filename = 'review-exp-'.str_pad((string) $index, 4, '0', STR_PAD_LEFT).'.jpg';
            $this->transactionEvidence($finance, $transaction, $filename, $this->sourceImage($filename), 'image/jpeg');
        }

        $dataset = $this->dataset($finance, $category, $date);
        $this->assertSame('5195000.00', $dataset['summary']['realized_total']);
        $this->assertSame(10, count($dataset['groups']));
        $adaptive = $this->render($dataset, 'adaptive');
        $full = $this->render($dataset, 'full');
        $this->assertLessThan($full['pages'], $adaptive['pages'], 'Adaptive must pack readable transaction cards into remaining page space.');
        $this->assertGreaterThanOrEqual(10, substr_count($adaptive['pdf'], '/Subtype /Link'));
        $this->assertInternalLinkDestinations($adaptive['pdf']);
        $this->assertPdfTextContains($adaptive['pdf'], 'EXP/REVIEW/0001');
        $this->assertPdfTextContains($adaptive['pdf'], 'EXP/REVIEW/0010');
        $this->assertPdfTextContains($adaptive['pdf'], 'uraian panjang agar pembungkusan teks dan tinggi kartu diuji dengan data representatif');
        $this->writeArtifact('accountability-report-10-transactions-adaptive.pdf', $adaptive['pdf']);
        $this->writeArtifact('accountability-report-10-transactions-full.pdf', $full['pdf']);
    }

    public function test_mixed_evidence_review_pdf_reconciles_three_equal_transactions_and_all_five_documents(): void
    {
        [$finance, $driver, $account, $category] = $this->reportActors('UAT Mixed');
        $date = now()->subDay()->toDateString();
        $transactions = [];
        foreach (range(1, 3) as $index) {
            $number = 'EXP/MIXED/'.str_pad((string) $index, 4, '0', STR_PAD_LEFT);
            $transactions[$index] = $this->expense($finance, $driver, $account, $category, $number, '519500.00', $date, 'Pengadaan operasional kantor nomor '.$index);
        }

        foreach ([
            [1, 'mixed-0001-1.jpg', 'image/jpeg'],
            [1, 'mixed-0001-2.png', 'image/png'],
            [2, 'mixed-0002-2.jpg', 'image/jpeg'],
            [3, 'mixed-0003-1.jpg', 'image/jpeg'],
        ] as [$owner, $filename, $mime]) {
            $this->transactionEvidence($finance, $transactions[$owner], $filename, $this->sourceImage($filename), $mime);
        }
        $this->transactionEvidence(
            $finance,
            $transactions[2],
            'invoice-EXP-MIXED-0002.pdf',
            $this->receiptPdf('EXP/MIXED/0002', 'Nota pembelian alat kantor', 'Rp 519.500', 3),
            'application/pdf',
        );

        $dataset = $this->dataset($finance, $category, $date);
        $this->assertTrue($dataset['summary']['financial_reconciliation_consistent']);
        $this->assertSame('1558500.00', $dataset['summary']['realized_total']);
        $this->assertSame('1558500.00', $dataset['summary']['group_realized_total']);
        $this->assertSame(5, $dataset['summary']['document_count']);
        $this->assertSame(['519500.00', '519500.00', '519500.00'], array_column($dataset['groups'], 'total'));

        $result = $this->render($dataset, 'adaptive');
        $this->assertPdfTextContains($result['pdf'], 'Rp 1.558.500');
        $this->assertPdfTextContains($result['pdf'], 'EXP/MIXED/0002');
        $this->assertPdfTextContains($result['pdf'], 'Halaman dokumen 3 dari 3');
        $this->assertGreaterThanOrEqual(3, substr_count($result['pdf'], '/Subtype /Link'));
        $this->writeArtifact('accountability-report-mixed-evidence.pdf', $result['pdf']);
    }

    public function test_bon_and_reimbursement_review_pdf_maps_every_proof_to_its_item_and_context(): void
    {
        [$finance, $driver, $account, $category] = $this->reportActors('UAT Bon dan Reimburse');
        $date = now()->subDays(2)->toDateString();
        $this->createOpeningMovement($account, $finance, '4000000.00');
        $advance = OperationalAdvance::factory()->create([
            'purpose' => 'Servis kendaraan dan perlengkapan lapangan',
            'requested_amount' => '1000000.00',
            'approved_amount' => '1000000.00',
            'requester_user_id' => $driver->id,
            'responsible_user_id' => $driver->id,
            'created_by' => $finance->id,
            'planned_cash_account_id' => $account->id,
            'status' => 'approved',
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
        $advance->forceFill(['number' => 'BON/REVIEW/0001', 'created_at' => now()->subMonth()->format('Y-m-d 09:00:00')])->saveQuietly();
        $this->advanceEvidence($finance, $advance, 'pengajuan-bon.jpg', $this->sourceImage('bon-payout.jpg'));
        $payout = app(OperationalAdvanceDisbursementService::class)->disburse($advance, $finance, $account->id, $date.' 08:00:00');
        $this->transactionEvidence($finance, $payout, 'bon-payout.jpg', $this->sourceImage('bon-payout.jpg'), 'image/jpeg');

        $settlement = AdvanceSettlement::factory()->create([
            'operational_advance_id' => $advance->id,
            'batch_number' => 1,
            'status' => 'completed',
            'submitted_by' => $driver->id,
            'submitted_at' => now(),
        ]);
        $settlementSources = [
            ['Servis ringan kendaraan', '500000.00', 'bon-item-1.jpg', 'image/jpeg'],
            ['Pembelian oli dan suku cadang', '250000.00', 'bon-item-2.png', 'image/png'],
            ['Transport dan parkir', '150000.00', 'bon-item-3.pdf', 'application/pdf'],
        ];
        foreach ($settlementSources as [$description, $amount, $filename, $mime]) {
            $item = AdvanceSettlementItem::factory()->create([
                'advance_settlement_id' => $settlement->id,
                'occurred_at' => $date.' 12:00:00',
                'description' => $description,
                'category_id' => $category->id,
                'amount' => $amount,
                'review_status' => 'accepted',
                'submitted_by' => $driver->id,
                'reviewed_by' => $finance->id,
                'reviewed_at' => now(),
            ]);
            $contents = $mime === 'application/pdf'
                ? $this->receiptPdf('BON/REVIEW/0001', $description, 'Rp 150.000', 1)
                : $this->sourceImage($filename);
            $path = 'review/settlement/'.$item->id.'/'.$filename;
            Storage::disk('local')->put($path, $contents);
            AdvanceSettlementAttachment::factory()->create([
                'advance_settlement_item_id' => $item->id,
                'original_name' => $filename,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => $mime,
                'size_bytes' => strlen($contents),
                'checksum' => hash('sha256', $contents),
                'uploaded_by' => $driver->id,
            ]);
        }
        app(AdvanceSettlementWorkflow::class)->refreshAdvanceStatus($advance->fresh(), $finance);
        $beforeReturn = $this->dataset($finance, $category, $date);
        $beforeReturnGroup = collect($beforeReturn['groups'])->firstWhere('number', 'BON/REVIEW/0001');
        $this->assertSame('return_due', $advance->fresh()->status);
        $this->assertSame('900000.00', $beforeReturnGroup['position_expense']);
        $this->assertSame('100000.00', $beforeReturnGroup['return_outstanding']);
        $this->assertSame('0.00', $beforeReturnGroup['reimbursement_outstanding']);
        $return = app(OperationalAdvanceReconciliationService::class)->submitReturn($advance->fresh(), $driver, [
            'advance_event_key' => (string) Str::uuid7(),
            'amount' => '100000.00',
            'occurred_at' => now(),
            'notes' => 'Pengembalian bon untuk fixture review lintas periode.',
        ]);
        app(OperationalAdvanceReconciliationService::class)->receiveReturn($advance->fresh(), $return, $finance, $account->id);
        $this->transactionEvidence($finance, $return->fresh(), 'bon-return.jpg', $this->sourceImage('bon-return.jpg'), 'image/jpeg');

        $shortfallAdvance = OperationalAdvance::factory()->create([
            'purpose' => 'Perbaikan mendesak kendaraan',
            'requested_amount' => '1000000.00',
            'approved_amount' => '1000000.00',
            'requester_user_id' => $driver->id,
            'responsible_user_id' => $driver->id,
            'created_by' => $finance->id,
            'planned_cash_account_id' => $account->id,
            'status' => 'approved',
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
        $shortfallAdvance->forceFill(['number' => 'BON/REVIEW/0002', 'created_at' => now()->subMonth()->format('Y-m-d 09:00:00')])->saveQuietly();
        $shortfallPayout = app(OperationalAdvanceDisbursementService::class)->disburse($shortfallAdvance, $finance, $account->id, $date.' 08:00:00');
        $this->transactionEvidence($finance, $shortfallPayout, 'bon-payout-2.jpg', $this->sourceImage('bon-payout-2.jpg'), 'image/jpeg');
        $shortfallSettlement = AdvanceSettlement::factory()->create([
            'operational_advance_id' => $shortfallAdvance->id,
            'batch_number' => 1,
            'status' => 'completed',
            'submitted_by' => $driver->id,
            'submitted_at' => now(),
        ]);
        $shortfallItem = AdvanceSettlementItem::factory()->create([
            'advance_settlement_id' => $shortfallSettlement->id,
            'occurred_at' => $date.' 12:00:00',
            'description' => 'Penggantian ban dan spooring',
            'category_id' => $category->id,
            'amount' => '1100000.00',
            'review_status' => 'accepted',
            'submitted_by' => $driver->id,
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);
        $shortfallContents = $this->receiptPdf('BON/REVIEW/0002', 'Penggantian ban dan spooring', 'Rp 1.100.000', 1);
        Storage::disk('local')->put('review/settlement/shortfall.pdf', $shortfallContents);
        AdvanceSettlementAttachment::factory()->create([
            'advance_settlement_item_id' => $shortfallItem->id,
            'original_name' => 'bon-item-shortfall.pdf',
            'disk' => 'local',
            'path' => 'review/settlement/shortfall.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($shortfallContents),
            'checksum' => hash('sha256', $shortfallContents),
            'uploaded_by' => $driver->id,
        ]);
        app(AdvanceSettlementWorkflow::class)->refreshAdvanceStatus($shortfallAdvance->fresh(), $finance);
        $beforePayment = $this->dataset($finance, $category, $date);
        $beforePaymentGroup = collect($beforePayment['groups'])->firstWhere('number', 'BON/REVIEW/0002');
        $this->assertSame('reimbursement_due', $shortfallAdvance->fresh()->status);
        $this->assertSame('1100000.00', $beforePaymentGroup['position_expense']);
        $this->assertSame('0.00', $beforePaymentGroup['return_outstanding']);
        $this->assertSame('100000.00', $beforePaymentGroup['reimbursement_outstanding']);
        $repayment = app(OperationalAdvanceReconciliationService::class)->payReimbursement($shortfallAdvance->fresh(), $finance, [
            'advance_event_key' => (string) Str::uuid7(),
            'cash_account_id' => $account->id,
            'amount' => '100000.00',
            'occurred_at' => now(),
        ]);
        $this->transactionEvidence($finance, $repayment, 'bon-repay.jpg', $this->sourceImage('bon-repay.jpg'), 'image/jpeg');

        $finalPositions = app(AccountabilityReportDataset::class)->build($finance, [
            'date_from' => $date,
            'date_to' => now()->toDateString(),
            'category_id' => $category->id,
        ]);
        $finalReturnGroup = collect($finalPositions['groups'])->firstWhere('number', 'BON/REVIEW/0001');
        $finalPaymentGroup = collect($finalPositions['groups'])->firstWhere('number', 'BON/REVIEW/0002');
        $this->assertSame('settled', $advance->fresh()->status);
        $this->assertSame('settled', $shortfallAdvance->fresh()->status);
        $this->assertSame('0.00', $finalReturnGroup['return_outstanding']);
        $this->assertSame('0.00', $finalReturnGroup['reimbursement_outstanding']);
        $this->assertSame('0.00', $finalPaymentGroup['return_outstanding']);
        $this->assertSame('0.00', $finalPaymentGroup['reimbursement_outstanding']);

        $claim = ReimbursementClaim::create(['claimant_user_id' => $driver->id, 'status' => ReimbursementClaimStatus::Approved->value]);
        $claim->forceFill(['number' => 'REI/REVIEW/0001'])->saveQuietly();
        $submission = ReimbursementClaimSubmission::create([
            'reimbursement_claim_id' => $claim->id,
            'revision_number' => 1,
            'status' => 'approved',
            'submission_key' => (string) Str::uuid7(),
            'submitted_by' => $driver->id,
            'submitted_at' => now(),
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);
        foreach ([['Alat pelindung kerja pribadi', '200000.00', 'reimburse-item-1.png', 'image/png'], ['Transport pengantaran dokumen', '150000.00', 'reimburse-item-2.pdf', 'application/pdf']] as [$description, $amount, $filename, $mime]) {
            $item = ReimbursementClaimItem::create([
                'reimbursement_claim_submission_id' => $submission->id,
                'occurred_at' => $date.' 12:00:00',
                'description' => $description,
                'category_id' => $category->id,
                'amount' => $amount,
            ]);
            $contents = $mime === 'application/pdf'
                ? $this->receiptPdf('REI/REVIEW/0001', $description, 'Rp 150.000', 1)
                : $this->sourceImage($filename);
            $path = 'review/reimbursement/'.$item->id.'/'.$filename;
            Storage::disk('local')->put($path, $contents);
            ReimbursementClaimAttachment::create([
                'reimbursement_claim_item_id' => $item->id,
                'original_name' => $filename,
                'disk' => 'local',
                'path' => $path,
                'mime_type' => $mime,
                'size_bytes' => strlen($contents),
                'checksum' => hash('sha256', $contents),
                'uploaded_by' => $driver->id,
            ]);
        }
        $this->cashEvent($finance, $driver, $account, $date, 'reimburse_pay', null, $claim, '350000.00', 'reimburse-payment.jpg');

        $dataset = app(AccountabilityReportDataset::class)->build($finance, [
            'date_from' => $date,
            'date_to' => now()->toDateString(),
            'category_id' => $category->id,
        ]);
        $this->assertTrue($dataset['summary']['financial_reconciliation_consistent']);
        $this->assertSame('2350000.00', $dataset['summary']['realized_total']);
        $this->assertSame(6, $dataset['summary']['required_evidence_item_count']);
        $this->assertSame(0, $dataset['summary']['incomplete_evidence_item_count']);
        foreach ($dataset['groups'] as $group) {
            foreach ($group['items'] as $item) {
                if ($item['evidence_required']) {
                    $this->assertNotEmpty($item['evidence']);
                    $this->assertSame($item['source_item_id'], $item['evidence'][0]['owner_id']);
                }
            }
        }

        $result = $this->render($dataset, 'adaptive');
        $pdfText = $this->extractedPdfText($result['pdf']);
        if ($pdfText !== null) {
            $bonEvidencePage = collect(preg_split('/\f/', $pdfText) ?: [])->first(
                fn (string $page): bool => str_contains($page, 'BON/REVIEW/0002') && str_contains($page, 'Nominal nota:')
            );
            $this->assertNotNull($bonEvidencePage);
            $this->assertSame(2, substr_count($bonEvidencePage, 'Rp 1.100.000'));
            $this->assertSame(1, substr_count($bonEvidencePage, 'Penggantian ban dan spooring'));
        }
        $this->assertPdfTextContains($result['pdf'], 'Item settlement');
        $this->assertPdfTextContains($result['pdf'], 'Rincian penggantian biaya');
        $this->assertPdfTextContains($result['pdf'], 'Pencairan bon');
        $this->assertPdfTextContains($result['pdf'], 'Pengembalian sisa bon');
        $this->assertPdfTextContains($result['pdf'], 'Pembayaran kekurangan bon');
        $this->assertPdfTextContains($result['pdf'], 'Rp 500.000');
        $this->assertPdfTextContains($result['pdf'], 'Rp 150.000');
        $this->assertPdfTextContains($result['pdf'], 'Rp 1.100.000');
        $this->writeArtifact('accountability-report-bon-and-reimburse.pdf', $result['pdf']);
    }

    public function test_merged_pdf_resource_guard_refuses_maximum_input_at_shared_hosting_memory_limit(): void
    {
        [$finance, $driver, $account, $category] = $this->reportActors('UAT Memory Guard');
        $date = now()->toDateString();
        $transaction = $this->expense($finance, $driver, $account, $category, 'EXP/MEMORY/0001', '250000.00', $date, 'Bukti untuk uji batas resource');
        $filename = 'review-exp-0001.jpg';
        $this->transactionEvidence($finance, $transaction, $filename, $this->sourceImage($filename), 'image/jpeg');
        $dataset = $this->dataset($finance, $category, $date);
        $original = $dataset['attachments'][0];
        $references = [];
        $attachments = [];
        $totalBytes = 33_554_432;
        $baseBytes = intdiv($totalBytes, 100);
        $remainderBytes = $totalBytes % 100;
        for ($index = 0; $index < 100; $index++) {
            $reference = 'MEMORY-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
            $references[] = $reference;
            $attachments[] = [...$original, 'reference' => $reference, 'size_bytes' => $baseBytes + ($index < $remainderBytes ? 1 : 0)];
        }
        foreach ($dataset['rows'] as &$row) {
            if (($row[15] ?? '') === $original['reference']) {
                $row[15] = implode(', ', $references);
                break;
            }
        }
        unset($row);

        $previousLimit = (string) ini_get('memory_limit');
        ini_set('memory_limit', '128M');
        $limitUsed = (string) ini_get('memory_limit');
        $this->assertSame('128M', $limitUsed);
        try {
            $result = app(MergedFinancialReportPdfExporter::class)->accountabilityPdf(
                $dataset['rows'], $dataset['groups'], $attachments, $dataset['summary'], 'adaptive'
            );
        } finally {
            ini_set('memory_limit', $previousLimit);
        }

        $this->assertNull($result['pdf']);
        $this->assertSame('memory_limit', $result['reason']);
        $this->assertSame(100, $result['reconciliation']['expected']);
    }

    public function test_layout_geometry_stacks_long_metadata_and_keeps_image_dimensions_dynamic(): void
    {
        $reference = 'evidence-long-metadata';
        $longDescription = str_repeat('Uraian barang operasional untuk kegiatan sarana prasarana ', 4);
        $group = [
            'kind' => 'expense',
            'evidence_references' => [$reference],
            'metadata' => [['Uraian', $longDescription]],
        ];
        $evidence = [$reference => [
            'reference' => $reference,
            'render_mode' => 'image/jpeg',
            'width_px' => 600,
            'height_px' => 800,
        ]];
        $planned = app(AccountabilityPdfLayoutPlanner::class)->plan([$group], $evidence, 'adaptive')[0];

        $this->assertGreaterThan(40, $planned['side_metadata_height']);
        $this->assertSame('stacked', $planned['layout_mode']);
        $this->assertGreaterThan($planned['metadata_height'], $planned['side_metadata_height']);
    }

    public function test_loaded_documents_are_reported_separately_from_required_item_evidence_completeness(): void
    {
        [$finance, $driver, $account, $category] = $this->reportActors('UAT Dokumen Gagal');
        $date = now()->toDateString();
        $transaction = $this->expense(
            $finance,
            $driver,
            $account,
            $category,
            'EXP/REVIEW/BADPDF',
            '125000.00',
            $date,
            'Bukti PDF rusak sintetis',
        );
        $this->transactionEvidence($finance, $transaction, 'rusak.pdf', 'bukan PDF valid', 'application/pdf');
        $dataset = $this->dataset($finance, $category, $date);
        $result = $this->render($dataset, 'adaptive');

        $this->assertSame(1, $dataset['summary']['document_count']);
        $this->assertSame(0, $result['reconciliation']['rendered']);
        $this->assertSame(1, $result['reconciliation']['failed']);
        $this->assertPdfTextContains($result['pdf'], 'Dokumen berhasil dimuat 0 dokumen');
        $this->assertPdfTextContains($result['pdf'], 'Dokumen bukti: 1');
        $this->assertPdfTextContains($result['pdf'], 'Gagal dimuat: 1');
        $this->assertPdfTextContains($result['pdf'], 'PDF rusak atau tidak dapat diuraikan');
    }

    public function test_adaptive_layout_benchmark_fits_shared_hosting_page_budget(): void
    {
        $source = base_path('release-artifacts/accountability-synthetic-evidence/review-source/review-exp-0001.jpg');
        $dimensions = getimagesize($source);
        $this->assertNotFalse($dimensions);
        $measurements = [];
        foreach ([10, 50, 100] as $count) {
            $groups = [];
            $attachments = [];
            for ($index = 1; $index <= $count; $index++) {
                $reference = 'benchmark-'.$count.'-'.$index;
                $number = 'EXP/BENCH/'.str_pad((string) $index, 4, '0', STR_PAD_LEFT);
                $groups[] = [
                    'key' => 'transaction:'.$number,
                    'kind' => 'expense',
                    'sequence' => $index,
                    'number' => $number,
                    'title' => 'Pengeluaran langsung',
                    'description' => 'Belanja operasional sintetis '.$index,
                    'date' => '03/12/2026',
                    'total' => '519500.00',
                    'metadata' => [['Tanggal', '03/12/2026'], ['Uraian', 'Belanja operasional sintetis '.$index], ['Nominal total', 'Rp 519.500']],
                    'evidence_references' => [$reference],
                    'evidence' => [],
                    'items' => [],
                ];
                $attachments[] = [
                    'reference' => $reference,
                    'original_name' => 'nota-'.$index.'.jpg',
                    'context_label' => 'Bukti transaksi',
                    'render_mode' => 'image/jpeg',
                    'staged_path' => $source,
                    'width_px' => $dimensions[0],
                    'height_px' => $dimensions[1],
                    'available' => true,
                ];
            }
            memory_reset_peak_usage();
            $started = hrtime(true);
            $result = app(AccountabilityPdfComposer::class)->compose($groups, $attachments, [
                'organization' => 'SpendCheck',
                'section' => 'Sarpras',
                'period_from' => '2026-12-03',
                'period_to' => '2026-12-03',
                'filters' => [],
                'realized_total' => number_format($count * 519500, 2, '.', ''),
                'group_count' => $count,
                'loaded_document_count' => $count,
                'document_count' => $count,
                'failed_count' => 0,
                'exported_at' => now(),
                'exported_by' => 'Benchmark lokal',
            ], 'adaptive');
            $elapsedMilliseconds = round((hrtime(true) - $started) / 1_000_000, 2);

            $this->assertNotNull($result['pdf']);
            $this->assertLessThanOrEqual(250, $result['pages']);
            $this->assertLessThanOrEqual(100, count($attachments));
            $measurements[] = [
                'groups' => $count,
                'pages' => $result['pages'],
                'pdf_bytes' => strlen($result['pdf']),
                'duration_ms' => $elapsedMilliseconds,
                'peak_memory_bytes' => memory_get_peak_usage(true),
            ];
        }

        if (getenv('SPENDCHECK_WRITE_REVIEW_PDFS') === '1') {
            file_put_contents(
                base_path('release-artifacts/accountability-layout-benchmark-2026-12-03.json'),
                json_encode($measurements, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL,
            );
        }
    }

    private function reportActors(string $categoryName): array
    {
        $finance = $this->userWithRole('keuangan_sarpras');
        $driver = $this->userWithRole('driver');
        $account = CashAccount::factory()->create(['name' => 'Kas UAT Review']);
        $category = Category::factory()->create(['name' => $categoryName]);

        return [$finance, $driver, $account, $category];
    }

    private function userWithRole(string $name): User
    {
        $user = User::factory()->create(['name' => $name === 'keuangan_sarpras' ? 'Keuangan Sarpras UAT' : 'Driver Sarpras UAT']);
        $user->roles()->attach(Role::query()->where('name', $name)->firstOrFail());

        return $user;
    }

    private function expense(User $finance, User $driver, CashAccount $account, Category $category, string $number, string $amount, string $date, string $description): Transaction
    {
        $transaction = Transaction::factory()->create([
            'type' => 'expense',
            'occurred_at' => $date.' 12:00:00',
            'description' => $description,
            'responsible_user_id' => $driver->id,
            'source_cash_account_id' => $account->id,
            'total_amount' => $amount,
            'status' => 'posted',
            'created_by' => $driver->id,
        ]);
        $transaction->forceFill(['number' => $number])->saveQuietly();
        TransactionItem::factory()->create([
            'transaction_id' => $transaction->id,
            'description' => $description,
            'category_id' => $category->id,
            'subtotal' => $amount,
            'unit_price' => $amount,
            'quantity' => '1.0000',
        ]);

        return $transaction;
    }

    private function transactionEvidence(User $uploader, Transaction $owner, string $filename, string $contents, string $mime): void
    {
        $path = 'review/transactions/'.$owner->id.'/'.$filename;
        Storage::disk('local')->put($path, $contents);
        TransactionAttachment::factory()->create([
            'transaction_id' => $owner->id,
            'original_name' => $filename,
            'path' => $path,
            'mime_type' => $mime,
            'size_bytes' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'uploaded_by' => $uploader->id,
        ]);
    }

    private function advanceEvidence(User $uploader, OperationalAdvance $advance, string $filename, string $contents): void
    {
        $path = 'review/advance/'.$advance->id.'/'.$filename;
        Storage::disk('local')->put($path, $contents);
        AdvanceAttachment::factory()->create([
            'operational_advance_id' => $advance->id,
            'original_name' => $filename,
            'path' => $path,
            'mime_type' => 'image/jpeg',
            'size_bytes' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'uploaded_by' => $uploader->id,
        ]);
    }

    private function createOpeningMovement(CashAccount $account, User $actor, string $amount): void
    {
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'kind' => 'opening_balance',
            'direction' => 'in',
            'amount' => $amount,
            'idempotency_key' => 'accountability-review-opening:'.$account->id,
            'created_by' => $actor->id,
        ]);
    }

    private function cashEvent(User $finance, User $driver, CashAccount $account, string $date, string $type, ?OperationalAdvance $advance, ?ReimbursementClaim $claim, string $amount, string $evidenceFilename): void
    {
        $transaction = Transaction::factory()->create([
            'type' => $type,
            'occurred_at' => $date.' 12:00:00',
            'description' => match ($type) {
                'advance_payout' => 'Pencairan bon sintetis',
                'advance_return' => 'Pengembalian sisa bon sintetis',
                'advance_repay' => 'Pembayaran kekurangan bon sintetis',
                default => 'Pembayaran reimburse sintetis',
            },
            'responsible_user_id' => $driver->id,
            'source_cash_account_id' => $account->id,
            'operational_advance_id' => $advance?->id,
            'reimbursement_claim_id' => $claim?->id,
            'total_amount' => $amount,
            'status' => 'posted',
            'created_by' => $finance->id,
        ]);
        $movementKind = $type;
        CashMovement::factory()->create([
            'cash_account_id' => $account->id,
            'transaction_id' => $transaction->id,
            'kind' => $movementKind,
            'direction' => $type === 'advance_return' ? 'in' : 'out',
            'amount' => $amount,
            'idempotency_key' => 'review:'.$type.':'.$transaction->public_id,
            'created_by' => $finance->id,
            'occurred_at' => $date.' 12:00:00',
            'recorded_at' => now(),
        ]);
        $contents = $this->sourceImage($evidenceFilename);
        $this->transactionEvidence($finance, $transaction, $evidenceFilename, $contents, str_ends_with($evidenceFilename, '.png') ? 'image/png' : 'image/jpeg');
    }

    private function dataset(User $finance, Category $category, string $date): array
    {
        config()->set('app.name', 'SpendCheck');

        return app(AccountabilityReportDataset::class)->build($finance, [
            'date_from' => $date,
            'date_to' => $date,
            'category_id' => $category->id,
        ]);
    }

    private function render(array $dataset, string $layout): array
    {
        $previousLimit = (string) ini_get('memory_limit');
        ini_set('memory_limit', '128M');
        $limitUsed = (string) ini_get('memory_limit');
        $this->assertSame('128M', $limitUsed);
        memory_reset_peak_usage();
        $started = hrtime(true);
        try {
            $result = app(MergedFinancialReportPdfExporter::class)->accountabilityPdf(
                $dataset['rows'], $dataset['groups'], $dataset['attachments'], $dataset['summary'], $layout
            );
        } finally {
            ini_set('memory_limit', $previousLimit);
        }
        $benchmark = [
            'layout' => $layout,
            'groups' => count($dataset['groups']),
            'attachments' => count($dataset['attachments']),
            'input_bytes' => array_sum(array_map(fn (array $item): int => (int) ($item['size_bytes'] ?? 0), $dataset['attachments'])),
            'imported_pages' => $this->importedPageCount($dataset['attachments']),
            'output_pages' => $result['pages'],
            'output_bytes' => strlen((string) ($result['pdf'] ?? '')),
            'duration_ms' => round((hrtime(true) - $started) / 1_000_000, 2),
            'peak_memory_bytes' => memory_get_peak_usage(true),
            'memory_limit' => $limitUsed,
            'reason' => $result['reason'] ?? null,
        ];
        $this->recordMergedPdfBenchmark($benchmark);
        $this->assertNotNull($result['pdf'], 'PDF was refused: '.($result['reason'] ?? 'unknown'));
        $this->assertTrue($dataset['summary']['financial_reconciliation_consistent']);

        return $result;
    }

    /** @param array<string, float|int|string|null> $measurement */
    private function recordMergedPdfBenchmark(array $measurement): void
    {
        if (getenv('SPENDCHECK_WRITE_REVIEW_PDFS') !== '1') {
            return;
        }
        $path = base_path('release-artifacts/accountability-merged-pdf-benchmark-2026-12-03.json');
        $measurements = is_file($path) ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : [];
        $measurements[] = $measurement;
        file_put_contents($path, json_encode($measurements, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL);
    }

    /** @param list<array<string, mixed>> $attachments */
    private function importedPageCount(array $attachments): int
    {
        $pages = 0;
        foreach ($attachments as $attachment) {
            if (($attachment['mime_type'] ?? '') !== 'application/pdf') {
                $pages++;

                continue;
            }
            $temporary = tempnam(sys_get_temp_dir(), 'review-pdf-pages-');
            $this->assertNotFalse($temporary);
            try {
                file_put_contents($temporary, Storage::disk((string) $attachment['disk'])->get((string) $attachment['path']));
                $probe = new Fpdi;
                try {
                    $pages += $probe->setSourceFile($temporary);
                } catch (\Throwable) {
                    // Invalid PDFs are represented as failed documents in the export result.
                }
            } finally {
                @unlink($temporary);
            }
        }

        return $pages;
    }

    private function receiptPdf(string $number, string $description, string $amount, int $pages): string
    {
        require_once app_path('Support/fpdf_compat.php');
        $pdf = new \FPDF;
        for ($page = 1; $page <= $pages; $page++) {
            $pdf->AddPage();
            $pdf->SetFont('Arial', 'B', 16);
            $pdf->Cell(0, 10, 'SPENDCHECK SYNTHETIC RECEIPT', 0, 1);
            $pdf->SetFont('Arial', '', 11);
            $pdf->Cell(0, 8, 'Nomor transaksi: '.$number, 0, 1);
            $pdf->Cell(0, 8, 'Uraian: '.$description, 0, 1);
            $pdf->Cell(0, 8, 'Nominal nota: '.$amount, 0, 1);
            $pdf->Cell(0, 8, 'Tanggal: '.$this->dateLabel(), 0, 1);
            $pdf->Cell(0, 8, 'Halaman bukti '.$page.' dari '.$pages, 0, 1);
        }

        return $pdf->Output('S');
    }

    private function dateLabel(): string
    {
        return now()->format('d-m-Y');
    }

    private function sourceImage(string $filename): string
    {
        $path = base_path('release-artifacts/accountability-synthetic-evidence/review-source/'.$filename);
        $contents = file_get_contents($path);
        $this->assertNotFalse($contents, 'Missing synthetic source evidence: '.$filename);

        return $contents;
    }

    private function writeArtifact(string $filename, string $contents): void
    {
        if (getenv('SPENDCHECK_WRITE_REVIEW_PDFS') !== '1') {
            return;
        }
        $directory = base_path('release-artifacts/visual-review-2026-12-03');
        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }
        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        file_put_contents($path, $contents);
    }

    private function assertPdfTextContains(string $pdfBytes, string $expected): void
    {
        $output = $this->extractedPdfText($pdfBytes);
        if ($output === null) {
            return;
        }
        $normalizedOutput = preg_replace('/\s+/', ' ', $output) ?? $output;
        $normalizedExpected = preg_replace('/\s+/', ' ', $expected) ?? $expected;
        $this->assertStringContainsString($normalizedExpected, $normalizedOutput);
    }

    private function extractedPdfText(string $pdfBytes): ?string
    {
        $pdftotext = (new ExecutableFinder)->find('pdftotext');
        if ($pdftotext === null) {
            return null;
        }
        $path = tempnam(sys_get_temp_dir(), 'accountability-review-');
        $this->assertNotFalse($path);
        try {
            file_put_contents($path, $pdfBytes);
            $process = new Process([$pdftotext, '-enc', 'UTF-8', $path, '-']);
            $process->run();
            $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

            return $process->getOutput();
        } finally {
            @unlink($path);
        }
    }

    private function assertInternalLinkDestinations(string $pdfBytes): void
    {
        preg_match_all('/(\d+)\s+0\s+obj\s*<<(?:(?!endobj).)*\/Type \/Page\b/s', $pdfBytes, $pageMatches);
        preg_match_all('/\/Subtype \/Link\b(?:(?!endobj).)*?\/Dest \[(\d+)\s+0\s+R/s', $pdfBytes, $linkMatches);
        $pageReferences = array_fill_keys($pageMatches[1] ?? [], true);
        $destinations = $linkMatches[1] ?? [];

        $this->assertNotEmpty($destinations, 'The merged PDF must contain internal hyperlinks.');
        foreach ($destinations as $destination) {
            $this->assertArrayHasKey($destination, $pageReferences, 'Internal link destination must reference a real PDF page object.');
        }
    }
}
