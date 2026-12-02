<?php

namespace App\Console\Commands;

use Database\Seeders\SpendCheckUatSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

#[Signature('spendcheck:uat-reset {--database= : Nama koneksi database yang akan direset} {--confirm-database= : Ketik nama database UAT dengan tepat}')]
#[Description('Reset database UAT khusus SpendCheck dan isi ulang data sintetis.')]
class ResetSpendCheckUatCommand extends Command
{
    public function handle(): int
    {
        if (config('app.env') === 'production') {
            $this->error('Reset UAT ditolak pada environment production.');

            return self::FAILURE;
        }

        $connectionName = (string) $this->option('database');
        if ($connectionName === '') {
            $this->error('Tentukan --database dengan koneksi UAT yang akan dipakai.');

            return self::FAILURE;
        }

        try {
            $connection = DB::connection($connectionName);
            $databaseName = (string) $connection->getDatabaseName();
        } catch (\Throwable) {
            $this->error('Koneksi database UAT tidak tersedia.');

            return self::FAILURE;
        }

        if ($connection->getDriverName() !== 'mysql'
            || ! preg_match('/^spendcheck_uat(?:_[a-z0-9]+)*_testing$/', $databaseName)) {
            $this->error('Reset hanya diizinkan untuk MySQL dengan nama database spendcheck_uat..._testing.');

            return self::FAILURE;
        }

        if (! hash_equals($databaseName, (string) $this->option('confirm-database'))) {
            $this->error('Nilai --confirm-database harus sama persis dengan nama database UAT.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Reset UAT memerlukan terminal interaktif untuk memasukkan password bersama secara tersembunyi.');

            return self::FAILURE;
        }

        $password = $this->secret('Password sementara untuk keenam akun UAT (minimal 12 karakter)');
        if (! is_string($password) || mb_strlen($password) < 12) {
            $this->error('Password UAT harus terdiri dari minimal 12 karakter.');

            return self::FAILURE;
        }

        DB::setDefaultConnection($connectionName);
        config(['database.default' => $connectionName]);

        if (! $this->removeUatAttachmentDirectories()) {
            $this->error('File bukti UAT tidak dapat dibersihkan; reset database dihentikan.');

            return self::FAILURE;
        }

        if (Artisan::call('migrate:fresh', ['--database' => $connectionName, '--force' => true]) !== self::SUCCESS) {
            $this->error('Migrasi ulang database UAT gagal. Database hanya boleh berisi data UAT sintetis.');

            return self::FAILURE;
        }

        app(SpendCheckUatSeeder::class)->runWithPassword($password);

        $this->info('Database UAT berhasil direset dan diisi dengan dataset sintetis.');
        $this->line('Target: '.$databaseName);
        $this->line('Akun: uat.petugas, uat.driver, uat.keuangan, uat.kepala, uat.divkeuangan, uat.admin @uat.spendcheck.invalid');
        $this->line('Password bersama tidak ditampilkan. Gunakan password yang baru dimasukkan untuk sesi UAT ini.');

        return self::SUCCESS;
    }

    private function removeUatAttachmentDirectories(): bool
    {
        if (! Schema::hasTable('users')) {
            return true;
        }

        $userIds = DB::table('users')
            ->where('email', 'like', 'uat.%@uat.spendcheck.invalid')
            ->pluck('id');
        $directories = [];

        if ($userIds->isNotEmpty() && Schema::hasTable('transactions')) {
            foreach (DB::table('transactions')->whereIn('created_by', $userIds)->pluck('public_id') as $publicId) {
                if (is_string($publicId) && preg_match('/^[0-9a-f-]{36}$/i', $publicId)) {
                    $directories[] = 'transactions/'.$publicId;
                }
            }
        }

        if ($userIds->isNotEmpty() && Schema::hasTable('operational_advances')) {
            foreach (DB::table('operational_advances')
                ->whereIn('requester_user_id', $userIds)
                ->orWhereIn('responsible_user_id', $userIds)
                ->orWhereIn('created_by', $userIds)
                ->pluck('public_id') as $publicId) {
                if (is_string($publicId) && preg_match('/^[0-9a-f-]{36}$/i', $publicId)) {
                    $directories[] = 'operational-advances/'.$publicId;
                }
            }
        }

        $storage = Storage::disk('local');
        foreach (array_unique($directories) as $directory) {
            if ($storage->directoryExists($directory) && ! $storage->deleteDirectory($directory)) {
                return false;
            }
        }

        return true;
    }
}
