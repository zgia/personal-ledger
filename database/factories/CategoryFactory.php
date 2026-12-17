<?php

namespace Database\Factories;

use App\Models\Ledger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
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
            'name' => fake()->unique()->words(2, true),
            'icon' => 'Ellipsis',
            'color' => '#718B75',
            'sort' => 0,
            'is_active' => true,
        ];
    }
}
