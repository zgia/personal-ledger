<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ledger;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(private readonly LedgerService $ledgers) {}

    private function writableLedger(User $user): Ledger
    {
        $ledger = $this->ledgers->currentFor($user);
        abort_unless($this->ledgers->canWrite($user, $ledger), 403);

        return $ledger;
    }

    public function index(Request $request): Response
    {
        $user    = $request->user();
        $ledger  = $this->ledgers->currentFor($user);
        $filters = $this->normalizeFilters($request);
        $query   = $this->filteredQuery($ledger, $filters);

        $paginator = $query
            ->with('category')
            ->paginate(20)
            ->withQueryString();

        $transactions = [
            'data' => (function () use ($paginator): array {
                $data = [];
                foreach ($paginator->items() as $transaction) {
                    if ($transaction instanceof Transaction) {
                        $data[] = $this->serializeTransaction($transaction);
                    }
                }

                return $data;
            })(),
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
            'from'         => $paginator->firstItem(),
            'to'           => $paginator->lastItem(),
            'links'        => $paginator->linkCollection()->toArray(),
        ];

        $datesOnPage = [];
        foreach ($paginator->items() as $transaction) {
            if ($transaction instanceof Transaction) {
                $datesOnPage[] = substr((string) $transaction->occurred_on, 0, 10);
            }
        }
        $datesOnPage = array_values(array_unique($datesOnPage));

        $totals = fn () => $this->filteredQuery($ledger, $filters)->toBase()->reorder()
            ->selectRaw('currency, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('currency');

        $dailyTotals = empty($datesOnPage)
            ? []
            : $totals()->whereIn('occurred_on', $datesOnPage)
                ->addSelect('occurred_on')
                ->groupBy('occurred_on')
                ->get()
                ->groupBy('occurred_on')
                ->map(fn (Collection $rows) => $this->summarize($rows));

        return Inertia::render('transactions/Index', [
            'transactions' => $transactions,
            'filters'      => $filters,
            'categories'   => $this->categoriesForLedger($ledger),
            'canWrite'     => $this->ledgers->canWrite($user, $ledger),
            'dailyTotals'  => $dailyTotals,
            'summary'      => $this->summarize($totals()->get()),
            'currencies'   => $ledger->currencies(),
        ]);
    }

    private function summarize(Collection $rows): array
    {
        return [
            'count'  => $rows->sum(fn (object $row): int => $row->count),
            'total'  => $rows->count() > 1 ? null : ($rows->first()->total ?? 0),
            'totals' => $rows->pluck('total', 'currency'),
        ];
    }

    public function create(Request $request): Response
    {
        $user    = $request->user();
        $ledger  = $this->writableLedger($user);
        $initial = null;
        $copyId  = $request->integer('copy');

        if ($copyId > 0) {
            $source = Transaction::query()
                ->where('ledger_id', $ledger->id)
                ->whereKey($copyId)
                ->first();

            if ($source) {
                $initial = [
                    'project'     => $source->project,
                    'category_id' => $source->category_id,
                    'amount'      => $source->currency === $ledger->default_currency ? Money::toDecimalString($source->amount) : '',
                    'remark'      => $source->remark ?? '',
                ];
            }
        }

        return Inertia::render('transactions/Create', [
            'categories'         => $this->categoriesForLedger($ledger, activeOnly: true),
            'projectSuggestions' => $this->projectSuggestions($ledger),
            'initial'            => $initial,
            'today'              => now()->toDateString(),
            'lastTransaction'    => $this->lastTransaction($ledger),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        DB::transaction(function () use ($request, $user, $ledger) {
            Transaction::create([
                'user_id'   => $user->id,
                'ledger_id' => $ledger->id,
                'currency'  => $ledger->default_currency,
                ...$this->validatedTransaction($request, $ledger),
            ]);
        }, 3);

        return redirect()
            ->route('transactions.index')
            ->with('success', '已记下这笔消费。');
    }

    public function show(Request $request, int $transaction): Response
    {
        $user   = $request->user();
        $ledger = $this->ledgers->currentFor($user);
        $record = $this->findLedgerTransaction($ledger, $transaction);

        return Inertia::render('transactions/Show', [
            'transaction' => $this->serializeTransaction($record->load('category')),
            'canWrite'    => $this->ledgers->canWrite($user, $ledger),
        ]);
    }

    public function edit(Request $request, int $transaction): Response
    {
        $user       = $request->user();
        $ledger     = $this->writableLedger($user);
        $record     = $this->findLedgerTransaction($ledger, $transaction);
        $categories = $this->categoriesForLedger($ledger, activeOnly: true);

        if (! $record->category->is_active) {
            $categories->prepend($record->category);
        }

        return Inertia::render('transactions/Edit', [
            'transaction'        => $this->serializeTransaction($record->load('category')),
            'categories'         => $categories->values(),
            'projectSuggestions' => $this->projectSuggestions($ledger),
        ]);
    }

    public function update(Request $request, int $transaction): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        DB::transaction(function () use ($request, $ledger, $transaction) {
            $record = $this->findLedgerTransaction($ledger, $transaction);
            $record->update($this->validatedTransaction($request, $ledger, $record));
        }, 3);

        return redirect()
            ->route('transactions.show', $transaction)
            ->with('success', '消费记录已更新。');
    }

    public function destroy(Request $request, int $transaction): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $record = $this->findLedgerTransaction($ledger, $transaction);
        $record->delete();

        return redirect()
            ->route('transactions.index')
            ->with('success', '消费记录已删除。');
    }

    public function suggestions(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        return response()->json([
            'items' => $this->projectSuggestions($this->ledgers->currentFor($request->user()), $query),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $user         = $request->user();
        $ledger       = $this->ledgers->currentFor($user);
        $filters      = $this->normalizeFilters($request);
        $transactions = $this->filteredQuery($ledger, $filters)
            ->with('category')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->get();

        $filename = 'personal-ledger-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['日期', '项目', '金额', '分类', '备注', '币种']);

            foreach ($transactions as $transaction) {
                fputcsv($handle, [
                    $transaction->occurred_on->format('Y-m-d'),
                    $transaction->project,
                    Money::format($transaction->amount, $transaction->currency),
                    $transaction->category?->name ?? '',
                    $transaction->remark          ?? '',
                    $transaction->currency,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function normalizeFilters(Request $request): array
    {
        $request->validate(['currency' => ['nullable', 'string', Rule::in(array_keys(Money::SYMBOLS))]]);
        $sort = (string) $request->query('sort', 'date_desc');
        if (! in_array($sort, ['date_desc', 'date_asc', 'amount_desc', 'amount_asc'], true)) {
            $sort = 'date_desc';
        }

        $categoryId = $request->query('category_id');
        $categoryId = $categoryId !== null && $categoryId !== '' && ctype_digit((string) $categoryId)
            ? (string) $categoryId
            : '';

        return [
            'currency'    => (string) $request->query('currency', ''),
            'from'        => $this->validDate((string) $request->query('from', '')),
            'to'          => $this->validDate((string) $request->query('to', '')),
            'category_id' => $categoryId,
            'search'      => mb_substr(trim((string) $request->query('search', '')), 0, 80),
            'sort'        => $sort,
        ];
    }

    private function filteredQuery(Ledger $ledger, array $filters): Builder
    {
        $query = Transaction::query()->where('transactions.ledger_id', $ledger->id);

        if ($filters['currency'] !== '') {
            $query->where('currency', $filters['currency']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('occurred_on', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('occurred_on', '<=', $filters['to']);
        }

        if ($filters['category_id'] !== '') {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if ($filters['search'] !== '') {
            $needle = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filters['search']).'%';
            $query->where(function (Builder $builder) use ($needle) {
                $builder->where('project', 'like', $needle)
                    ->orWhere('remark', 'like', $needle);
            });
        }

        match ($filters['sort']) {
            'date_asc'    => $query->orderBy('occurred_on')->orderBy('id'),
            'amount_desc' => $query->orderByDesc('amount')->orderByDesc('occurred_on'),
            'amount_asc'  => $query->orderBy('amount')->orderByDesc('occurred_on'),
            default       => $query->orderByDesc('occurred_on')->orderByDesc('id'),
        };

        return $query;
    }

    private function validatedTransaction(Request $request, Ledger $ledger, ?Transaction $existing = null): array
    {
        $validated = $request->validate([
            'occurred_on' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:2100-01-01'],
            'project'     => ['required', 'string', 'max:120'],
            'amount'      => ['required', 'string', 'max:20'],
            'category_id' => ['required', 'integer'],
            'remark'      => ['nullable', 'string', 'max:2000'],
        ], [
            'occurred_on.required'    => '请选择消费日期。',
            'occurred_on.date_format' => '消费日期格式不正确。',
            'project.required'        => '请填写项目名称。',
            'project.max'             => '项目名称不能超过 120 个字符。',
            'amount.required'         => '请填写金额。',
            'category_id.required'    => '请选择分类。',
        ]);

        $currency = $existing?->currency ?? $ledger->default_currency;
        if ($request->input('expected_currency', $currency) !== $currency) {
            throw ValidationException::withMessages([
                'amount' => "账本默认货币已改为 {$currency}，请核对金额后重新保存。",
            ]);
        }

        $cents = Money::parseToCents($validated['amount'], $currency);
        if ($cents === null || $cents <= 0) {
            throw ValidationException::withMessages([
                'amount' => '请输入大于 0 的金额，最多保留两位小数。',
            ]);
        }

        $category = Category::withTrashed()
            ->where('ledger_id', $ledger->id)
            ->whereKey($validated['category_id'])
            ->first();

        if (! $category) {
            throw ValidationException::withMessages([
                'category_id' => '所选分类不存在。',
            ]);
        }

        if (($category->trashed() || ! $category->is_active) && $existing?->category_id !== $category->id) {
            throw ValidationException::withMessages([
                'category_id' => '已删除或停用的分类不能用于新增记账。',
            ]);
        }

        return [
            'occurred_on' => $validated['occurred_on'],
            'project'     => trim($validated['project']),
            'amount'      => $cents,
            'category_id' => $category->id,
            'remark'      => filled($validated['remark'] ?? null) ? trim($validated['remark']) : null,
        ];
    }

    private function findLedgerTransaction(Ledger $ledger, int $id): Transaction
    {
        return Transaction::query()
            ->where('ledger_id', $ledger->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    private function categoriesForLedger(Ledger $ledger, bool $activeOnly = false)
    {
        return Category::query()
            ->where('ledger_id', $ledger->id)
            ->when($activeOnly, fn (Builder $query) => $query->where('is_active', true))
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id'        => $category->id,
                'name'      => $category->name,
                'icon'      => $category->icon,
                'color'     => $category->color,
                'sort'      => $category->sort,
                'is_active' => $category->is_active,
            ])
            ->values();
    }

    private function projectSuggestions(Ledger $ledger, string $query = ''): array
    {
        $counts = DB::table('transactions')
            ->where('ledger_id', $ledger->id)
            ->whereNull('deleted_at')
            ->selectRaw('project, COUNT(*) as usage_count, MAX(occurred_on) as last_occurred_on')
            ->groupBy('project')
            ->get()
            ->keyBy('project');

        $latest = Transaction::query()
            ->where('transactions.ledger_id', $ledger->id)
            ->whereRaw('transactions.id = (
                SELECT t2.id FROM transactions t2
                WHERE t2.ledger_id = transactions.ledger_id AND t2.project = transactions.project AND t2.deleted_at IS NULL
                ORDER BY t2.occurred_on DESC, t2.id DESC LIMIT 1
            )')
            ->get(['project', 'category_id', 'occurred_on'])
            ->keyBy('project');

        /** @var list<array{project: string, category_id: int|null, count: int, last_occurred_on: string}> $suggestions */
        $suggestions = [];
        foreach ($counts as $project => $countRow) {
            $latestRecord  = $latest->get($project);
            $suggestions[] = [
                'project'          => (string) $project,
                'category_id'      => $latestRecord instanceof Transaction ? $latestRecord->category_id : null,
                'count'            => (int) $countRow->usage_count,
                'last_occurred_on' => $latestRecord instanceof Transaction
                    ? substr((string) $latestRecord->occurred_on, 0, 10)
                    : substr((string) $countRow->last_occurred_on, 0, 10),
            ];
        }

        if ($query !== '') {
            $needle      = mb_strtolower($query);
            $suggestions = array_values(array_filter(
                $suggestions,
                fn (array $item): bool => str_contains(mb_strtolower((string) $item['project']), $needle),
            ));
        }

        usort($suggestions, function (array $left, array $right): int {
            return [$right['count'], $right['last_occurred_on']] <=> [$left['count'], $left['last_occurred_on']];
        });

        return array_slice($suggestions, 0, 80);
    }

    private function lastTransaction(Ledger $ledger): ?array
    {
        $last = Transaction::query()
            ->where('ledger_id', $ledger->id)
            ->with('category')
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->first();

        if (! $last) {
            return null;
        }

        return [
            'id'          => $last->id,
            'project'     => $last->project,
            'amount'      => $last->amount,
            'currency'    => $last->currency,
            'remark'      => $last->remark,
            'category_id' => $last->category_id,
            'category'    => [
                'id'    => $last->category->id,
                'name'  => $last->category->name,
                'icon'  => $last->category->icon,
                'color' => $last->category->color,
            ],
        ];
    }

    private function serializeTransaction(Transaction $transaction): array
    {
        return [
            'id'          => $transaction->id,
            'occurred_on' => substr((string) $transaction->occurred_on, 0, 10),
            'project'     => $transaction->project,
            'amount'      => $transaction->amount,
            'currency'    => $transaction->currency,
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

    private function validDate(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '';
    }
}
