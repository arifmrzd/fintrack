<div class="space-y-5">
    <div>
        <x-input-label for="name" value="Goal name" />
        <x-text-input id="name" type="text" name="name" maxlength="100" :value="old('name', $goal->name)" required placeholder="e.g. Emergency fund" />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <x-input-label for="target_amount" value="Target amount" />
            <x-money-input name="target_amount" id="target_amount" :value="old('target_amount', $goal->target_amount)" required />
            <x-input-error :messages="$errors->get('target_amount')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="target_date" value="Target date (optional)" />
            <x-date-input name="target_date" :value="old('target_date', $goal->target_date?->format('Y-m-d'))" />
            <x-input-error :messages="$errors->get('target_date')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="description" value="Description (optional)" />
        <textarea id="description" name="description" rows="3" maxlength="1000" class="input" placeholder="What is this goal for?">{{ old('description', $goal->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>
</div>
