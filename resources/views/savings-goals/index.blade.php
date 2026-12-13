<x-app-layout title="Savings goals">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <dl class="flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <div>
                <dt class="text-ink-muted">Saved in goals</dt>
                <dd class="mt-0.5 text-xl font-bold"><x-money :amount="$totalSaved" /> <span class="text-sm font-medium text-ink-muted">of {{ rupiah($totalTarget) }}</span></dd>
            </div>
            <div>
                <dt class="text-ink-muted">Available to save</dt>
                <dd class="mt-0.5 text-xl font-bold"><x-money :amount="$available" /></dd>
            </div>
        </dl>
        <a href="{{ route('savings-goals.create') }}" class="btn-secondary"><x-lucide-plus class="h-4 w-4" /> New goal</a>
    </div>

    @if ($goals->isEmpty())
        <div class="card mt-6">
            <x-empty-state icon="piggy-bank" title="No savings goals yet">
                Name something you are saving for, set a target, and move money into it from your balance.
                <x-slot:action>
                    <a href="{{ route('savings-goals.create') }}" class="btn-primary mt-4">Create a goal</a>
                </x-slot:action>
            </x-empty-state>
        </div>
    @else
        <ul class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($goals as $goal)
                <li>
                    <a href="{{ route('savings-goals.show', $goal) }}" class="card flex h-full flex-col p-5 transition-colors hover:border-brand/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $goal->name }}</p>
                                <p class="text-xs text-ink-muted">
                                    @if ($goal->target_date)
                                        Target {{ format_date($goal->target_date) }}
                                    @else
                                        No target date
                                    @endif
                                </p>
                            </div>
                            @if ($goal->status === \App\Enums\SavingsGoalStatus::Completed)
                                <span class="inline-flex items-center gap-1 rounded-full bg-income-soft px-2.5 py-1 text-xs font-semibold text-income">
                                    <x-lucide-circle-check class="h-3.5 w-3.5" /> Completed
                                </span>
                            @endif
                        </div>

                        <div class="mt-6 flex items-baseline justify-between gap-2">
                            <x-money :amount="$goal->current_amount" class="text-lg font-bold" />
                            <span class="num text-sm font-medium text-ink-muted">{{ percent($goal->progress) }}</span>
                        </div>
                        <x-progress-bar class="mt-2" :value="$goal->progress" :tone="$goal->status === \App\Enums\SavingsGoalStatus::Completed ? 'safe' : 'brand'" label="{{ $goal->name }} progress" />
                        <p class="mt-2 text-sm text-ink-muted">
                            @if ($goal->remaining > 0)
                                {{ rupiah($goal->remaining) }} to go of {{ rupiah($goal->target_amount) }}
                            @else
                                Target of {{ rupiah($goal->target_amount) }} reached
                            @endif
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
