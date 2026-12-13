<?php

namespace App\Services;

use App\Enums\SavingsEntryType;
use App\Enums\SavingsGoalStatus;
use App\Models\SavingsGoal;
use App\Models\SavingsGoalTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves money between the spendable balance and a savings goal.
 * These are internal transfers, not income or expenses.
 */
class SavingsService
{
    public function __construct(private FinanceService $finance) {}

    public function deposit(SavingsGoal $goal, float $amount, string $date, ?string $note = null): SavingsGoalTransaction
    {
        return $this->record($goal, SavingsEntryType::Deposit, $amount, $date, $note);
    }

    public function withdraw(SavingsGoal $goal, float $amount, string $date, ?string $note = null): SavingsGoalTransaction
    {
        return $this->record($goal, SavingsEntryType::Withdrawal, $amount, $date, $note);
    }

    /** Re-evaluate completion after the target amount changes. */
    public function refreshStatus(SavingsGoal $goal): void
    {
        $goal->status = (float) $goal->current_amount >= (float) $goal->target_amount
            ? SavingsGoalStatus::Completed
            : SavingsGoalStatus::Active;
        $goal->save();
    }

    private function record(SavingsGoal $goal, SavingsEntryType $type, float $amount, string $date, ?string $note): SavingsGoalTransaction
    {
        return DB::transaction(function () use ($goal, $type, $amount, $date, $note) {
            // Lock the owner row so concurrent deposits cannot both pass the balance check.
            User::whereKey($goal->user_id)->lockForUpdate()->first();
            $goal = SavingsGoal::whereKey($goal->id)->lockForUpdate()->firstOrFail();
            $amount = round($amount, 2);

            if ($type === SavingsEntryType::Deposit) {
                $available = $this->finance->balanceAsOf($goal->user);
                if ($amount > $available) {
                    throw ValidationException::withMessages([
                        'amount' => 'Amount exceeds your available balance of '.rupiah($available).'.',
                    ]);
                }
            } elseif ($amount > (float) $goal->current_amount) {
                throw ValidationException::withMessages([
                    'amount' => 'You can withdraw at most '.rupiah($goal->current_amount).' from this goal.',
                ]);
            }

            $entry = $goal->entries()->create([
                'type' => $type,
                'amount' => $amount,
                'transaction_date' => $date,
                'note' => $note,
            ]);

            $sign = $type === SavingsEntryType::Deposit ? 1 : -1;
            $goal->current_amount = round((float) $goal->current_amount + $sign * $amount, 2);
            $this->refreshStatus($goal);

            return $entry;
        });
    }
}
