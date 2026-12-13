<x-app-layout title="Dashboard">
    @php
        $isThisMonth = $range['preset'] === 'this_month';
        $periodText = $isThisMonth ? 'this month' : $range['label'];
        $wealth = max(0, $balance) + max(0, $savings);
        $spendableShare = $wealth > 0 ? max(0, $balance) / $wealth * 100 : 0;

        $incomeExpenseChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $monthly->pluck('label'),
                'datasets' => [
                    ['label' => 'Income', 'data' => $monthly->pluck('income'), 'backgroundColor' => '#059669'],
                    ['label' => 'Expenses', 'data' => $monthly->pluck('expense'), 'backgroundColor' => '#E05A5A'],
                ],
            ],
        ];
        $cashFlowChart = [
            'type' => 'line',
            'data' => [
                'labels' => $monthly->pluck('label'),
                'datasets' => [[
                    'label' => 'Net cash flow',
                    'data' => $monthly->pluck('net'),
                    'borderColor' => '#0E4A3A',
                    'backgroundColor' => 'rgba(14, 74, 58, 0.08)',
                    'pointBackgroundColor' => $monthly->map(fn ($m) => $m['net'] < 0 ? '#E05A5A' : '#0E4A3A'),
                    'fill' => true,
                ]],
            ],
            'options' => ['plugins' => ['legend' => ['display' => false]]],
        ];
        $distributionChart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => $distribution->pluck('name'),
                'datasets' => [['data' => $distribution->pluck('total'), 'backgroundColor' => $distribution->pluck('color')]],
            ],
        ];
        $statusStyles = ['safe' => 'text-income', 'warning' => 'text-warn', 'exceeded' => 'text-expense'];
    @endphp

    {{-- Period filter --}}
    <form method="GET" action="{{ route('dashboard') }}" x-data="{ period: @js($range['preset']) }"
          class="mb-6 flex flex-wrap items-end gap-3" aria-label="Dashboard period">
        <div>
            <label for="period" class="label">Period</label>
            <x-select id="period" name="period" x-model="period" x-on:change="if (period !== 'custom') $el.form.submit()" class="w-44">
                @foreach ($presets as $value => $label)
                    <option value="{{ $value }}" @selected($range['preset'] === $value)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
        <template x-if="period === 'custom'">
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="from" class="label">From</label>
                    <x-date-input name="from" :value="$range['from']->format('Y-m-d')" class="w-40" required />
                </div>
                <div>
                    <label for="to" class="label">To</label>
                    <x-date-input name="to" :value="$range['to']->format('Y-m-d')" class="w-40" required />
                </div>
                <button type="submit" class="btn-primary">Apply</button>
            </div>
        </template>
        <p class="pb-2.5 text-sm text-ink-muted">Showing {{ $range['label'] }}</p>
        <x-input-error :messages="$errors->all()" class="w-full" />
    </form>

    {{-- Summary --}}
    <div class="grid gap-4 xl:grid-cols-2">
        <section class="relative overflow-hidden rounded-2xl bg-brand p-6 text-white shadow-card sm:p-7" aria-labelledby="balance-title">
            <h2 id="balance-title" class="text-sm font-medium text-brand-100">Total balance</h2>
            <p class="num mt-2 text-4xl font-bold tracking-tight sm:text-5xl">
                <span class="mr-1 align-top text-xl font-semibold text-brand-100 sm:text-2xl">{{ $balance < 0 ? '−' : '' }}Rp</span>{{ number_format(abs($balance), 0, ',', '.') }}
            </p>
            <p class="mt-2 text-sm text-brand-100">Money you can spend, as of {{ format_date($asOf) }}. Savings goals are kept separate.</p>

            <div class="mt-8">
                <div class="flex h-2.5 overflow-hidden rounded-full bg-white/15" role="img"
                     aria-label="Spendable {{ rupiah($balance) }}, in savings goals {{ rupiah($savings) }}">
                    <div class="bg-white" style="width: {{ $spendableShare }}%"></div>
                    <div class="bg-emerald-300" style="width: {{ $wealth > 0 ? 100 - $spendableShare : 0 }}%"></div>
                </div>
                <dl class="mt-3 flex flex-wrap justify-between gap-x-6 gap-y-1 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-white" aria-hidden="true"></span>
                        <dt class="text-brand-100">Spendable</dt>
                        <dd class="num font-semibold">{{ rupiah($balance) }}</dd>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-emerald-300" aria-hidden="true"></span>
                        <dt class="text-brand-100">In savings goals</dt>
                        <dd class="num font-semibold">{{ rupiah($savings) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <dl class="grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-2">
            <div class="card p-5">
                <dt class="flex items-center gap-2 text-sm text-ink-muted">
                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-income-soft text-income"><x-lucide-arrow-down-left class="h-4 w-4" /></span>
                    Income {{ $isThisMonth ? 'this month' : '' }}
                </dt>
                <dd class="mt-3 text-lg font-bold sm:text-xl 2xl:text-2xl"><x-money :amount="$totals['income']" /></dd>
            </div>
            <div class="card p-5">
                <dt class="flex items-center gap-2 text-sm text-ink-muted">
                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-expense-soft text-expense"><x-lucide-arrow-up-right class="h-4 w-4" /></span>
                    Expenses {{ $isThisMonth ? 'this month' : '' }}
                </dt>
                <dd class="mt-3 text-lg font-bold sm:text-xl 2xl:text-2xl"><x-money :amount="$totals['expense']" /></dd>
            </div>
            <div class="card p-5">
                <dt class="flex items-center gap-2 text-sm text-ink-muted">
                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-brand-50 text-brand"><x-lucide-piggy-bank class="h-4 w-4" /></span>
                    Total savings
                </dt>
                <dd class="mt-3 text-lg font-bold sm:text-xl 2xl:text-2xl"><x-money :amount="$savings" /></dd>
            </div>
            <div class="card p-5">
                <dt class="flex items-center gap-2 text-sm text-ink-muted">
                    <span class="grid h-7 w-7 place-items-center rounded-lg bg-canvas text-ink"><x-lucide-arrow-left-right class="h-4 w-4" /></span>
                    Cash flow
                </dt>
                <dd class="mt-3 text-lg font-bold sm:text-xl 2xl:text-2xl">
                    <x-money :amount="$totals['net']" :class="$totals['net'] < 0 ? 'text-expense' : ($totals['net'] > 0 ? 'text-income' : '')" />
                </dd>
                <dd class="mt-1 text-xs text-ink-muted">Savings rate {{ percent($totals['savings_rate']) }}</dd>
            </div>
        </dl>
    </div>

    {{-- Charts --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        @php $hasHistory = $monthly->contains(fn ($m) => $m['income'] > 0 || $m['expense'] > 0); @endphp
        <x-card class="xl:col-span-2" title="Income vs expenses" subtitle="Six months up to {{ $monthly->last()['label'] }}">
            @if ($hasHistory)
                <x-chart :config="$incomeExpenseChart" label="Bar chart of monthly income and expenses" class="h-72" />
            @else
                <x-empty-state icon="chart-column" title="No income or expenses in these six months">Each month's totals appear here once you add transactions.</x-empty-state>
            @endif
        </x-card>

        <x-card title="Where the money went" subtitle="Expenses by category, {{ $periodText }}">
            @if ($distribution->isEmpty())
                <x-empty-state icon="chart-pie" title="No expenses in this period">Expenses you record will be grouped by category here.</x-empty-state>
            @else
                <x-chart :config="$distributionChart" label="Doughnut chart of expenses by category" class="mx-auto h-44 max-w-[11rem]" />
                <ul class="mt-5 space-y-2.5 text-sm">
                    @foreach ($distribution->take(5) as $item)
                        <li class="flex items-center gap-2.5">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-sm" style="background-color: {{ $item->color }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1 truncate">{{ $item->name }}</span>
                            <span class="num text-ink-muted">{{ percent($item->share) }}</span>
                            <span class="num shrink-0 text-right font-medium">{{ rupiah($item->total) }}</span>
                        </li>
                    @endforeach
                    @if ($distribution->count() > 5)
                        <li class="text-ink-muted">+ {{ $distribution->count() - 5 }} more on the <a href="{{ route('analytics.index') }}" class="link">Analytics</a> page</li>
                    @endif
                </ul>
            @endif
        </x-card>

        <x-card class="xl:col-span-2" title="Monthly cash flow" subtitle="Income minus expenses each month. Below zero means you spent more than you earned.">
            @if ($hasHistory)
                <x-chart :config="$cashFlowChart" label="Line chart of monthly net cash flow" class="h-64" />
            @else
                <x-empty-state icon="chart-line" title="No cash flow to show yet">Record income and expenses to see whether you end each month above zero.</x-empty-state>
            @endif
        </x-card>

        <x-card title="Budgets" subtitle="{{ $budgetMonth->format('F Y') }}">
            <x-slot:action>
                <a href="{{ route('budgets.index', ['month' => $budgetMonth->format('Y-m')]) }}" class="link text-sm">View all</a>
            </x-slot:action>
            @if ($budgetUsages->isEmpty())
                <x-empty-state icon="wallet" title="No budgets this month">
                    <a href="{{ route('budgets.create') }}" class="link">Set a monthly limit</a> for a category to track it here.
                </x-empty-state>
            @else
                <p class="text-sm text-ink-muted">
                    <span class="num font-semibold text-ink">{{ rupiah($budgetSummary['spent']) }}</span> of {{ rupiah($budgetSummary['budgeted']) }} used
                </p>
                <ul class="mt-4 space-y-4">
                    @foreach ($budgetUsages as $usage)
                        <li>
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate font-medium">{{ $usage->budget->category->name }}</span>
                                <span class="num {{ $statusStyles[$usage->status->value] }} font-semibold">{{ percent($usage->percentage) }}</span>
                            </div>
                            <x-progress-bar class="mt-1.5" :value="$usage->percentage" :tone="$usage->status->value" label="{{ $usage->budget->category->name }} budget used" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card class="xl:col-span-2" title="Recent transactions" subtitle="Latest in {{ $periodText }}" :padded="false">
            <x-slot:action>
                <a href="{{ route('transactions.index') }}" class="link text-sm">View all</a>
            </x-slot:action>
            @if ($recent->isEmpty())
                <x-empty-state icon="arrow-left-right" title="No transactions in this period">
                    <a href="{{ route('transactions.create') }}" class="link">Add a transaction</a> to see it here.
                </x-empty-state>
            @else
                <ul class="mt-3 divide-y divide-line border-t border-line">
                    @foreach ($recent as $transaction)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <x-category-icon :icon="$transaction->category->icon" :color="$transaction->category->color" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $transaction->description ?: $transaction->category->name }}</p>
                                <p class="num text-xs text-ink-muted">{{ $transaction->category->name }}, {{ format_date($transaction->transaction_date) }}</p>
                            </div>
                            <x-money :amount="$transaction->amount" :type="$transaction->type" class="text-sm font-semibold" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Savings goals">
            <x-slot:action>
                <a href="{{ route('savings-goals.index') }}" class="link text-sm">View all</a>
            </x-slot:action>
            @if ($goals->isEmpty())
                <x-empty-state icon="piggy-bank" title="No active goals">
                    <a href="{{ route('savings-goals.create') }}" class="link">Create a goal</a> to set money aside for something.
                </x-empty-state>
            @else
                <ul class="space-y-5">
                    @foreach ($goals as $goal)
                        <li>
                            <a href="{{ route('savings-goals.show', $goal) }}" class="block rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                <div class="flex items-center justify-between gap-2 text-sm">
                                    <span class="truncate font-medium">{{ $goal->name }}</span>
                                    <span class="num font-semibold">{{ percent($goal->progress) }}</span>
                                </div>
                                <x-progress-bar class="mt-1.5" :value="$goal->progress" label="{{ $goal->name }} progress" />
                                <p class="num mt-1.5 text-xs text-ink-muted">{{ rupiah($goal->current_amount) }} of {{ rupiah($goal->target_amount) }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>
</x-app-layout>
