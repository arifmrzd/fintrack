<div class="space-y-5">
    <div>
        <x-input-label for="category_id" value="Expense category" />
        <x-select id="category_id" name="category_id" required>
            <option value="">Choose a category</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((int) old('category_id', $budget->category_id) === $category->id)>{{ $category->name }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="month" value="Month" />
            <x-text-input id="month" type="month" name="month" :value="old('month', $budget->period?->format('Y-m'))" required />
            <x-input-error :messages="array_merge($errors->get('month'), $errors->get('period'))" class="mt-2" />
        </div>
        <div>
            <x-input-label for="amount" value="Monthly limit" />
            <x-money-input name="amount" :value="old('amount', $budget->amount)" required />
            <x-input-error :messages="$errors->get('amount')" class="mt-2" />
        </div>
    </div>

    <p class="text-sm text-ink-muted">Status turns <span class="font-medium text-warn">Warning</span> at 70% of the limit and <span class="font-medium text-expense">Exceeded</span> at 100%.</p>
</div>
