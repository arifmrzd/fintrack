<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavingsGoalRequest;
use App\Models\SavingsGoal;
use App\Services\FinanceService;
use App\Services\SavingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SavingsGoalController extends Controller
{
    public function index(Request $request, FinanceService $finance): View
    {
        $goals = $request->user()->savingsGoals()
            ->orderByRaw("status = 'completed'")
            ->orderBy('target_date')
            ->orderBy('name')
            ->get();

        return view('savings-goals.index', [
            'goals' => $goals,
            'totalSaved' => round($goals->sum(fn ($g) => (float) $g->current_amount), 2),
            'totalTarget' => round($goals->sum(fn ($g) => (float) $g->target_amount), 2),
            'available' => $finance->balanceAsOf($request->user()),
        ]);
    }

    public function create(): View
    {
        return view('savings-goals.create', ['goal' => new SavingsGoal]);
    }

    public function store(SavingsGoalRequest $request): RedirectResponse
    {
        $goal = $request->user()->savingsGoals()->create($request->validated());

        return redirect()->route('savings-goals.show', $goal)->with('success', 'Savings goal created. Add your first deposit when you are ready.');
    }

    public function show(Request $request, SavingsGoal $savingsGoal, FinanceService $finance): View
    {
        Gate::authorize('view', $savingsGoal);

        return view('savings-goals.show', [
            'goal' => $savingsGoal,
            'entries' => $savingsGoal->entries()->orderByDesc('transaction_date')->orderByDesc('id')->paginate(10),
            'available' => $finance->balanceAsOf($request->user()),
        ]);
    }

    public function edit(SavingsGoal $savingsGoal): View
    {
        Gate::authorize('update', $savingsGoal);

        return view('savings-goals.edit', ['goal' => $savingsGoal]);
    }

    public function update(SavingsGoalRequest $request, SavingsGoal $savingsGoal, SavingsService $savings): RedirectResponse
    {
        DB::transaction(function () use ($request, $savingsGoal, $savings) {
            $savingsGoal->fill($request->validated());
            $savings->refreshStatus($savingsGoal); // the target may have moved past or below the saved amount
        });

        return redirect()->route('savings-goals.show', $savingsGoal)->with('success', 'Savings goal updated.');
    }

    public function destroy(SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('delete', $savingsGoal);

        $savingsGoal->delete();

        return redirect()->route('savings-goals.index')->with('success', "\"{$savingsGoal->name}\" deleted. Its saved money is back in your balance.");
    }
}
