<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Ledger;
use App\Models\LedgerMember;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function log(string $action, Model $model, ?array $before = null, ?array $after = null): void
    {
        $ledgerId = match (true) {
            $model instanceof Ledger => $model->id,
            default                  => $model->getAttribute('ledger_id'),
        };

        AuditLog::create([
            'ledger_id'      => $ledgerId,
            'user_id'        => auth()->id(),
            'action'         => $action,
            'auditable_type' => $model::class,
            'auditable_id'   => $model->getKey(),
            'before'         => $before,
            'after'          => $after,
        ]);
    }

    public static function snapshot(Model $model, bool $original = false): array
    {
        $value = fn (string $key): mixed => $original
            ? $model->getRawOriginal($key)
            : $model->getAttribute($key);

        if ($model instanceof Transaction) {
            return [
                'ledger_id'   => $value('ledger_id'),
                'user_id'     => $value('user_id'),
                'occurred_on' => substr((string) $value('occurred_on'), 0, 10),
                'project'     => $value('project'),
                'amount'      => (int) $value('amount'),
                'currency'    => $value('currency') ?? 'EUR',
                'category_id' => $value('category_id'),
                'remark'      => $value('remark'),
            ];
        }

        if ($model instanceof Category) {
            return [
                'ledger_id' => $value('ledger_id'),
                'user_id'   => $value('user_id'),
                'name'      => $value('name'),
                'icon'      => $value('icon'),
                'color'     => $value('color'),
                'sort'      => (int) $value('sort'),
                'is_active' => (bool) $value('is_active'),
            ];
        }

        if ($model instanceof Ledger) {
            return [
                'user_id'          => $value('user_id'),
                'name'             => $value('name'),
                'is_default'       => (bool) $value('is_default'),
                'default_currency' => $value('default_currency'),
            ];
        }

        if ($model instanceof LedgerMember) {
            return [
                'ledger_id' => $value('ledger_id'),
                'user_id'   => $value('user_id'),
                'role'      => $value('role'),
            ];
        }

        return $model->attributesToArray();
    }
}
