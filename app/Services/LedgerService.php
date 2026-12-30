<?php

namespace App\Services;

use App\Models\Ledger;
use App\Models\LedgerMember;
use App\Models\User;
use Illuminate\Support\Collection;

class LedgerService
{
    public function ensureDefaultLedger(User $user): Ledger
    {
        $ledger = $user->ledgers()->where('is_default', true)->first()
            ?? $user->ledgers()->first();

        if (! $ledger) {
            $ledger = $user->ledgers()->create([
                'name'       => '默认账本',
                'is_default' => true,
            ]);
        }

        LedgerMember::query()->firstOrCreate(
            ['ledger_id' => $ledger->id, 'user_id' => $user->id],
            ['role' => LedgerMember::ROLE_OWNER],
        );

        app(CategoryService::class)->createDefaultsForLedger($ledger, $user);

        if (! $user->current_ledger_id || ! $this->findAccessible($user, (int) $user->current_ledger_id)) {
            $user->forceFill(['current_ledger_id' => $ledger->id])->saveQuietly();
        }

        return $ledger;
    }

    public function createLedger(User $user, string $name, string $currency = 'EUR'): Ledger
    {
        $ledger = $user->ledgers()->create([
            'name'             => trim($name),
            'default_currency' => $currency,
            'is_default'       => ! $user->ledgers()->exists(),
        ]);

        LedgerMember::create([
            'ledger_id' => $ledger->id,
            'user_id'   => $user->id,
            'role'      => LedgerMember::ROLE_OWNER,
        ]);

        app(CategoryService::class)->createDefaultsForLedger($ledger, $user);

        return $ledger;
    }

    public function currentFor(User $user): Ledger
    {
        $this->ensureDefaultLedger($user);

        return $this->findAccessible($user, (int) $user->current_ledger_id)
            ?? throw new \RuntimeException('找不到当前账本。');
    }

    public function select(User $user, int $ledgerId): Ledger
    {
        $ledger = $this->findAccessible($user, $ledgerId) ?? abort(404);
        $user->forceFill(['current_ledger_id' => $ledger->id])->saveQuietly();

        return $ledger;
    }

    public function accessibleLedgers(User $user): Collection
    {
        $this->ensureDefaultLedger($user);

        $owned = $user->ledgers()->with('owner')->orderByDesc('is_default')->orderBy('id')->get()
            ->map(fn (Ledger $ledger): array => $this->serialize($ledger, LedgerMember::ROLE_OWNER));

        $shared = $user->memberLedgers()->with('owner')->where('ledgers.user_id', '!=', $user->id)
            ->orderBy('ledgers.id')->get()
            ->map(fn (Ledger $ledger): array => $this->serialize(
                $ledger,
                (string) $ledger->getRelation('pivot')->role,
            ));

        return collect($owned->concat($shared)->all());
    }

    public function findAccessible(User $user, int $ledgerId): ?Ledger
    {
        return $user->accessibleLedgers()
            ->first(fn (Ledger $ledger): bool => $ledger->id === $ledgerId);
    }

    public function roleFor(User $user, Ledger $ledger): string
    {
        if ($ledger->user_id === $user->id) {
            return LedgerMember::ROLE_OWNER;
        }

        return (string) LedgerMember::query()
            ->where('ledger_id', $ledger->id)
            ->where('user_id', $user->id)
            ->value('role');
    }

    public function canWrite(User $user, Ledger $ledger): bool
    {
        return in_array($this->roleFor($user, $ledger), [LedgerMember::ROLE_OWNER, LedgerMember::ROLE_EDITOR], true);
    }

    private function serialize(Ledger $ledger, string $role): array
    {
        return [
            'id'               => $ledger->id,
            'name'             => $ledger->name,
            'default_currency' => $ledger->default_currency,
            'is_default'       => $ledger->is_default,
            'role'             => $role,
            'can_write'        => in_array($role, [LedgerMember::ROLE_OWNER, LedgerMember::ROLE_EDITOR], true),
            'owner'            => [
                'id'       => $ledger->owner->id,
                'name'     => $ledger->owner->name,
                'username' => $ledger->owner->username,
            ],
        ];
    }
}
