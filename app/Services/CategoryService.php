<?php

namespace App\Services;

use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    /** [name, lucide icon, color] */
    public const DEFAULTS = [
        'income' => [
            ['Salary', 'briefcase', '#059669'],
            ['Allowance', 'hand-coins', '#0d9488'],
            ['Freelance', 'laptop', '#0891b2'],
            ['Business', 'store', '#2563eb'],
            ['Investment', 'trending-up', '#7c3aed'],
            ['Others', 'circle-plus', '#475569'],
        ],
        'expense' => [
            ['Food', 'utensils', '#ea580c'],
            ['Transportation', 'car', '#0891b2'],
            ['Education', 'graduation-cap', '#4f46e5'],
            ['Shopping', 'shopping-bag', '#db2777'],
            ['Entertainment', 'clapperboard', '#7c3aed'],
            ['Bills', 'receipt', '#a16207'],
            ['Healthcare', 'heart-pulse', '#e11d48'],
            ['Others', 'circle-ellipsis', '#475569'],
        ],
    ];

    public function createDefaultsFor(User $user): void
    {
        foreach (self::DEFAULTS as $type => $categories) {
            foreach ($categories as [$name, $icon, $color]) {
                $user->categories()->create(compact('name', 'type', 'icon', 'color'));
            }
        }
    }

    /**
     * Delete a category. Transactions that use it (soft-deleted ones included)
     * are moved to $replacement first, so no transaction loses its category.
     */
    public function delete(Category $category, ?Category $replacement = null): void
    {
        DB::transaction(function () use ($category, $replacement) {
            if ($category->transactions()->withTrashed()->exists() || $category->recurringTransactions()->exists()) {
                if (! $replacement) {
                    throw ValidationException::withMessages([
                        'replacement_id' => 'This category is in use. Choose a category to move its transactions to.',
                    ]);
                }

                $category->transactions()->withTrashed()->update(['category_id' => $replacement->id]);
                $category->recurringTransactions()->update(['category_id' => $replacement->id]);
            }

            $category->delete();
        });
    }
}
