<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\LedgerMember;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        app(CategoryService::class)->createDefaultsFor($this->user);
    }

    public function test_default_categories_are_initialized(): void
    {
        $this->assertSame(10, $this->user->categories()->count());
        $this->assertTrue($this->user->categories()->where('name', '超市')->exists());
    }

    public function test_unused_category_can_be_created_updated_toggled_and_deleted(): void
    {
        $this->actingAs($this->user)
            ->post('/categories', [
                'name' => '宠物',
                'icon' => 'Heart',
                'color' => '#718B75',
            ])
            ->assertRedirect();

        $category = $this->user->categories()->where('name', '宠物')->firstOrFail();
        $this->assertTrue($category->is_active);

        $this->actingAs($this->user)
            ->put("/categories/{$category->id}", [
                'name' => '宠物用品',
                'icon' => 'Heart',
                'color' => '#C79060',
            ])
            ->assertRedirect();

        $this->assertSame('宠物用品', $category->fresh()->name);

        $this->actingAs($this->user)
            ->post("/categories/{$category->id}/toggle")
            ->assertRedirect();

        $this->assertFalse($category->fresh()->is_active);

        $this->actingAs($this->user)
            ->delete("/categories/{$category->id}")
            ->assertRedirect();

        $this->assertNotNull($category->fresh()->deleted_at);
        $this->assertNull(Category::find($category->id));
    }

    public function test_category_in_use_can_be_soft_deleted(): void
    {
        $category = $this->user->categories()->firstOrFail();

        Transaction::factory()->create([
            'user_id' => $this->user->id,
            'category_id' => $category->id,
        ]);

        $this->actingAs($this->user)
            ->delete("/categories/{$category->id}")
            ->assertRedirect();

        $this->assertNotNull($category->fresh()->deleted_at);
        $this->assertNull(Category::find($category->id));
    }

    public function test_merge_moves_shared_expenses_and_preserves_totals_and_audit_history(): void
    {
        [$target, $first, $second] = $this->user->categories()->take(3)->get();
        $second->update(['is_active' => false]);
        $editor = User::factory()->create();
        LedgerMember::factory()->create([
            'ledger_id' => $target->ledger_id,
            'user_id' => $editor->id,
            'role' => LedgerMember::ROLE_EDITOR,
        ]);
        $this->actingAs($editor)->post("/ledgers/{$target->ledger_id}/switch")->assertRedirect();

        $expenses = Transaction::factory()->state([
            'user_id' => $this->user->id,
            'ledger_id' => $target->ledger_id,
            'amount' => 350,
        ]);
        $expenses->create(['category_id' => $target->id]);
        $original = $expenses->create(['category_id' => $first->id, 'remark' => '保留备注']);
        $expenses->create(['category_id' => $second->id, 'user_id' => $editor->id]);
        $deleted = $expenses->create(['category_id' => $first->id]);
        $deleted->delete();

        $this->from('/categories')->post('/categories/merge', [
            'target_id' => $target->id,
            'source_ids' => [$first->id, $second->id],
        ])->assertRedirect('/categories')->assertSessionHasNoErrors();

        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertSame(3, $target->transactions()->count());
        $this->assertSame($first->id, $deleted->fresh()->category_id);
        $this->assertSame('保留备注', $original->fresh()->remark);
        $logs = AuditLog::where('auditable_type', Transaction::class)->where('action', 'updated')->get();
        $this->assertCount(2, $logs);
        $log = $logs->firstWhere('auditable_id', $original->id);
        $this->assertSame($editor->id, $log->user_id);
        $this->assertSame($first->id, $log->before['category_id']);
        $this->assertSame($target->id, $log->after['category_id']);

        $this->get('/statistics?preset=this_month')->assertInertia(fn (Assert $page) => $page
            ->has('categoryBreakdown', 1)
            ->where('categoryBreakdown.0.category_id', $target->id)
            ->where('categoryBreakdown.0.total', 1050));
    }

    public function test_invalid_merge_keeps_all_categories_and_expenses_intact(): void
    {
        [$target, $source, $inactive, $deleted] = $this->user->categories()->take(4)->get();
        $inactive->update(['is_active' => false]);
        $deleted->delete();
        $foreign = User::factory()->create()->categories()->firstOrFail();
        $expense = Transaction::factory()->create(['user_id' => $this->user->id, 'category_id' => $source->id]);

        $this->actingAs($this->user);
        foreach ([
            [$target->id, []],
            [$target->id, [$source->id, $source->id]],
            [$target->id, [$source->id, $target->id]],
            [$target->id, [$source->id, $foreign->id]],
            [$target->id, [$source->id, $deleted->id]],
            [$foreign->id, [$source->id]],
            [$inactive->id, [$source->id]],
            [$deleted->id, [$source->id]],
        ] as [$targetId, $sourceIds]) {
            $this->post('/categories/merge', [
                'target_id' => $targetId,
                'source_ids' => $sourceIds,
            ])->assertSessionHasErrors();
        }

        $this->assertNotSoftDeleted($source);
        $this->assertNotSoftDeleted($target);
        $this->assertSame($source->id, $expense->fresh()->category_id);
    }

    public function test_viewer_cannot_merge_categories(): void
    {
        [$target, $source] = $this->user->categories()->take(2)->get();
        $viewer = User::factory()->create();
        LedgerMember::factory()->create(['ledger_id' => $target->ledger_id, 'user_id' => $viewer->id]);
        $this->actingAs($viewer)->post("/ledgers/{$target->ledger_id}/switch")->assertRedirect();
        $this->post('/categories/merge', [
            'target_id' => $target->id,
            'source_ids' => [$source->id],
        ])->assertForbidden();
        $this->assertNotSoftDeleted($source);
    }

    public function test_another_users_category_cannot_be_updated(): void
    {
        $other = User::factory()->create();
        $otherCategory = Category::factory()->create(['user_id' => $other->id]);

        $this->actingAs($this->user)
            ->put("/categories/{$otherCategory->id}", [
                'name' => 'Hacked',
                'icon' => 'Ellipsis',
                'color' => '#718B75',
            ])
            ->assertNotFound();

        $this->assertNotSame('Hacked', $otherCategory->fresh()->name);
    }

    public function test_disabled_category_cannot_be_used_for_new_transactions(): void
    {
        $category = $this->user->categories()->firstOrFail();
        $category->update(['is_active' => false]);

        $this->actingAs($this->user)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => 'Coffee',
                'amount' => '3.50',
                'category_id' => $category->id,
            ])
            ->assertSessionHasErrors('category_id');

        $this->assertSame(0, Transaction::query()->count());
    }
}
