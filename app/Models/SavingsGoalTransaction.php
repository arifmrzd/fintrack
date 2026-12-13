<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\SavingsEntryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['type', 'amount', 'transaction_date', 'note'])]
class SavingsGoalTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'type' => SavingsEntryType::class,
            'amount' => 'decimal:2',
            'transaction_date' => DateOnly::class,
        ];
    }

    public function savingsGoal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class);
    }
}
