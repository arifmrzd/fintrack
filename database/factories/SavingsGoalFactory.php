<?php

namespace Database\Factories;

use App\Models\SavingsGoal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavingsGoal>
 */
class SavingsGoalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['Emergency Fund', 'New Laptop', 'Holiday', 'Wedding', 'Motorbike']),
            'target_amount' => fake()->numberBetween(5, 50) * 1000000,
            'target_date' => now()->addMonths(fake()->numberBetween(3, 24))->toDateString(),
            'description' => fake()->sentence(),
        ];
    }
}
