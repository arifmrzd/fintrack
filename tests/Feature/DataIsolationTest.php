<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every user only ever sees and changes their own financial data. */
class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create();
        $this->other = User::factory()->create();
    }

    public function test_lists_only_show_own_records(): void
    {
        $mine = Category::factory()->expense()->for($this->me)->create(['name' => 'MyFood']);
        $theirs = Category::factory()->expense()->for($this->other)->create(['name' => 'TheirFood']);
        Transaction::factory()->forCategory($mine)->create(['description' => 'my lunch']);
        Transaction::factory()->forCategory($theirs)->create(['description' => 'their lunch']);
        SavingsGoal::factory()->for($this->other)->create(['name' => 'Their secret goal']);

        $this->actingAs($this->me);
        $this->get(route('transactions.index'))->assertSee('my lunch')->assertDontSee('their lunch');
        $this->get(route('categories.index'))->assertSee('MyFood')->assertDontSee('TheirFood');
        $this->get(route('savings-goals.index'))->assertDontSee('Their secret goal');
        $this->get(route('dashboard'))->assertDontSee('their lunch');
    }

    public function test_cannot_view_or_change_another_users_transaction(): void
    {
        $transaction = Transaction::factory()->for($this->other)->create();

        $this->actingAs($this->me);
        $this->get(route('transactions.edit', $transaction))->assertForbidden();
        $this->put(route('transactions.update', $transaction), [
            'type' => 'expense', 'category_id' => $transaction->category_id, 'amount' => 1,
            'transaction_date' => '2026-12-01', 'payment_method' => 'cash',
        ])->assertForbidden();
        $this->delete(route('transactions.destroy', $transaction))->assertForbidden();

        $this->assertNotSoftDeleted($transaction);
    }

    public function test_cannot_use_another_users_category(): void
    {
        $theirs = Category::factory()->expense()->for($this->other)->create();

        $this->actingAs($this->me)->post(route('transactions.store'), [
            'type' => 'expense', 'category_id' => $theirs->id, 'amount' => 1000,
            'transaction_date' => '2026-12-01', 'payment_method' => 'cash',
        ])->assertSessionHasErrors('category_id');

        $this->actingAs($this->me)->post(route('budgets.store'), [
            'category_id' => $theirs->id, 'month' => '2026-12', 'amount' => 1000,
        ])->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('budgets', 0);
    }

    public function test_cannot_change_another_users_category_budget_or_goal(): void
    {
        $category = Category::factory()->for($this->other)->create();
        $budget = Budget::factory()->create(['category_id' => Category::factory()->expense()->for($this->other)]);
        $goal = SavingsGoal::factory()->for($this->other)->create();

        $this->actingAs($this->me);
        $this->get(route('categories.edit', $category))->assertForbidden();
        $this->delete(route('categories.destroy', $category))->assertForbidden();
        $this->get(route('budgets.edit', $budget))->assertForbidden();
        $this->delete(route('budgets.destroy', $budget))->assertForbidden();
        $this->get(route('savings-goals.show', $goal))->assertForbidden();
        $this->delete(route('savings-goals.destroy', $goal))->assertForbidden();
        $this->post(route('savings-goals.entries.store', $goal), [
            'type' => 'withdrawal', 'amount' => 1, 'transaction_date' => '2026-12-01',
        ])->assertForbidden();

        $this->assertModelExists($category);
        $this->assertModelExists($budget);
        $this->assertModelExists($goal);
    }

    public function test_csv_export_contains_only_own_transactions(): void
    {
        Transaction::factory()->for($this->me)->create(['description' => 'mine']);
        Transaction::factory()->for($this->other)->create(['description' => 'not mine']);

        $csv = $this->actingAs($this->me)->get(route('transactions.export'))->streamedContent();

        $this->assertStringContainsString('mine', $csv);
        $this->assertStringNotContainsString('not mine', $csv);
    }
}
