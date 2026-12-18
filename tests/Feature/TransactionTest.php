<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        app(CategoryService::class)->createDefaultsFor($this->user);
        $this->category = $this->user->categories()->firstOrFail();
    }

    public function test_transactions_are_isolated_and_filterable(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'amount' => 1900,
            'occurred_on' => '2026-12-10',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'OVpay',
            'amount' => 496,
            'occurred_on' => '2026-12-11',
        ]);
        Transaction::factory()->create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
            'project' => 'Other secret',
            'amount' => 9999,
            'occurred_on' => '2026-12-10',
        ]);

        $this->actingAs($this->user)
            ->get('/transactions?search=AH')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/Index')
                ->has('transactions.data', 1)
                ->where('transactions.data.0.project', 'AH超市')
                ->where('transactions.data.0.amount', 1900)
                ->where('summary.total', 1900));

        $this->actingAs($this->user)
            ->get('/transactions')
            ->assertInertia(fn (Assert $page) => $page
                ->has('transactions.data', 2)
                ->where('summary.total', 2396));
    }

    public function test_transaction_pagination_labels_are_in_chinese(): void
    {
        app()->setLocale('zh_CN');
        Transaction::factory()->count(21)->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
        ]);

        $this->actingAs($this->user)
            ->get('/transactions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.links.3.label', '下一页'));

        $this->get('/transactions?page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.links.0.label', '上一页'));
    }

    public function test_amount_is_stored_in_integer_cents(): void
    {
        $this->actingAs($this->user)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => '  Coffee  ',
                'amount' => '12.5',
                'category_id' => $this->category->id,
                'remark' => 'Morning latte',
            ])
            ->assertRedirect('/transactions');

        $transaction = Transaction::query()->firstOrFail();

        $this->assertSame(1250, $transaction->amount);
        $this->assertSame('Coffee', $transaction->project);
        $this->assertSame($this->user->id, $transaction->user_id);
        $this->assertSame('Morning latte', $transaction->remark);
    }

    public function test_invalid_amounts_are_rejected(): void
    {
        foreach (['0', '-1', '12.345', 'abc', ''] as $amount) {
            $this->actingAs($this->user)
                ->post('/transactions', [
                    'occurred_on' => '2026-12-17',
                    'project' => 'Bad amount',
                    'amount' => $amount,
                    'category_id' => $this->category->id,
                ])
                ->assertSessionHasErrors('amount');
        }

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_another_users_category_is_rejected(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        $this->actingAs($this->user)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => 'Coffee',
                'amount' => '3.50',
                'category_id' => $otherCategory->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, Transaction::query()->count());
    }

    public function test_other_users_transaction_cannot_be_viewed_edited_or_deleted(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);
        $transaction = Transaction::factory()->create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
        ]);

        $this->actingAs($this->user)->get("/transactions/{$transaction->id}")->assertNotFound();
        $this->actingAs($this->user)->get("/transactions/{$transaction->id}/edit")->assertNotFound();
        $this->actingAs($this->user)->put("/transactions/{$transaction->id}", [
            'occurred_on' => '2026-12-17',
            'project' => 'Hacked',
            'amount' => '1.00',
            'category_id' => $this->category->id,
        ])->assertNotFound();
        $this->actingAs($this->user)->delete("/transactions/{$transaction->id}")->assertNotFound();

        $this->assertNotSame('Hacked', $transaction->fresh()->project);
    }

    public function test_owned_transaction_can_be_updated_and_deleted(): void
    {
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'Old',
            'amount' => 100,
        ]);

        $this->actingAs($this->user)
            ->put("/transactions/{$transaction->id}", [
                'occurred_on' => '2026-12-16',
                'project' => 'New',
                'amount' => '9.99',
                'category_id' => $this->category->id,
                'remark' => null,
            ])
            ->assertRedirect("/transactions/{$transaction->id}");

        $fresh = $transaction->fresh();
        $this->assertSame('New', $fresh->project);
        $this->assertSame(999, $fresh->amount);

        $this->actingAs($this->user)
            ->delete("/transactions/{$transaction->id}")
            ->assertRedirect('/transactions');

        $this->assertNull(Transaction::find($transaction->id));
    }

    public function test_daily_totals_respect_active_filters(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'amount' => 1900,
            'occurred_on' => '2026-12-10',
        ]);
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'OVpay',
            'amount' => 496,
            'occurred_on' => '2026-12-10',
        ]);
        Transaction::factory()->create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
            'project' => 'AH超市 Secret',
            'amount' => 9999,
            'occurred_on' => '2026-12-10',
        ]);

        $this->actingAs($this->user)
            ->get('/transactions?search=AH')
            ->assertInertia(fn (Assert $page) => $page
                ->where('summary.total', 1900)
                ->where('dailyTotals.2026-12-10.total', 1900)
                ->where('dailyTotals.2026-12-10.count', 1));
    }

    public function test_copying_a_record_with_a_disabled_category_keeps_the_category_for_confirmation(): void
    {
        $category = $this->user->categories()->where('name', '超市')->firstOrFail();
        $transaction = Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
            'project' => 'AH超市',
            'amount' => 1900,
        ]);
        $category->update(['is_active' => false]);

        $this->actingAs($this->user)
            ->get("/transactions/create?copy={$transaction->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/Create')
                ->where('initial.project', 'AH超市')
                ->where('initial.amount', '19.00')
                ->where('initial.category_id', $category->id));
    }

    public function test_historical_project_suggestions_include_the_latest_category(): void
    {
        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'occurred_on' => '2026-12-10',
        ]);

        $this->actingAs($this->user)
            ->getJson('/transactions/suggestions?q=AH')
            ->assertOk()
            ->assertJsonPath('items.0.project', 'AH超市')
            ->assertJsonPath('items.0.category_id', $this->category->id);
    }

    public function test_csv_export_contains_only_the_authenticated_users_records(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'project' => 'AH超市',
            'amount' => 123456,
            'occurred_on' => '2026-12-17',
            'remark' => 'weekly shop',
        ]);
        Transaction::factory()->create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
            'project' => 'Secret',
            'amount' => 500,
        ]);

        $response = $this->actingAs($this->user)->get('/transactions/export');
        $response->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('日期,项目,金额,类目,备注', $content);
        $this->assertStringContainsString('2026-12-17,AH超市,"€1,234.56"', $content);
        $this->assertStringNotContainsString('Secret', $content);
    }
}
