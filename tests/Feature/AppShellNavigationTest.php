<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppShellNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);
    }

    public function test_system_administrator_sees_settings_without_financial_actions(): void
    {
        $this->actingAs($this->userWithRole('admin_system'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('admin.users.index'))
            ->assertSee(route('admin.audit-logs.index'))
            ->assertDontSee(route('transactions.index'))
            ->assertDontSee(route('cashflow.index'))
            ->assertDontSee(route('transactions.create', ['type' => 'expense']));
    }

    public function test_dashboard_uses_shared_widgets_for_every_account_role(): void
    {
        $balanceClasses = null;

        foreach (['admin_system', 'petugas_sarpras', 'driver', 'keuangan_sarpras', 'kepala_sarpras', 'divisi_keuangan'] as $roleName) {
            $user = $this->userWithRole($roleName);
            $response = $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-dashboard-widget="activity-feed"', false);

            $visibility = $response->viewData('summary')['visibility'];
            $hasFinancialWidgets = $visibility['cashflow'] || $visibility['transactions'] || $visibility['advances'] || $visibility['reimbursements'];

            $document = new \DOMDocument;
            $previousLibxmlState = libxml_use_internal_errors(true);
            $document->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlState);
            $xpath = new \DOMXPath($document);

            $taskNode = $xpath->query('//*[@data-dashboard-widget="task-inbox"]')->item(0);
            $this->assertSame($visibility['task_inbox'], $taskNode !== null, "Task visibility should follow permissions for {$roleName}.");

            if ($taskNode !== null) {
                $expectedTaskWidth = $visibility['cashflow'] ? 'lg:col-span-5' : 'lg:col-span-6';
                $taskClasses = preg_split('/\s+/', $taskNode->attributes?->getNamedItem('class')?->nodeValue ?? '');
                $this->assertContains($expectedTaskWidth, $taskClasses);
            }

            $activityNode = $xpath->query('//*[@data-dashboard-widget="activity-feed"]')->item(0);
            $this->assertNotNull($activityNode, "The activity widget should be rendered for {$roleName}.");
            $expectedActivityWidth = $visibility['cashflow']
                ? 'lg:col-span-7'
                : ($hasFinancialWidgets && $visibility['task_inbox'] ? 'lg:col-span-12' : ($hasFinancialWidgets ? 'lg:col-span-6' : 'lg:col-span-12'));
            $activityClasses = preg_split('/\s+/', $activityNode->attributes?->getNamedItem('class')?->nodeValue ?? '');
            $this->assertContains($expectedActivityWidth, $activityClasses);

            if ($user->can('cashflow.view')) {
                $balanceNode = $xpath->query('//*[@data-dashboard-widget="balance"]')->item(0);
                $this->assertNotNull($balanceNode, "The balance widget should be rendered for {$roleName}.");
                $classes = preg_split('/\s+/', $balanceNode->attributes?->getNamedItem('class')?->nodeValue ?? '');
                $this->assertContains('lg:col-span-12', $classes);

                if ($balanceClasses !== null) {
                    $this->assertSame($balanceClasses, $classes, 'Balance widget geometry should be identical for roles with cashflow access.');
                }

                $balanceClasses = $classes;
            } else {
                $this->assertNull($xpath->query('//*[@data-dashboard-widget="balance"]')->item(0));
                $this->assertNull($xpath->query('//*[@data-dashboard-widget="account-list"]')->item(0));
            }

            $periodSummaryNode = $xpath->query('//*[@data-dashboard-widget="period-summary"]')->item(0);
            $this->assertSame($hasFinancialWidgets, $periodSummaryNode !== null, "Period summary visibility should follow permissions for {$roleName}.");

            if ($periodSummaryNode !== null) {
                $expectedRows = ($visibility['cashflow'] ? 2 : 0)
                    + (($visibility['transactions'] || $visibility['advances'] || $visibility['reimbursements']) ? 1 : 0)
                    + ($visibility['advances'] ? 1 : 0);
                $this->assertSame($expectedRows, $xpath->query('//*[@data-dashboard-widget="period-summary"]/dl/div')->length);
            }
        }
    }

    public function test_operational_roles_see_only_their_allowed_quick_actions(): void
    {
        $petugas = $this->actingAs($this->userWithRole('petugas_sarpras'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('operational-advances.index'))
            ->assertSee(route('transactions.index'))
            ->assertSee(route('transactions.create', ['type' => 'expense']))
            ->assertSee(route('operational-advances.create'))
            ->assertDontSee(route('transactions.create', ['type' => 'income']))
            ->assertDontSee(route('transactions.create', ['type' => 'transfer']));

        $petugas->assertSee(route('reports.financial'));

        $this->actingAs($this->userWithRole('driver'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('operational-advances.index'))
            ->assertSee(route('reports.financial'))
            ->assertSee(route('operational-advances.create'))
            ->assertDontSee(route('transactions.index'))
            ->assertDontSee(route('transactions.create', ['type' => 'expense']));
    }

    public function test_finance_role_sees_review_financial_navigation_and_all_quick_actions(): void
    {
        $this->actingAs($this->userWithRole('keuangan_sarpras'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('transactions.review-queue'))
            ->assertSee(route('transactions.index'))
            ->assertSee(route('operational-advances.index'))
            ->assertSee(route('cashflow.index'))
            ->assertSee(route('reports.financial'))
            ->assertSee(route('transactions.create', ['type' => 'expense']))
            ->assertSee(route('transactions.create', ['type' => 'income']))
            ->assertSee(route('transactions.create', ['type' => 'transfer']))
            ->assertSee(route('operational-advances.create'));
    }

    public function test_finance_role_mobile_navigation_keeps_primary_links_and_overflow_in_order(): void
    {
        $response = $this->actingAs($this->userWithRole('keuangan_sarpras'))
            ->get(route('dashboard'))
            ->assertOk();

        $document = new \DOMDocument;
        $previousLibxmlState = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);

        $xpath = new \DOMXPath($document);
        $primaryLabels = $xpath->query('//nav[@aria-label="Navigasi bawah"]/div/a/span[last()]');
        $quickAction = $xpath->query('//nav[@aria-label="Navigasi bawah"]/div/details[@data-mobile-quick-action]/summary');
        $overflowLabel = $xpath->query('//nav[@aria-label="Navigasi bawah"]/div/details[not(@data-mobile-quick-action)]/summary/span[last()]');
        $overflowLinks = $xpath->query('//nav[@aria-label="Navigasi bawah"]/div/details[not(@data-mobile-quick-action)]/div/a/span[last()]');

        $this->assertSame(['Beranda', 'Pemeriksaan', 'Transaksi', 'Bon'], array_map(
            static fn (\DOMNode $node): string => trim($node->textContent),
            iterator_to_array($primaryLabels),
        ));
        $this->assertSame('Tambah baru', $quickAction->item(0)?->attributes?->getNamedItem('aria-label')?->nodeValue);
        $this->assertSame('Lainnya', trim($overflowLabel->item(0)?->textContent ?? ''));
        $this->assertSame(['Reimburse', 'Arus kas', 'Laporan'], array_slice(array_map(
            static fn (\DOMNode $node): string => trim($node->textContent),
            iterator_to_array($overflowLinks),
        ), 0, 3));
    }

    public function test_read_only_finance_roles_do_not_receive_quick_actions(): void
    {
        foreach (['kepala_sarpras', 'divisi_keuangan'] as $roleName) {
            $this->actingAs($this->userWithRole($roleName))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee(route('transactions.index'))
                ->assertSee(route('cashflow.index'))
                ->assertSee(route('operational-advances.index'))
                ->assertSee(route('reports.financial'))
                ->assertDontSee(route('transactions.create', ['type' => 'expense']))
                ->assertDontSee(route('transactions.create', ['type' => 'income']))
                ->assertDontSee(route('transactions.create', ['type' => 'transfer']))
                ->assertDontSee(route('operational-advances.create'));
        }
    }

    public function test_navigation_uses_the_union_of_effective_permissions_for_multiple_roles(): void
    {
        $user = $this->userWithRole('driver');
        $user->roles()->attach(Role::query()->where('name', 'keuangan_sarpras')->firstOrFail());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('operational-advances.create'))
            ->assertSee(route('transactions.create', ['type' => 'income']))
            ->assertSee(route('transactions.review-queue'))
            ->assertSee(route('cashflow.index'));
    }

    public function test_master_data_navigation_marks_only_the_current_resource_as_active(): void
    {
        $response = $this->actingAs($this->userWithRole('keuangan_sarpras'))
            ->get(route('admin.master.index', ['resource' => 'categories']))
            ->assertOk();

        $document = new \DOMDocument;
        $previousLibxmlState = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlState);
        $activeMasterLinks = (new \DOMXPath($document))->query('//a[contains(@href, "/admin/master/") and @aria-current="page"]');
        $activeMasterPaths = [];

        foreach ($activeMasterLinks as $link) {
            $activeMasterPaths[] = parse_url($link->getAttribute('href'), PHP_URL_PATH);
        }

        $this->assertSame(['/admin/master/categories', '/admin/master/categories'], $activeMasterPaths);
    }

    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('name', $roleName)->firstOrFail());

        return $user;
    }
}
