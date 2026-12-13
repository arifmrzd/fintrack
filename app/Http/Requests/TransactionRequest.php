<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is checked here so another user's record gets 403 before any validation runs.
        $model = $this->route('transaction');

        return $model === null || $this->user()->can('update', $model);
    }

    public function rules(): array
    {
        $type = is_string($this->input('type')) ? $this->input('type') : '';

        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            // The category must belong to this user and match the transaction type.
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')
                ->where('user_id', $this->user()->id)
                ->where('type', $type)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999.99'],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'description' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.exists' => 'Choose one of your categories that matches the transaction type.',
            'amount.gt' => 'The amount must be more than zero.',
        ];
    }

    public function attributes(): array
    {
        return ['category_id' => 'category', 'transaction_date' => 'date'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['description' => $this->filled('description') ? trim((string) $this->input('description')) : null]);
    }
}
