<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Ledger;
use App\Models\User;
use App\Support\CategoryCatalog;

class CategoryService
{
    public function createDefaultsFor(User $user): void
    {
        $ledger = app(LedgerService::class)->ensureDefaultLedger($user);
        $this->createDefaultsForLedger($ledger, $user);
    }

    public function createDefaultsForLedger(Ledger $ledger, User $user): void
    {
        if (Category::withTrashed()->where('ledger_id', $ledger->id)->exists()) {
            return;
        }

        foreach (CategoryCatalog::defaults() as $index => $category) {
            $ledger->categories()->create([
                ...$category,
                'user_id'   => $user->id,
                'sort'      => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
