<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Ledger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'ledger_id' => function (array $attributes) {
                return Ledger::query()
                    ->where('user_id', $attributes['user_id'])
                    ->orderByDesc('is_default')
                    ->value('id')
                    ?? Ledger::factory()->create(['user_id' => $attributes['user_id'], 'is_default' => true])->id;
            },
            'occurred_on' => now()->toDateString(),
            'project' => fake()->company(),
            'amount' => fake()->numberBetween(100, 10000),
            'category_id' => function (array $attributes) {
                return Category::factory()->create([
                    'user_id' => $attributes['user_id'],
                    'ledger_id' => $attributes['ledger_id'],
                ])->id;
            },
            'remark' => null,
        ];
    }
}
