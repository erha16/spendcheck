<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimItem;
use App\Models\ReimbursementClaimStatus;
use App\Models\ReimbursementClaimSubmission;
use App\Models\Role;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReimbursementClaimWorkflow;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MySqlReimbursementClaimIdempotencyTest extends TestCase
{
    public function test_concurrent_retry_of_reimbursement_payment_returns_existing_transaction(): void
    {
        $this->useIsolatedMysqlTestingDatabase();
        $fixture = $this->createFixture();
        $paymentKey = (string) Str::uuid7();
        $data = $this->paymentData($paymentKey, $fixture['account']);
        $winner = null;

        try {
            $this->runCompetingRequestAfterKeyMiss($paymentKey, function () use ($fixture, $data, &$winner): void {
                DB::setDefaultConnection('mysql_reimbursement_race');
                try {
                    $winner = app(ReimbursementClaimWorkflow::class)->pay($fixture['claim'], $fixture['finance'], $data);
                } finally {
                    DB::setDefaultConnection('mysql');
                }
            });

            $retry = app(ReimbursementClaimWorkflow::class)->pay($fixture['claim'], $fixture['finance'], $data);

            $this->assertNotNull($winner);
            $this->assertSame($winner->id, $retry->id);
            $this->assertSame(1, DB::table('transactions')->where('reimbursement_payment_key', $paymentKey)->count());
            $this->assertSame(1, DB::table('cash_movements')->where('transaction_id', $winner->id)->where('kind', 'reimburse_pay')->count());
        } finally {
            $this->cleanupFixture($fixture);
        }
    }

    public function test_concurrent_retry_of_reimbursement_payment_correction_returns_existing_transaction(): void
    {
        $this->useIsolatedMysqlTestingDatabase();
        $fixture = $this->createFixture();
        $workflow = app(ReimbursementClaimWorkflow::class);
        $original = $workflow->pay($fixture['claim'], $fixture['finance'], $this->paymentData((string) Str::uuid7(), $fixture['account'], '25.00'));
        $paymentKey = (string) Str::uuid7();
        $data = $this->paymentData($paymentKey, $fixture['account'], '20.00') + ['reason' => 'Perbaikan nominal pembayaran.'];
        $winner = null;

        try {
            $this->runCompetingRequestAfterKeyMiss($paymentKey, function () use ($fixture, $original, $data, &$winner): void {
                DB::setDefaultConnection('mysql_reimbursement_race');
                try {
                    $winner = app(ReimbursementClaimWorkflow::class)->correctPayment($fixture['claim'], $original, $fixture['finance'], $data);
                } finally {
                    DB::setDefaultConnection('mysql');
                }
            });

            $retry = app(ReimbursementClaimWorkflow::class)->correctPayment($fixture['claim'], $original, $fixture['finance'], $data);

            $this->assertNotNull($winner);
            $this->assertSame($winner->id, $retry->id);
            $this->assertSame(1, DB::table('transactions')->where('reimbursement_payment_key', $paymentKey)->count());
            $this->assertSame(1, DB::table('cash_movements')->where('transaction_id', $original->id)->where('kind', 'reversal')->count());
        } finally {
            $this->cleanupFixture($fixture);
        }
    }

    private function useIsolatedMysqlTestingDatabase(): void
    {
        if (! app()->environment('testing')) {
            $this->markTestSkipped('Tes idempotency concurrency hanya dijalankan di environment testing.');
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Tes idempotency concurrency hanya dijalankan pada MySQL.');
        }

        $host = strtolower((string) DB::connection()->getConfig('host'));
        if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            $this->markTestSkipped('Tes idempotency concurrency hanya dijalankan pada MySQL lokal.');
        }

        if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_testing')) {
            $this->markTestSkipped('Tes idempotency concurrency memerlukan database khusus dengan suffix _testing.');
        }

        DB::setDefaultConnection('mysql');
        config(['database.connections.mysql_reimbursement_race' => config('database.connections.mysql')]);
        DB::purge('mysql_reimbursement_race');
        $this->seed(AccessControlSeeder::class);
    }

    /** @return array{claim: ReimbursementClaim, claimant: User, finance: User, account: CashAccount, opening_key: string, category_id: int} */
    private function createFixture(): array
    {
        $claimant = $this->userWithRole('driver');
        $finance = $this->userWithRole('keuangan_sarpras');
        $account = CashAccount::factory()->create();
        $openingKey = 'mysql-reimbursement-opening-'.Str::uuid7();
        CashMovement::create([
            'cash_account_id' => $account->id,
            'kind' => 'opening_balance',
            'direction' => 'in',
            'amount' => '1000.00',
            'idempotency_key' => $openingKey,
            'occurred_at' => now()->subDay(),
            'recorded_at' => now(),
            'created_by' => $finance->id,
        ]);
        $claim = ReimbursementClaim::create([
            'claimant_user_id' => $claimant->id,
            'status' => ReimbursementClaimStatus::Approved->value,
        ]);
        $submission = $claim->submissions()->create([
            'revision_number' => 1,
            'status' => ReimbursementClaimStatus::Approved->value,
            'submission_key' => (string) Str::uuid7(),
            'submitted_by' => $claimant->id,
            'submitted_at' => now(),
            'reviewed_by' => $finance->id,
            'reviewed_at' => now(),
        ]);
        $category = Category::factory()->create();
        ReimbursementClaimItem::create([
            'reimbursement_claim_submission_id' => $submission->id,
            'occurred_at' => now()->subHour(),
            'description' => 'Biaya operasional concurrency test',
            'category_id' => $category->id,
            'amount' => '100.00',
        ]);

        return [
            'claim' => $claim,
            'claimant' => $claimant,
            'finance' => $finance,
            'account' => $account,
            'opening_key' => $openingKey,
            'category_id' => $category->id,
        ];
    }

    private function runCompetingRequestAfterKeyMiss(string $paymentKey, callable $competingRequest): void
    {
        $hasRaced = false;
        DB::listen(function (QueryExecuted $query) use ($paymentKey, $competingRequest, &$hasRaced): void {
            if ($hasRaced || ! str_contains(strtolower($query->sql), 'reimbursement_payment_key')
                || ! in_array($paymentKey, $query->bindings, true)) {
                return;
            }

            $hasRaced = true;
            $competingRequest();
        });
    }

    /** @return array{payment_key: string, amount: string, occurred_at: string, cash_account_id: int} */
    private function paymentData(string $paymentKey, CashAccount $account, string $amount = '100.00'): array
    {
        return [
            'payment_key' => $paymentKey,
            'amount' => $amount,
            'occurred_at' => now()->format('Y-m-d\\TH:i'),
            'cash_account_id' => $account->id,
        ];
    }

    /** @param array{claim: ReimbursementClaim, claimant: User, finance: User, account: CashAccount, opening_key: string, category_id: int} $fixture */
    private function cleanupFixture(array $fixture): void
    {
        DB::setDefaultConnection('mysql');
        $claim = $fixture['claim'];
        $submissionIds = DB::table('reimbursement_claim_submissions')
            ->where('reimbursement_claim_id', $claim->id)->pluck('id');
        $transactionIds = DB::table('transactions')
            ->where('reimbursement_claim_id', $claim->id)->pluck('id');
        $itemIds = DB::table('reimbursement_claim_items')
            ->whereIn('reimbursement_claim_submission_id', $submissionIds)->pluck('id');

        DB::table('audit_logs')->where('subject_type', $claim->getMorphClass())->where('subject_id', $claim->id)->delete();
        DB::table('audit_logs')->where('subject_type', (new ReimbursementClaimSubmission)->getMorphClass())->whereIn('subject_id', $submissionIds)->delete();
        DB::table('audit_logs')->where('subject_type', (new Transaction)->getMorphClass())->whereIn('subject_id', $transactionIds)->delete();
        DB::table('transaction_revisions')->whereIn('transaction_id', $transactionIds)
            ->orWhereIn('replacement_transaction_id', $transactionIds)->delete();
        $movementIds = DB::table('cash_movements')->whereIn('transaction_id', $transactionIds)->pluck('id');
        DB::table('cash_movements')->whereIn('reversal_of_id', $movementIds)->delete();
        DB::table('cash_movements')->whereIn('id', $movementIds)->delete();
        DB::table('cash_movements')->where('idempotency_key', $fixture['opening_key'])->delete();
        $replacementIds = DB::table('transactions')->whereIn('id', $transactionIds)->whereNotNull('reversal_of_id')->pluck('id');
        DB::table('transactions')->whereIn('id', $replacementIds)->delete();
        DB::table('transactions')->whereIn('id', $transactionIds)->delete();
        DB::table('reimbursement_claim_attachments')->whereIn('reimbursement_claim_item_id', $itemIds)->delete();
        DB::table('reimbursement_claim_items')->whereIn('id', $itemIds)->delete();
        DB::table('reimbursement_claim_submissions')->whereIn('id', $submissionIds)->delete();
        DB::table('reimbursement_claims')->where('id', $claim->id)->delete();
        DB::table('categories')->where('id', $fixture['category_id'])->delete();
        DB::table('cash_accounts')->where('id', $fixture['account']->id)->delete();
        $fixture['claimant']->roles()->detach();
        $fixture['finance']->roles()->detach();
        $fixture['claimant']->delete();
        $fixture['finance']->delete();
        DB::purge('mysql_reimbursement_race');
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
