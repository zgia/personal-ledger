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

    public function test_yearly_statistics_skip_only_months_before_the_ledger_started(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 501,
            'occurred_on' => '2026-08-15',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 1200,
            'occurred_on' => '2026-08-15',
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
                ->has('dailyTrend', 365)
                ->has('monthlyTrend', 5)
                ->where('monthlyTrend.0.month', '2026-08')
                ->where('monthlyTrend.0.total', 1701)
                ->where('monthlyTrend.0.count', 2)
                ->where('monthlyTrend.1.total', 0)
                ->where('monthlyTrend.4.month', '2026-12')
                ->where('monthlyTrend.4.total', 800));

        $this->actingAs($this->user)
            ->get('/statistics?preset=custom&from=2026-10-01&to=2026-12-31')
            ->assertInertia(fn (Assert $page) => $page
                ->has('monthlyTrend', 3)
                ->where('monthlyTrend.0.month', '2026-10')
                ->where('monthlyTrend.0.total', 0)
                ->where('monthlyTrend.2.total', 800));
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

    public function test_empty_range_has_no_spending_days_and_zero_average(): void
    {
        $this->actingAs($this->user)
            ->get('/statistics?preset=last_year')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.spendingDays', 0)
                ->where('summary.averagePerDay', 0));
    }
}
