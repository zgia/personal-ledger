<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CategoryService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::create(2026, 12, 17, 12, 0, 0));
        $this->user = User::factory()->create();
        app(CategoryService::class)->createDefaultsFor($this->user);
        $this->category = $this->user->categories()->firstOrFail();
    }

    public function test_dashboard_uses_only_authenticated_user_data(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 1000,
            'occurred_on' => '2026-12-01',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 500,
            'occurred_on' => '2026-12-17',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 99999,
            'occurred_on' => '2026-11-30',
        ]);
        Transaction::factory()->create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
            'amount' => 88888,
            'occurred_on' => '2026-12-17',
        ]);

        $this->actingAs($this->user)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('summary.monthTotal', 1500)
                ->where('summary.todayTotal', 500)
                ->where('summary.monthCount', 2)
                ->where('summary.dailyAverage', 88)
                ->has('dailyTrend', 31)
                ->where('dailyTrend.16.total', 500));
    }

    public function test_monthly_statistics_include_comparison_and_breakdowns(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'amount' => 2000,
            'occurred_on' => '2026-12-10',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'amount' => 1000,
            'occurred_on' => '2026-11-10',
        ]);

        $this->actingAs($this->user)
            ->get('/statistics?preset=this_month')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('statistics/Index')
                ->where('summary.total', 2000)
                ->where('summary.days', 31)
                ->where('summary.spendingDays', 1)
                ->where('summary.averagePerDay', 2000)
                ->where('comparison.previous', 1000)
                ->where('categoryBreakdown.0.total', 2000)
                ->where('projectBreakdown.0.project', 'AH超市'));
    }

    public function test_yearly_trends_skip_only_periods_before_the_ledger_started(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 501,
            'occurred_on' => '2026-08-21',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 1200,
            'occurred_on' => '2026-08-21',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 800,
            'occurred_on' => '2026-12-15',
        ]);

        $this->actingAs($this->user)
            ->get('/statistics?preset=this_year')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 2501)
                ->where('summary.spendingDays', 2)
                ->where('summary.averagePerDay', 1251)
                ->where('summary.days', 365)
                ->has('dailyTrend', 133)
                ->where('dailyTrend.0.date', '2026-08-21')
                ->where('dailyTrend.0.total', 1701)
                ->where('dailyTrend.1.total', 0)
                ->where('dailyTrend.132.date', '2026-12-31')
                ->has('weeklyTrend', 20)
                ->where('weeklyTrend.0.week', 34)
                ->where('weeklyTrend.0.from', '2026-08-17')
                ->where('weeklyTrend.0.to', '2026-08-23')
                ->where('weeklyTrend.0.total', 1701)
                ->where('weeklyTrend.1.total', 0)
                ->where('weeklyTrend.19.week', 53)
                ->has('monthlyTrend', 5)
                ->where('monthlyTrend.0.month', '2026-08')
                ->where('monthlyTrend.0.from', '2026-08-01')
                ->where('monthlyTrend.0.to', '2026-08-31')
                ->where('monthlyTrend.0.total', 1701)
                ->where('monthlyTrend.0.count', 2)
                ->where('monthlyTrend.1.total', 0)
                ->where('monthlyTrend.4.month', '2026-12')
                ->where('monthlyTrend.4.total', 800));

        $this->actingAs($this->user)
            ->get('/statistics?preset=custom&from=2026-10-01&to=2026-12-31')
            ->assertInertia(fn (Assert $page) => $page
                ->where('weeklyTrend.0.from', '2026-10-01')
                ->where('weeklyTrend.0.week', 40)
                ->where('weeklyTrend.0.total', 0)
                ->has('monthlyTrend', 3)
                ->where('monthlyTrend.0.month', '2026-10')
                ->where('monthlyTrend.0.total', 0)
                ->where('monthlyTrend.2.total', 800));
    }

    public function test_annual_trends_start_at_the_year_boundary_if_the_ledger_is_older(): void
    {
        foreach (['2025-12-31', '2026-03-15'] as $date) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category_id' => $this->category->id,
                'amount' => 100,
                'occurred_on' => $date,
            ]);
        }

        $this->actingAs($this->user)->get('/statistics?preset=last_year')
            ->assertInertia(fn (Assert $page) => $page
                ->has('dailyTrend', 1)
                ->where('dailyTrend.0.date', '2025-12-31')
                ->has('weeklyTrend', 1)
                ->has('monthlyTrend', 1));

        $this->get('/statistics?preset=this_year')
            ->assertInertia(fn (Assert $page) => $page
                ->where('dailyTrend.0.date', '2026-01-01')
                ->where('dailyTrend.0.total', 0)
                ->where('weeklyTrend.0.from', '2026-01-01')
                ->where('monthlyTrend.0.month', '2026-01')
                ->where('comparison.previous', 100));
    }

    public function test_all_time_starts_at_first_expense_and_keeps_months_in_different_years_separate(): void
    {
        foreach (['2025-12-31', '2026-12-01', '2026-12-17'] as $date) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category_id' => $this->category->id,
                'amount' => 100,
                'occurred_on' => $date,
            ]);
        }

        $this->actingAs($this->user)
            ->get('/statistics?preset=all')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.spendingDays', 3)
                ->where('summary.averagePerDay', 100)
                ->has('monthlyTrend', 13)
                ->where('monthlyTrend.0.month', '2025-12')
                ->where('monthlyTrend.0.total', 100)
                ->where('monthlyTrend.1.month', '2026-01')
                ->where('monthlyTrend.1.total', 0)
                ->where('monthlyTrend.12.month', '2026-12')
                ->where('monthlyTrend.12.total', 200));
    }

    public function test_month_title_targets_the_full_calendar_month_even_in_a_partial_range(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'occurred_on' => '2024-02-15',
        ]);

        $this->actingAs($this->user)->get('/statistics?preset=custom&from=2024-02-12&to=2024-02-18')
            ->assertInertia(fn (Assert $page) => $page
                ->where('monthlyTrend.0.from', '2024-02-01')
                ->where('monthlyTrend.0.to', '2024-02-29')
                ->where('weeklyTrend.0.from', '2024-02-12')
                ->where('weeklyTrend.0.to', '2024-02-18'));
    }

    public function test_empty_range_has_no_spending_days_and_zero_average(): void
    {
        $this->actingAs($this->user)
            ->get('/statistics?preset=last_year')
            ->assertInertia(fn (Assert $page) => $page
                ->has('dailyTrend', 0)
                ->where('summary.spendingDays', 0)
                ->where('summary.averagePerDay', 0));
    }

    public function test_natural_weeks_run_monday_through_sunday_across_new_year(): void
    {
        $this->travelTo(CarbonImmutable::create(2027, 1, 3, 12));
        foreach (['2026-12-20' => 800, '2026-12-21' => 100, '2026-12-27' => 200,
            '2026-12-28' => 300, '2027-01-03' => 400, '2027-01-04' => 500] as $date => $amount) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category_id' => $this->category->id,
                'amount' => $amount,
                'occurred_on' => $date,
            ]);
        }

        $this->actingAs($this->user)->get('/statistics?preset=this_week')
            ->assertInertia(fn (Assert $page) => $page
                ->where('range.from', '2026-12-28')
                ->where('range.to', '2027-01-03')
                ->where('summary.days', 7)
                ->where('summary.total', 700)
                ->where('comparison.previous', 300)
                ->has('dailyTrend', 7)
                ->has('weeklyTrend', 1)
                ->where('weeklyTrend.0.total', 700)
                ->where('weeklyTrend.0.count', 2));

        $this->get('/statistics?preset=last_week')
            ->assertInertia(fn (Assert $page) => $page
                ->where('range.from', '2026-12-21')
                ->where('range.to', '2026-12-27')
                ->where('summary.total', 300)
                ->where('comparison.previous', 800));

        $this->get('/statistics?preset=custom&from=2026-12-27&to=2027-01-18')
            ->assertInertia(fn (Assert $page) => $page
                ->has('weeklyTrend', 5)
                ->where('weeklyTrend.0.from', '2026-12-27')
                ->where('weeklyTrend.0.total', 200)
                ->where('weeklyTrend.1.week', 53)
                ->where('weeklyTrend.1.total', 700)
                ->where('weeklyTrend.2.week', 1)
                ->where('weeklyTrend.2.total', 500)
                ->where('weeklyTrend.3.count', 0)
                ->where('weeklyTrend.4.to', '2027-01-18'));
    }

    public function test_reports_and_transaction_totals_keep_currencies_separate(): void
    {
        $this->user->ledgers()->sole()->update(['default_currency' => 'CNY']);
        foreach (['CNY' => 2500, 'EUR' => 400] as $currency => $amount) {
            Transaction::factory()->create([
                'user_id' => $this->user->id,
                'category_id' => $this->category->id,
                'amount' => $amount,
                'currency' => $currency,
                'occurred_on' => '2026-12-17',
            ]);
        }

        $this->actingAs($this->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'CNY')
                ->where('summary.monthTotal', 2500)
                ->where('summary.todayTotal', 2500)
                ->has('recentTransactions', 1));
        $this->get('/statistics?preset=this_week&currency=EUR')
            ->assertInertia(fn (Assert $page) => $page
                ->where('currency', 'EUR')
                ->where('weeklyTrend.0.total', 400)
                ->where('categoryBreakdown.0.total', 400)
                ->where('projectBreakdown.0.total', 400));
        $this->get('/transactions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', null)
                ->where('summary.count', 2)
                ->where('summary.totals.CNY', 2500)
                ->where('dailyTotals.2026-12-17.totals.EUR', 400));
        $this->get('/transactions?currency=EUR')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 400)
                ->has('transactions.data', 1));
        $csv = $this->get('/transactions/export?currency=CNY')->streamedContent();
        $this->assertStringContainsString('¥25.00', $csv);
        $this->assertStringContainsString(',CNY', $csv);
        $this->assertStringNotContainsString(',EUR', $csv);
    }
}
