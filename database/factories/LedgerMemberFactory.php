<?php

namespace Database\Factories;

use App\Models\Ledger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class LedgerMemberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ledger_id' => Ledger::factory(),
            'user_id' => User::factory(),
            'role' => 'viewer',
        ];
    }
}
