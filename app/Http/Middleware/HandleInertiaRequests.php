<?php

namespace App\Http\Middleware;

use App\Services\LedgerService;
use App\Support\Money;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user          = $request->user();
        $ledgers       = [];
        $currentLedger = null;

        if ($user) {
            $service       = app(LedgerService::class);
            $ledgers       = $service->accessibleLedgers($user);
            $currentLedger = $ledgers->firstWhere('id', $user->current_ledger_id)
                ?? $ledgers->first();
        }

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'auth'    => [
                'user' => $user ? [
                    'id'       => $user->id,
                    'name'     => $user->name,
                    'username' => $user->username,
                ] : null,
            ],
            'currencySymbols' => Money::SYMBOLS,
            'ledgers'         => $ledgers,
            'currentLedger'   => $currentLedger,
            'flash'           => [
                'success' => fn () => $request->session()->get('success'),
                'error'   => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
