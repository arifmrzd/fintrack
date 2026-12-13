<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'expense',
            // A category of the same owner and type, unless one is given.
            'category_id' => fn (array $attributes) => Category::factory()->create([
                'user_id' => $attributes['user_id'],
                'type' => $attributes['type'],
            ]),
            'amount' => fake()->numberBetween(10, 500) * 1000,
            'transaction_date' => fake()->dateTimeBetween('-3 months')->format('Y-m-d'),
            'description' => fake()->sentence(3),
            'payment_method' => fake()->randomElement(PaymentMethod::cases()),
        ];
    }

    /** Use an existing category: owner and type follow it. */
    public function forCategory(Category $category): static
    {
        return $this->state([
            'user_id' => $category->user_id,
            'category_id' => $category->id,
            'type' => $category->type,
        ]);
    }
}
