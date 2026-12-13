<x-app-layout title="Transactions">
    @php
        $filtered = collect($filters)->filter(fn ($v) => filled($v))->isNotEmpty();
        $extraFilters = collect($filters)->except('search')->filter(fn ($v) => filled($v))->count();
    @endphp

    <form method="GET" action="{{ route('transactions.index') }}" class="card p-4 sm:p-5" role="search" aria-label="Filter transactions"
          x-data="{ more: @js($extraFilters > 0) }">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-[minmax(0,2fr)_repeat(4,minmax(0,1fr))]">
            <div class="sm:col-span-2 lg:col-span-4 xl:col-span-1">
                <label for="search" class="mb-1 block text-xs font-medium text-ink-muted">Search</label>
                <div class="relative">
                    <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted" />
                    <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" class="input pl-9" placeholder="Search description or category">
                </div>
                <button type="button" class="link mt-2 inline-flex items-center gap-1 py-1 text-sm md:hidden" x-on:click="more = ! more" :aria-expanded="more" aria-controls="more-filters">
                    <x-lucide-sliders-horizontal class="h-4 w-4" />
                    <span x-text="more ? 'Fewer filters' : 'More filters'">More filters</span>
                    @if ($extraFilters > 0) <span class="rounded-full bg-brand-50 px-1.5 text-xs">{{ $extraFilters }}</span> @endif
                </button>
            </div>
            <div :class="more || 'max-md:hidden'" id="more-filters">
                <label for="type" class="mb-1 block text-xs font-medium text-ink-muted">Type</label>
                <x-select id="type" name="type">
                    <option value="">All types</option>
                    <option value="income" @selected(($filters['type'] ?? '') === 'income')>Income</option>
                    <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Expense</option>
                </x-select>
            </div>
            <div :class="more || 'max-md:hidden'">
                <label for="category_id" class="mb-1 block text-xs font-medium text-ink-muted">Category</label>
                <x-select id="category_id" name="category_id">
                    <option value="">All categories</option>
                    @foreach ($categories->groupBy(fn ($c) => $c->type->label()) as $group => $items)
                        <optgroup label="{{ $group }}">
                            @foreach ($items as $category)
                                <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </x-select>
            </div>
            <div :class="more || 'max-md:hidden'">
                <label for="date_from" class="mb-1 block text-xs font-medium text-ink-muted">From date</label>
                <x-date-input name="date_from" :value="$filters['date_from'] ?? ''" />
            </div>
            <div :class="more || 'max-md:hidden'">
                <label for="date_to" class="mb-1 block text-xs font-medium text-ink-muted">To date</label>
                <x-date-input name="date_to" :value="$filters['date_to'] ?? ''" />
            </div>
        </div>
        <x-input-error :messages="$errors->all()" class="mt-3" />

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit" class="btn-primary"><x-lucide-filter class="h-4 w-4" /> Apply filters</button>
            @if ($filtered)
                <a href="{{ route('transactions.index') }}" class="btn-ghost">Clear</a>
            @endif
            <a href="{{ route('transactions.export', $filters) }}" class="btn-secondary ml-auto">
                <x-lucide-download class="h-4 w-4" /> Export CSV
            </a>
        </div>
    </form>

    <dl class="mt-6 grid divide-y divide-line rounded-2xl sm:grid-cols-3 sm:divide-x sm:divide-y-0 border border-line bg-white text-sm shadow-card">
        <div class="flex items-center justify-between px-4 py-3 sm:block sm:px-5">
            <dt class="text-ink-muted">Income</dt>
            <dd class="mt-0.5 font-semibold"><x-money :amount="$totals['income']" class="text-income" /></dd>
        </div>
        <div class="flex items-center justify-between px-4 py-3 sm:block sm:px-5">
            <dt class="text-ink-muted">Expenses</dt>
            <dd class="mt-0.5 font-semibold"><x-money :amount="$totals['expense']" class="text-expense" /></dd>
        </div>
        <div class="flex items-center justify-between px-4 py-3 sm:block sm:px-5">
            <dt class="text-ink-muted">Net</dt>
            <dd class="mt-0.5 font-semibold"><x-money :amount="$totals['net']" /></dd>
        </div>
    </dl>

    <div class="card mt-6 overflow-hidden">
        @if ($transactions->isEmpty())
            <x-empty-state icon="arrow-left-right" :title="$filtered ? 'No transactions match these filters' : 'No transactions yet'">
                {{ $filtered ? 'Try a wider date range or clear the filters.' : 'Add your first income or expense to start tracking.' }}
                <x-slot:action>
                    <a href="{{ $filtered ? route('transactions.index') : route('transactions.create') }}" class="btn-primary mt-4">
                        {{ $filtered ? 'Clear filters' : 'Add transaction' }}
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            {{-- Desktop table --}}
            <div class="relative hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-canvas/60 text-ink-muted">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-medium">Date</th>
                            <th scope="col" class="px-5 py-3 font-medium">Category</th>
                            <th scope="col" class="px-5 py-3 font-medium">Description</th>
                            <th scope="col" class="hidden px-5 py-3 font-medium xl:table-cell">Payment</th>
                            <th scope="col" class="px-5 py-3 text-right font-medium">Amount</th>
                            <th scope="col" class="px-5 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($transactions as $transaction)
                            <tr class="hover:bg-canvas/50">
                                <td class="num whitespace-nowrap px-5 py-3 text-ink-muted">{{ format_date($transaction->transaction_date) }}</td>
                                <td class="px-5 py-3">
                                    <span class="flex items-center gap-2.5 font-medium">
                                        <x-category-icon :icon="$transaction->category->icon" :color="$transaction->category->color" size="sm" />
                                        {{ $transaction->category->name }}
                                    </span>
                                </td>
                                <td class="max-w-xs truncate px-5 py-3 text-ink-muted">
                                    @if ($transaction->recurring_transaction_id)
                                        <x-lucide-repeat class="mr-1 inline h-3.5 w-3.5 align-[-2px]" aria-label="Recurring" />
                                    @endif
                                    {{ $transaction->description ?: '—' }}
                                </td>
                                <td class="hidden whitespace-nowrap px-5 py-3 text-ink-muted xl:table-cell">{{ $transaction->payment_method->label() }}</td>
                                <td class="px-5 py-3 text-right font-semibold"><x-money :amount="$transaction->amount" :type="$transaction->type" /></td>
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <a href="{{ route('transactions.edit', $transaction) }}" class="btn-ghost" aria-label="Edit transaction from {{ format_date($transaction->transaction_date) }}">
                                        <x-lucide-pencil class="h-4 w-4" />
                                    </a>
                                    <button type="button" class="btn-ghost hover:text-expense" aria-label="Delete transaction from {{ format_date($transaction->transaction_date) }}"
                                        x-on:click="$dispatch('confirm-delete', @js(['action' => route('transactions.destroy', $transaction), 'title' => 'Delete this transaction?', 'message' => $transaction->category->name.' · '.rupiah($transaction->amount).' on '.format_date($transaction->transaction_date)]))">
                                        <x-lucide-trash-2 class="h-4 w-4" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile list --}}
            <ul class="divide-y divide-line md:hidden">
                @foreach ($transactions as $transaction)
                    <li>
                        <a href="{{ route('transactions.edit', $transaction) }}" class="flex items-center gap-3 px-4 py-3 hover:bg-canvas/50">
                            <x-category-icon :icon="$transaction->category->icon" :color="$transaction->category->color" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium">{{ $transaction->description ?: $transaction->category->name }}</span>
                                <span class="num block text-xs text-ink-muted">
                                    {{ $transaction->category->name }} · {{ format_date($transaction->transaction_date) }}
                                    @if ($transaction->recurring_transaction_id) · Recurring @endif
                                </span>
                            </span>
                            <x-money :amount="$transaction->amount" :type="$transaction->type" class="text-sm font-semibold" />
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($transactions->hasPages())
                <div class="border-t border-line px-4 py-3 sm:px-5">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
