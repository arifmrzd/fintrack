<?php

namespace App\Models;

use App\Enums\TransactionType;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'icon', 'color'])]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory;

    /** Lucide icon names a user can pick for a category. */
    public const ICONS = [
        'briefcase', 'hand-coins', 'laptop', 'store', 'trending-up', 'landmark', 'banknote', 'coins', 'gift',
        'utensils', 'coffee', 'car', 'bus', 'fuel', 'plane', 'graduation-cap', 'book-open', 'shopping-bag',
        'shirt', 'clapperboard', 'receipt', 'zap', 'wifi', 'smartphone', 'heart-pulse', 'dumbbell', 'house',
        'baby', 'paw-print', 'circle-plus', 'circle-ellipsis',
    ];

    public const COLORS = [
        '#059669', '#0d9488', '#0891b2', '#2563eb', '#4f46e5', '#7c3aed', '#c026d3', '#db2777',
        '#e11d48', '#ea580c', '#d97706', '#a16207', '#65a30d', '#475569',
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }
}
