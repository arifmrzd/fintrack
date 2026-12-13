<?php

namespace App\Services;

use App\Enums\BudgetStatus;
use App\Models\Budget;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BudgetService
{
    /**
     * Budgets of one month with how much of each was spent, from expense
     * transactions in that budget's category and month.
     *
     * @return Collection<int, BudgetUsage>
     */
    public function forMonth(User $user, CarbonInterface $month): Collection
    {
        $start = $month->copy()->startOfMonth();

        $spent = $user->transactions()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()])
            ->toBase()
            ->selectRaw('category_id, SUM(amount) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        return $user->budgets()
            ->with('category')
            ->where('period', $start->toDateString())
            ->get()
            ->map(fn (Budget $budget) => BudgetUsage::make($budget, (float) ($spent[$budget->category_id] ?? 0)))
            ->sortByDesc('percentage')
            ->values();
    }

    /**
     * Last month's budgets whose category has no budget yet in $month.
     *
     * @return Collection<int, Budget>
     */
    public function copyable(User $user, CarbonInterface $month): Collection
    {
        $start = $month->copy()->startOfMonth();
        $existing = $user->budgets()->where('period', $start->toDateString())->pluck('category_id');

        return $user->budgets()
            ->where('period', $start->copy()->subMonth()->toDateString())
            ->whereNotIn('category_id', $existing)
            ->get();
    }

    /** Copy last month's limits into $month for categories that have none yet. Returns how many were added. */
    public function copyFromPreviousMonth(User $user, CarbonInterface $month): int
    {
        return DB::transaction(function () use ($user, $month) {
            $user->newQuery()->whereKey($user->id)->lockForUpdate()->first(); // a double-click waits instead of colliding
            $period = $month->copy()->startOfMonth()->toDateString();

            return $this->copyable($user, $month)
                ->each(fn (Budget $budget) => $user->budgets()->create([
                    'category_id' => $budget->category_id,
                    'period' => $period,
                    'amount' => $budget->amount,
                ]))
                ->count();
        });
    }

    /** @param  Collection<int, BudgetUsage>  $usages */
    public function summary(Collection $usages): array
    {
        $budgeted = round($usages->sum('limit'), 2);
        $spent = round($usages->sum('used'), 2);
        $percentage = $budgeted > 0 ? $spent / $budgeted * 100 : 0;

        return [
            'budgeted' => $budgeted,
            'spent' => $spent,
            'remaining' => round($budgeted - $spent, 2),
            'percentage' => round($percentage, 1),
            'status' => BudgetStatus::fromPercentage($percentage),
            'exceeded' => $usages->where('status', BudgetStatus::Exceeded)->count(),
        ];
    }
}
