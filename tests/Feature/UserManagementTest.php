<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_user_without_permission_receives_forbidden_response(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_user_with_permission_can_view_users(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Cari nama atau email')
            ->assertSee('Buka filter pengguna', false)
            ->assertSee('Filter pengguna')
            ->assertSee('data-popover-backdrop', false)
            ->assertSee('Semua unit')
            ->assertSee('Semua role')
            ->assertSee('Semua status')
            ->assertSee('min-h-11 w-full rounded-xl border border-slate-300', false)
            ->assertSee('xl:hidden', false)
            ->assertSee('mt-4 grid grid-cols-1 gap-3 border-t border-slate-100 pt-3 sm:grid-cols-2', false)
            ->assertSee('xl:block', false)
            ->assertSee('aria-label="Daftar pengguna, tabel dapat digulir horizontal"', false);
    }

    public function test_user_search_empty_state_explains_filter_and_offers_a_reset(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'no-such-user', 'status' => 'inactive']))
            ->assertOk()
            ->assertSee('Tidak ada pengguna yang cocok dengan pencarian atau filter.')
            ->assertSee('Hapus pencarian dan filter')
            ->assertSee('href="'.route('admin.users.index').'"', false);
    }

    public function test_user_search_and_status_filter_are_preserved_in_pagination_links(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        foreach (range(1, 16) as $number) {
            User::factory()->create([
                'name' => 'Pagination User '.$number,
                'email' => 'pagination-user-'.$number.'@example.test',
                'is_active' => true,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Pagination User', 'status' => 'active']))
            ->assertOk()
            ->assertSee('page=2', false)
            ->assertSee('search=Pagination', false)
            ->assertSee('status=active', false);
    }

    public function test_user_can_have_multiple_roles(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('name', ['driver', 'petugas_sarpras'])->get());
        $this->assertCount(2, $user->fresh()->roles);
    }

    public function test_administrator_can_create_a_user_with_a_hashed_password(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'New Employee', 'email' => 'new@example.test', 'password' => 'A strong pass 123', 'password_confirmation' => 'A strong pass 123'])
            ->assertRedirect();
        $created = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertTrue(password_verify('A strong pass 123', $created->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user_created']);
    }

    public function test_user_form_connects_validation_errors_to_their_fields(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->actingAs($admin)
            ->followingRedirects()
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertOk()
            ->assertSee('aria-describedby="user-name-error"', false)
            ->assertSee('aria-describedby="user-email-error"', false)
            ->assertSee('id="user-password-error" role="alert"', false);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $existing = User::factory()->create();
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Duplicate', 'email' => $existing->email, 'password' => 'A strong pass 123', 'password_confirmation' => 'A strong pass 123'])->assertSessionHasErrors('email');
    }

    public function test_user_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $this->actingAs($admin)->patch(route('admin.users.status.update', $admin), ['is_active' => false])->assertStatus(422);
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_last_active_administrator_cannot_be_deactivated_or_unassigned(): void
    {
        $admin = User::factory()->create();
        $adminRole = Role::where('name', 'admin_system')->firstOrFail();
        $admin->roles()->attach($adminRole);
        $operator = User::factory()->create();
        $operatorRole = Role::where('name', 'driver')->firstOrFail();
        $operatorRole->permissions()->attach($adminRole->permissions()->whereIn('permissions.name', ['users.deactivate', 'roles.assign'])->get());
        $operator->roles()->attach($operatorRole);

        $this->actingAs($operator)->patch(route('admin.users.status.update', $admin), ['is_active' => false])->assertStatus(422);
        $this->patch(route('admin.users.roles.update', $admin), ['role_ids' => []])->assertStatus(422);
        $this->assertTrue($admin->fresh()->hasRole('admin_system'));
    }

    public function test_role_changes_are_audited(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $target = User::factory()->create();
        $driver = Role::where('name', 'driver')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.users.roles.update', $target), ['role_ids' => [$driver->id]])->assertRedirect();
        $this->assertTrue($target->fresh()->hasRole('driver'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'roles_changed', 'subject_id' => $target->id]);
    }

    public function test_authorized_user_can_view_user_detail_and_management_pages(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $target = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertSee('data-password-match-message', false)
            ->assertSee('data-password-visibility-toggle', false);
        $this->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('data-password-length-message', false)
            ->assertSee('data-password-match-message', false)
            ->assertSee('data-password-visibility-toggle', false);
        $this->get(route('admin.departments.index'))
            ->assertOk()
            ->assertSee('Belum ada unit kerja.')
            ->assertSee('xl:hidden', false)
            ->assertSee('xl:block', false)
            ->assertSee('aria-label="Daftar unit kerja, tabel dapat digulir horizontal"', false);
        $this->get(route('admin.departments.create'))->assertOk();
        $this->get(route('admin.audit-logs.index'))->assertOk();
    }

    public function test_department_can_be_created_and_audited(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->actingAs($admin)->post(route('admin.departments.store'), ['code' => 'OPS', 'name' => 'Operasional', 'description' => 'Unit operasional'])
            ->assertRedirect(route('admin.departments.index'));

        $this->assertDatabaseHas('departments', ['code' => 'OPS', 'is_active' => true]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'department_created']);
    }

    public function test_department_list_shows_status_and_management_actions_in_responsive_cards(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $department = Department::create(['code' => 'OPS', 'name' => 'Operasional Sarpras', 'is_active' => false]);

        $this->actingAs($admin)
            ->get(route('admin.departments.index'))
            ->assertOk()
            ->assertSee('Operasional Sarpras')
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan')
            ->assertSee(route('admin.departments.edit', $department));
    }

    public function test_department_search_matches_code_and_shows_a_clear_action_for_the_query(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        Department::create(['code' => 'OPS', 'name' => 'Operasional Sarpras', 'is_active' => true]);
        Department::create(['code' => 'KEU', 'name' => 'Unit Tidak Sesuai', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.departments.index', ['search' => ' OPS ']))
            ->assertOk()
            ->assertSee('Operasional Sarpras')
            ->assertDontSee('Unit Tidak Sesuai')
            ->assertSee('value="OPS"', false)
            ->assertSee('Hapus');
    }

    public function test_department_form_connects_validation_errors_to_their_fields(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());

        $this->followingRedirects()
            ->actingAs($admin)
            ->from(route('admin.departments.create'))
            ->post(route('admin.departments.store'), ['code' => 'OPS', 'name' => '', 'description' => ''])
            ->assertOk()
            ->assertSee('aria-describedby="department-name-error"', false)
            ->assertSee('id="department-name-error" role="alert"', false);
    }

    public function test_admin_password_reset_hashes_password_and_does_not_audit_it(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $target = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.password.update', $target), ['password' => 'New secure password 123', 'password_confirmation' => 'New secure password 123'])->assertRedirect();

        $this->assertTrue(password_verify('New secure password 123', $target->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'password_reset']);
        $this->assertDatabaseMissing('audit_logs', ['new_values->password' => 'New secure password 123']);
    }

    public function test_admin_password_reset_validation_is_visible_and_does_not_repopulate_secret_fields(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('name', 'admin_system')->firstOrFail());
        $target = User::factory()->create();
        $plainTextPassword = 'short-insecure-password';

        $this->actingAs($admin)
            ->from(route('admin.users.show', $target))
            ->followingRedirects()
            ->put(route('admin.users.password.update', $target), [
                'password' => $plainTextPassword,
                'password_confirmation' => 'different-password',
            ])
            ->assertOk()
            ->assertSee('id="reset-user-password-error" role="alert"', false)
            ->assertSee('aria-describedby="reset-user-password-length-help reset-user-password-error"', false)
            ->assertSee('aria-describedby="reset-user-password-match-help reset-user-password-error"', false)
            ->assertSee('border-danger focus:border-danger focus:ring-danger', false)
            ->assertDontSee($plainTextPassword);
    }
}
