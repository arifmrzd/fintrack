<?php

namespace App\Http\Requests;

use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is checked here so another user's record gets 403 before any validation runs.
        $model = $this->route('budget');

        return $model === null || $this->user()->can('update', $model);
    }

    public function rules(): array
    {
        /** @var Budget|null $budget */
        $budget = $this->route('budget');

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')
                ->where('user_id', $this->user()->id)
                ->where('type', 'expense')],
            'month' => ['required', 'date_format:Y-m'],
            'period' => [Rule::unique('budgets')
                ->where('user_id', $this->user()->id)
                ->where('category_id', is_numeric($this->input('category_id')) ? (int) $this->input('category_id') : 0)
                ->ignore($budget)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Choose one of your expense categories.',
            'period.unique' => 'This category already has a budget for that month. Edit the existing one instead.',
            'amount.gt' => 'The budget must be more than zero.',
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => 'category'];
    }

    protected function prepareForValidation(): void
    {
        // Budgets are stored against the first day of their month.
        $month = $this->input('month');
        $this->merge(['period' => is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) ? $month.'-01' : null]);
    }

    /** @return array{category_id: int, period: string, amount: string} */
    public function budgetData(): array
    {
        return $this->safe()->only(['category_id', 'period', 'amount']);
    }
}
