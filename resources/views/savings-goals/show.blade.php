<x-app-layout :title="$goal->name">
    <div class="grid gap-6 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        <div class="space-y-6">
            <section class="card p-5 sm:p-6" aria-label="Goal progress">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm text-ink-muted">Saved so far</p>
                        <p class="mt-1 text-3xl font-bold tracking-tight"><x-money :amount="$goal->current_amount" /></p>
                        <p class="mt-1 text-sm text-ink-muted">of {{ rupiah($goal->target_amount) }} target</p>
                    </div>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-income-soft text-income' => $goal->status === \App\Enums\SavingsGoalStatus::Completed,
                        'bg-brand-50 text-brand' => $goal->status === \App\Enums\SavingsGoalStatus::Active,
                    ])>{{ $goal->status->label() }}</span>
                </div>

                <x-progress-bar class="mt-5 h-3" :value="$goal->progress" :tone="$goal->status === \App\Enums\SavingsGoalStatus::Completed ? 'safe' : 'brand'" label="Goal progress" />

                <dl class="mt-5 grid grid-cols-3 gap-4 border-t border-line pt-5 text-sm">
                    <div>
                        <dt class="text-ink-muted">Progress</dt>
                        <dd class="num mt-0.5 font-semibold">{{ percent($goal->progress) }}</dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Remaining</dt>
                        <dd class="mt-0.5 font-semibold"><x-money :amount="$goal->remaining" /></dd>
                    </div>
                    <div>
                        <dt class="text-ink-muted">Target date</dt>
                        <dd class="num mt-0.5 font-semibold">{{ $goal->target_date ? format_date($goal->target_date) : '—' }}</dd>
                    </div>
                </dl>

                @if ($goal->description)
                    <p class="mt-5 border-t border-line pt-5 text-sm text-ink-muted">{{ $goal->description }}</p>
                @endif

                <div class="mt-5 flex flex-wrap gap-2 border-t border-line pt-5">
                    <a href="{{ route('savings-goals.edit', $goal) }}" class="btn-secondary"><x-lucide-pencil class="h-4 w-4" /> Edit goal</a>
                    <button type="button" class="btn-ghost text-expense hover:bg-expense-soft hover:text-expense"
                        x-on:click="$dispatch('confirm-delete', @js(['action' => route('savings-goals.destroy', $goal), 'title' => 'Delete "'.$goal->name.'"?', 'message' => 'Its history is deleted and the '.rupiah($goal->current_amount).' saved in it returns to your available balance.']))">
                        <x-lucide-trash-2 class="h-4 w-4" /> Delete
                    </button>
                </div>
            </section>

            <x-card title="History" subtitle="Deposits and withdrawals move money between your balance and this goal. They are not income or expenses." :padded="false">
                @if ($entries->isEmpty())
                    <x-empty-state icon="piggy-bank" title="No deposits yet">Use the form to move money from your balance into this goal.</x-empty-state>
                @else
                    <ul class="mt-3 divide-y divide-line border-t border-line">
                        @foreach ($entries as $entry)
                            @php $isDeposit = $entry->type === \App\Enums\SavingsEntryType::Deposit; @endphp
                            <li class="flex items-center gap-3 px-5 py-3">
                                <span @class(['grid h-8 w-8 place-items-center rounded-full', 'bg-income-soft text-income' => $isDeposit, 'bg-canvas text-ink-muted' => ! $isDeposit])>
                                    @if ($isDeposit) <x-lucide-arrow-down-left class="h-4 w-4" /> @else <x-lucide-arrow-up-right class="h-4 w-4" /> @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">{{ $entry->type->label() }}{{ $entry->note ? ' · '.$entry->note : '' }}</p>
                                    <p class="num text-xs text-ink-muted">{{ format_date($entry->transaction_date) }}</p>
                                </div>
                                <span @class(['num text-sm font-semibold', 'text-income' => $isDeposit])>{{ $isDeposit ? '+' : '−' }}{{ rupiah($entry->amount) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($entries->hasPages())
                        <div class="border-t border-line px-5 py-3">{{ $entries->links() }}</div>
                    @endif
                @endif
            </x-card>
        </div>

        <section class="card h-fit p-5 sm:p-6" x-data="{ type: @js(old('type', 'deposit')) }" aria-labelledby="move-money">
            <h2 id="move-money" class="text-base font-semibold">Move money</h2>
            <p class="mt-1 text-sm text-ink-muted">Available balance: <x-money :amount="$available" class="font-semibold text-ink" /></p>

            <form method="POST" action="{{ route('savings-goals.entries.store', $goal) }}" class="mt-5 space-y-5">
                @csrf
                <fieldset>
                    <legend class="sr-only">Direction</legend>
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-canvas p-1">
                        @foreach (['deposit' => 'Deposit', 'withdrawal' => 'Withdraw'] as $value => $label)
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="{{ $value }}" x-model="type" class="peer sr-only">
                                <span class="flex justify-center rounded-lg py-2 text-sm font-semibold text-ink-muted peer-checked:bg-white peer-checked:text-ink peer-checked:shadow-card peer-focus-visible:ring-2 peer-focus-visible:ring-brand">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('type')" class="mt-2" />
                </fieldset>

                <div>
                    <x-input-label for="amount" value="Amount" />
                    <x-money-input name="amount" :value="old('amount')" required />
                    @unless ($errors->has('amount'))
                        <p class="mt-1.5 text-xs text-ink-muted" x-show="type === 'withdrawal'">You can withdraw up to {{ rupiah($goal->current_amount) }}.</p>
                    @endunless
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="transaction_date" value="Date" />
                    <x-date-input name="transaction_date" :value="old('transaction_date', today()->format('Y-m-d'))" :max="today()->format('Y-m-d')" required />
                    <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="note" value="Note (optional)" />
                    <x-text-input id="note" type="text" name="note" maxlength="255" :value="old('note')" placeholder="e.g. Monthly saving" />
                    <x-input-error :messages="$errors->get('note')" class="mt-2" />
                </div>

                <button type="submit" class="btn-primary w-full">
                    <span x-text="type === 'deposit' ? 'Add to goal' : 'Withdraw from goal'">Add to goal</span>
                </button>
            </form>
        </section>
    </div>
</x-app-layout>
