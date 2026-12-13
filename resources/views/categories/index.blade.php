<x-app-layout title="Categories">
    <div
        x-data="{
            deleting: null,
            replacements: @js($all->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'type' => $c->type->value])->values()),
            get options() { return this.deleting ? this.replacements.filter(c => c.type === this.deleting.type && c.id !== this.deleting.id) : [] },
        }"
        class="grid gap-6 lg:grid-cols-2"
    >
        @foreach (['expense' => $expense, 'income' => $income] as $type => $list)
            <x-card :title="$type === 'expense' ? 'Expense categories' : 'Income categories'" :subtitle="trans_choice('{1} :count category|[2,*] :count categories', $list->count())" :padded="false">
                <x-slot:action>
                    <a href="{{ route('categories.create', ['type' => $type]) }}" class="btn-secondary px-3 py-2">
                        <x-lucide-plus class="h-4 w-4" /> New
                    </a>
                </x-slot:action>

                @if ($list->isEmpty())
                    <x-empty-state icon="tags" title="No {{ $type }} categories">
                        Transactions need a category. Create one to get started.
                    </x-empty-state>
                @else
                    <ul class="mt-3 divide-y divide-line border-t border-line">
                        @foreach ($list as $category)
                            <li class="flex items-center gap-3 px-5 py-3">
                                <x-category-icon :icon="$category->icon" :color="$category->color" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $category->name }}</p>
                                    <p class="text-xs text-ink-muted">{{ trans_choice('{0} Not used yet|{1} :count transaction|[2,*] :count transactions', $category->transactions_count) }}</p>
                                </div>
                                <a href="{{ route('categories.edit', $category) }}" class="btn-ghost" aria-label="Edit {{ $category->name }}">
                                    <x-lucide-pencil class="h-4 w-4" />
                                </a>
                                @php
                                    $usedBy = implode(' and ', array_filter([
                                        $category->transactions_count ? trans_choice('{1} 1 transaction|[2,*] :count transactions', $category->transactions_count) : null,
                                        $category->recurring_transactions_count ? trans_choice('{1} 1 recurring transaction|[2,*] :count recurring transactions', $category->recurring_transactions_count) : null,
                                    ]));
                                @endphp
                                <button type="button" class="btn-ghost hover:text-expense" aria-label="Delete {{ $category->name }}"
                                    x-on:click="deleting = @js(['id' => $category->id, 'name' => $category->name, 'type' => $type, 'used' => $category->transactions_count + $category->recurring_transactions_count, 'usedBy' => $usedBy, 'action' => route('categories.destroy', $category)])">
                                    <x-lucide-trash-2 class="h-4 w-4" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endforeach

        {{-- Delete dialog: categories in use must hand their transactions to another category first. --}}
        <div x-show="deleting" x-cloak class="fixed inset-0 z-[70] grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="delete-category-title" x-on:keydown.escape.window="deleting = null">
            <div class="absolute inset-0 bg-ink/40" x-on:click="deleting = null"></div>
            <form method="POST" :action="deleting?.action" class="card relative w-full max-w-md p-6" x-trap.noscroll.inert="deleting">
                @csrf
                @method('DELETE')
                <h2 id="delete-category-title" class="text-base font-semibold">Delete “<span x-text="deleting?.name"></span>”?</h2>

                <template x-if="deleting?.used > 0">
                    <div class="mt-3 space-y-3">
                        <p class="text-sm text-ink-muted">
                            Used by <span x-text="deleting.usedBy"></span>. Move them to another category so your history stays complete. Budgets for this category will be removed.
                        </p>
                        <div>
                            <label for="replacement_id" class="label">Move transactions to</label>
                            <select id="replacement_id" name="replacement_id" class="input" required>
                                <option value="">Choose a category</option>
                                <template x-for="c in options" :key="c.id">
                                    <option :value="c.id" x-text="c.name"></option>
                                </template>
                            </select>
                            <p class="mt-1.5 text-xs text-ink-muted" x-show="options.length === 0">Create another category of this type first.</p>
                        </div>
                    </div>
                </template>
                <template x-if="deleting && deleting.used === 0">
                    <p class="mt-3 text-sm text-ink-muted">No transactions use this category. Any budgets set for it will be removed.</p>
                </template>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="btn-secondary" x-on:click="deleting = null">Cancel</button>
                    <button type="submit" class="btn-danger">Delete category</button>
                </div>
            </form>
        </div>
    </div>

    <x-input-error :messages="$errors->get('replacement_id')" class="mt-4" />
</x-app-layout>
