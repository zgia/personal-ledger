<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\CategoryService;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(CategoryService $categoryService, LedgerService $ledgerService): void
    {
        $user = User::firstOrCreate(
            ['username' => 'demo'],
            [
                'name' => 'Demo User',
                'password' => Hash::make('password'),
            ],
        );

        $ledgerService->ensureDefaultLedger($user);
        $categoryService->createDefaultsFor($user);
    }
}
