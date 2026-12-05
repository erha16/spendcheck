<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\ReimbursementClaim;
use App\Models\ReimbursementClaimItem;
use App\Models\ReimbursementClaimStatus;
use App\Models\Role;
use App\Models\User;
use App\Services\ReimbursementClaimWorkflow;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReimbursementClaimWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $claimant;

    private User $finance;

    private ReimbursementClaim $claim;

    private CashAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);

        $this->claimant = $this->userWithRole('driver');
        $this->finance = $this->userWithRole('keuangan_sarpras');
        $this->account = CashAccount::factory()->create();
        CashMovement::create([
            'cash_account_id' => $this->account->id,
            'kind' => 'opening_balance',
            'direction' => 'in',
            'amount' => '1000.00',
            'idempotency_key' => 'reimbursement-test-opening-'.Str::uuid7(),
            'occurred_at' => now()->subDay(),
            'recorded_at' => now(),
            'created_by' => $this->finance->id,
        ]);
        $this->claim = $this->approvedClaim('100.00');
    }

    public function test_retrying_a_reimbursement_payment_key_returns_the_existing_transaction(): void
    {
        $paymentKey = (string) Str::uuid7();
        $data = $this->paymentData($paymentKey, '25.00');
        $workflow = app(ReimbursementClaimWorkflow::class);

        $payment = $workflow->pay($this->claim, $this->finance, $data);
        $retry = $workflow->pay($this->claim, $this->finance, $data);

        $this->assertSame($payment->id, $retry->id);
        $this->assertSame(1, $this->claim->payments()->where('reimbursement_payment_key', $paymentKey)->count());
        $this->assertSame(1, $payment->movements()->where('kind', 'reimburse_pay')->count());
    }

    public function test_retrying_a_reimbursement_payment_correction_key_returns_the_existing_transaction(): void
    {
        $workflow = app(ReimbursementClaimWorkflow::class);
        $payment = $workflow->pay($this->claim, $this->finance, $this->paymentData((string) Str::uuid7(), '25.00'));
        $correctionKey = (string) Str::uuid7();
        $data = $this->paymentData($correctionKey, '20.00') + ['reason' => 'Perbaikan nominal pembayaran.'];

        $replacement = $workflow->correctPayment($this->claim, $payment, $this->finance, $data);
        $retry = $workflow->correctPayment($this->claim, $payment, $this->finance, $data);

        $this->assertSame($replacement->id, $retry->id);
        $this->assertSame(1, $this->claim->payments()->where('reimbursement_payment_key', $correctionKey)->count());
        $this->assertSame(1, $payment->movements()->where('kind', 'reversal')->count());
    }

    public function test_payment_retry_does_not_return_a_correction_transaction_for_the_same_key(): void
    {
        $workflow = app(ReimbursementClaimWorkflow::class);
        $payment = $workflow->pay($this->claim, $this->finance, $this->paymentData((string) Str::uuid7(), '25.00'));
        $correctionKey = (string) Str::uuid7();
        $workflow->correctPayment($this->claim, $payment, $this->finance, $this->paymentData($correctionKey, '20.00') + [
            'reason' => 'Perbaikan nominal pembayaran.',
        ]);

        try {
            $workflow->pay($this->claim, $this->finance, $this->paymentData($correctionKey, '20.00'));
            $this->fail('A payment retry must not return a correction transaction.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('payment_key', $exception->errors());
        }
    }

    private function approvedClaim(string $amount): ReimbursementClaim
    {
        $claim = ReimbursementClaim::create([
            'claimant_user_id' => $this->claimant->id,
            'status' => ReimbursementClaimStatus::Approved->value,
        ]);
        $submission = $claim->submissions()->create([
            'revision_number' => 1,
            'status' => ReimbursementClaimStatus::Approved->value,
            'submission_key' => (string) Str::uuid7(),
            'submitted_by' => $this->claimant->id,
            'submitted_at' => now(),
            'reviewed_by' => $this->finance->id,
            'reviewed_at' => now(),
        ]);
        ReimbursementClaimItem::create([
            'reimbursement_claim_submission_id' => $submission->id,
            'occurred_at' => now()->subHour(),
            'description' => 'Biaya operasional uji',
            'category_id' => Category::factory()->create()->id,
            'amount' => $amount,
        ]);

        return $claim;
    }

    /** @return array{payment_key: string, amount: string, occurred_at: string, cash_account_id: int} */
    private function paymentData(string $paymentKey, string $amount): array
    {
        return [
            'payment_key' => $paymentKey,
            'amount' => $amount,
            'occurred_at' => now()->format('Y-m-d\\TH:i'),
            'cash_account_id' => $this->account->id,
        ];
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
