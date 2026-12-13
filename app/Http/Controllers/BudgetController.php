<?php

namespace App\Http\Controllers;

use App\Http\Requests\BudgetRequest;
use App\Models\Budget;
use App\Services\BudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BudgetController extends Controller
{
    public function index(Request $request, BudgetService $budgets): View
    {
        $month = self::month($request->query('month'));
        $usages = $budgets->forMonth($request->user(), $month);

        return view('budgets.index', [
            'month' => $month,
            'usages' => $usages,
            'summary' => $budgets->summary($usages),
            'copyable' => $budgets->copyable($request->user(), $month)->count(),
        ]);
    }

    public function copy(Request $request, BudgetService $budgets): RedirectResponse
    {
        $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $month = self::month($request->input('month'));

        $count = $budgets->copyFromPreviousMonth($request->user(), $month);
        $from = $month->copy()->subMonth()->format('F Y');

        return redirect()->route('budgets.index', ['month' => $month->format('Y-m')])->with('success', $count > 0
            ? sprintf('Copied %d %s from %s.', $count, str('budget')->plural($count), $from)
            : "Nothing to copy: every budget from {$from} is already set.");
    }

    public function create(Request $request): View
    {
        return view('budgets.create', [
            'budget' => new Budget(['period' => self::month($request->query('month'))]),
            'categories' => $request->user()->categories()->where('type', 'expense')->orderBy('name')->get(),
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        $budget = $request->user()->budgets()->create($request->budgetData());

        return redirect()->route('budgets.index', ['month' => $budget->period->format('Y-m')])->with('success', 'Budget saved.');
    }

    public function edit(Request $request, Budget $budget): View
    {
        Gate::authorize('update', $budget);

        return view('budgets.edit', [
            'budget' => $budget,
            'categories' => $request->user()->categories()->where('type', 'expense')->orderBy('name')->get(),
        ]);
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        $budget->update($request->budgetData());

        return redirect()->route('budgets.index', ['month' => $budget->period->format('Y-m')])->with('success', 'Budget updated.');
    }

    public function destroy(Budget $budget): RedirectResponse
    {
        Gate::authorize('delete', $budget);

        $budget->delete();

        return redirect()->route('budgets.index', ['month' => $budget->period->format('Y-m')])->with('success', 'Budget deleted.');
    }

    /** Parse a ?month=YYYY-MM value, falling back to the current month. */
    private static function month(mixed $value): Carbon
    {
        return is_string($value) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)
            ? Carbon::createFromFormat('!Y-m', $value)
            : today()->startOfMonth();
    }
}
