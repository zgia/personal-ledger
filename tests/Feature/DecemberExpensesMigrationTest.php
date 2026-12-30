<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecemberExpensesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_scoped_repeatable_and_preserves_existing_or_edited_expenses_on_rollback(): void
    {
        $migration = require database_path('migrations/2026_12_30_000001_import_december_2026_expenses.php');
        $ledger = User::factory()->create()->ledgers()->sole();
        $other = User::factory()->create()->ledgers()->sole();
        $this->assertFalse($migration->shouldRun());

        $ledger->transactions()->create([
            'user_id'     => $ledger->user_id,
            'occurred_on' => '2026-11-30',
            'project'     => 'AH超市',
            'amount'      => 3315,
            'category_id' => $ledger->categories()->where('name', '超市')->sole()->id,
        ]);
        $existing = $ledger->transactions()->create([
            'user_id'     => $ledger->user_id,
            'occurred_on' => '2026-12-01',
            'project'     => '公交',
            'amount'      => 409,
            'category_id' => $ledger->categories()->where('name', '交通')->sole()->id,
        ]);

        $this->assertTrue($migration->shouldRun());
        $migration->up();
        $migration->up();

        $december = $ledger->transactions()->whereMonth('occurred_on', 12);
        $this->assertSame(53, $december->count());
        $this->assertSame(54925, $december->sum('amount'));
        $this->assertSame(0, $other->transactions()->count());
        $this->assertSame(1499, $ledger->transactions()->where('remark', '雨伞')->sole()->amount);
        $ticket = $ledger->transactions()->where('project', '博物馆门票')->sole();
        $ticket->update(['remark' => '已核对']);

        $migration->down();

        $this->assertEqualsCanonicalizing([$existing->id, $ticket->id], $december->pluck('id')->all());
        $this->assertTrue($ledger->categories()->where('name', '游玩')->exists());
        $this->assertFalse($ledger->categories()->whereIn('name', ['礼品', '学习用品'])->exists());
    }
}
