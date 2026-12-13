<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\Frequency;
use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use Carbon\CarbonInterface;
use Database\Factories\RecurringTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

// next_date and active are set by the app, never by the form.
#[Fillable(['category_id', 'type', 'amount', 'description', 'payment_method', 'frequency', 'start_date', 'end_date'])]
class RecurringTransaction extends Model
{
    /** @use HasFactory<RecurringTransactionFactory> */
    use HasFactory;

    protected $attributes = ['active' => true];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'payment_method' => PaymentMethod::class,
            'frequency' => Frequency::class,
            'amount' => 'decimal:2',
            'start_date' => DateOnly::class,
            'next_date' => DateOnly::class,
            'end_date' => DateOnly::class,
            'active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function ended(): bool
    {
        return $this->end_date !== null && $this->next_date->gt($this->end_date);
    }

    /** active, paused or ended */
    public function status(): string
    {
        return $this->ended() ? 'ended' : ($this->active ? 'active' : 'paused');
    }

    public function schedule(): string
    {
        return $this->frequency->describe($this->start_date);
    }

    /** The first scheduled date on or after $from. */
    public function firstOccurrenceFrom(CarbonInterface $from): Carbon
    {
        $date = Carbon::parse($this->start_date->toDateString());
        while ($date->lt($from)) {
            $date = $this->frequency->after($date, $this->start_date);
        }

        return $date;
    }

    /** Where to continue after the schedule changed or the rule was resumed: never repeat a date already recorded. */
    public function resumeFrom(CarbonInterface $earliest): Carbon
    {
        $last = $this->transactions()->withTrashed()->max('transaction_date');
        $from = $last ? Carbon::parse($last)->addDay() : $this->start_date;

        return $this->firstOccurrenceFrom($from->max($earliest));
    }
}
