<?php

namespace Tests\Feature;

use App\Enums\SavingsGoalStatus;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SavingsGoalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private SavingsGoal $goal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13');
        $this->user = User::factory()->create();
        // Rp10.000.000 income, Rp2.000.000 expense → Rp8.000.000 available
        Transaction::factory()->forCategory(Category::factory()->income()->for($this->user)->create())->create(['amount' => 10000000, 'transaction_date' => '2026-12-01']);
        Transaction::factory()->forCategory(Category::factory()->expense()->for($this->user)->create())->create(['amount' => 2000000, 'transaction_date' => '2026-12-02']);
        $this->goal = SavingsGoal::factory()->for($this->user)->create(['target_amount' => 5000000]);
    }

    private function move(string $type, float $amount)
    {
        return $this->actingAs($this->user)->post(route('savings-goals.entries.store', $this->goal), [
            'type' => $type, 'amount' => $amount, 'transaction_date' => '2026-12-10', 'note' => 'test',
        ]);
    }

    public function test_user_can_create_a_goal(): void
    {
        $this->actingAs($this->user)->post(route('savings-goals.store'), [
            'name' => 'Laptop', 'target_amount' => '14000000', 'target_date' => '2027-06-30', 'description' => 'For work',
        ])->assertRedirect();

        $goal = $this->user->savingsGoals()->where('name', 'Laptop')->first();
        $this->assertSame('0.00', $goal->current_amount);
        $this->assertSame(SavingsGoalStatus::Active, $goal->status);
    }

    public function test_current_amount_cannot_be_mass_assigned(): void
    {
        $this->actingAs($this->user)->post(route('savings-goals.store'), [
            'name' => 'Cheat', 'target_amount' => 1000, 'current_amount' => 999999, 'status' => 'completed',
        ]);

        $goal = $this->user->savingsGoals()->where('name', 'Cheat')->first();
        $this->assertSame('0.00', $goal->current_amount);
        $this->assertSame(SavingsGoalStatus::Active, $goal->status);
    }

    public function test_deposit_and_withdraw_update_progress_and_history(): void
    {
        $this->move('deposit', 2000000)->assertSessionHasNoErrors();
        $this->move('withdrawal', 500000)->assertSessionHasNoErrors();

        $this->goal->refresh();
        $this->assertSame('1500000.00', $this->goal->current_amount);
        $this->assertSame(30.0, $this->goal->progress);
        $this->assertSame(3500000.0, $this->goal->remaining);
        $this->assertSame(2, $this->goal->entries()->count());
    }

    public function test_reaching_the_target_completes_the_goal_and_withdrawing_reopens_it(): void
    {
        $this->move('deposit', 5000000);
        $this->goal->refresh();
        $this->assertSame(SavingsGoalStatus::Completed, $this->goal->status);
        $this->assertSame(100.0, $this->goal->progress);
        $this->assertSame(0.0, $this->goal->remaining);

        $this->move('withdrawal', 1);
        $this->assertSame(SavingsGoalStatus::Active, $this->goal->fresh()->status);
    }

    public function test_cannot_withdraw_more_than_saved(): void
    {
        $this->move('deposit', 1000000);
        $this->move('withdrawal', 1000001)->assertSessionHasErrors('amount');

        $this->assertSame('1000000.00', $this->goal->fresh()->current_amount);
        $this->assertSame(1, $this->goal->entries()->count());
    }

    public function test_cannot_deposit_more_than_available_balance(): void
    {
        $this->move('deposit', 8000001)->assertSessionHasErrors('amount');
        $this->assertSame('0.00', $this->goal->fresh()->current_amount);

        $this->move('deposit', 8000000)->assertSessionHasNoErrors();
    }

    public function test_entries_validate_amount_and_date(): void
    {
        $this->actingAs($this->user)->post(route('savings-goals.entries.store', $this->goal), [
            'type' => 'deposit', 'amount' => 0, 'transaction_date' => '2027-01-01',
        ])->assertSessionHasErrors(['amount', 'transaction_date']);
    }

    public function test_savings_moves_are_internal_transfers_without_double_counting(): void
    {
        $finance = app(FinanceService::class);
        $from = Carbon::parse('2026-12-01');
        $to = Carbon::parse('2026-12-31');
        $before = $finance->totals($this->user, $from, $to);

        $this->move('deposit', 3000000);

        $after = $finance->totals($this->user, $from, $to);
        $this->assertSame($before, $after, 'Deposits must not change income or expenses.');
        $this->assertSame(5000000.0, $finance->balanceAsOf($this->user));
        $this->assertSame(3000000.0, $finance->savingsAsOf($this->user));
        // Total money is unchanged: balance + savings = income − expenses.
        $this->assertSame(8000000.0, $finance->balanceAsOf($this->user) + $finance->savingsAsOf($this->user));
    }

    public function test_raising_the_target_reopens_a_completed_goal(): void
    {
        $this->move('deposit', 5000000);

        $this->actingAs($this->user)->put(route('savings-goals.update', $this->goal), [
            'name' => $this->goal->name, 'target_amount' => 6000000,
        ])->assertSessionHasNoErrors();

        $this->assertSame(SavingsGoalStatus::Active, $this->goal->fresh()->status);
    }

    public function test_deleting_a_goal_returns_its_money_to_the_balance(): void
    {
        $this->move('deposit', 3000000);

        $this->actingAs($this->user)->delete(route('savings-goals.destroy', $this->goal))->assertRedirect(route('savings-goals.index'));

        $this->assertModelMissing($this->goal);
        $this->assertDatabaseCount('savings_goal_transactions', 0);
        $this->assertSame(8000000.0, app(FinanceService::class)->balanceAsOf($this->user));
    }

    public function test_goal_page_renders(): void
    {
        $this->move('deposit', 1250000);

        $this->actingAs($this->user)->get(route('savings-goals.show', $this->goal))
            ->assertOk()
            ->assertSee('Rp1.250.000')
            ->assertSee('25%')
            ->assertSee('Rp3.750.000');
    }
}
