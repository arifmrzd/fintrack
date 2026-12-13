<x-app-layout title="Recurring">
    @php
        $badge = [
            'active' => ['Active', 'bg-income-soft text-income'],
            'paused' => ['Paused', 'bg-warn-soft text-warn'],
            'ended' => ['Ended', 'bg-canvas text-ink-muted'],
        ];
    @endphp

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-xl text-sm text-ink-muted">
            Salary, rent, bills and subscriptions: add them once and FinTrack records each one on its due date, the next time you open the app.
        </p>
        <a href="{{ route('recurring.create') }}" class="btn-primary">
            <x-lucide-plus class="h-4 w-4" /> Add recurring
        </a>
    </div>

    @if ($rules->isEmpty())
        <div class="card mt-6">
            <x-empty-state icon="repeat" title="No recurring transactions yet">
                Add your salary or a monthly bill to stop entering it by hand.
                <x-slot:action>
                    <a href="{{ route('recurring.create') }}" class="btn-primary mt-4">Add recurring transaction</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <dl class="card mt-6 grid divide-y divide-line sm:grid-cols-2 sm:divide-x sm:divide-y-0">
            <div class="flex justify-between gap-3 px-5 py-4 sm:block">
                <dt class="text-sm text-ink-muted">Recurring income, about per month</dt>
                <dd class="num font-semibold text-income sm:mt-1 sm:text-lg">{{ rupiah($monthlyIncome) }}</dd>
            </div>
            <div class="flex justify-between gap-3 px-5 py-4 sm:block">
                <dt class="text-sm text-ink-muted">Recurring expenses, about per month</dt>
                <dd class="num font-semibold text-expense sm:mt-1 sm:text-lg">{{ rupiah($monthlyExpense) }}</dd>
            </div>
        </dl>

        <ul class="card mt-6 divide-y divide-line">
            @foreach ($rules as $rule)
                @php [$statusLabel, $statusClass] = $badge[$rule->status()]; @endphp
                <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-4 py-4 sm:px-5">
                    <x-category-icon :icon="$rule->category->icon" :color="$rule->category->color" />
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="truncate font-medium">{{ $rule->description ?: $rule->category->name }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusClass }}">{{ $statusLabel }}</span>
                        </p>
                        <p class="num mt-0.5 text-xs text-ink-muted">
                            {{ $rule->category->name }} · {{ $rule->schedule() }} ·
                            @if ($rule->status() === 'active')
                                Next on {{ format_date($rule->next_date) }}
                            @elseif ($rule->status() === 'ended')
                                Ended {{ format_date($rule->end_date) }}
                            @else
                                Skips dates until resumed
                            @endif
                        </p>
                    </div>
                    <x-money :amount="$rule->amount" :type="$rule->type" class="font-semibold" />
                    <div class="flex items-center">
                        <a href="{{ route('recurring.edit', $rule) }}" class="btn-ghost" aria-label="Edit {{ $rule->description ?: $rule->category->name }}">
                            <x-lucide-pencil class="h-4 w-4" />
                        </a>
                        @unless ($rule->status() === 'ended')
                            <form method="POST" action="{{ route('recurring.toggle', $rule) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-ghost" aria-label="{{ $rule->active ? 'Pause' : 'Resume' }} {{ $rule->description ?: $rule->category->name }}">
                                    @if ($rule->active) <x-lucide-pause class="h-4 w-4" /> @else <x-lucide-play class="h-4 w-4" /> @endif
                                </button>
                            </form>
                        @endunless
                        <button type="button" class="btn-ghost hover:text-expense" aria-label="Delete {{ $rule->description ?: $rule->category->name }}"
                            x-on:click="$dispatch('confirm-delete', @js(['action' => route('recurring.destroy', $rule), 'title' => 'Delete this recurring transaction?', 'message' => 'Transactions it already added stay in your history.']))">
                            <x-lucide-trash-2 class="h-4 w-4" />
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
