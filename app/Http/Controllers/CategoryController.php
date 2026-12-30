<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ledger;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\CategoryCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly LedgerService $ledgers)
    {
    }

    public function index(Request $request): Response
    {
        $user   = $request->user();
        $ledger = $this->currentLedger($user);

        $categories = Category::query()
            ->where('ledger_id', $ledger->id)
            ->withCount('transactions')
            ->orderBy('sort')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => $this->serialize($category));

        return Inertia::render('categories/Index', [
            'categories'   => $categories,
            'iconOptions'  => CategoryCatalog::ICONS,
            'colorOptions' => CategoryCatalog::COLORS,
            'canWrite'     => $this->ledgers->canWrite($user, $ledger),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $data   = $this->validateCategory($request, $ledger);
        $nextSort = (int) Category::query()->where('ledger_id', $ledger->id)->max('sort') + 1;

        $ledger->categories()->create([
            ...$data,
            'user_id'   => $user->id,
            'sort'      => $nextSort,
            'is_active' => true,
        ]);

        return back()->with('success', '新类目已添加。');
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $record = $this->findLedgerCategory($ledger, $category);
        $data   = $this->validateCategory($request, $ledger, $record);

        $record->update($data);

        return back()->with('success', '类目已更新。');
    }

    public function destroy(Request $request, int $category): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $record = $this->findLedgerCategory($ledger, $category);

        $record->delete();

        return back()->with('success', '类目已删除。');
    }

    public function merge(Request $request): RedirectResponse
    {
        $ledger = $this->writableLedger($request->user());
        $data = $request->validate([
            'target_id'    => ['required', 'integer'],
            'source_ids'   => ['required', 'array', 'list', 'min:1'],
            'source_ids.*' => ['required', 'integer', 'distinct'],
        ], [
            'target_id.required'    => '请选择要保留的分类。',
            'source_ids.required'   => '请至少选择一个要合并的分类。',
            'source_ids.*.distinct' => '请勿重复选择分类。',
        ]);

        $moved = DB::transaction(function () use ($ledger, $data): int {
            $target = $ledger->categories()->where('is_active', true)->whereKey($data['target_id'])->first();
            if (! $target) {
                throw ValidationException::withMessages(['target_id' => '请选择当前账本中已启用的分类。']);
            }

            $sources = $ledger->categories()->whereKeyNot($target->id)->whereKey($data['source_ids'])->get();
            if ($sources->count() !== count($data['source_ids'])) {
                throw ValidationException::withMessages(['source_ids' => '待合并的分类无效，请重新选择。']);
            }

            // 逐笔触发模型事件，保留每笔消费的变更前后快照。
            $count = 0;
            foreach ($ledger->transactions()->whereIn('category_id', $data['source_ids'])->lazyById() as $expense) {
                $expense->update(['category_id' => $target->id]);
                $count++;
            }
            foreach ($sources as $source) {
                $source->delete();
            }

            return $count;
        }, 3);

        return back()->with('success', "分类已合并，已迁移 {$moved} 笔消费记录。");
    }

    public function reorder(Request $request): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $validated = $request->validate([
            'ids'   => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $ids        = array_map('intval', $validated['ids']);
        $ownedCount = Category::query()
            ->where('ledger_id', $ledger->id)
            ->whereIn('id', $ids)
            ->count();

        if ($ownedCount !== count($ids)) {
            throw ValidationException::withMessages(['ids' => '排序列表包含无效的类目。']);
        }

        DB::transaction(function () use ($ledger, $ids) {
            foreach ($ids as $index => $id) {
                $category = Category::query()
                    ->where('ledger_id', $ledger->id)
                    ->whereKey($id)
                    ->firstOrFail();
                $category->update(['sort' => $index + 1]);
            }
        });

        return back()->with('success', '类目顺序已更新。');
    }

    public function toggle(Request $request, int $category): RedirectResponse
    {
        $user   = $request->user();
        $ledger = $this->writableLedger($user);
        $record = $this->findLedgerCategory($ledger, $category);
        $nextState = ! $record->is_active;

        if (! $nextState && ! Category::query()
            ->where('ledger_id', $ledger->id)
            ->where('is_active', true)
            ->whereKeyNot($record->id)
            ->exists()) {
            return back()->with('error', '至少需要保留一个启用的类目。');
        }

        $record->update(['is_active' => $nextState]);

        return back()->with('success', $nextState ? '类目已启用。' : '类目已停用，历史记录仍会保留。');
    }

    private function validateCategory(Request $request, Ledger $ledger, ?Category $existing = null): array
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:30',
                Rule::unique('categories', 'name')
                    ->where(fn ($query) => $query->where('ledger_id', $ledger->id)->whereNull('deleted_at'))
                    ->ignore($existing?->id),
            ],
            'icon'  => ['required', 'string', Rule::in(CategoryCatalog::ICONS)],
            'color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'name.required' => '请填写类目名称。',
            'name.unique'   => '当前账本里已有同名类目了。',
            'name.max'      => '类目名称不能超过 30 个字符。',
            'icon.in'       => '请选择有效的图标。',
            'color.regex'   => '请选择有效的颜色。',
        ]);

        return [
            'name'  => trim($validated['name']),
            'icon'  => $validated['icon'],
            'color' => strtoupper($validated['color']),
        ];
    }

    private function currentLedger(User $user): Ledger
    {
        $ledger = $this->ledgers->currentFor($user);
        abort_unless((int) $ledger->user_id === $user->id || $this->ledgers->roleFor($user, $ledger) !== '', 404);

        return $ledger;
    }

    private function writableLedger(User $user): Ledger
    {
        $ledger = $this->currentLedger($user);
        abort_unless($this->ledgers->canWrite($user, $ledger), 403);

        return $ledger;
    }

    private function findLedgerCategory(Ledger $ledger, int $id): Category
    {
        return Category::query()
            ->where('ledger_id', $ledger->id)
            ->whereKey($id)
            ->firstOrFail();
    }

    private function serialize(Category $category): array
    {
        return [
            'id'                 => $category->id,
            'name'               => $category->name,
            'icon'               => $category->icon,
            'color'              => $category->color,
            'sort'               => $category->sort,
            'is_active'          => $category->is_active,
            'transactions_count' => $category->transactions_count ?? 0,
        ];
    }
}
