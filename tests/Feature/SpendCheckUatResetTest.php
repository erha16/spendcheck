<?php

namespace Tests\Feature;

use App\Models\CashAccount;
use App\Models\User;
use Database\Seeders\SpendCheckUatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpendCheckUatResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_seed_creates_synthetic_accounts_for_each_role_and_opening_balances(): void
    {
        $password = Str::random(32);
        app(SpendCheckUatSeeder::class)->runWithPassword($password);

        $this->assertSame(6, User::query()->where('email', 'like', 'uat.%@uat.spendcheck.invalid')->count());
        foreach ([
            'uat.petugas@uat.spendcheck.invalid' => 'petugas_sarpras',
            'uat.driver@uat.spendcheck.invalid' => 'driver',
            'uat.keuangan@uat.spendcheck.invalid' => 'keuangan_sarpras',
            'uat.kepala@uat.spendcheck.invalid' => 'kepala_sarpras',
            'uat.divkeuangan@uat.spendcheck.invalid' => 'divisi_keuangan',
            'uat.admin@uat.spendcheck.invalid' => 'admin_system',
        ] as $email => $role) {
            $this->assertTrue(User::query()->where('email', $email)->firstOrFail()->hasRole($role));
        }

        $this->assertTrue(Hash::check($password, User::query()->where('email', 'uat.driver@uat.spendcheck.invalid')->firstOrFail()->password));
        $this->assertTrue(User::query()->where('email', 'uat.petugas@uat.spendcheck.invalid')->firstOrFail()->can('transactions.expense.create'));
        $this->assertTrue(User::query()->where('email', 'uat.driver@uat.spendcheck.invalid')->firstOrFail()->can('operational_advances.submit'));
        $this->assertTrue(User::query()->where('email', 'uat.keuangan@uat.spendcheck.invalid')->firstOrFail()->can('transactions.post'));
        $this->assertTrue(User::query()->where('email', 'uat.kepala@uat.spendcheck.invalid')->firstOrFail()->can('cashflow.view'));
        $this->assertTrue(User::query()->where('email', 'uat.divkeuangan@uat.spendcheck.invalid')->firstOrFail()->can('operational_advances.report'));
        $this->assertFalse(User::query()->where('email', 'uat.admin@uat.spendcheck.invalid')->firstOrFail()->can('transactions.post'));
        $this->assertFalse(User::query()->where('email', 'uat.divkeuangan@uat.spendcheck.invalid')->firstOrFail()->can('transactions.post'));

        $accounts = CashAccount::query()->orderBy('name')->get();
        $this->assertCount(2, $accounts);
        $this->assertSame(['10000000.00', '10000000.00'], $accounts->map(fn (CashAccount $account): string => $account->ledgerBalance())->all());
        $this->assertDatabaseCount('cash_movements', 2);
    }

    public function test_reset_command_refuses_a_regular_testing_database_without_mutating_it(): void
    {
        $existingUser = User::factory()->create(['email' => 'keep-me@example.test']);
        config(['database.connections.uat_guard' => [
            'driver' => 'mysql',
            'database' => 'spendcheck_testing',
            'host' => '127.0.0.1',
            'username' => 'not-used',
            'password' => '',
        ]]);
        DB::purge('uat_guard');

        $this->artisan('spendcheck:uat-reset', [
            '--database' => 'uat_guard',
            '--confirm-database' => 'spendcheck_testing',
        ])->assertFailed();

        $this->assertDatabaseHas('users', ['id' => $existingUser->id]);
    }

    public function test_reset_command_refuses_production_even_for_a_uat_named_database(): void
    {
        config(['app.env' => 'production']);
        config(['database.connections.uat_guard' => [
            'driver' => 'mysql',
            'database' => 'spendcheck_uat_testing',
            'host' => '127.0.0.1',
            'username' => 'not-used',
            'password' => '',
        ]]);
        DB::purge('uat_guard');

        $this->artisan('spendcheck:uat-reset', [
            '--database' => 'uat_guard',
            '--confirm-database' => 'spendcheck_uat_testing',
        ])->assertFailed();
    }
}
