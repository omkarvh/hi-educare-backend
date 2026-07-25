<?php

namespace Tests\Feature\Accounting;

use App\Http\Controllers\School\Accounting\AccountsDashboardController;
use App\Http\Controllers\School\Accounting\ChartOfAccountsController;
use App\Http\Controllers\School\Accounting\DayBookController;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\School;
use App\Models\User;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 3 — the accountant UX layer. Verifies the dashboard / chart-of-accounts /
 * day-book controllers produce the right views & data, and that the routes are
 * permission-gated.
 */
class AccountsModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'Acc UX User', 'email' => 'acc_ux_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);

        $this->actingAs($this->user);
        AccountGroupSeeder::seedForSchool($this->school->id);
    }

    public function test_dashboard_builds_expected_view_and_data(): void
    {
        $view = (new AccountsDashboardController())->index();

        $this->assertSame('school.accounts.dashboard', $view->getName());
        $data = $view->getData();
        $this->assertCount(12, $data['chartLabels']);
        $this->assertCount(12, $data['chartRevenue']);
        $this->assertIsNumeric($data['cashBankBalance']);
        $this->assertArrayHasKey('recentVouchers', $data);
    }

    public function test_guide_renders(): void
    {
        $this->assertSame('school.accounts.guide', (new AccountsDashboardController())->guide()->getName());
    }

    public function test_chart_of_accounts_lists_seeded_groups(): void
    {
        $view = (new ChartOfAccountsController())->index();
        $this->assertSame('school.accounts.chart-of-accounts', $view->getName());

        $roots = $view->getData()['roots'];
        $this->assertNotEmpty($roots);
        // The seeded system tree must include a "Current Assets" group.
        $this->assertTrue($roots->contains(fn ($g) => $g->name === 'Current Assets'));
    }

    public function test_day_book_lists_todays_postings_balanced(): void
    {
        // An income posts a balanced receipt voucher dated today.
        $head = IncomeHead::create(['name' => 'Day Book Probe ' . uniqid()]);
        Income::create([
            'income_head_id' => $head->id, 'name' => 'Probe', 'date' => now()->toDateString(), 'amount' => 700,
        ]);

        $request = Request::create('/', 'GET', ['from' => now()->toDateString(), 'to' => now()->toDateString()]);
        $request->setUserResolver(fn () => $this->user);

        $view = (new DayBookController())->index($request);
        $this->assertSame('school.accounts.day-book', $view->getName());

        $data = $view->getData();
        $this->assertGreaterThanOrEqual(2, $data['lines']->count(), 'Income posts at least two ledger lines.');
        // A full day of postings is internally balanced.
        $this->assertEqualsWithDelta($data['totalDebit'], $data['totalCredit'], 0.01);
    }

    public function test_accounting_routes_are_permission_gated(): void
    {
        $routes = app('router')->getRoutes();

        $cases = [
            'school.accounting.dashboard'             => 'permission:accounting.dashboard.view',
            'school.accounting.day-book.index'        => 'permission:accounting.day_book.view',
            'school.accounting.chart-of-accounts.index' => 'permission:accounting.chart_of_accounts.view',
        ];

        foreach ($cases as $name => $middleware) {
            $route = $routes->getByName($name);
            $this->assertNotNull($route, "Route {$name} should be registered.");
            $this->assertContains($middleware, $route->gatherMiddleware());
        }
    }

    public function test_permissions_exist_and_admin_role_has_them(): void
    {
        $this->assertNotNull(Permission::where('name', 'accounting.dashboard.view')->first());

        $admin = Role::where('name', 'school_admin')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasPermissionTo('accounting.dashboard.view'));
        $this->assertTrue($admin->hasPermissionTo('accounting.tally_export.manage'));
    }
}
