<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\LedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly LedgerService $ledgers)
    {
    }

    public function index(Request $request): Response
    {
        $user       = $request->user();
        $ledger     = $this->ledgers->currentFor($user);
        $today      = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();
        $monthEnd   = $today->endOfMonth();
        $range      = [$monthStart->toDateString(), $monthEnd->toDateString()];

        $monthStats = DB::table('transactions')
            ->where('ledger_id', $ledger->id)
            ->whereNull('deleted_at')
            ->whereBetween('occurred_on', $range)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        $todayTotal = (int) DB::table('transactions')
            ->where('ledger_id', $ledger->id)
            ->whereNull('deleted_at')
            ->whereDate('occurred_on', $today->toDateString())
            ->sum('amount');

        $monthTotal   = (int) ($monthStats->total ?? 0);
        $monthCount   = (int) ($monthStats->count ?? 0);
        $elapsedDays  = $today->day;
        $dailyAverage = $elapsedDays > 0 ? (int) round($monthTotal / $elapsedDays) : 0;

        $dailyRows = DB::table('transactions')
            ->where('ledger_id', $ledger->id)
            ->whereNull('deleted_at')
            ->whereBetween('occurred_on', $range)
            ->selectRaw('occurred_on, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('occurred_on')
            ->orderBy('occurred_on')
            ->get()
            ->mapWithKeys(fn (object $row): array => [
                substr((string) $row->occurred_on, 0, 10) => [
                    'total' => (int) $row->total,
                    'count' => (int) $row->count,
                ],
            ]);

        $dailyTrend = collect(range(1, $monthEnd->day))
            ->map(function (int $day) use ($monthStart, $dailyRows): array {
                $date   = $monthStart->setDay($day)->toDateString();
                $values = $dailyRows->get($date, ['total' => 0, 'count' => 0]);

                return [
                    'date'  => $date,
                    'total' => $values['total'],
                    'count' => $values['count'],
                ];
            })
            ->values();

        $categoryTotals = DB::table('transactions')
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.ledger_id', $ledger->id)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.occurred_on', $range)
            ->groupBy('categories.id', 'categories.name', 'categories.icon', 'categories.color')
            ->selectRaw('categories.id as category_id, categories.name, categories.icon, categories.color, SUM(transactions.amount) as total, COUNT(*) as count')
            ->orderByDesc('total')
            ->get()
            ->map(function (object $row) use ($monthTotal): array {
                $total = (int) $row->total;

                return [
                    'category_id' => (int) $row->category_id,
                    'name'        => (string) $row->name,
                    'icon'        => (string) $row->icon,
                    'color'       => (string) $row->color,
                    'total'       => $total,
                    'count'       => (int) $row->count,
                    'percentage'  => $monthTotal > 0 ? round($total / $monthTotal * 100, 1) : 0,
                ];
            })
            ->values();

        $recentTransactions = [];
        foreach (Transaction::query()
            ->where('ledger_id', $ledger->id)
            ->with('category')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->limit(6)
            ->get() as $transaction) {
            $recentTransactions[] = [
                'id'          => $transaction->id,
                'occurred_on' => substr((string) $transaction->occurred_on, 0, 10),
                'project'     => $transaction->project,
                'amount'      => $transaction->amount,
                'remark'      => $transaction->remark,
                'category_id' => $transaction->category_id,
                'category'    => [
                    'id'        => $transaction->category->id,
                    'name'      => $transaction->category->name,
                    'icon'      => $transaction->category->icon,
                    'color'     => $transaction->category->color,
                    'is_active' => $transaction->category->is_active,
                ],
                'created_at' => $transaction->created_at?->toDateTimeString(),
            ];
        }

        $hasAnyTransactions = Transaction::query()->where('ledger_id', $ledger->id)->exists();

        return Inertia::render('Dashboard', [
            'period' => [
                'start' => $monthStart->toDateString(),
                'end'   => $monthEnd->toDateString(),
                'label' => $monthStart->format('Y年n月'),
            ],
            'summary' => [
                'monthTotal'   => $monthTotal,
                'todayTotal'   => $todayTotal,
                'dailyAverage' => $dailyAverage,
                'monthCount'   => $monthCount,
                'elapsedDays'  => $elapsedDays,
            ],
            'dailyTrend'         => $dailyTrend,
            'categoryBreakdown'  => $categoryTotals,
            'recentTransactions' => $recentTransactions,
            'hasAnyTransactions' => $hasAnyTransactions,
            'canWrite'           => $this->ledgers->canWrite($user, $ledger),
        ]);
    }
}
