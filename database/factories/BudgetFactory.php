<?php

namespace Database\Factories;

use App\Models\Budget;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Budget>
 */
class BudgetFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => Category::factory()->expense(),
            'user_id' => fn (array $attributes) => Category::find($attributes['category_id'])->user_id,
            'period' => now()->startOfMonth()->toDateString(),
            'amount' => fake()->numberBetween(5, 30) * 100000,
        ];
    }
}
