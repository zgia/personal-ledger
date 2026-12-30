<?php

namespace App\Http\Controllers;

use App\Models\Ledger;
use App\Models\LedgerMember;
use App\Models\User;
use App\Services\LedgerService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LedgerController extends Controller
{
    public function __construct(private readonly LedgerService $ledgers) {}

    public function index(Request $request): Response
    {
        $user    = $request->user();
        $current = $this->ledgers->currentFor($user);

        return Inertia::render('ledgers/Index', [
            'ledgers'   => $this->ledgers->accessibleLedgers($user),
            'currentId' => $current->id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:80'],
            'default_currency' => ['sometimes', 'required', 'string', Rule::in(array_keys(Money::SYMBOLS))],
        ], [
            'default_currency.in' => '请选择支持的货币。',
            'name.required'       => '请填写账本名称。',
            'name.max'            => '账本名称不能超过 80 个字符。',
        ]);

        $ledger = $this->ledgers->createLedger($user, $data['name'], $data['default_currency'] ?? 'EUR');
        $this->ledgers->select($user, $ledger->id);

        return back()->with('success', '新账本已创建并切换。');
    }

    public function update(Request $request, Ledger $ledger): RedirectResponse
    {
        $this->authorizeOwner($request->user(), $ledger);
        $ledger->update($request->validate([
            'default_currency' => ['required', 'string', Rule::in(array_keys(Money::SYMBOLS))],
        ], [
            'default_currency.in' => '请选择支持的货币。',
        ]));

        return back()->with('success', '默认货币已更新。');
    }

    public function switch(Request $request, Ledger $ledger): RedirectResponse
    {
        $user = $request->user();
        $this->ledgers->select($user, $ledger->id);

        return back()->with('success', "已切换到「{$ledger->name}」。");
    }

    public function show(Request $request, Ledger $ledger): Response
    {
        $user = $request->user();
        $this->authorizeOwner($user, $ledger);

        return Inertia::render('ledgers/Show', [
            'ledger'  => $ledger->load('owner'),
            'members' => $ledger->members()->with('user')->orderBy('id')->get()->map(fn (LedgerMember $member): array => [
                'id'       => $member->id,
                'user_id'  => $member->user_id,
                'name'     => $member->user->name,
                'username' => $member->user->username,
                'role'     => $member->role,
            ])->values(),
        ]);
    }

    public function storeMember(Request $request, Ledger $ledger): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwner($user, $ledger);

        $data = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'role'     => ['required', Rule::in([LedgerMember::ROLE_EDITOR, LedgerMember::ROLE_VIEWER])],
        ], [
            'username.required' => '请填写用户名。',
            'role.required'     => '请选择权限。',
        ]);

        $target = User::query()->where('username', $data['username'])->first();
        if (! $target) {
            throw ValidationException::withMessages(['username' => '找不到这个用户名。']);
        }

        if ($target->id === $user->id) {
            throw ValidationException::withMessages(['username' => '不能给自己重复授权。']);
        }

        if ($ledger->members()->where('user_id', $target->id)->where('role', LedgerMember::ROLE_OWNER)->exists()) {
            throw ValidationException::withMessages(['username' => '这是账本所有者，无需重复授权。']);
        }

        $member = $ledger->members()->where('user_id', $target->id)->first();
        if ($member) {
            $member->update(['role' => $data['role']]);
            $message = '授权权限已更新。';
        } else {
            $ledger->members()->create([
                'user_id' => $target->id,
                'role'    => $data['role'],
            ]);
            $message = '已授权该用户访问账本。';
        }

        return back()->with('success', $message);
    }

    public function destroyMember(Request $request, Ledger $ledger, User $memberUser): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeOwner($user, $ledger);

        if ($memberUser->id === $ledger->user_id) {
            throw ValidationException::withMessages(['member' => '不能移除账本所有者。']);
        }

        $member = $ledger->members()->where('user_id', $memberUser->id)->firstOrFail();
        $member->delete();

        if ($memberUser->current_ledger_id === $ledger->id) {
            $memberUser->forceFill([
                'current_ledger_id' => $this->ledgers->ensureDefaultLedger($memberUser)->id,
            ])->saveQuietly();
        }

        return back()->with('success', '已取消该用户的访问权限。');
    }

    private function authorizeOwner(User $user, Ledger $ledger): void
    {
        abort_unless($ledger->user_id === $user->id, 404);
    }
}
