<?php

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Support\AuditLogger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ACTION = 'import_nl_202612';

    // 荷兰记账12月.xlsx，Sheet1 第 2–54 行。金额单位为欧分。
    private const EXPENSES = [
        ['2026-12-01', '公交', 409, '交通', null],
        ['2026-12-01', 'AH超市', 2166, '超市', null],
        ['2026-12-01', '咖啡', 369, '咖啡', null],
        ['2026-12-01', '自助贩卖机', 594, '零食', null],
        ['2026-12-02', '咖啡', 453, '咖啡', null],
        ['2026-12-02', 'AH超市', 840, '超市', null],
        ['2026-12-02', '外食', 1595, '三餐', null],
        ['2026-12-03', '咖啡', 279, '咖啡', null],
        ['2026-12-03', 'AH超市', 210, '超市', null],
        ['2026-12-03', 'HEMA', 1857, '礼品', null],
        ['2026-12-03', 'HEMA', 1499, '生活用品', '雨伞'],
        ['2026-12-03', 'Joybuy', 1597, '生活用品', null],
        ['2026-12-04', '公交', 1606, '交通', null],
        ['2026-12-04', 'HEMA', 1838, '礼品', null],
        ['2026-12-04', '咖啡', 1020, '咖啡', null],
        ['2026-12-04', 'Jumbo超市', 598, '超市', null],
        ['2026-12-04', '宜家', 4200, '生活用品', null],
        ['2026-12-05', '公交', 896, '交通', null],
        ['2026-12-05', '厕所', 120, '生活用品', null],
        ['2026-12-05', 'AH超市', 462, '超市', null],
        ['2026-12-05', '博物馆门票', 2450, '游玩', null],
        ['2026-12-05', '自助贩卖机', 299, '零食', null],
        ['2026-12-06', '公交', 1506, '交通', null],
        ['2026-12-06', 'AH超市', 560, '超市', null],
        ['2026-12-06', '咖啡', 710, '咖啡', null],
        ['2026-12-07', '咖啡', 369, '咖啡', null],
        ['2026-12-07', 'AH超市', 975, '超市', null],
        ['2026-12-07', '中超', 1613, '超市', null],
        ['2026-12-08', '公交', 477, '交通', null],
        ['2026-12-08', '外食', 2212, '三餐', null],
        ['2026-12-09', '咖啡', 809, '咖啡', null],
        ['2026-12-09', 'AH超市', 425, '超市', null],
        ['2026-12-10', '公交', 536, '交通', null],
        ['2026-12-10', 'AH超市', 705, '超市', null],
        ['2026-12-10', '咖啡', 453, '咖啡', null],
        ['2026-12-10', '学校商店', 320, '学习用品', null],
        ['2026-12-10', 'HEMA', 498, '学习用品', null],
        ['2026-12-10', '奶茶', 830, '咖啡', null],
        ['2026-12-10', '外食', 2404, '三餐', null],
        ['2026-12-11', '公交', 478, '交通', null],
        ['2026-12-11', '咖啡', 453, '咖啡', null],
        ['2026-12-11', 'AH超市', 1090, '超市', null],
        ['2026-12-11', '外食', 1790, '三餐', null],
        ['2026-12-11', 'Joybuy', 4267, '生活用品', null],
        ['2026-12-12', '公交', 517, '交通', null],
        ['2026-12-12', '自助贩卖机', 269, '零食', null],
        ['2026-12-13', '公交', 164, '交通', null],
        ['2026-12-13', '咖啡', 701, '咖啡', null],
        ['2026-12-13', 'AH超市', 1280, '超市', null],
        ['2026-12-14', '公交', 391, '交通', null],
        ['2026-12-14', '外食', 1800, '三餐', null],
        ['2026-12-15', '公交', 302, '交通', null],
        ['2026-12-16', '自助贩卖机', 664, '零食', null],
    ];

    private function targetLedger(): ?Ledger
    {
        // 用上月末的消费核对账本，避免其他安装中相同的 ID 收到私人账单。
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

            $categories = $ledger->categories()->get()->keyBy('name');
            $sort = (int) $categories->max('sort');

            foreach (self::EXPENSES as [$date, $project, $amount, $name, $remark]) {
                if (! isset($categories[$name])) {
                    $category = $ledger->categories()->create([
                        'user_id'   => $ledger->user_id,
                        'name'      => $name,
                        'icon'      => match ($name) {
                            '礼品'     => 'Gift',
                            '游玩'     => 'Plane',
                            '学习用品' => 'BookOpen',
                            default    => 'Ellipsis',
                        },
                        'color'     => '#718B75',
                        'sort'      => ++$sort,
                        'is_active' => true,
                    ]);
                    $categories[$name] = $category;
                    AuditLogger::log(self::ACTION, $category, null, AuditLogger::snapshot($category));
                }

                $expense = $ledger->transactions()->whereDate('occurred_on', $date)->firstOrCreate([
                    'project'     => $project,
                    'amount'      => $amount,
                    'category_id' => $categories[$name]->id,
                    'remark'      => $remark,
                ], [
                    'occurred_on' => $date,
                    'user_id'     => $ledger->user_id,
                ]);

                if ($expense->wasRecentlyCreated) {
                    AuditLogger::log(self::ACTION, $expense, null, AuditLogger::snapshot($expense));
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $logs = AuditLog::where('ledger_id', 1)->where('action', self::ACTION)->latest('id')->get();

            // 倒序先撤销消费，保留手动修改的记录和仍在使用的分类。
            foreach ($logs as $log) {
                $record = match ($log->auditable_type) {
                    Transaction::class => Transaction::find($log->auditable_id),
                    Category::class    => Category::doesntHave('transactions')->find($log->auditable_id),
                    default            => null,
                };

                if ($record && AuditLogger::snapshot($record) === $log->after) {
                    $record->delete();
                }
            }
        });
    }
};
