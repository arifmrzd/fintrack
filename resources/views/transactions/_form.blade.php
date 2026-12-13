@php
    $categoryOptions = $categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'type' => $c->type->value])->values();
@endphp

<div
    x-data="{
        type: @js(old('type', $transaction->type?->value ?? 'expense')),
        categoryId: @js((string) old('category_id', $transaction->category_id)),
        categories: @js($categoryOptions),
        get options() { return this.categories.filter(c => c.type === this.type) },
    }"
    x-init="$watch('type', () => { if (! options.some(c => String(c.id) === categoryId)) categoryId = '' })"
    class="space-y-5"
>
    <fieldset>
        <legend class="label">Type</legend>
        <div class="grid grid-cols-2 gap-2 rounded-xl bg-canvas p-1">
            @foreach (['expense' => 'Expense', 'income' => 'Income'] as $value => $label)
                <label class="relative cursor-pointer">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="peer sr-only">
                    <span @class([
                        'flex items-center justify-center gap-2 rounded-lg py-2 text-sm font-semibold text-ink-muted transition-colors peer-focus-visible:ring-2 peer-focus-visible:ring-brand',
                        'peer-checked:bg-white peer-checked:text-expense peer-checked:shadow-card' => $value === 'expense',
                        'peer-checked:bg-white peer-checked:text-income peer-checked:shadow-card' => $value === 'income',
                    ])>
                        @if ($value === 'expense') <x-lucide-arrow-up-right class="h-4 w-4" /> @else <x-lucide-arrow-down-left class="h-4 w-4" /> @endif
                        {{ $label }}
                    </span>
                </label>
            @endforeach
        </div>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </fieldset>

    <div>
        <x-input-label for="amount" value="Amount" />
        <x-money-input name="amount" size="lg" :value="old('amount', $transaction->amount)" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>

    <div @class(['grid gap-5', 'sm:grid-cols-2' => $withDate ?? true])>
        <div>
            <x-input-label for="category_id" value="Category" />
            <x-select id="category_id" name="category_id" x-model="categoryId" required>
                <option value="">Choose a category</option>
                <template x-for="c in options" :key="c.id">
                    <option :value="c.id" x-text="c.name" :selected="String(c.id) === categoryId"></option>
                </template>
            </x-select>
            <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
            <p class="mt-1.5 text-xs text-ink-muted">
                Missing one? <a href="{{ route('categories.create') }}" class="link">Create a category</a>
            </p>
        </div>

        @if ($withDate ?? true)
            <div>
                <x-input-label for="transaction_date" value="Date" />
                <x-date-input name="transaction_date" :value="old('transaction_date', $transaction->transaction_date?->format('Y-m-d'))" required />
                <x-input-error :messages="$errors->get('transaction_date')" class="mt-2" />
            </div>
        @endif
    </div>

    <div>
        <x-input-label for="payment_method" value="Payment method" />
        <x-select id="payment_method" name="payment_method" required>
            @foreach (\App\Enums\PaymentMethod::cases() as $method)
                <option value="{{ $method->value }}" @selected(old('payment_method', $transaction->payment_method?->value) === $method->value)>{{ $method->label() }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('payment_method')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" value="Description (optional)" />
        <x-text-input id="description" type="text" name="description" maxlength="255"
            :value="old('description', $transaction->description)" :placeholder="$descriptionHint ?? 'e.g. Lunch at the office canteen'" />
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>
</div>
