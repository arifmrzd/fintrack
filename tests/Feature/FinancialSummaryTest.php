<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\ForecastService;
use App\Services\InsightService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FinancialSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $salary;

    private Category $food;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-13');
        $this->user = User::factory()->create();
        $this->salary = Category::factory()->income()->for($this->user)->create(['name' => 'Salary']);
        $this->food = Category::factory()->expense()->for($this->user)->create(['name' => 'Food']);
    }

    private function add(Category $category, float $amount, string $date): void
    {
        Transaction::factory()->forCategory($category)->create(['amount' => $amount, 'transaction_date' => $date]);
    }

    private function finance(): FinanceService
    {
        return app(FinanceService::class);
    }

    public function test_monthly_totals_net_and_savings_rate(): void
    {
        $this->add($this->salary, 8000000, '2026-11-01');
        $this->add($this->salary, 500000.50, '2026-11-30');
        $this->add($this->food, 1200000, '2026-11-15');
        $this->add($this->food, 999999, '2026-10-31'); // outside the month
        $this->add($this->food, 999999, '2026-12-01'); // outside the month

        $totals = $this->finance()->totals($this->user, Carbon::parse('2026-11-01'), Carbon::parse('2026-11-30'));

        $this->assertSame(8500000.5, $totals['income']);
        $this->assertSame(1200000.0, $totals['expense']);
        $this->assertSame(7300000.5, $totals['net']);
        $this->assertSame(85.9, $totals['savings_rate']); // 7.300.000,5 / 8.500.000,5 = 85,88%
    }

    public function test_savings_rate_is_not_available_without_income(): void
    {
        $this->add($this->food, 50000, '2026-12-02');

        $totals = $this->finance()->totals($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(0.0, $totals['income']);
        $this->assertSame(-50000.0, $totals['net']);
        $this->assertNull($totals['savings_rate']);
        $this->assertNull(FinanceService::savingsRate(0, 0));
        $this->assertSame('N/A', percent($totals['savings_rate']));
    }

    public function test_negative_savings_rate_when_spending_exceeds_income(): void
    {
        $this->assertSame(-25.0, FinanceService::summarize(1000000, 1250000)['savings_rate']);
    }

    public function test_soft_deleted_transactions_are_excluded(): void
    {
        $this->add($this->food, 100000, '2026-12-02');
        Transaction::factory()->forCategory($this->food)->create(['amount' => 70000, 'transaction_date' => '2026-12-03'])->delete();

        $totals = $this->finance()->totals($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(100000.0, $totals['expense']);
    }

    public function test_monthly_series_includes_months_without_transactions(): void
    {
        $this->add($this->salary, 1000, '2026-09-30');
        $this->add($this->food, 400, '2026-11-01');

        $series = $this->finance()->monthlySeries($this->user, Carbon::parse('2026-11-01'), 3);

        $this->assertSame(['2026-09', '2026-10', '2026-11'], $series->pluck('key')->all());
        $this->assertSame([1000.0, 0.0, 0.0], $series->pluck('income')->all());
        $this->assertSame([0.0, 0.0, 400.0], $series->pluck('expense')->all());
        $this->assertSame('Oct 2026', $series[1]['label']);
        $this->assertNull($series[1]['savings_rate']);
    }

    public function test_expense_distribution_shares(): void
    {
        $transport = Category::factory()->expense()->for($this->user)->create(['name' => 'Transport']);
        $this->add($this->food, 750000, '2026-12-01');
        $this->add($transport, 250000, '2026-12-02');

        $rows = $this->finance()->expenseByCategory($this->user, Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));

        $this->assertSame(['Food', 'Transport'], $rows->pluck('name')->all());
        $this->assertEquals([75.0, 25.0], $rows->pluck('share')->all());
    }

    public function test_forecast_uses_weighted_moving_average_of_last_three_complete_months(): void
    {
        // Today is 13/12/2026, so X1 = Sep, X2 = Oct, X3 = Nov. December is excluded (incomplete).
        $this->add($this->food, 600000, '2026-09-10');
        $this->add($this->food, 900000, '2026-10-10');
        $this->add($this->food, 1200000, '2026-11-10');
        $this->add($this->food, 5000000, '2026-12-01');

        $forecast = app(ForecastService::class)->forecast($this->user);

        $this->assertTrue($forecast['available']);
        $this->assertSame('2026-12', $forecast['target_month']->format('Y-m'));
        // (1×600.000 + 2×900.000 + 3×1.200.000) / 6 = 1.000.000
        $this->assertSame(1000000.0, $forecast['amount']);
    }

    public function test_forecast_counts_months_without_expenses_as_zero(): void
    {
        $this->add($this->food, 600000, '2026-09-10');
        // October and November have no expenses.

        $forecast = app(ForecastService::class)->forecast($this->user);

        $this->assertTrue($forecast['available']);
        $this->assertSame(100000.0, $forecast['amount']); // (1×600.000 + 0 + 0) / 6
    }

    public function test_forecast_needs_three_months_of_history(): void
    {
        $this->add($this->food, 900000, '2026-10-01');
        $this->add($this->food, 1200000, '2026-11-10');

        $forecast = app(ForecastService::class)->forecast($this->user);

        $this->assertFalse($forecast['available']);
        $this->assertNull($forecast['amount']);

        $empty = app(ForecastService::class)->forecast(User::factory()->create());
        $this->assertFalse($empty['available']);
    }

    public function test_weighted_moving_average_formula(): void
    {
        $this->assertSame(5755833.33, ForecastService::weightedMovingAverage([6403000, 5693000, 5582000]));
        $this->assertSame(0.0, ForecastService::weightedMovingAverage([0, 0, 0]));
    }

    public function test_insights_are_computed_from_real_data(): void
    {
        $this->add($this->salary, 5000000, '2026-10-01');
        $this->add($this->food, 1000000, '2026-10-05');
        $this->add($this->salary, 5000000, '2026-11-01');
        $this->add($this->food, 1150000, '2026-11-05');

        $messages = app(InsightService::class)
            ->forMonth($this->user, Carbon::parse('2026-11-01'))
            ->pluck('message');

        $this->assertContains('Your food expenses increased by 15% compared to last month.', $messages);
        $this->assertContains('Food is your largest expense category in November 2026, at 100% of spending.', $messages);
        $this->assertContains('Your savings rate declined compared to the previous month (80% → 77%).', $messages);
    }

    public function test_insights_for_a_month_without_income(): void
    {
        $this->add($this->food, 50000, '2026-12-02');

        $messages = app(InsightService::class)->forMonth($this->user, Carbon::parse('2026-12-01'))->pluck('message');

        $this->assertContains('No income recorded this month, so the savings rate is N/A.', $messages);
    }

    public function test_insights_are_empty_without_data(): void
    {
        $this->assertCount(0, app(InsightService::class)->forMonth($this->user, Carbon::parse('2026-12-01')));
    }
}
