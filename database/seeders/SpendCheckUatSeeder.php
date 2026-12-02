<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\CashAccount;
use App\Models\CashMovement;
use App\Models\Category;
use App\Models\FundSource;
use App\Models\Role;
use App\Models\Subcategory;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SpendCheckUatSeeder extends Seeder
{
    public function run(): void
    {
        throw new \LogicException('Gunakan spendcheck:uat-reset agar target dan password UAT diverifikasi.');
    }

    public function runWithPassword(string $password): void
    {
        DB::transaction(function () use ($password): void {
            $this->call([AccessControlSeeder::class, MasterDataSeeder::class]);

            $accounts = [];
            foreach ([
                'petugas' => ['UAT Petugas Sarpras', 'petugas_sarpras'],
                'driver' => ['UAT Driver', 'driver'],
                'keuangan' => ['UAT Keuangan Sarpras', 'keuangan_sarpras'],
                'kepala' => ['UAT Kepala Sarpras', 'kepala_sarpras'],
                'divkeuangan' => ['UAT Divisi Keuangan', 'divisi_keuangan'],
                'admin' => ['UAT Admin System', 'admin_system'],
            ] as $key => [$name, $roleName]) {
                $user = User::query()->create([
                    'name' => $name,
                    'email' => 'uat.'.$key.'@uat.spendcheck.invalid',
                    'password' => $password,
                    'email_verified_at' => now(),
                    'is_active' => true,
                ]);
                $role = Role::query()->where('name', $roleName)->firstOrFail();
                $user->roles()->sync([$role->id]);
                $accounts[$key] = $user;
            }

            $category = Category::query()->create([
                'code' => 'UAT-OPS',
                'name' => 'UAT Operasional',
                'description' => 'Kategori sintetis untuk latihan UAT.',
                'is_active' => true,
            ]);
            Subcategory::query()->create([
                'category_id' => $category->id,
                'code' => 'UAT-OPS-ATK',
                'name' => 'UAT Alat Tulis',
                'description' => 'Subkategori sintetis untuk latihan UAT.',
                'is_active' => true,
            ]);
            Activity::query()->create([
                'code' => 'UAT-KEG-001',
                'name' => 'UAT Kegiatan Operasional',
                'description' => 'Kegiatan sintetis untuk latihan UAT.',
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'is_active' => true,
            ]);
            Vendor::query()->create([
                'name' => 'UAT Penyedia Contoh',
                'type' => 'Perusahaan',
                'contact' => 'Kontak UAT',
                'phone' => '0000000000',
                'address' => 'Data sintetis UAT',
                'is_active' => true,
            ]);
            FundSource::query()->create([
                'name' => 'UAT Dana Operasional',
                'description' => 'Sumber dana sintetis untuk latihan UAT.',
                'is_active' => true,
            ]);

            foreach ([
                ['name' => 'UAT Kas Tunai', 'type' => 'tunai'],
                ['name' => 'UAT Rekening Bank', 'type' => 'bank'],
            ] as $accountData) {
                $cashAccount = CashAccount::query()->create($accountData + [
                    'account_number' => null,
                    'bank_name' => null,
                    'is_active' => true,
                ]);
                CashMovement::query()->create([
                    'cash_account_id' => $cashAccount->id,
                    'kind' => 'opening_balance',
                    'direction' => 'in',
                    'amount' => '10000000.00',
                    'idempotency_key' => 'uat-opening-'.$cashAccount->id.'-'.Str::uuid(),
                    'occurred_at' => now()->startOfDay(),
                    'recorded_at' => now(),
                    'created_by' => $accounts['keuangan']->id,
                ]);
            }

            $this->command?->info('Fixture sintetis: 6 pengguna, 2 akun kas, saldo awal Rp10.000.000 per akun, 1 kategori, 1 subkategori, 1 kegiatan.');
        });
    }
}
