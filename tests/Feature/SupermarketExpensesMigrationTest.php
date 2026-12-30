<?php

namespace Tests\Feature;

use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupermarketExpensesMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reclassification_preserves_whole_expenses_and_respects_monthly_limits(): void
    {
        $migration = require database_path('migrations/2026_12_30_000002_reclassify_supermarket_expenses.php');
        $ledger = User::factory()->create()->ledgers()->sole();
        $other = User::factory()->create()->ledgers()->sole();
        $foreign = $this->expense($other, 3315);
        $this->assertFalse($migration->shouldRun());

        $meal = $this->expense($ledger, 3315);
        $secondMeal = $this->expense($ledger, 685);
        $paper = $this->expense($ledger, 500, '纸巾');
        $snack = $this->expense($ledger, 500);
        $deleted = $this->expense($ledger, 3000);
        $deleted->delete();
        // 15% 的整笔消费也超过了单个分类的 10% 上限。
        $december = [$this->expense($ledger, 85), $this->expense($ledger, 15)];
        foreach ($december as $expense) {
            $expense->update(['occurred_on' => '2026-12-01']);
        }

        $this->assertTrue($migration->shouldRun());
        $migration->up();
        $migration->up();

        $this->assertSame(6, $ledger->transactions()->count());
        $this->assertSame(5100, $ledger->transactions()->sum('amount'));
        $this->assertSame('三餐', $meal->refresh()->category->name);
        $this->assertSame('三餐', $secondMeal->refresh()->category->name);
        $this->assertSame('生活用品', $paper->refresh()->category->name);
        $this->assertSame('零食', $snack->refresh()->category->name);
        foreach ($december as $expense) {
            $this->assertSame('三餐', $expense->refresh()->category->name);
        }
        $this->assertSame('超市', $foreign->refresh()->category->name);
        $this->assertSame('超市', $deleted->refresh()->category->name);

        $paper->update(['remark' => '已核对']);
        $migration->down();

        $this->assertSame('生活用品', $paper->refresh()->category->name);
        $this->assertSame('已核对', $paper->remark);
        $this->assertSame('超市', $meal->refresh()->category->name);
        $this->assertSame('超市', $secondMeal->refresh()->category->name);
        $this->assertSame('超市', $snack->refresh()->category->name);
        foreach ($december as $expense) {
            $this->assertSame('超市', $expense->refresh()->category->name);
        }
    }

    private function expense(Ledger $ledger, int $amount, ?string $remark = null): Transaction
    {
        return $ledger->transactions()->create([
            'user_id'     => $ledger->user_id,
            'occurred_on' => '2026-11-30',
            'project'     => 'AH超市',
            'category_id' => $ledger->categories()->where('name', '超市')->sole()->id,
            'amount'      => $amount,
            'remark'      => $remark,
        ]);
    }
}
