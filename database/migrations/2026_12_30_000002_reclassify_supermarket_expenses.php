<?php

use App\Models\AuditLog;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\AuditLogger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ACTION = 'reclassify_supermarket';

    private function targetLedger(): ?Ledger
    {
        // 与 12 月导入迁移核对同一笔消费，避免改动其他安装的账本。
        return Ledger::whereKey(1)->where('user_id', 1)->where('is_default', true)
            ->whereHas('transactions', fn ($query) => $query
                ->whereDate('occurred_on', '2026-11-30')
                ->where('project', 'AH超市')->where('amount', 3315))
            ->first();
    }

    public function shouldRun(): bool
    {
        return $this->targetLedger() !== null;
    }

    public function up(): void
    {
        DB::transaction(function (): void {
            $ledger = $this->targetLedger();
            if (! $ledger) {
                return;
            }

            $ids = $ledger->categories()->pluck('id', 'name');
            if (! isset($ids['超市'])) {
                return;
            }
            foreach (['三餐', '生活用品', '零食'] as $name) {
                if (! isset($ids[$name])) {
                    throw new RuntimeException("缺少分类「{$name}」，无法拆分超市消费。");
                }
            }

            $months = $ledger->transactions()->where('category_id', $ids['超市'])
                ->orderByDesc('amount')->orderBy('id')->get()
                ->groupBy(fn (Transaction $expense) => $expense->occurred_on->format('Y-m'));

            foreach ($months as $expenses) {
                $limit = intdiv($expenses->sum('amount'), 10);
                $spent = ['三餐' => 0, '生活用品' => 0, '零食' => 0];

                // 按月以 80:10:10 为目标，优先分配纸巾，整笔超过单类 10% 上限的归三餐。
                foreach ($expenses->sortByDesc(fn ($expense) => $expense->remark === '纸巾') as $expense) {
                    $side = $spent['生活用品'] <= $spent['零食'] ? '生活用品' : '零食';
                    $name = match (true) {
                        $expense->project === '买菜', $expense->remark === '买了后面几天的菜' => '三餐',
                        $expense->remark === '纸巾' => '生活用品',
                        $spent['三餐'] > 8 * $spent[$side] => $side,
                        default => '三餐',
                    };
                    if ($name !== '三餐' && $spent[$name] + $expense->amount > $limit) {
                        $name = '三餐';
                    }
                    $spent[$name] += $expense->amount;

                    $before = AuditLogger::snapshot($expense);
                    $expense->updateQuietly(['category_id' => $ids[$name]]);
                    AuditLogger::log(self::ACTION, $expense, $before, AuditLogger::snapshot($expense));
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $logs = AuditLog::where('ledger_id', 1)->where('action', self::ACTION)->latest('id')->get();
            foreach ($logs as $log) {
                $expense = Transaction::find($log->auditable_id);
                if ($expense && AuditLogger::snapshot($expense) === $log->after) {
                    $expense->update(['category_id' => $log->before['category_id']]);
                }
            }
        });
    }
};
