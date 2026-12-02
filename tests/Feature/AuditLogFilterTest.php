<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_admin_can_search_and_filter_audit_logs_by_module_and_date(): void
    {
        $admin = User::factory()->create(['name' => 'Humay Admin']);
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->createLog($admin, 'cash_recorded', 'cashflow', 'Kas masuk kasbon', '2026-11-12 09:00:00');
        $this->createLog($admin, 'user_created', 'users', 'Pengguna baru', '2026-11-12 10:00:00');
        $this->createLog($admin, 'cash_corrected', 'cashflow', 'Koreksi kas', '2026-11-20 09:00:00');

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', [
                'search' => 'Humay',
                'module' => 'cashflow',
                'from' => '2026-11-10',
                'to' => '2026-11-15',
            ]))
            ->assertOk()
            ->assertSee('cash_recorded')
            ->assertDontSee('user_created')
            ->assertDontSee('cash_corrected')
            ->assertSee('Filter audit log')
            ->assertSee('audit-logs-filter-form', false)
            ->assertSee('aria-label="Log audit aktivitas, tabel dapat digulir horizontal"', false);
    }

    public function test_audit_log_date_filter_rejects_end_date_before_start_date(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->actingAs($admin)
            ->from(route('admin.audit-logs.index'))
            ->get(route('admin.audit-logs.index', ['from' => '2026-11-20', 'to' => '2026-11-10']))
            ->assertRedirect(route('admin.audit-logs.index'))
            ->assertSessionHasErrors('to');
    }

    private function createLog(User $user, string $action, string $module, string $description, string $createdAt): void
    {
        AuditLog::query()->create([
            'user_id' => $user->id,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'created_at' => $createdAt,
        ]);
    }
}
