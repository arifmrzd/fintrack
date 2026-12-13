<?php

namespace App\Services;

use App\Models\RecurringTransaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RecurringService
{
    /** Upper bound per run so one request never writes thousands of rows; the rest follow on the next run. */
    public const MAX_PER_RUN = 500;

    /**
     * Record every occurrence that has come due up to $today, dated on its due date.
     * Safe to run repeatedly: rules are locked and each one advances its next_date.
     */
    public function runDue(User $user, ?CarbonInterface $today = null): int
    {
        $today = ($today ?? today())->copy()->startOfDay();

        return DB::transaction(function () use ($user, $today) {
            $created = 0;
            $rules = $user->recurringTransactions()
                ->where('active', true)
                ->where('next_date', '<=', $today->toDateString())
                ->where(fn ($q) => $q->whereNull('end_date')->orWhereColumn('next_date', '<=', 'end_date'))
                ->lockForUpdate()
                ->get();

            foreach ($rules as $rule) {
                $date = $rule->next_date;
                while ($date->lte($today) && ($rule->end_date === null || $date->lte($rule->end_date)) && $created < self::MAX_PER_RUN) {
                    $this->record($user, $rule, $date);
                    $date = $rule->frequency->after($date, $rule->start_date);
                    $created++;
                }
                $rule->next_date = $date;
                $rule->save();
            }

            return $created;
        });
    }

    private function record(User $user, RecurringTransaction $rule, CarbonInterface $date): void
    {
        // The user may have moved an earlier occurrence onto this date; never record it twice.
        if ($rule->transactions()->withTrashed()->where('transaction_date', $date->toDateString())->exists()) {
            return;
        }

        $transaction = $user->transactions()->make([
            'category_id' => $rule->category_id,
            'type' => $rule->type,
            'amount' => $rule->amount,
            'description' => $rule->description,
            'payment_method' => $rule->payment_method,
            'transaction_date' => $date->toDateString(),
        ]);
        $transaction->recurring_transaction_id = $rule->id;
        $transaction->save();
    }
}
