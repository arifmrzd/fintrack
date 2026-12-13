<?php

namespace App\Services;

use App\Models\SavingsGoalTransaction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Core money figures. Savings deposits/withdrawals are internal transfers:
 * they move money between "balance" and "savings" and are never counted as
 * income or expense, so nothing is double counted.
 */
class FinanceService
{
    /** @return array{income: float, expense: float, net: float, savings_rate: ?float} */
    public function totals(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $sums = $user->transactions()
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw('type, SUM(amount) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return self::summarize((float) ($sums['income'] ?? 0), (float) ($sums['expense'] ?? 0));
    }

    /** @return array{income: float, expense: float, net: float, savings_rate: ?float} */
    public static function summarize(float $income, float $expense): array
    {
        $net = round($income - $expense, 2);

        return [
            'income' => round($income, 2),
            'expense' => round($expense, 2),
            'net' => $net,
            'savings_rate' => self::savingsRate($income, $net),
        ];
    }

    /** Savings rate in percent, or null (N/A) when there is no income. */
    public static function savingsRate(float $income, float $net): ?float
    {
        return $income > 0 ? round($net / $income * 100, 1) : null;
    }

    /** Spendable money: starting balance plus all income, minus all expenses and money parked in savings goals. */
    public function balanceAsOf(User $user, ?CarbonInterface $date = null): float
    {
        $cash = (float) $user->transactions()
            ->when($date, fn ($q) => $q->where('transaction_date', '<=', $date->toDateString()))
            ->sum(DB::raw("CASE WHEN type = 'income' THEN amount ELSE -amount END"));

        return round((float) $user->opening_balance + $cash - $this->savingsAsOf($user, $date), 2);
    }

    public function savingsAsOf(User $user, ?CarbonInterface $date = null): float
    {
        return round((float) SavingsGoalTransaction::query()
            ->whereIn('savings_goal_id', $user->savingsGoals()->select('id'))
            ->when($date, fn ($q) => $q->where('transaction_date', '<=', $date->toDateString()))
            ->sum(DB::raw("CASE WHEN type = 'deposit' THEN amount ELSE -amount END")), 2);
    }

    /**
     * Income/expense per calendar month, including months with no data.
     *
     * @return Collection<int, array{month: CarbonInterface, key: string, label: string, income: float, expense: float, net: float, savings_rate: ?float}>
     */
    public function monthlySeries(User $user, CarbonInterface $endMonth, int $months): Collection
    {
        $last = $endMonth->copy()->startOfMonth();
        $first = $last->copy()->subMonths($months - 1);
        $monthKey = Transaction::monthKeySql();

        $rows = $user->transactions()
            ->whereBetween('transaction_date', [$first->toDateString(), $last->copy()->endOfMonth()->toDateString()])
            ->toBase()
            ->selectRaw("{$monthKey} as month, type, SUM(amount) as total")
            ->groupBy('month', 'type')
            ->get();

        return collect(CarbonPeriod::create($first, '1 month', $last))->map(function (CarbonInterface $month) use ($rows) {
            $key = $month->format('Y-m');
            $sum = fn (string $type) => (float) $rows->first(fn ($r) => $r->month === $key && $r->type === $type)?->total;

            return [
                'month' => $month->copy(),
                'key' => $key,
                'label' => $month->format('M Y'),
            ] + self::summarize($sum('income'), $sum('expense'));
        })->values();
    }

    /**
     * Expense per category per month ("YYYY-MM" => [category_id => total]) for trend lines.
     *
     * @return array<string, array<int, float>>
     */
    public function monthlyExpenseByCategory(User $user, CarbonInterface $from, CarbonInterface $to): array
    {
        $monthKey = Transaction::monthKeySql();

        return $user->transactions()
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw("{$monthKey} as month, category_id, SUM(amount) as total")
            ->groupBy('month', 'category_id')
            ->get()
            ->groupBy('month')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [(int) $r->category_id => round((float) $r->total, 2)])->all())
            ->all();
    }

    /**
     * Expense totals per category in a date range, largest first, with share of total in percent.
     *
     * @return Collection<int, object{id: int, name: string, color: string, icon: string, total: float, share: float}>
     */
    public function expenseByCategory(User $user, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = $user->transactions()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', 'expense')
            ->whereBetween('transactions.transaction_date', [$from->toDateString(), $to->toDateString()])
            ->toBase()
            ->selectRaw('categories.id, categories.name, categories.color, categories.icon, SUM(transactions.amount) as total')
            ->groupBy('categories.id', 'categories.name', 'categories.color', 'categories.icon')
            ->orderByDesc('total')
            ->get();

        $grand = (float) $rows->sum('total');

        return $rows->map(fn ($r) => (object) [
            'id' => (int) $r->id,
            'name' => $r->name,
            'color' => $r->color,
            'icon' => $r->icon,
            'total' => round((float) $r->total, 2),
            'share' => $grand > 0 ? round((float) $r->total / $grand * 100, 1) : 0.0,
        ]);
    }
}
