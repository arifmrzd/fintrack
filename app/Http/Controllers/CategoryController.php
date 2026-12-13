<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $categories = $request->user()->categories()
            ->withCount(['transactions' => fn ($q) => $q->withTrashed(), 'recurringTransactions'])
            ->orderBy('name')
            ->get();

        return view('categories.index', [
            'income' => $categories->where('type.value', 'income')->values(),
            'expense' => $categories->where('type.value', 'expense')->values(),
            'all' => $categories,
        ]);
    }

    public function create(Request $request): View
    {
        return view('categories.create', [
            'category' => new Category([
                'type' => $request->query('type') === 'income' ? 'income' : 'expense',
                'icon' => 'circle-ellipsis',
                'color' => Category::COLORS[0],
            ]),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $request->user()->categories()->create($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        Gate::authorize('update', $category);

        return view('categories.edit', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category, CategoryService $service): RedirectResponse
    {
        Gate::authorize('delete', $category);

        $data = $request->validate([
            'replacement_id' => ['nullable', 'integer', Rule::exists('categories', 'id')
                ->where('user_id', $request->user()->id)
                ->where('type', $category->type->value)
                ->whereNot('id', $category->id)],
        ], ['replacement_id.exists' => 'Choose another category of the same type.']);

        $service->delete($category, isset($data['replacement_id']) ? Category::find($data['replacement_id']) : null);

        return redirect()->route('categories.index')->with('success', "Category \"{$category->name}\" deleted.");
    }
}
