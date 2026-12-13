<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecurringTransaction>
 */
class RecurringTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'expense',
            'category_id' => fn (array $attributes) => Category::factory()->create([
                'user_id' => $attributes['user_id'],
                'type' => $attributes['type'],
            ]),
            'amount' => 350000,
            'description' => 'Internet bill',
            'payment_method' => 'bank_transfer',
            'frequency' => 'monthly',
            'start_date' => today()->toDateString(),
            'next_date' => fn (array $attributes) => $attributes['start_date'],
            'end_date' => null,
            'active' => true,
        ];
    }

    public function forCategory(Category $category): static
    {
        return $this->state([
            'user_id' => $category->user_id,
            'category_id' => $category->id,
            'type' => $category->type,
        ]);
    }
}
