<?php

namespace App\Http\Requests;

use App\Enums\SavingsEntryType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavingsEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is checked here so another user's record gets 403 before any validation runs.
        $model = $this->route('savingsGoal');

        return $model === null || $this->user()->can('update', $model);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(SavingsEntryType::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'The amount must be more than zero.',
            'transaction_date.before_or_equal' => 'The date cannot be in the future.',
        ];
    }

    public function attributes(): array
    {
        return ['transaction_date' => 'date'];
    }
}
