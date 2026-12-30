<?php

namespace App\Http\Controllers;

use App\Services\LedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatisticsController extends Controller
{
    private const MAX_FILLED_PERIODS = 370;

    public function __construct(private readonly LedgerService $ledgers) {}

    public function index(Request $request): Response
    {
        $user       = $request->user();
        $ledger     = $this->ledgers->currentFor($user);
        $currencies = $ledger->currencies();
        $currency   = in_array($request->query('currency'), $currencies, true)
            ? $request->query('currency') : $ledger->default_currency;
        $expenses                       = fn () => $ledger->transactions()->where('currency', $currency);
        $preset                         = (string) $request->query('preset', 'this_month');
        $from                           = (string) $request->query('from', '');
        $to                             = (string) $request->query('to', '');
        [$start, $end, $preset, $label] = $this->resolveRange($preset, $from, $to);
        $start                          = $start->startOfDay();
        $end                            = $end->startOfDay();
        $range                          = [$start->toDateString(), $end->toDateString()];

        $base = fn () => $expenses()->toBase()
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

        $spendingDays = $dailyRows->where('total', '>', 0)->count();

        if ($days <= self::MAX_FILLED_PERIODS) {
            $dailyTrend = collect(range(0, $days - 1))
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

        $monthlyTrend = [];
        $firstExpense = $expenses()->min('occurred_on');
        $firstMonth   = $firstExpense > $range[0]
            ? CarbonImmutable::parse($firstExpense)->startOfMonth()
            : $start->startOfMonth();

        if ($count > 0 && $firstMonth->diffInMonths($end) < self::MAX_FILLED_PERIODS) {
            foreach ($firstMonth->monthsUntil($end) as $date) {
                $month                = $date->format('Y-m');
                $monthlyTrend[$month] = ['month' => $month, 'total' => 0, 'count' => 0];
            }
        }

        $weeklyTrend = [];
        $firstWeek   = ($preset === 'all' && $firstExpense > $range[0]
            ? CarbonImmutable::parse($firstExpense)
            : $start)->startOfWeek(CarbonImmutable::MONDAY);
        $weekRow = fn (CarbonImmutable $monday): array => [
            'from'  => max($range[0], $monday->toDateString()),
            'to'    => min($range[1], $monday->addDays(6)->toDateString()),
            'total' => 0,
            'count' => 0,
        ];

        if ($count > 0 && $firstWeek->diffInWeeks($end) < self::MAX_FILLED_PERIODS) {
            foreach ($firstWeek->weeksUntil($end) as $monday) {
                $weeklyTrend[$monday->toDateString()] = $weekRow($monday);
            }
        }

        foreach ($dailyRows as $date => $row) {
            $monday = CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY);
            $week   = $monday->toDateString();
            $weeklyTrend[$week] ??= $weekRow($monday);
            $weeklyTrend[$week]['total'] += $row['total'];
            $weeklyTrend[$week]['count'] += $row['count'];

            $month = substr($date, 0, 7);
            $monthlyTrend[$month] ??= ['month' => $month, 'total' => 0, 'count' => 0];
            $monthlyTrend[$month]['total'] += $row['total'];
            $monthlyTrend[$month]['count'] += $row['count'];
        }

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
            'currency'   => $currency,
            'currencies' => $currencies,
            'summary'    => [
                'total'                 => $total,
                'count'                 => $count,
                'spendingDays'          => $spendingDays,
                'averagePerDay'         => $spendingDays > 0 ? (int) round($total / $spendingDays) : 0,
                'averagePerTransaction' => $count        > 0 ? (int) round($total / $count) : 0,
                'days'                  => $days,
            ],
            'comparison' => [
                'current'  => $total,
                'previous' => (int) $expenses()
                    ->whereBetween('occurred_on', [$start->subDays($days)->toDateString(), $start->subDay()->toDateString()])
                    ->sum('amount'),
            ],
            'dailyTrend'         => $dailyTrend,
            'weeklyTrend'        => array_values($weeklyTrend),
            'monthlyTrend'       => array_values($monthlyTrend),
            'categoryBreakdown'  => $categoryBreakdown,
            'projectBreakdown'   => $projectBreakdown,
            'hasData'            => $count > 0,
            'hasAnyTransactions' => $firstExpense !== null,
            'canWrite'           => $this->ledgers->canWrite($user, $ledger),
        ]);
    }

    private function resolveRange(string $preset, string $from, string $to): array
    {
        $today  = CarbonImmutable::today();
        $monday = $today->startOfWeek(CarbonImmutable::MONDAY);
        if ($preset === 'last_week') {
            $monday = $monday->subWeek();
        }

        return match ($preset) {
            'this_week', 'last_week' => [
                $monday,
                $monday->addDays(6),
                $preset,
                $preset === 'last_week' ? '上周' : '本周',
            ],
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
}
