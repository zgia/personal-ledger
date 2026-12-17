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
                ->where('comparison.previous', 1000)
                ->where('categoryBreakdown.0.total', 2000)
                ->where('projectBreakdown.0.project', 'AH超市'));
    }

    public function test_yearly_statistics_are_aggregated_by_month(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'amount' => 1200,
            'occurred_on' => '2026-01-15',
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
                ->where('summary.total', 2000)
                ->where('monthlyTrend.0.month', '2026-01')
                ->where('monthlyTrend.1.month', '2026-12'));
    }
}
