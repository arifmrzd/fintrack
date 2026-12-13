<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Models\Category;
use App\Models\User;
use App\Services\CategoryService;
use App\Services\SavingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Demo account with about seven months of realistic data, for screenshots and trying the app.
 * Login: demo@fintrack.test / password
 */
class DemoSeeder extends Seeder
{
    /** expense category => [entries per month [min, max], amount range in thousands [min, max], descriptions] */
    private const EXPENSES = [
        'Food' => [[18, 26], [15, 85], ['Lunch', 'Coffee', 'Groceries', 'Dinner with friends', 'Breakfast', 'Snacks']],
        'Transportation' => [[8, 14], [10, 60], ['Ojek online', 'Fuel', 'Commuter line', 'Parking', 'Taxi']],
        'Shopping' => [[1, 4], [100, 650], ['Clothes', 'Household items', 'Skincare', 'Shoes']],
        'Entertainment' => [[1, 3], [50, 250], ['Cinema', 'Streaming subscription', 'Concert', 'Games']],
        'Healthcare' => [[0, 1], [75, 350], ['Pharmacy', 'Doctor visit', 'Vitamins']],
        'Education' => [[0, 1], [150, 500], ['Online course', 'Books', 'Workshop']],
    ];

    public function run(CategoryService $categories, SavingsService $savings): void
    {
        fake()->seed(2026);

        $user = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@fintrack.test',
        ]);
        $categories->createDefaultsFor($user);
        $cat = fn (string $type, string $name): Category => $user->categories()->where(compact('type', 'name'))->firstOrFail();

        $today = Carbon::today();
        $month = $today->copy()->startOfMonth()->subMonths(6);

        while ($month <= $today) {
            $add = function (string $type, string $category, int $amount, int $day, string $description, PaymentMethod $method) use ($user, $cat, $month, $today) {
                $date = $month->copy()->day(min($day, $month->daysInMonth));
                if ($date > $today) {
                    return;
                }
                $user->transactions()->create([
                    'category_id' => $cat($type, $category)->id,
                    'type' => $type,
                    'amount' => $amount,
                    'transaction_date' => $date->toDateString(),
                    'description' => $description,
                    'payment_method' => $method,
                ]);
            };

            $add('income', 'Salary', 8_500_000, 1, 'Monthly salary', PaymentMethod::BankTransfer);
            if (fake()->boolean(60)) {
                $add('income', 'Freelance', fake()->numberBetween(8, 35) * 100_000, fake()->numberBetween(5, 25), 'Freelance design project', PaymentMethod::BankTransfer);
            }
            if (fake()->boolean(35)) {
                $add('income', 'Investment', fake()->numberBetween(15, 50) * 10_000, 20, 'Mutual fund return', PaymentMethod::BankTransfer);
            }

            $add('expense', 'Bills', 2_000_000, 2, 'Boarding house rent', PaymentMethod::BankTransfer);
            $add('expense', 'Bills', fake()->numberBetween(32, 48) * 10_000, 5, 'Electricity token', PaymentMethod::EWallet);
            $add('expense', 'Bills', 330_000, 7, 'Home internet', PaymentMethod::BankTransfer);
            $add('expense', 'Bills', 100_000, 8, 'Mobile data plan', PaymentMethod::EWallet);

            foreach (self::EXPENSES as $category => [[$minCount, $maxCount], [$minAmount, $maxAmount], $descriptions]) {
                for ($i = fake()->numberBetween($minCount, $maxCount); $i > 0; $i--) {
                    $add(
                        'expense',
                        $category,
                        fake()->numberBetween($minAmount, $maxAmount) * 1000,
                        fake()->numberBetween(1, 28),
                        fake()->randomElement($descriptions),
                        fake()->randomElement([PaymentMethod::Cash, PaymentMethod::EWallet, PaymentMethod::DebitCard]),
                    );
                }
            }

            $month->addMonth();
        }

        foreach ([2, 1, 0] as $monthsAgo) {
            $period = $today->copy()->startOfMonth()->subMonths($monthsAgo)->toDateString();
            foreach (['Food' => 1_400_000, 'Transportation' => 450_000, 'Shopping' => 800_000, 'Entertainment' => 300_000, 'Bills' => 2_900_000] as $name => $amount) {
                $user->budgets()->create(['category_id' => $cat('expense', $name)->id, 'period' => $period, 'amount' => $amount]);
            }
        }

        $emergency = $user->savingsGoals()->create([
            'name' => 'Emergency Fund',
            'target_amount' => 25_000_000,
            'target_date' => $today->copy()->addYear()->toDateString(),
            'description' => 'Six months of living costs.',
        ]);
        $laptop = $user->savingsGoals()->create([
            'name' => 'New Laptop',
            'target_amount' => 14_000_000,
            'target_date' => $today->copy()->addMonths(5)->toDateString(),
            'description' => 'For design work.',
        ]);
        $concert = $user->savingsGoals()->create([
            'name' => 'Concert Ticket',
            'target_amount' => 2_500_000,
            'target_date' => $today->copy()->subMonth()->toDateString(),
        ]);

        foreach ([5, 4, 3, 2, 1, 0] as $monthsAgo) {
            $date = $today->copy()->startOfMonth()->subMonths($monthsAgo)->day(3)->min($today)->toDateString();
            $savings->deposit($emergency, 1_000_000, $date, 'Monthly saving');
            $savings->deposit($laptop, 750_000, $date, 'Monthly saving');
        }
        $savings->withdraw($emergency, 400_000, $today->copy()->subMonths(2)->day(15)->toDateString(), 'Motorbike repair');
        $savings->deposit($concert, 1_500_000, $today->copy()->subMonths(4)->day(10)->toDateString());
        $savings->deposit($concert, 1_000_000, $today->copy()->subMonths(3)->day(10)->toDateString());

        // Recurring rules start next month, so they don't duplicate the history above.
        $next = $today->copy()->startOfMonth()->addMonth();
        foreach ([
            ['income', 'Salary', 8_500_000, 1, 'Monthly salary', 'bank_transfer'],
            ['expense', 'Bills', 350_000, 5, 'Home internet', 'bank_transfer'],
            ['expense', 'Entertainment', 54_990, 12, 'Music streaming', 'e_wallet'],
        ] as [$type, $category, $amount, $day, $description, $method]) {
            $rule = $user->recurringTransactions()->make([
                'category_id' => $cat($type, $category)->id,
                'type' => $type,
                'amount' => $amount,
                'description' => $description,
                'payment_method' => $method,
                'frequency' => 'monthly',
                'start_date' => $next->copy()->day($day)->toDateString(),
            ]);
            $rule->next_date = $rule->start_date;
            $rule->save();
        }
    }
}
