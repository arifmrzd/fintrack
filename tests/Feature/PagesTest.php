<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every page renders for a new user (no data) and for a user with data. */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        'dashboard', 'transactions.index', 'transactions.create', 'categories.index', 'categories.create',
        'budgets.index', 'budgets.create', 'savings-goals.index', 'savings-goals.create', 'analytics.index', 'profile.edit',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13');
    }

    public function test_pages_render_for_a_user_without_data(): void
    {
        $user = User::factory()->create();

        foreach (self::PAGES as $page) {
            $this->actingAs($user)->get(route($page))->assertOk();
        }

        $this->get(route('analytics.index'))->assertSee('Not enough history for a forecast yet');
        $this->get(route('dashboard'))->assertSee('No income or expenses in these six months')->assertDontSee('data-chart', false);
    }

    public function test_pages_render_with_data(): void
    {
        $user = User::factory()->create();
        $salary = Category::factory()->income()->for($user)->create(['name' => 'Salary']);
        $food = Category::factory()->expense()->for($user)->create(['name' => 'Food']);
        foreach (['2026-09-10', '2026-10-10', '2026-11-10', '2026-12-10'] as $date) {
            Transaction::factory()->forCategory($salary)->create(['amount' => 8000000, 'transaction_date' => $date]);
            Transaction::factory()->forCategory($food)->create(['amount' => 1500000, 'transaction_date' => $date]);
        }
        $goal = SavingsGoal::factory()->for($user)->create();

        foreach (self::PAGES as $page) {
            $this->actingAs($user)->get(route($page))->assertOk();
        }
        $this->get(route('savings-goals.show', $goal))->assertOk();
        $this->get(route('transactions.edit', Transaction::first()))->assertOk();
        $this->get(route('categories.edit', $food))->assertOk();

        $this->get(route('dashboard'))
            ->assertSee('Rp8.000.000')       // income this month
            ->assertSee('Rp1.500.000')       // expenses this month
            ->assertSee('Rp26.000.000');     // balance: 4 × (8.000.000 − 1.500.000)

        $this->get(route('analytics.index'))
            ->assertSee('Estimated Spending')
            ->assertSee('Rp1.500.000')        // WMA of three equal months
            ->assertSee('simple statistical estimate');
    }

    public function test_dashboard_date_filter(): void
    {
        $user = User::factory()->create();
        $salary = Category::factory()->income()->for($user)->create();
        Transaction::factory()->forCategory($salary)->create(['amount' => 1234000, 'transaction_date' => '2026-11-05']);

        $this->actingAs($user)->get(route('dashboard'))->assertDontSee('Rp1.234.000</p>', false);
        $this->get(route('dashboard', ['period' => 'last_month']))->assertOk()->assertSee('Rp1.234.000');
        $this->get(route('dashboard', ['period' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30']))->assertOk()->assertSee('Rp1.234.000');
        $this->get(route('dashboard', ['period' => 'custom', 'from' => '2026-11-30', 'to' => '2026-11-01']))->assertSessionHasErrors('to');
    }
}
