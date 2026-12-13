<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Services\BudgetService;
use App\Services\FinanceService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(DashboardFilterRequest $request, FinanceService $finance, BudgetService $budgets): View
    {
        $user = $request->user();
        $range = $request->range();
        // Balances are "as of" the end of the period, but never later than today.
        $asOf = $range['to']->copy()->min(today());

        $monthly = $finance->monthlySeries($user, $range['to'], 6);
        $budgetMonth = $range['to']->copy()->min(today())->startOfMonth();
        $budgetUsages = $budgets->forMonth($user, $budgetMonth);

        return view('dashboard', [
            'range' => $range,
            'asOf' => $asOf,
            'totals' => $finance->totals($user, $range['from'], $range['to']),
            'balance' => $finance->balanceAsOf($user, $asOf),
            'savings' => $finance->savingsAsOf($user, $asOf),
            'monthly' => $monthly,
            'distribution' => $finance->expenseByCategory($user, $range['from'], $range['to']),
            'recent' => $user->transactions()->with('category')
                ->whereBetween('transaction_date', [$range['from']->toDateString(), $range['to']->toDateString()])
                ->orderByDesc('transaction_date')->orderByDesc('id')
                ->limit(6)->get(),
            'budgetMonth' => $budgetMonth,
            'budgetUsages' => $budgetUsages->take(4),
            'budgetSummary' => $budgets->summary($budgetUsages),
            'goals' => $user->savingsGoals()->where('status', 'active')->orderBy('target_date')->limit(3)->get(),
            'presets' => DashboardFilterRequest::PRESETS,
            'openingBalance' => (float) $user->opening_balance,
            'firstRun' => (float) $user->opening_balance == 0 && ! $user->transactions()->exists(),
        ]);
    }
}
