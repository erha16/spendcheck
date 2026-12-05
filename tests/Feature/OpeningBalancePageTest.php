<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\OpeningBalanceRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningBalancePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_cashflow_readers_can_view_opening_balance_history_but_only_proposers_see_the_form(): void
    {
        $financeUser = $this->userWithRole('keuangan_sarpras');
        $readOnlyUser = $this->userWithRole('divisi_keuangan');
        $account = CashAccount::factory()->create();
        OpeningBalanceRequest::factory()->create([
            'cash_account_id' => $account->id,
            'proposed_by' => $financeUser->id,
            'reason' => 'Saldo yang diajukan untuk awal periode.',
        ]);

        $this->actingAs($financeUser)
            ->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('Ajukan saldo awal')
            ->assertSee('Riwayat usulan')
            ->assertSee('Saldo yang diajukan untuk awal periode.')
            ->assertSee('Menunggu pemeriksaan');

        $this->actingAs($readOnlyUser)
            ->get(route('opening-balances.index'))
            ->assertOk()
            ->assertDontSee('Ajukan saldo awal')
            ->assertDontSee('Setujui saldo awal')
            ->assertSee('Riwayat usulan');
    }

    public function test_proposal_page_submission_stays_pending_without_changing_ledger(): void
    {
        $financeUser = $this->userWithRole('keuangan_sarpras');
        $account = CashAccount::factory()->create();

        $this->actingAs($financeUser)
            ->post(route('opening-balances.store'), [
                'cash_account_id' => $account->id,
                'amount' => '250000.75',
                'effective_at' => '2026-01-01T00:00',
                'reason' => 'Saldo kas per awal periode.',
            ])
            ->assertRedirect(route('opening-balances.index'))
            ->assertSessionHas('status', 'Usulan saldo awal telah diajukan untuk diperiksa.');

        $request = OpeningBalanceRequest::query()->sole();
        $this->assertSame('pending', $request->status);
        $this->assertSame('250000.75', $request->amount);
        $this->assertDatabaseCount('cash_movements', 0);
        $this->assertSame('0.00', $account->fresh()->ledgerBalance());
    }

    public function test_approval_from_page_creates_only_the_approved_ledger_movement(): void
    {
        $financeUser = $this->userWithRole('keuangan_sarpras');
        $headUser = $this->userWithRole('kepala_sarpras');
        $account = CashAccount::factory()->create();
        $request = OpeningBalanceRequest::factory()->create([
            'cash_account_id' => $account->id,
            'amount' => '900.10',
            'proposed_by' => $financeUser->id,
        ]);

        $this->actingAs($headUser)
            ->post(route('opening-balances.review', $request->public_id), [
                'decision' => 'approved',
                'review_notes' => 'Saldo diverifikasi.',
            ])
            ->assertRedirect(route('opening-balances.index'))
            ->assertSessionHas('status', 'Usulan disetujui dan saldo awal tercatat pada ledger.');

        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame('Saldo diverifikasi.', $request->fresh()->review_notes);
        $this->assertSame('900.10', $account->fresh()->ledgerBalance());
        $this->assertDatabaseCount('cash_movements', 1);
        $this->assertDatabaseHas('cash_movements', [
            'opening_balance_request_id' => $request->id,
            'kind' => 'opening_balance',
            'direction' => 'in',
            'amount' => '900.10',
        ]);
    }

    public function test_rejection_and_self_review_do_not_create_a_ledger_movement(): void
    {
        $financeUser = $this->userWithRole('keuangan_sarpras');
        $headUser = $this->userWithRole('kepala_sarpras');
        $account = CashAccount::factory()->create();
        $request = OpeningBalanceRequest::factory()->create([
            'cash_account_id' => $account->id,
            'proposed_by' => $financeUser->id,
        ]);

        $this->actingAs($headUser)
            ->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('Tolak usulan');

        $this->post(route('opening-balances.review', $request->public_id), [
            'decision' => 'rejected',
            'review_notes' => 'Referensi belum cukup.',
        ])->assertRedirect(route('opening-balances.index'));

        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertDatabaseCount('cash_movements', 0);

        $ownRequest = OpeningBalanceRequest::factory()->create([
            'cash_account_id' => $account->id,
            'proposed_by' => $headUser->id,
        ]);
        $this->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('Anda mengajukan usulan ini dan tidak dapat meninjaunya sendiri.');

        $this->post(route('opening-balances.review', $ownRequest->public_id), ['decision' => 'approved'])
            ->assertSessionHasErrors('reviewer');
        $this->assertSame('pending', $ownRequest->fresh()->status);
        $this->assertDatabaseCount('cash_movements', 0);
    }

    public function test_roles_without_cashflow_permission_cannot_open_the_page_or_submit_a_proposal(): void
    {
        $adminUser = $this->userWithRole('admin_system');
        $account = CashAccount::factory()->create();

        $this->actingAs($adminUser)->get(route('opening-balances.index'))->assertForbidden();
        $this->post(route('opening-balances.store'), [
            'cash_account_id' => $account->id,
            'amount' => '100.00',
            'effective_at' => '2026-01-01T00:00',
            'reason' => 'Saldo awal.',
        ])->assertForbidden();

        $this->assertDatabaseCount('opening_balance_requests', 0);
        $this->assertDatabaseCount('cash_movements', 0);
    }

    private function userWithRole(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->whereIn('name', $roles)->get());

        return $user;
    }
}
