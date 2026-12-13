<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecurringTransactionRequest;
use App\Models\RecurringTransaction;
use App\Services\RecurringService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecurringTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $rules = $request->user()->recurringTransactions()->with('category')->orderBy('next_date')->get();

        // Rough monthly amount of what is still running: weekly × 52/12, yearly ÷ 12.
        $perMonth = fn (string $type) => round($rules
            ->filter(fn (RecurringTransaction $r) => $r->status() === 'active' && $r->type->value === $type)
            ->sum(fn (RecurringTransaction $r) => (float) $r->amount * ['weekly' => 52 / 12, 'monthly' => 1, 'yearly' => 1 / 12][$r->frequency->value]), 2);

        return view('recurring.index', [
            // Running first, then paused, then ended.
            'rules' => $rules->sortBy(fn (RecurringTransaction $r) => ['active' => 0, 'paused' => 1, 'ended' => 2][$r->status()])->values(),
            'monthlyIncome' => $perMonth('income'),
            'monthlyExpense' => $perMonth('expense'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('recurring.create', [
            'rule' => new RecurringTransaction(['start_date' => today()->toDateString(), 'frequency' => 'monthly']),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
        ]);
    }

    public function store(RecurringTransactionRequest $request, RecurringService $recurring): RedirectResponse
    {
        $rule = $request->user()->recurringTransactions()->make($request->ruleData());
        $rule->next_date = $rule->start_date;
        $rule->save();

        return $this->saved($request, $rule, $recurring, 'Recurring transaction saved.');
    }

    public function edit(Request $request, RecurringTransaction $recurring): View
    {
        Gate::authorize('update', $recurring);

        return view('recurring.edit', [
            'rule' => $recurring,
            'categories' => $request->user()->categories()->orderBy('name')->get(),
        ]);
    }

    public function update(RecurringTransactionRequest $request, RecurringTransaction $recurring, RecurringService $service): RedirectResponse
    {
        DB::transaction(function () use ($request, $recurring) {
            $recurring->fill($request->ruleData());
            if ($recurring->isDirty(['start_date', 'frequency'])) {
                $recurring->next_date = $recurring->resumeFrom($recurring->start_date);
            }
            $recurring->save();
        });

        return $this->saved($request, $recurring, $service, 'Recurring transaction updated.');
    }

    /** Pause, or resume without filling in what was skipped while paused. */
    public function toggle(Request $request, RecurringTransaction $recurring, RecurringService $service): RedirectResponse
    {
        Gate::authorize('update', $recurring);
        abort_if($recurring->ended(), 404);

        $recurring->active = ! $recurring->active;
        if ($recurring->active) {
            $recurring->next_date = $recurring->resumeFrom(today());
        }
        $recurring->save();

        return $this->saved($request, $recurring, $service, $recurring->active ? 'Recurring transaction resumed.' : 'Recurring transaction paused.');
    }

    public function destroy(RecurringTransaction $recurring): RedirectResponse
    {
        Gate::authorize('delete', $recurring);

        $recurring->delete();

        return redirect()->route('recurring.index')->with('success', 'Recurring transaction deleted. Transactions it already added stay in your history.');
    }

    private function saved(Request $request, RecurringTransaction $rule, RecurringService $service, string $message): RedirectResponse
    {
        $added = $service->runDue($request->user());
        $rule->refresh();

        if ($added > 0) {
            $message .= sprintf(' Added %d %s that %s already due.', $added, str('transaction')->plural($added), $added === 1 ? 'was' : 'were');
        } elseif ($rule->status() === 'active') {
            $message .= ' Next one on '.format_date($rule->next_date).'.';
        }

        return redirect()->route('recurring.index')->with('success', $message);
    }
}
