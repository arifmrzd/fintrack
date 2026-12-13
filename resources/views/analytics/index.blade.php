<x-app-layout title="Analytics">
    @php
        $change = function (?float $now, ?float $before): ?float {
            if ($now === null || $before === null || $before == 0) return null;
            return ($now - $before) / abs($before) * 100;
        };
        $monthName = $month->format('F Y');
        $prevName = $month->copy()->subMonth()->format('F Y');

        $incomeExpenseChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $monthly->pluck('label'),
                'datasets' => [
                    ['label' => 'Income', 'data' => $monthly->pluck('income'), 'backgroundColor' => '#059669'],
                    ['label' => 'Expenses', 'data' => $monthly->pluck('expense'), 'backgroundColor' => '#E05A5A'],
                    ['type' => 'line', 'label' => 'Net cash flow', 'data' => $monthly->pluck('net'), 'borderColor' => '#0E4A3A', 'backgroundColor' => '#0E4A3A', 'tension' => 0.35, 'pointRadius' => 3],
                ],
            ],
        ];
        $distributionChart = [
            'type' => 'doughnut',
            'data' => [
                'labels' => $distribution->pluck('name'),
                'datasets' => [['data' => $distribution->pluck('total'), 'backgroundColor' => $distribution->pluck('color')]],
            ],
        ];
        $trendChart = [
            'type' => 'line',
            'data' => [
                'labels' => $monthly->pluck('label'),
                'datasets' => $trends->map(fn ($t) => ['label' => $t['label'], 'data' => $t['data'], 'borderColor' => $t['color'], 'backgroundColor' => $t['color']])->all(),
            ],
        ];
        $expenseChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $monthly->pluck('label'),
                'datasets' => [
                    ['label' => 'Expenses', 'data' => $monthly->pluck('expense'), 'backgroundColor' => $monthly->map(fn ($m) => $m['key'] === $current['key'] ? '#C93C3C' : '#F0A3A3')],
                    ['type' => 'line', 'label' => 'Monthly average', 'data' => array_fill(0, $monthly->count(), $averageExpense), 'borderColor' => '#5B6B63', 'borderDash' => [6, 4], 'borderWidth' => 1.5, 'pointRadius' => 0],
                ],
            ],
        ];
        $forecastChart = [
            'type' => 'bar',
            'data' => [
                'labels' => $forecast['history']->pluck('label')->push($forecast['target_month']->format('M Y').' (est.)'),
                'datasets' => [[
                    'label' => 'Expenses',
                    'data' => $forecast['history']->pluck('expense')->push($forecast['amount']),
                    'backgroundColor' => ['#E05A5A', '#E05A5A', '#E05A5A', 'rgba(14, 74, 58, 0.18)'],
                    'borderColor' => ['#E05A5A', '#E05A5A', '#E05A5A', '#0E4A3A'],
                    'borderWidth' => [0, 0, 0, 2],
                    'borderDash' => [4, 4],
                ]],
            ],
            'options' => ['plugins' => ['legend' => ['display' => false]]],
        ];
        $tones = [
            'positive' => 'bg-income-soft text-income',
            'negative' => 'bg-expense-soft text-expense',
            'warning' => 'bg-warn-soft text-warn',
            'neutral' => 'bg-canvas text-ink-muted',
        ];
    @endphp

    <form method="GET" action="{{ route('analytics.index') }}" class="mb-6 flex flex-wrap items-end gap-3" aria-label="Analytics period">
        <div>
            <label for="month" class="label">Month</label>
            <input id="month" type="month" name="month" value="{{ $month->format('Y-m') }}" class="input w-44" onchange="this.form.submit()">
        </div>
        <div>
            <label for="range" class="label">History</label>
            <x-select id="range" name="range" class="w-40" onchange="this.form.submit()">
                @foreach ($ranges as $r)
                    <option value="{{ $r }}" @selected($months === $r)>Last {{ $r }} months</option>
                @endforeach
            </x-select>
        </div>
        <noscript><button type="submit" class="btn-primary">Apply</button></noscript>
        <x-input-error :messages="$errors->all()" class="w-full" />
    </form>

    {{-- A. Monthly financial analysis --}}
    <section aria-labelledby="monthly-heading">
        <h2 id="monthly-heading" class="text-lg font-bold tracking-tight">{{ $monthName }} at a glance</h2>
        <p class="mt-0.5 text-sm text-ink-muted">Compared with {{ $prevName }}. Savings rate = net cash flow ÷ income.</p>

        <dl class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ([
                ['Income', $current['income'], $previous['income'], 'up-good', rupiah($current['income'])],
                ['Expenses', $current['expense'], $previous['expense'], 'up-bad', rupiah($current['expense'])],
                ['Net cash flow', $current['net'], $previous['net'], 'up-good', rupiah($current['net'])],
                ['Savings rate', $current['savings_rate'], $previous['savings_rate'], 'up-good', percent($current['savings_rate'])],
            ] as [$label, $now, $before, $direction, $display])
                @php
                    $isRate = $label === 'Savings rate';
                    $delta = $isRate ? (($now !== null && $before !== null) ? $now - $before : null) : $change($now, $before);
                    $good = $delta === null ? null : (($direction === 'up-good') === ($delta >= 0));
                @endphp
                <div class="card p-5">
                    <dt class="text-sm text-ink-muted">{{ $label }}</dt>
                    <dd class="num mt-2 text-xl font-bold sm:text-2xl">{{ $display }}</dd>
                    <dd class="mt-1 text-xs">
                        @if ($delta === null)
                            <span class="text-ink-muted">No comparison for {{ $prevName }}</span>
                        @else
                            <span @class(['font-semibold', 'text-income' => $good, 'text-expense' => ! $good])>
                                {{ $delta >= 0 ? '+' : '−' }}{{ $isRate ? str_replace('%', '', percent(abs($delta))).' pts' : percent(abs($delta)) }}
                            </span>
                            <span class="text-ink-muted">vs {{ $prevName }}</span>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        <div class="mt-6 grid gap-6 xl:grid-cols-5">
            <x-card class="xl:col-span-3" title="Income, expenses and net cash flow" subtitle="Last {{ $months }} months">
                @if ($monthly->contains(fn ($m) => $m['income'] > 0 || $m['expense'] > 0))
                    <x-chart :config="$incomeExpenseChart" label="Monthly income and expenses with net cash flow line" class="h-72" />
                @else
                    <x-empty-state icon="chart-column" title="No income or expenses in these months">Each month's totals appear here once you add transactions.</x-empty-state>
                @endif
            </x-card>

            <x-card class="xl:col-span-2" title="Month by month" :padded="false">
                <div class="mt-3 max-h-80 overflow-auto border-t border-line">
                    <table class="w-full text-right text-sm">
                        <thead class="sticky top-0 bg-white text-ink-muted">
                            <tr class="border-b border-line">
                                <th scope="col" class="px-4 py-2.5 text-left font-medium">Month</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Net</th>
                                <th scope="col" class="px-4 py-2.5 font-medium">Savings rate</th>
                            </tr>
                        </thead>
                        <tbody class="num divide-y divide-line">
                            @foreach ($monthly->reverse() as $m)
                                <tr>
                                    <th scope="row" class="px-4 py-2.5 text-left font-medium">{{ $m['label'] }}</th>
                                    <td @class(['px-4 py-2.5', 'text-expense' => $m['net'] < 0])>{{ rupiah($m['net']) }}</td>
                                    <td class="px-4 py-2.5 text-ink-muted">{{ percent($m['savings_rate']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>
    </section>

    {{-- C. Insights --}}
    <section class="mt-10" aria-labelledby="insights-heading">
        <h2 id="insights-heading" class="text-lg font-bold tracking-tight">Insights for {{ $monthName }}</h2>
        <p class="mt-0.5 text-sm text-ink-muted">Calculated from your recorded transactions and budgets.</p>
        @if ($insights->isEmpty())
            <div class="card mt-4">
                <x-empty-state icon="lightbulb" title="Not enough data for insights yet">
                    Insights appear once there are expenses in {{ $monthName }} and the month before to compare.
                </x-empty-state>
            </div>
        @else
            <ul class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($insights as $insight)
                    <li class="card flex items-start gap-3 p-4">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg {{ $tones[$insight['tone']] }}">
                            <x-dynamic-component :component="'lucide-'.$insight['icon']" class="h-4 w-4" />
                        </span>
                        <p class="pt-1 text-sm">{{ $insight['message'] }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- B. Expense analysis --}}
    <section class="mt-10" aria-labelledby="expense-heading">
        <h2 id="expense-heading" class="text-lg font-bold tracking-tight">Expense analysis</h2>
        <p class="mt-0.5 text-sm text-ink-muted">{{ $monthly->first()['label'] }} – {{ $monthly->last()['label'] }}</p>

        <dl class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-3">
            <div class="card p-5">
                <dt class="text-sm text-ink-muted">Total expenses</dt>
                <dd class="num mt-2 text-xl font-bold">{{ rupiah($totalExpense) }}</dd>
            </div>
            <div class="card p-5">
                <dt class="text-sm text-ink-muted">Average per month</dt>
                <dd class="num mt-2 text-xl font-bold">{{ rupiah($averageExpense) }}</dd>
                <dd class="mt-1 text-xs text-ink-muted">Over {{ $months }} calendar months, empty months included</dd>
            </div>
            <div class="card col-span-2 p-5 lg:col-span-1">
                <dt class="text-sm text-ink-muted">Highest expense category</dt>
                @if ($top = $distribution->first())
                    <dd class="mt-2 flex items-center gap-2.5">
                        <x-category-icon :icon="$top->icon" :color="$top->color" size="sm" />
                        <span class="text-xl font-bold">{{ $top->name }}</span>
                    </dd>
                    <dd class="num mt-1 text-xs text-ink-muted">{{ rupiah($top->total) }}, {{ percent($top->share) }} of expenses</dd>
                @else
                    <dd class="mt-2 text-sm text-ink-muted">No expenses in this period</dd>
                @endif
            </div>
        </dl>

        @if ($distribution->isNotEmpty())
            <div class="mt-6 grid gap-6 xl:grid-cols-2">
                <x-card title="Distribution by category">
                    <div class="grid items-center gap-6 sm:grid-cols-[11rem_minmax(0,1fr)]">
                        <x-chart :config="$distributionChart" label="Doughnut chart of expenses by category" class="mx-auto h-44 w-44" />
                        <ol class="space-y-2.5 text-sm" aria-label="Top spending categories">
                            @foreach ($distribution->take(6) as $item)
                                <li class="flex items-center gap-2.5">
                                    <span class="h-2.5 w-2.5 shrink-0 rounded-sm" style="background-color: {{ $item->color }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1 truncate">{{ $item->name }}</span>
                                    <span class="num text-ink-muted">{{ percent($item->share) }}</span>
                                    <span class="num shrink-0 text-right font-medium">{{ rupiah($item->total) }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </x-card>

                <x-card title="Monthly expense comparison" subtitle="{{ $current['label'] }} highlighted, dashed line is the average">
                    <x-chart :config="$expenseChart" label="Bar chart of monthly expenses with average line" class="h-64" />
                </x-card>

                <x-card class="xl:col-span-2" title="Spending trends" subtitle="Monthly spending in your {{ $trends->count() }} largest categories">
                    <x-chart :config="$trendChart" label="Line chart of monthly spending per top category" class="h-72" />
                </x-card>
            </div>
        @endif
    </section>

    {{-- D. Forecast --}}
    <section class="mt-10" aria-labelledby="forecast-heading">
        <h2 id="forecast-heading" class="text-lg font-bold tracking-tight">Spending forecast</h2>
        <p class="mt-0.5 text-sm text-ink-muted">Weighted moving average of your last three complete months.</p>

        <div class="card mt-4 grid gap-6 p-5 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            @if ($forecast['available'])
                <div>
                    <p class="text-sm font-medium text-ink-muted">Estimated Spending, {{ $forecast['target_month']->format('F Y') }}</p>
                    <p class="num mt-2 whitespace-nowrap text-3xl font-bold tracking-tight">≈ {{ rupiah($forecast['amount']) }}</p>

                    @php [$x1, $x2, $x3] = $forecast['history']->all(); @endphp
                    <div class="mt-5 rounded-xl bg-canvas p-4 text-sm">
                        <p class="font-medium">How it is calculated</p>
                        <p class="num mt-2 text-ink-muted">(1 × {{ rupiah($x1['expense']) }} + 2 × {{ rupiah($x2['expense']) }} + 3 × {{ rupiah($x3['expense']) }}) ÷ 6</p>
                        <p class="mt-2 text-ink-muted">{{ $x1['label'] }} counts once, {{ $x2['label'] }} twice and {{ $x3['label'] }} three times, so recent months weigh more.</p>
                    </div>
                    <p class="mt-4 text-xs text-ink-muted">This is a simple statistical estimate based on past totals, not a guarantee of what you will spend.</p>
                </div>
                <x-chart :config="$forecastChart" label="Bar chart of the last three months of expenses and the estimated spending" class="h-64" />
            @else
                <div class="lg:col-span-2">
                    <x-empty-state icon="calendar" title="Not enough history for a forecast yet">
                        The estimate needs three complete calendar months of records:
                        {{ $forecast['history']->first()['label'] }} to {{ $forecast['history']->last()['label'] }}.
                        @if ($forecast['history_starts'])
                            Your records start on {{ format_date($forecast['history_starts']) }}.
                        @else
                            You have no transactions yet.
                        @endif
                    </x-empty-state>
                </div>
            @endif
        </div>
    </section>
</x-app-layout>
