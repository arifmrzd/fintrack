<?php

namespace App\Services;

use App\Enums\BudgetStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Plain-language observations about one month, each computed from the user's
 * own transactions and budgets. Nothing is shown when the data to support it is missing.
 */
class InsightService
{
    /** Ignore category changes smaller than this (percent). */
    private const MIN_CHANGE = 10;

    public function __construct(private FinanceService $finance, private BudgetService $budgets) {}

    /** @return Collection<int, array{tone: string, icon: string, message: string}> */
    public function forMonth(User $user, CarbonInterface $month, ?CarbonInterface $today = null): Collection
    {
        $today ??= today();
        $start = $month->copy()->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $prevStart = $start->copy()->subMonth();
        $prevEnd = $prevStart->copy()->endOfMonth();
        // A month still in progress can only show increases: its totals will keep growing.
        $inProgress = $today->between($start, $end);
        $label = $inProgress ? 'this month' : 'in '.$start->format('F Y');

        $current = $this->finance->totals($user, $start, $end);
        $previous = $this->finance->totals($user, $prevStart, $prevEnd);
        $byCategory = $this->finance->expenseByCategory($user, $start, $end);
        $prevByCategory = $this->finance->expenseByCategory($user, $prevStart, $prevEnd)->keyBy('id');

        $insights = collect();
        $add = fn (string $tone, string $icon, string $message) => $insights->push(compact('tone', 'icon', 'message'));

        // Category changes against last month.
        $changes = $byCategory
            ->filter(fn ($c) => isset($prevByCategory[$c->id]) && $prevByCategory[$c->id]->total > 0)
            ->map(fn ($c) => (object) [
                'name' => $c->name,
                'change' => ($c->total - $prevByCategory[$c->id]->total) / $prevByCategory[$c->id]->total * 100,
            ]);

        $rise = $changes->sortByDesc('change')->first();
        if ($rise && $rise->change >= self::MIN_CHANGE) {
            $add('negative', 'trending-up', sprintf('Your %s expenses increased by %s compared to last month.', mb_strtolower($rise->name), percent($rise->change)));
        }

        $drop = $changes->sortBy('change')->first();
        if (! $inProgress && $drop && $drop->change <= -self::MIN_CHANGE) {
            $add('positive', 'trending-down', sprintf('Your %s expenses decreased by %s compared to last month.', mb_strtolower($drop->name), percent(abs($drop->change))));
        }

        // Largest and second-largest categories.
        if ($top = $byCategory->first()) {
            $add('neutral', 'chart-pie', sprintf('%s is your largest expense category %s, at %s of spending.', $top->name, $label, percent($top->share)));
        }
        if ($second = $byCategory->get(1)) {
            $add('neutral', 'chart-pie', sprintf('%s is your second-largest expense category.', $second->name));
        }

        // Budgets.
        $usages = $this->budgets->forMonth($user, $start);
        if ($usages->isNotEmpty()) {
            $summary = $this->budgets->summary($usages);
            if ($summary['spent'] > $summary['budgeted']) {
                $add('warning', 'triangle-alert', 'Your monthly spending has exceeded your budget by '.rupiah($summary['spent'] - $summary['budgeted']).'.');
            }
            foreach ($usages->where('status', BudgetStatus::Exceeded)->take(2) as $usage) {
                $add('warning', 'triangle-alert', sprintf('Your %s spending has exceeded its budget (%s used).', mb_strtolower($usage->budget->category->name), percent($usage->percentage)));
            }
        }

        // Income vs spending, and savings rate trend.
        if ($current['income'] > 0 && $current['expense'] > $current['income']) {
            $add('warning', 'triangle-alert', sprintf('You spent %s more than you earned %s.', rupiah($current['expense'] - $current['income']), $label));
        }

        if (! $inProgress && $current['savings_rate'] !== null && $previous['savings_rate'] !== null) {
            $diff = $current['savings_rate'] - $previous['savings_rate'];
            if (abs($diff) >= 1) {
                $add(
                    $diff > 0 ? 'positive' : 'negative',
                    $diff > 0 ? 'trending-up' : 'trending-down',
                    sprintf('Your savings rate %s compared to the previous month (%s → %s).', $diff > 0 ? 'improved' : 'declined', percent($previous['savings_rate']), percent($current['savings_rate'])),
                );
            }
        }

        if ($current['income'] == 0 && $current['expense'] > 0) {
            $add('neutral', 'info', sprintf('No income recorded %s, so the savings rate is N/A.', $label));
        }

        return $insights;
    }
}
