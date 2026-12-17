<?php

namespace App\Http\Controllers;

use App\Models\Ledger;
use App\Models\Transaction;
use App\Services\LedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    public function __construct(private readonly LedgerService $ledgers)
    {
    }

    public function index(Request $request): Response
    {
        $user                           = $request->user();
        $ledger                         = $this->ledgers->currentFor($user);
        $preset                         = (string) $request->query('preset', 'this_month');
        $from                           = (string) $request->query('from', '');
        $to                             = (string) $request->query('to', '');
        [$start, $end, $preset, $label] = $this->resolveRange($preset, $from, $to);
        $start                          = $start->startOfDay();
        $end                            = $end->endOfDay();
        $range                          = [$start->toDateString(), $end->toDateString()];

        $base = fn () => DB::table('transactions')
            ->where('transactions.ledger_id', $ledger->id)
            ->whereNull('transactions.deleted_at')
            ->whereBetween('transactions.occurred_on', $range);

        $totalRow = $base()
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();
        $total = (int) ($totalRow->total ?? 0);
        $count = (int) ($totalRow->count ?? 0);
        $days  = max(1, (int) $start->diffInDays($end) + 1);

        $dailyRows = $base()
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

        $periodLength = $days;
        if ($periodLength <= 370) {
            $dailyTrend = collect(range(0, $periodLength - 1))
                ->map(function (int $offset) use ($start, $dailyRows): array {
                    $date   = $start->addDays($offset)->toDateString();
                    $values = $dailyRows->get($date, ['total' => 0, 'count' => 0]);

                    return [
                        'date'  => $date,
                        'total' => $values['total'],
                        'count' => $values['count'],
                    ];
                })
                ->values();
        } else {
            $dailyTrend = $dailyRows
                ->map(fn (array $values, string $date): array => [
                    'date'  => $date,
                    'total' => $values['total'],
                    'count' => $values['count'],
                ])
                ->values();
        }

        $monthlyTrend = $base()
            ->selectRaw('SUBSTR(transactions.occurred_on, 1, 7) as month, SUM(transactions.amount) as total, COUNT(*) as count')
            ->groupByRaw('SUBSTR(transactions.occurred_on, 1, 7)')
            ->orderBy('month')
            ->get()
            ->map(fn (object $row): array => [
                'month' => (string) $row->month,
                'total' => (int) $row->total,
                'count' => (int) $row->count,
            ])
            ->values();

        $categoryBreakdown = $base()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->groupBy('categories.id', 'categories.name', 'categories.icon', 'categories.color')
            ->selectRaw('categories.id as category_id, categories.name, categories.icon, categories.color, SUM(transactions.amount) as total, COUNT(*) as count')
            ->orderByDesc('total')
            ->get()
            ->map(function (object $row) use ($total): array {
                $categoryTotal = (int) $row->total;

                return [
                    'category_id' => (int) $row->category_id,
                    'name'        => (string) $row->name,
                    'icon'        => (string) $row->icon,
                    'color'       => (string) $row->color,
                    'total'       => $categoryTotal,
                    'count'       => (int) $row->count,
                    'percentage'  => $total > 0 ? round($categoryTotal / $total * 100, 1) : 0,
                ];
            })
            ->values();

        $projectBreakdown = $base()
            ->selectRaw('project, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('project')
            ->orderByDesc('total')
            ->limit(50)
            ->get()
            ->map(fn (object $row): array => [
                'project' => (string) $row->project,
                'total'   => (int) $row->total,
                'count'   => (int) $row->count,
            ])
            ->values();

        return Inertia::render('statistics/Index', [
            'range' => [
                'preset' => $preset,
                'from'   => $start->toDateString(),
                'to'     => $end->toDateString(),
                'label'  => $label,
            ],
            'summary' => [
                'total'                 => $total,
                'count'                 => $count,
                'averagePerDay'         => (int) round($total / $days),
                'averagePerTransaction' => $count > 0 ? (int) round($total / $count) : 0,
                'days'                  => $days,
            ],
            'comparison' => [
                'current'  => $total,
                'previous' => $this->previousPeriodTotal($ledger, $start, $end),
            ],
            'dailyTrend'         => $dailyTrend,
            'monthlyTrend'       => $monthlyTrend,
            'categoryBreakdown'  => $categoryBreakdown,
            'projectBreakdown'   => $projectBreakdown,
            'hasData'            => $count > 0,
            'hasAnyTransactions' => Transaction::query()->where('ledger_id', $ledger->id)->exists(),
            'canWrite'           => $this->ledgers->canWrite($user, $ledger),
        ]);
    }

    private function resolveRange(string $preset, string $from, string $to): array
    {
        $today = CarbonImmutable::today();

        return match ($preset) {
            'last_month' => [
                $today->subMonthNoOverflow()->startOfMonth(),
                $today->subMonthNoOverflow()->endOfMonth(),
                'last_month',
                '上月',
            ],
            'this_year' => [
                $today->startOfYear(),
                $today->endOfYear(),
                'this_year',
                '今年',
            ],
            'last_year' => [
                $today->subYear()->startOfYear(),
                $today->subYear()->endOfYear(),
                'last_year',
                '去年',
            ],
            'custom' => $this->customRange($from, $to, $today),
            'all'    => [
                CarbonImmutable::create(2000, 1, 1),
                $today->endOfDay(),
                'all',
                '全部时间',
            ],
            default => [
                $today->startOfMonth(),
                $today->endOfMonth(),
                'this_month',
                '本月',
            ],
        };
    }

    private function customRange(string $from, string $to, CarbonImmutable $today): array
    {
        $start = $this->parseDate($from);
        $end   = $this->parseDate($to);

        if (! $start || ! $end) {
            return [$today->startOfMonth(), $today->endOfMonth(), 'this_month', '本月'];
        }

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end, 'custom', $start->format('Y年n月j日').' – '.$end->format('Y年n月j日')];
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function previousPeriodTotal(Ledger $ledger, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $days          = $start->diffInDays($end) + 1;
        $previousEnd   = $start->subDay();
        $previousStart = $previousEnd->subDays($days - 1);

        return (int) DB::table('transactions')
            ->where('ledger_id', $ledger->id)
            ->whereNull('deleted_at')
            ->whereBetween('occurred_on', [$previousStart->toDateString(), $previousEnd->toDateString()])
            ->sum('amount');
    }
}
