<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Http\Requests\TransactionFilterRequest;
use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Services\FinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function index(TransactionFilterRequest $request): View
    {
        $filters = $request->filters();
        $query = $request->user()->transactions()->filter($filters);

        $sums = (clone $query)->toBase()->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type');

        return view('transactions.index', [
            'transactions' => $query->with('category')
                ->orderByDesc('transaction_date')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'totals' => FinanceService::summarize((float) ($sums['income'] ?? 0), (float) ($sums['expense'] ?? 0)),
            'categories' => $request->user()->categories()->orderBy('type')->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('transactions.create', [
            'transaction' => new Transaction([
                'type' => $request->query('type') === 'income' ? 'income' : 'expense',
                'transaction_date' => today(),
                'payment_method' => PaymentMethod::Cash,
            ]),
            'categories' => $request->user()->categories()->orderBy('name')->get(),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $request->user()->transactions()->create($request->validated());

        return redirect()->route('transactions.index')->with('success', 'Transaction added.');
    }

    public function edit(Request $request, Transaction $transaction): View
    {
        Gate::authorize('update', $transaction);

        return view('transactions.edit', [
            'transaction' => $transaction,
            'categories' => $request->user()->categories()->orderBy('name')->get(),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $transaction->update($request->validated());

        return redirect()->route('transactions.index')->with('success', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $transaction->delete();

        return back()->with('success', 'Transaction deleted.');
    }

    public function export(TransactionFilterRequest $request): StreamedResponse
    {
        $query = $request->user()->transactions()
            ->filter($request->filters())
            ->with('category')
            ->orderBy('transaction_date')
            ->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 correctly
            fputcsv($out, ['ID', 'Date', 'Type', 'Category', 'Description', 'Payment Method', 'Amount (IDR)']);

            foreach ($query->lazy(500) as $t) {
                fputcsv($out, [
                    $t->id,
                    format_date($t->transaction_date),
                    $t->type->label(),
                    self::csvSafe($t->category->name),
                    self::csvSafe($t->description ?? ''),
                    $t->payment_method->label(),
                    $t->amount,
                ]);
            }

            fclose($out);
        }, 'fintrack-transactions-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stop spreadsheet apps from running user text as a formula (CSV injection). */
    private static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
