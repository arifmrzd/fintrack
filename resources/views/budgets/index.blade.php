<x-app-layout title="Budgets">
    @php
        $prev = $month->copy()->subMonth()->format('Y-m');
        $next = $month->copy()->addMonth()->format('Y-m');
        $statusStyles = [
            'safe' => 'bg-income-soft text-income',
            'warning' => 'bg-warn-soft text-warn',
            'exceeded' => 'bg-expense-soft text-expense',
        ];
    @endphp

    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-1 rounded-xl border border-line bg-white p-1 shadow-card">
            <a href="{{ route('budgets.index', ['month' => $prev]) }}" class="btn-ghost px-2" aria-label="Previous month"><x-lucide-chevron-left class="h-4 w-4" /></a>
            <form method="GET" action="{{ route('budgets.index') }}">
                <label for="month" class="sr-only">Month</label>
                <input id="month" type="month" name="month" value="{{ $month->format('Y-m') }}" onchange="this.form.submit()" class="rounded-lg border-0 py-1.5 text-sm font-semibold focus:ring-brand">
            </form>
            <a href="{{ route('budgets.index', ['month' => $next]) }}" class="btn-ghost px-2" aria-label="Next month"><x-lucide-chevron-right class="h-4 w-4" /></a>
        </div>
        <div class="ml-auto flex flex-wrap gap-2">
            @if ($copyable > 0 && $usages->isNotEmpty())
                <form method="POST" action="{{ route('budgets.copy') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button type="submit" class="btn-secondary">
                    <x-lucide-copy class="h-4 w-4" /> Copy {{ $copyable }} {{ str('budget')->plural($copyable) }} from {{ $month->copy()->subMonth()->format('F') }}
                </button>
            </form>
            @endif
            <a href="{{ route('budgets.create', ['month' => $month->format('Y-m')]) }}" class="btn-secondary">
                <x-lucide-plus class="h-4 w-4" /> Set budget
            </a>
        </div>
    </div>

    @if ($usages->isEmpty())
        <div class="card mt-6">
            <x-empty-state icon="wallet" title="No budgets for {{ $month->format('F Y') }}">
                Set a spending limit for a category, like Food or Transportation, and FinTrack tracks it against your expenses.
                <x-slot:action>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        @if ($copyable > 0)
                            <form method="POST" action="{{ route('budgets.copy') }}">
                @csrf
                <input type="hidden" name="month" value="{{ $month->format('Y-m') }}">
                <button type="submit" class="btn-primary">
                    <x-lucide-copy class="h-4 w-4" /> Copy {{ $copyable }} {{ str('budget')->plural($copyable) }} from {{ $month->copy()->subMonth()->format('F') }}
                </button>
            </form>
                        @endif
                        <a href="{{ route('budgets.create', ['month' => $month->format('Y-m')]) }}" class="{{ $copyable > 0 ? 'btn-secondary' : 'btn-primary' }}">Set a budget</a>
                    </div>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <section class="card mt-6 p-5 sm:p-6" aria-labelledby="budget-total">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 id="budget-total" class="text-sm text-ink-muted">Spent of total budget, {{ $month->format('F Y') }}</h2>
                    <p class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">
                        <x-money :amount="$summary['spent']" />
                        <span class="text-base font-medium text-ink-muted">/ {{ rupiah($summary['budgeted']) }}</span>
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusStyles[$summary['status']->value] }}">
                    {{ percent($summary['percentage']) }} used
                </span>
            </div>
            <x-progress-bar class="mt-4 h-2.5" :value="$summary['percentage']" :tone="$summary['status']->value" label="Total budget used" />
            <p class="mt-3 text-sm text-ink-muted">
                @if ($summary['remaining'] >= 0)
                    {{ rupiah($summary['remaining']) }} left to spend across budgeted categories.
                @else
                    {{ rupiah(abs($summary['remaining'])) }} over the total budget.
                @endif
                @if ($summary['exceeded'] > 0)
                    {{ trans_choice('{1} :count category is over its limit.|[2,*] :count categories are over their limit.', $summary['exceeded']) }}
                @endif
            </p>
        </section>

        <ul class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($usages as $usage)
                @php $category = $usage->budget->category; @endphp
                <li class="card flex flex-col p-5">
                    <div class="flex items-center gap-3">
                        <x-category-icon :icon="$category->icon" :color="$category->color" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $category->name }}</p>
                            <p class="num text-xs text-ink-muted">Limit {{ rupiah($usage->limit) }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusStyles[$usage->status->value] }}">{{ $usage->status->label() }}</span>
                    </div>

                    <div class="mt-5 flex items-baseline justify-between gap-2">
                        <x-money :amount="$usage->used" class="text-lg font-bold" />
                        <span class="num text-sm font-medium text-ink-muted">{{ percent($usage->percentage) }}</span>
                    </div>
                    <x-progress-bar class="mt-2" :value="$usage->percentage" :tone="$usage->status->value" label="{{ $category->name }} budget used" />
                    <div class="mt-2 flex items-center justify-between gap-2">
                    <p @class(['text-sm', 'text-expense' => $usage->remaining < 0, 'text-ink-muted' => $usage->remaining >= 0])>
                        @if ($usage->remaining >= 0)
                            {{ rupiah($usage->remaining) }} remaining
                        @else
                            {{ rupiah(abs($usage->remaining)) }} over budget
                        @endif
                    </p>

                    <div class="-mr-2 flex shrink-0">
                        <a href="{{ route('budgets.edit', $usage->budget) }}" class="btn-ghost" aria-label="Edit {{ $category->name }} budget"><x-lucide-pencil class="h-4 w-4" /></a>
                        <button type="button" class="btn-ghost hover:text-expense" aria-label="Delete {{ $category->name }} budget"
                            x-on:click="$dispatch('confirm-delete', @js(['action' => route('budgets.destroy', $usage->budget), 'title' => 'Delete the '.$category->name.' budget?', 'message' => 'Your transactions stay as they are; only the limit for '.$month->format('F Y').' is removed.']))">
                            <x-lucide-trash-2 class="h-4 w-4" />
                        </button>
                    </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
