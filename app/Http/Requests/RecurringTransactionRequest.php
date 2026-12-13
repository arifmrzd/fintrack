<?php

namespace App\Http\Requests;

use App\Enums\Frequency;
use Illuminate\Validation\Rule;

/** Same fields as a transaction, plus the schedule instead of a single date. */
class RecurringTransactionRequest extends TransactionRequest
{
    public function authorize(): bool
    {
        $model = $this->route('recurring');

        return $model === null || $this->user()->can('update', $model);
    }

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['transaction_date']);

        return $rules + [
            'frequency' => ['required', Rule::enum(Frequency::class)],
            // Past start dates are filled in right away; a year back is plenty and keeps that bounded.
            // Only checked when the date is new, so a long-running rule stays editable.
            'start_date' => array_merge(['required', 'date_format:Y-m-d'], $this->input('start_date') === $this->route('recurring')?->start_date?->toDateString()
                ? [] : ['after_or_equal:'.today()->subYear()->toDateString()]),
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['start_date.after_or_equal' => 'The start date can be at most one year ago.'];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['start_date' => 'start date', 'end_date' => 'end date'];
    }

    public function ruleData(): array
    {
        return $this->safe()->only(['type', 'category_id', 'amount', 'description', 'payment_method', 'frequency', 'start_date', 'end_date'])
            + ['end_date' => null];
    }
}
