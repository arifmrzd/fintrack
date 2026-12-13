<?php

namespace Tests\Feature;

use App\Models\Budget;
use App\Models\Category;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\SavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_starting_balance_is_added_to_the_balance_but_not_to_income(): void
    {
        $this->travelTo('2026-12-13');
        $user = User::factory()->create();
        $salary = Category::factory()->income()->for($user)->create();
        Transaction::factory()->forCategory($salary)->create(['amount' => 1000000, 'transaction_date' => '2026-12-01']);

        $this->actingAs($user)->get('/dashboard')->assertDontSee('Set starting balance');

        $this->patch('/profile/balance', ['opening_balance' => '2500000.50'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('2500000.50', $user->fresh()->opening_balance);
        $finance = app(FinanceService::class);
        $this->assertSame(3500000.5, $finance->balanceAsOf($user->fresh()));
        $this->assertSame(1000000.0, $finance->totals($user, now()->startOfMonth(), now()->endOfMonth())['income']);

        // The starting balance can be moved into a savings goal.
        $goal = SavingsGoal::factory()->for($user)->create(['target_amount' => 9000000]);
        $this->post(route('savings-goals.entries.store', $goal), ['type' => 'deposit', 'amount' => 3500000.5, 'transaction_date' => '2026-12-13'])
            ->assertSessionHasNoErrors();

        $this->get('/dashboard')->assertSee('Includes your starting balance of Rp2.500.000,50');
    }

    public function test_starting_balance_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile/balance', ['opening_balance' => '-5'])->assertSessionHasErrorsIn('balance', 'opening_balance');
        $this->patch('/profile/balance', ['opening_balance' => 'abc'])->assertSessionHasErrorsIn('balance', 'opening_balance');
        $this->assertSame('0.00', $user->fresh()->opening_balance);
    }

    public function test_new_user_is_asked_for_a_starting_balance(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('Set starting balance');
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_deleting_an_account_removes_all_of_its_data(): void
    {
        $user = User::factory()->create();
        $salary = Category::factory()->income()->for($user)->create();
        $food = Category::factory()->expense()->for($user)->create();
        Transaction::factory()->forCategory($salary)->create(['amount' => 1000000, 'transaction_date' => today()]);
        Transaction::factory()->forCategory($food)->create()->delete(); // soft-deleted rows must go too
        Budget::factory()->create(['category_id' => $food->id]);
        $goal = SavingsGoal::factory()->for($user)->create();
        app(SavingsService::class)->deposit($goal, 100000, today()->toDateString());
        $other = Transaction::factory()->create();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors()->assertRedirect('/');

        foreach (['categories', 'budgets', 'savings_goals', 'savings_goal_transactions'] as $table) {
            $this->assertDatabaseCount($table, $table === 'categories' ? 1 : 0);
        }
        $this->assertSame(1, Transaction::withTrashed()->count());
        $this->assertModelExists($other);
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
