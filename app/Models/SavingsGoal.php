<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\SavingsGoalStatus;
use Database\Factories\SavingsGoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// current_amount and status are not fillable: only SavingsService changes them.
#[Fillable(['name', 'target_amount', 'target_date', 'description'])]
class SavingsGoal extends Model
{
    /** @use HasFactory<SavingsGoalFactory> */
    use HasFactory;

    protected $attributes = [
        'current_amount' => 0,
        'status' => 'active',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'target_date' => DateOnly::class,
            'status' => SavingsGoalStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SavingsGoalTransaction::class);
    }

    /** Progress in percent, capped at 100. */
    protected function progress(): Attribute
    {
        return Attribute::get(fn () => (float) $this->target_amount > 0
            ? min(100.0, round((float) $this->current_amount / (float) $this->target_amount * 100, 1))
            : 0.0);
    }

    protected function remaining(): Attribute
    {
        return Attribute::get(fn () => max(0.0, (float) $this->target_amount - (float) $this->current_amount));
    }
}
