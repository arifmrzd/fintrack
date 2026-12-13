<?php

namespace App\Http\Controllers;

use App\Enums\SavingsEntryType;
use App\Http\Requests\SavingsEntryRequest;
use App\Models\SavingsGoal;
use App\Services\SavingsService;
use Illuminate\Http\RedirectResponse;

class SavingsGoalEntryController extends Controller
{
    public function store(SavingsEntryRequest $request, SavingsGoal $savingsGoal, SavingsService $savings): RedirectResponse
    {
        $data = $request->validated();
        $amount = (float) $data['amount'];

        if ($request->enum('type', SavingsEntryType::class) === SavingsEntryType::Deposit) {
            $savings->deposit($savingsGoal, $amount, $data['transaction_date'], $data['note'] ?? null);
            $message = 'Added '.rupiah($amount).' to '.$savingsGoal->name.'.';
        } else {
            $savings->withdraw($savingsGoal, $amount, $data['transaction_date'], $data['note'] ?? null);
            $message = 'Withdrew '.rupiah($amount).' from '.$savingsGoal->name.'.';
        }

        return redirect()->route('savings-goals.show', $savingsGoal)->with('success', $message);
    }
}
