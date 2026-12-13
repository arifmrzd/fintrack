<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SavingsGoalRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'target_amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['target_amount.gt' => 'The target must be more than zero.'];
    }

    public function attributes(): array
    {
        return ['target_amount' => 'target', 'target_date' => 'target date'];
    }
}
