<?php

namespace Tests\Feature;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\BudgetUsage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13');
        $this->user = User::factory()->create();
        $this->food = Category::factory()->expense()->for($this->user)->create(['name' => 'Food']);
    }

    private function spend(Category $category, float $amount, string $date): Transaction
    {
        return Transaction::factory()->forCategory($category)->create(['amount' => $amount, 'transaction_date' => $date]);
    }

    private function usage(): BudgetUsage
    {
        return app(BudgetService::class)->forMonth($this->user, Carbon::parse('2026-12-01'))->first();
    }

    public function test_used_remaining_and_percentage_come_from_matching_transactions(): void
    {
        Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-12-01', 'amount' => 1000000]);
        $transport = Category::factory()->expense()->for($this->user)->create();
        $salary = Category::factory()->income()->for($this->user)->create();

        $this->spend($this->food, 300000, '2026-12-01');
        $this->spend($this->food, 150000, '2026-12-31');
        $this->spend($this->food, 999999, '2026-11-30');   // other month
        $this->spend($transport, 500000, '2026-12-05');     // other category
        $this->spend($salary, 8000000, '2026-12-01');       // income
        $this->spend($this->food, 700000, '2026-12-10')->delete(); // soft-deleted

        $usage = $this->usage();

        $this->assertSame(450000.0, $usage->used);
        $this->assertSame(550000.0, $usage->remaining);
        $this->assertSame(45.0, $usage->percentage);
        $this->assertSame(BudgetStatus::Safe, $usage->status);
    }

    public function test_status_thresholds(): void
    {
        $this->assertSame(BudgetStatus::Safe, BudgetStatus::fromPercentage(0));
        $this->assertSame(BudgetStatus::Safe, BudgetStatus::fromPercentage(69.99));
        $this->assertSame(BudgetStatus::Warning, BudgetStatus::fromPercentage(70));
        $this->assertSame(BudgetStatus::Warning, BudgetStatus::fromPercentage(99.99));
        $this->assertSame(BudgetStatus::Exceeded, BudgetStatus::fromPercentage(100));
        $this->assertSame(BudgetStatus::Exceeded, BudgetStatus::fromPercentage(150));
    }

    public function test_overspent_budget_is_exceeded_with_negative_remaining(): void
    {
        Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-12-01', 'amount' => 200000]);
        $this->spend($this->food, 250000, '2026-12-03');

        $usage = $this->usage();

        $this->assertSame(BudgetStatus::Exceeded, $usage->status);
        $this->assertSame(125.0, $usage->percentage);
        $this->assertSame(-50000.0, $usage->remaining);
    }

    public function test_exactly_100_percent_is_exceeded_and_just_under_is_warning(): void
    {
        $budget = Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-12-01', 'amount' => 100000]);
        $this->spend($this->food, 99960, '2026-12-03');
        $this->assertSame(BudgetStatus::Warning, $this->usage()->status); // 99.96% rounds to 100.0 for display only

        $this->spend($this->food, 40, '2026-12-04');
        $this->assertSame(BudgetStatus::Exceeded, $this->usage()->status);
    }

    public function test_user_can_set_a_budget_for_a_month(): void
    {
        $this->actingAs($this->user)->post(route('budgets.store'), [
            'category_id' => $this->food->id, 'month' => '2026-12', 'amount' => '1500000',
        ])->assertRedirect(route('budgets.index', ['month' => '2026-12']));

        $budget = Budget::first();
        $this->assertSame('2026-12-01', $budget->period->toDateString());
        $this->assertSame('1500000.00', $budget->amount);
        $this->assertSame($this->user->id, $budget->user_id);
    }

    public function test_one_budget_per_category_and_month(): void
    {
        Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-12-01']);

        $this->actingAs($this->user);
        $this->post(route('budgets.store'), ['category_id' => $this->food->id, 'month' => '2026-12', 'amount' => 1000])
            ->assertSessionHasErrors('period');
        $this->post(route('budgets.store'), ['category_id' => $this->food->id, 'month' => '2027-01', 'amount' => 1000])
            ->assertSessionHasNoErrors();
    }

    public function test_budget_needs_an_expense_category_and_positive_amount(): void
    {
        $salary = Category::factory()->income()->for($this->user)->create();

        $this->actingAs($this->user)->post(route('budgets.store'), [
            'category_id' => $salary->id, 'month' => '2026-12', 'amount' => 0,
        ])->assertSessionHasErrors(['category_id', 'amount']);
    }

    public function test_budgets_can_be_copied_from_the_previous_month(): void
    {
        $transport = Category::factory()->expense()->for($this->user)->create(['name' => 'Transport']);
        Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-11-01', 'amount' => 1000000]);
        Budget::factory()->create(['category_id' => $transport->id, 'period' => '2026-11-01', 'amount' => 400000]);
        Budget::factory()->create(['category_id' => $transport->id, 'period' => '2026-12-01', 'amount' => 450000]); // already set
        Budget::factory()->create(['period' => '2026-11-01']); // another user's budget

        $this->actingAs($this->user)->get(route('budgets.index', ['month' => '2026-12']))->assertSee('Copy 1 budget from November');

        $this->post(route('budgets.copy'), ['month' => '2026-12'])
            ->assertRedirect(route('budgets.index', ['month' => '2026-12']))
            ->assertSessionHas('success', 'Copied 1 budget from November 2026.');

        $december = $this->user->budgets()->where('period', '2026-12-01')->pluck('amount', 'category_id');
        $this->assertEquals([$this->food->id => '1000000.00', $transport->id => '450000.00'], $december->all());
        $this->assertSame(0, Budget::where('period', '2026-12-01')->where('user_id', '!=', $this->user->id)->count(), 'Other users are untouched.');

        // Running it again adds nothing.
        $this->post(route('budgets.copy'), ['month' => '2026-12'])->assertSessionHas('success', 'Nothing to copy: every budget from November 2026 is already set.');
        $this->assertSame(2, $this->user->budgets()->where('period', '2026-12-01')->count());
        $this->get(route('budgets.index', ['month' => '2026-12']))->assertDontSee('Copy 1 budget');
    }

    public function test_copy_needs_a_valid_month(): void
    {
        $this->actingAs($this->user)->post(route('budgets.copy'), ['month' => '2026-13'])->assertSessionHasErrors('month');
    }

    public function test_budget_page_shows_progress(): void
    {
        Budget::factory()->create(['category_id' => $this->food->id, 'period' => '2026-12-01', 'amount' => 1000000]);
        $this->spend($this->food, 800000, '2026-12-03');

        $this->actingAs($this->user)->get(route('budgets.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertSee('Food')
            ->assertSee('80%')
            ->assertSee('Warning')
            ->assertSee('Rp200.000 remaining');
    }
}
