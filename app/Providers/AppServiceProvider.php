<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Ledger;
use App\Models\LedgerMember;
use App\Models\Transaction;
use App\Support\AuditLogger;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $models = [Ledger::class, LedgerMember::class, Category::class, Transaction::class];

        foreach ($models as $model) {
            $model::created(function ($record): void {
                AuditLogger::log('created', $record, null, AuditLogger::snapshot($record));
            });
        }

        foreach ($models as $model) {
            $model::updated(function ($record): void {
                AuditLogger::log('updated', $record, AuditLogger::snapshot($record, true), AuditLogger::snapshot($record));
            });

            $model::deleted(function ($record): void {
                AuditLogger::log('deleted', $record, AuditLogger::snapshot($record, true), null);
            });
        }
    }
}
