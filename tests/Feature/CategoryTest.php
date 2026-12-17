<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
