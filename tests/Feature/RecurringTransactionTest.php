<?php

namespace Tests\Feature;

use App\Enums\Frequency;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RecurringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $bills;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13 09:00');
        $this->user = User::factory()->create();
        $this->bills = Category::factory()->expense()->for($this->user)->create(['name' => 'Bills']);
    }

    private function dates(): array
    {
        return $this->user->transactions()->orderBy('transaction_date')->pluck('transaction_date')
            ->map(fn ($d) => $d->toDateString())->all();
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'type' => 'expense', 'category_id' => $this->bills->id, 'amount' => '350000',
            'description' => 'Internet', 'payment_method' => 'bank_transfer',
            'frequency' => 'monthly', 'start_date' => '2026-12-20', 'end_date' => '',
        ];
    }

    public function test_monthly_dates_keep_the_day_and_clamp_short_months(): void
    {
        $anchor = Carbon::parse('2026-01-31');
        $dates = [];
        $date = $anchor;
        foreach (range(1, 4) as $i) {
            $date = Frequency::Monthly->after($date, $anchor);
            $dates[] = $date->toDateString();
        }

        $this->assertSame(['2026-02-28', '2026-03-31', '2026-04-30', '2026-05-31'], $dates);
        $this->assertSame('2026-12-27', Frequency::Weekly->after(Carbon::parse('2026-12-20'), Carbon::parse('2026-12-20'))->toDateString());
        $this->assertSame('2029-02-28', Frequency::Yearly->after(Carbon::parse('2028-02-29'), Carbon::parse('2028-02-29'))->toDateString());
        $this->assertSame('2032-02-29', Frequency::Yearly->after(Carbon::parse('2031-02-28'), Carbon::parse('2028-02-29'))->toDateString());
    }

    public function test_user_can_add_a_rule_and_it_waits_for_its_first_date(): void
    {
        $this->actingAs($this->user)->post(route('recurring.store'), $this->form())
            ->assertRedirect(route('recurring.index'))
            ->assertSessionHas('success', 'Recurring transaction saved. Next one on 20/12/2026.');

        $rule = $this->user->recurringTransactions()->first();
        $this->assertSame('2026-12-20', $rule->next_date->toDateString());
        $this->assertSame([], $this->dates());

        $this->get(route('recurring.index'))->assertOk()
            ->assertSee('Internet')->assertSee('Monthly on day 20')->assertSee('Next on 20/12/2026')->assertSee('Rp350.000');
    }

    public function test_past_start_dates_are_filled_in_right_away(): void
    {
        $this->actingAs($this->user)->post(route('recurring.store'), $this->form(['start_date' => '2026-10-31']))
            ->assertSessionHas('success', 'Recurring transaction saved. Added 2 transactions that were already due.');

        $this->assertSame(['2026-10-31', '2026-11-30'], $this->dates());
        $this->assertSame('2026-12-31', $this->user->recurringTransactions()->first()->next_date->toDateString());
        $first = $this->user->transactions()->first();
        $this->assertSame('350000.00', $first->amount);
        $this->assertSame('Internet', $first->description);
        $this->assertSame($this->bills->id, $first->category_id);
    }

    public function test_due_occurrences_are_recorded_when_the_app_is_opened(): void
    {
        RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-20']);

        $this->travelTo('2027-02-21 08:00');
        $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

        $this->assertSame(['2026-12-20', '2027-01-20', '2027-02-20'], $this->dates());
        $this->assertSame(1, $this->user->transactions()->where('recurring_transaction_id', '!=', null)->distinct()->count('recurring_transaction_id'));

        // Running again on the same day, or again directly, records nothing twice.
        $this->get(route('transactions.index'))->assertOk()->assertSee('aria-label="Recurring"', false);
        $this->assertSame(0, app(RecurringService::class)->runDue($this->user));
        $this->assertCount(3, $this->dates());
    }

    public function test_deleted_occurrences_are_not_recreated(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-11-13']);
        app(RecurringService::class)->runDue($this->user);
        $this->user->transactions()->where('transaction_date', '2026-12-13')->first()->delete();

        $this->assertSame(0, app(RecurringService::class)->runDue($this->user));
        $this->assertSame(['2026-11-13'], $this->dates());
        $this->assertSame('2027-01-13', $rule->fresh()->next_date->toDateString());
    }

    public function test_a_moved_occurrence_does_not_block_the_rule(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-01']);
        app(RecurringService::class)->runDue($this->user);
        $this->user->transactions()->first()->update(['transaction_date' => '2027-01-01']);

        $this->travelTo('2027-02-02');
        app(RecurringService::class)->runDue($this->user);

        $this->assertSame(['2027-01-01', '2027-02-01'], $this->dates());
        $this->assertSame('2027-03-01', $rule->fresh()->next_date->toDateString());
    }

    public function test_old_rules_stay_editable_and_ended_rules_cannot_be_resumed(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-01', 'end_date' => '2026-12-31']);
        app(RecurringService::class)->runDue($this->user);

        $this->travelTo('2028-01-15');
        $this->actingAs($this->user)
            ->put(route('recurring.update', $rule), $this->form(['start_date' => '2026-12-01', 'end_date' => '2026-12-31', 'amount' => '375000']))
            ->assertSessionHasNoErrors();
        $this->assertSame('375000.00', $rule->fresh()->amount);

        $this->patch(route('recurring.toggle', $rule))->assertNotFound();
    }

    public function test_end_date_stops_the_rule(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create([
            'frequency' => 'weekly', 'start_date' => '2026-11-29', 'end_date' => '2026-12-10',
        ]);

        app(RecurringService::class)->runDue($this->user);

        $this->assertSame(['2026-11-29', '2026-12-06'], $this->dates());
        $this->assertSame('ended', $rule->fresh()->status());
        $this->actingAs($this->user)->get(route('recurring.index'))->assertSee('Ended 10/12/2026');
    }

    public function test_pausing_skips_dates_and_resuming_does_not_backfill_them(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-13']);
        app(RecurringService::class)->runDue($this->user);

        $this->actingAs($this->user)->patch(route('recurring.toggle', $rule))->assertSessionHas('success', 'Recurring transaction paused.');
        $this->assertSame('paused', $rule->fresh()->status());

        $this->travelTo('2027-03-01');
        app(RecurringService::class)->runDue($this->user);
        $this->assertSame(['2026-12-13'], $this->dates(), 'Nothing is recorded while paused.');

        $this->patch(route('recurring.toggle', $rule))->assertSessionHas('success', 'Recurring transaction resumed. Next one on 13/03/2027.');
        $this->assertSame(['2026-12-13'], $this->dates(), 'Skipped months are not filled in.');
    }

    public function test_changing_the_schedule_never_repeats_a_recorded_date(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-11-13']);
        app(RecurringService::class)->runDue($this->user); // 13/11 and 13/12

        $this->actingAs($this->user)->put(route('recurring.update', $rule), $this->form(['start_date' => '2026-11-01', 'amount' => '400000']))
            ->assertSessionHasNoErrors();

        $this->assertSame(['2026-11-13', '2026-12-13'], $this->dates());
        $this->assertSame('2027-01-01', $rule->fresh()->next_date->toDateString());
        $this->assertSame('400000.00', $rule->fresh()->amount);
    }

    public function test_rules_are_validated(): void
    {
        $salary = Category::factory()->income()->for($this->user)->create();
        $foreign = Category::factory()->expense()->create();

        $this->actingAs($this->user);
        $this->post(route('recurring.store'), $this->form(['category_id' => $salary->id]))->assertSessionHasErrors('category_id');
        $this->post(route('recurring.store'), $this->form(['category_id' => $foreign->id]))->assertSessionHasErrors('category_id');
        $this->post(route('recurring.store'), $this->form(['frequency' => 'daily']))->assertSessionHasErrors('frequency');
        $this->post(route('recurring.store'), $this->form(['start_date' => '2025-12-12']))->assertSessionHasErrors('start_date');
        $this->post(route('recurring.store'), $this->form(['end_date' => '2026-12-19']))->assertSessionHasErrors('end_date');
        $this->post(route('recurring.store'), $this->form(['amount' => '0']))->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('recurring_transactions', 0);
    }

    public function test_rules_belong_to_their_owner(): void
    {
        $other = RecurringTransaction::factory()->create(['start_date' => '2026-12-01']);

        $this->actingAs($this->user);
        $this->get(route('recurring.edit', $other))->assertForbidden();
        $this->put(route('recurring.update', $other), $this->form())->assertForbidden();
        $this->patch(route('recurring.toggle', $other))->assertForbidden();
        $this->delete(route('recurring.destroy', $other))->assertForbidden();
        $this->get(route('recurring.index'))->assertDontSee('Internet bill');

        // Opening the app only runs your own rules.
        $this->get(route('dashboard'));
        $this->assertSame(0, Transaction::count());
    }

    public function test_deleting_a_rule_keeps_its_transactions(): void
    {
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-01']);
        app(RecurringService::class)->runDue($this->user);

        $this->actingAs($this->user)->delete(route('recurring.destroy', $rule))->assertRedirect(route('recurring.index'));

        $this->assertModelMissing($rule);
        $this->assertSame(['2026-12-01'], $this->dates());
        $this->assertNull($this->user->transactions()->first()->recurring_transaction_id);
    }

    public function test_deleting_a_category_moves_its_rules(): void
    {
        $utilities = Category::factory()->expense()->for($this->user)->create();
        $rule = RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2027-01-01']);

        $this->actingAs($this->user);
        $this->get(route('categories.index'))->assertSee('1 recurring transaction');
        $this->delete(route('categories.destroy', $this->bills))->assertSessionHasErrors('replacement_id');
        $this->delete(route('categories.destroy', $this->bills), ['replacement_id' => $utilities->id])->assertSessionHasNoErrors();

        $this->assertSame($utilities->id, $rule->fresh()->category_id);
    }

    public function test_deleting_the_account_removes_rules(): void
    {
        RecurringTransaction::factory()->forCategory($this->bills)->create(['start_date' => '2026-12-01']);
        app(RecurringService::class)->runDue($this->user);

        $this->actingAs($this->user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertDatabaseCount('recurring_transactions', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('categories', 0);
    }
}
