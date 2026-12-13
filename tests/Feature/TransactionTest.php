<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $food;

    private Category $salary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13 10:00:00');

        $this->user = User::factory()->create();
        $this->food = Category::factory()->expense()->for($this->user)->create(['name' => 'Food']);
        $this->salary = Category::factory()->income()->for($this->user)->create(['name' => 'Salary']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'type' => 'expense',
            'category_id' => $this->food->id,
            'amount' => '150000',
            'transaction_date' => '2026-12-10',
            'description' => 'Groceries',
            'payment_method' => 'cash',
        ], $overrides);
    }

    public function test_user_can_create_a_transaction(): void
    {
        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->payload())
            ->assertRedirect(route('transactions.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('transactions', [
            'user_id' => $this->user->id,
            'category_id' => $this->food->id,
            'type' => 'expense',
            'amount' => 150000,
            'transaction_date' => '2026-12-10',
        ]);
    }

    public function test_user_id_in_the_form_is_ignored(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->user)->post(route('transactions.store'), $this->payload(['user_id' => $other->id]));

        $this->assertSame(1, $this->user->transactions()->count());
        $this->assertSame(0, $other->transactions()->count());
    }

    public function test_transaction_date_is_stored_without_timezone_shift(): void
    {
        $this->actingAs($this->user)->post(route('transactions.store'), $this->payload(['transaction_date' => '2026-12-01']));

        $this->assertSame('2026-12-01', Transaction::first()->transaction_date->format('Y-m-d'));
    }

    public function test_user_can_list_and_read_their_transactions(): void
    {
        Transaction::factory()->forCategory($this->food)->create(['description' => 'Nasi goreng', 'amount' => 25000, 'transaction_date' => '2026-12-05']);

        $this->actingAs($this->user)->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Nasi goreng')
            ->assertSee('Rp25.000')
            ->assertSee('05/12/2026');
    }

    public function test_user_can_update_a_transaction(): void
    {
        $transaction = Transaction::factory()->forCategory($this->food)->create();

        $this->actingAs($this->user)
            ->put(route('transactions.update', $transaction), $this->payload(['amount' => '99000.50', 'description' => 'Updated']))
            ->assertRedirect(route('transactions.index'));

        $transaction->refresh();
        $this->assertSame('99000.50', $transaction->amount);
        $this->assertSame('Updated', $transaction->description);
    }

    public function test_deleting_a_transaction_soft_deletes_it(): void
    {
        $transaction = Transaction::factory()->forCategory($this->food)->create();

        $this->actingAs($this->user)->delete(route('transactions.destroy', $transaction))->assertRedirect();

        $this->assertSoftDeleted($transaction);
        $this->assertSame(0, $this->user->transactions()->count());
    }

    public function test_amount_must_be_greater_than_zero(): void
    {
        foreach (['0', '-5000', 'abc', ''] as $amount) {
            $this->actingAs($this->user)
                ->post(route('transactions.store'), $this->payload(['amount' => $amount]))
                ->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_required_fields_and_formats_are_validated(): void
    {
        $this->actingAs($this->user)
            ->post(route('transactions.store'), ['type' => 'transfer', 'transaction_date' => '13/12/2026', 'payment_method' => 'bitcoin'])
            ->assertSessionHasErrors(['type', 'category_id', 'amount', 'transaction_date', 'payment_method']);
    }

    public function test_income_category_cannot_be_used_for_an_expense(): void
    {
        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->payload(['type' => 'expense', 'category_id' => $this->salary->id]))
            ->assertSessionHasErrors('category_id');

        $this->actingAs($this->user)
            ->post(route('transactions.store'), $this->payload(['type' => 'income', 'category_id' => $this->food->id]))
            ->assertSessionHasErrors('category_id');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_search_and_filters(): void
    {
        Transaction::factory()->forCategory($this->food)->create(['description' => 'Bakso', 'transaction_date' => '2026-12-02']);
        Transaction::factory()->forCategory($this->food)->create(['description' => 'Sate', 'transaction_date' => '2026-11-02']);
        Transaction::factory()->forCategory($this->salary)->create(['description' => 'Gaji', 'transaction_date' => '2026-12-01']);

        $this->actingAs($this->user);

        $this->get(route('transactions.index', ['search' => 'bakso']))->assertSee('Bakso')->assertDontSee('Sate')->assertDontSee('Gaji');
        $this->get(route('transactions.index', ['type' => 'income']))->assertSee('Gaji')->assertDontSee('Bakso');
        $this->get(route('transactions.index', ['category_id' => $this->food->id]))->assertSee('Bakso')->assertSee('Sate')->assertDontSee('Gaji');
        $this->get(route('transactions.index', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))->assertSee('Bakso')->assertSee('Gaji')->assertDontSee('Sate');
        $this->get(route('transactions.index', ['search' => 'food']))->assertSee('Bakso')->assertSee('Sate');
    }

    public function test_list_is_paginated(): void
    {
        Transaction::factory()->forCategory($this->food)->count(20)->create();

        $this->actingAs($this->user)->get(route('transactions.index'))
            ->assertOk()
            ->assertViewHas('transactions', fn ($p) => $p->count() === 15 && $p->total() === 20);
    }

    public function test_export_csv_respects_filters_and_neutralises_formulas(): void
    {
        Transaction::factory()->forCategory($this->food)->create(['description' => '=HYPERLINK("x")', 'amount' => 1500000, 'transaction_date' => '2026-12-03']);
        Transaction::factory()->forCategory($this->salary)->create(['description' => 'Gaji', 'transaction_date' => '2026-12-01']);

        $response = $this->actingAs($this->user)->get(route('transactions.export', ['type' => 'expense']));
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();

        $this->assertStringContainsString('ID,Date,Type,Category,Description,"Payment Method","Amount (IDR)"', $csv);
        $this->assertStringContainsString('03/12/2026,Expense,Food,"\'=HYPERLINK(""x"")"', $csv);
        $this->assertStringContainsString('1500000.00', $csv);
        $this->assertStringNotContainsString('Gaji', $csv);
    }
}
