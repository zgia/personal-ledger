<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\LedgerMember;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_user_gets_a_default_ledger_and_last_switch_is_remembered(): void
    {
        $user = User::factory()->create();
        $ledger = $user->ledgers()->where('is_default', true)->firstOrFail();
        $this->assertSame($ledger->id, $user->fresh()->current_ledger_id);

        $this->actingAs($user)
            ->post('/ledgers', ['name' => '家庭账本'])
            ->assertRedirect();

        $family = $user->ledgers()->where('name', '家庭账本')->firstOrFail();
        $this->assertSame($family->id, $user->fresh()->current_ledger_id);
        $this->assertSame(10, $family->categories()->count());

        $this->actingAs($user)
            ->post("/ledgers/{$ledger->id}/switch")
            ->assertRedirect();

        $this->assertSame($ledger->id, $user->fresh()->current_ledger_id);
        $this->actingAs($user)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentLedger.id', $ledger->id)
                ->where('currentLedger.name', '默认账本'));
    }

    public function test_owner_can_authorize_editor_or_viewer_by_username_without_confirmation(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['username' => 'bob']);
        $ledger = $owner->ledgers()->where('is_default', true)->firstOrFail();

        $this->actingAs($owner)
            ->post("/ledgers/{$ledger->id}/members", [
                'username' => 'bob',
                'role' => LedgerMember::ROLE_EDITOR,
            ])
            ->assertRedirect();

        $membership = LedgerMember::query()
            ->where('ledger_id', $ledger->id)
            ->where('user_id', $member->id)
            ->firstOrFail();
        $this->assertSame(LedgerMember::ROLE_EDITOR, $membership->role);

        $this->actingAs($member)
            ->post("/ledgers/{$ledger->id}/switch")
            ->assertRedirect();
        $this->assertSame($ledger->id, $member->fresh()->current_ledger_id);

        $this->actingAs($member)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => '共享消费',
                'amount' => '12.50',
                'category_id' => $ledger->categories()->firstOrFail()->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('transactions', [
            'ledger_id' => $ledger->id,
            'user_id' => $member->id,
            'project' => '共享消费',
        ]);
    }

    public function test_viewer_can_read_but_cannot_write_or_manage_members(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create(['username' => 'viewer-user']);
        $ledger = $owner->ledgers()->where('is_default', true)->firstOrFail();
        $category = $ledger->categories()->firstOrFail();
        Transaction::factory()->create([
            'user_id' => $owner->id,
            'ledger_id' => $ledger->id,
            'category_id' => $category->id,
            'project' => '只读消费',
        ]);

        $this->actingAs($owner)
            ->post("/ledgers/{$ledger->id}/members", [
                'username' => 'viewer-user',
                'role' => LedgerMember::ROLE_VIEWER,
            ])
            ->assertRedirect();

        $this->actingAs($viewer)
            ->post("/ledgers/{$ledger->id}/switch")
            ->assertRedirect();

        $this->actingAs($viewer)
            ->get('/transactions')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('canWrite', false)
                ->where('transactions.total', 1));

        $this->actingAs($viewer)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => '不该成功',
                'amount' => '1.00',
                'category_id' => $category->id,
            ])
            ->assertForbidden();

        $this->actingAs($viewer)
            ->post("/ledgers/{$ledger->id}/members", [
                'username' => $owner->username,
                'role' => LedgerMember::ROLE_VIEWER,
            ])
            ->assertNotFound();
    }

    public function test_deleted_records_set_deleted_at_and_are_hidden_from_queries(): void
    {
        $user = User::factory()->create();
        $ledger = $user->ledgers()->where('is_default', true)->firstOrFail();
        $category = $ledger->categories()->firstOrFail();

        $this->actingAs($user)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => '软删除测试',
                'amount' => '5.00',
                'category_id' => $category->id,
            ]);
        $transaction = Transaction::query()->where('project', '软删除测试')->firstOrFail();

        $this->actingAs($user)
            ->delete("/transactions/{$transaction->id}")
            ->assertRedirect();

        $this->assertNotNull($transaction->fresh()->deleted_at);
        $this->assertNull(Transaction::find($transaction->id));
        $this->assertSame(1, Transaction::withTrashed()->whereKey($transaction->id)->count());

    }

    public function test_every_create_update_delete_is_audited(): void
    {
        $user = User::factory()->create();
        $ledger = $user->ledgers()->where('is_default', true)->firstOrFail();
        $category = $ledger->categories()->firstOrFail();

        $this->actingAs($user)
            ->post('/transactions', [
                'occurred_on' => '2026-12-17',
                'project' => '审计测试',
                'amount' => '8.00',
                'category_id' => $category->id,
            ]);
        $transaction = Transaction::query()->where('project', '审计测试')->firstOrFail();

        $this->actingAs($user)
            ->put("/transactions/{$transaction->id}", [
                'occurred_on' => '2026-12-17',
                'project' => '审计测试修改',
                'amount' => '9.00',
                'category_id' => $category->id,
            ]);
        $this->actingAs($user)->delete("/transactions/{$transaction->id}");

        $logs = AuditLog::query()
            ->where('ledger_id', $ledger->id)
            ->where('auditable_type', Transaction::class)
            ->orderBy('id')
            ->get();

        $this->assertSame(['created', 'updated', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame('审计测试', $logs[0]->after['project']);
        $this->assertSame('审计测试', $logs[1]->before['project']);
        $this->assertSame('审计测试修改', $logs[1]->after['project']);
        $this->assertSame('审计测试修改', $logs[2]->before['project']);
    }

    public function test_owner_can_update_and_remove_member_permissions(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create(['username' => 'charlie']);
        $ledger = $owner->ledgers()->where('is_default', true)->firstOrFail();

        $this->actingAs($owner)
            ->post("/ledgers/{$ledger->id}/members", [
                'username' => 'charlie',
                'role' => LedgerMember::ROLE_VIEWER,
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post("/ledgers/{$ledger->id}/members", [
                'username' => 'charlie',
                'role' => LedgerMember::ROLE_EDITOR,
            ])
            ->assertRedirect();
        $this->assertSame(
            LedgerMember::ROLE_EDITOR,
            $ledger->members()->where('user_id', $member->id)->value('role'),
        );

        $this->actingAs($owner)
            ->delete("/ledgers/{$ledger->id}/members/{$member->id}")
            ->assertRedirect();
        $this->assertDatabaseMissing('ledger_members', [
            'ledger_id' => $ledger->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_switching_ledgers_changes_all_data_queries(): void
    {
        $user = User::factory()->create();
        $first = $user->ledgers()->where('is_default', true)->firstOrFail();
        $firstCategory = $first->categories()->firstOrFail();

        $this->actingAs($user)->post('/ledgers', ['name' => '第二账本']);
        $second = $user->ledgers()->where('name', '第二账本')->firstOrFail();
        $secondCategory = $second->categories()->firstOrFail();

        Transaction::factory()->create([
            'user_id' => $user->id,
            'ledger_id' => $first->id,
            'category_id' => $firstCategory->id,
            'project' => '第一本消费',
            'amount' => 100,
        ]);
        Transaction::factory()->create([
            'user_id' => $user->id,
            'ledger_id' => $second->id,
            'category_id' => $secondCategory->id,
            'project' => '第二本消费',
            'amount' => 200,
        ]);

        $this->actingAs($user)
            ->get('/transactions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.total', 1)
                ->where('transactions.data.0.project', '第二本消费'));

        $this->actingAs($user)
            ->post("/ledgers/{$first->id}/switch")
            ->assertRedirect();

        $this->actingAs($user)
            ->get('/transactions')
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.total', 1)
                ->where('transactions.data.0.project', '第一本消费'));
    }


    public function test_deleting_a_category_used_only_by_deleted_transactions_keeps_history_accessible(): void
    {
        $user = User::factory()->create();
        $ledger = $user->ledgers()->where('is_default', true)->firstOrFail();
        $category = $ledger->categories()->firstOrFail();

        $this->actingAs($user)->post('/transactions', [
            'occurred_on' => '2026-12-17',
            'project' => '待删除',
            'amount' => '5.00',
            'category_id' => $category->id,
        ]);
        $transaction = Transaction::query()->where('project', '待删除')->firstOrFail();

        $this->actingAs($user)->delete("/transactions/{$transaction->id}");
        $this->actingAs($user)->delete("/categories/{$category->id}")->assertRedirect();

        $this->assertNull(Category::find($category->id));
        $this->assertNotNull(Category::withTrashed()->find($category->id)->deleted_at);
        $loaded = Transaction::withTrashed()
            ->with(['category' => fn ($query) => $query->withTrashed()])
            ->findOrFail($transaction->id);
        $this->assertSame('待删除', $loaded->project);
        $this->assertSame($category->id, $loaded->category->id);
    }

    public function test_only_owner_sets_currency_and_changes_apply_to_new_records_only(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $this->assertSame('EUR', $owner->ledgers()->sole()->default_currency);
        $this->actingAs($owner)->post('/ledgers', ['name' => '家庭', 'default_currency' => 'XYZ'])
            ->assertSessionHasErrors('default_currency');
        $this->post('/ledgers', ['name' => '家庭', 'default_currency' => 'CNY'])->assertRedirect();
        $ledger = $owner->ledgers()->where('name', '家庭')->sole();
        $url = "/ledgers/{$ledger->id}";
        $this->patch($url, ['default_currency' => 'BAD'])->assertSessionHasErrors('default_currency');
        $this->post("$url/members", ['username' => $editor->username, 'role' => LedgerMember::ROLE_EDITOR]);
        $this->actingAs($editor)->post("$url/switch");
        $this->patch($url, ['default_currency' => 'USD'])->assertNotFound();
        $this->get('/transactions/create')->assertInertia(fn (Assert $page) => $page
            ->where('currentLedger.default_currency', 'CNY'));
        $data = [
            'occurred_on' => '2026-12-17',
            'project' => '咖啡',
            'category_id' => $ledger->categories()->firstOrFail()->id,
            'amount' => '12.50',
            'currency' => 'USD',
        ];
        $this->post('/transactions', $data)->assertRedirect('/transactions');
        $old = $ledger->transactions()->sole();
        $this->assertSame('CNY', $old->currency);

        $this->actingAs($owner)->patch($url, ['default_currency' => 'HKD'])->assertRedirect();
        $this->post('/transactions', ['expected_currency' => 'CNY'] + $data)->assertSessionHasErrors('amount');
        $this->put("/transactions/{$old->id}", ['amount' => '¥10.00'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('CNY', $old->fresh()->currency);
        $this->assertSame(1000, $old->fresh()->amount);
        $this->get("/transactions/create?copy={$old->id}")->assertInertia(fn (Assert $page) => $page
            ->where('initial.amount', ''));
        $this->post('/transactions', $data)->assertRedirect('/transactions');
        $this->assertSame('HKD', $ledger->transactions()->latest('id')->firstOrFail()->currency);
        $log = AuditLog::where('auditable_type', Ledger::class)->where('action', 'updated')->sole();
        $this->assertSame('CNY', $log->before['default_currency']);
        $this->assertSame('HKD', $log->after['default_currency']);
    }
}
