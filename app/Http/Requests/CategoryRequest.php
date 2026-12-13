<?php

namespace App\Http\Requests;

use App\Enums\TransactionType;
use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Ownership is checked here so another user's record gets 403 before any validation runs.
        $model = $this->route('category');

        return $model === null || $this->user()->can('update', $model);
    }

    public function rules(): array
    {
        /** @var Category|null $category */
        $category = $this->route('category');
        // The type is fixed after creation so existing transactions never end up in a category of the other type.
        $type = $category?->type->value ?? (is_string($this->input('type')) ? $this->input('type') : '');

        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('categories')
                ->where('user_id', $this->user()->id)
                ->where('type', $type)
                ->ignore($category)],
            'type' => $category ? ['prohibited'] : ['required', Rule::enum(TransactionType::class)],
            'icon' => ['required', Rule::in(Category::ICONS)],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'You already have a category with this name.',
            'type.prohibited' => 'The type of an existing category cannot be changed.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }
}
