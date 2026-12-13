@include('transactions._form', ['transaction' => $rule, 'withDate' => false, 'descriptionHint' => 'e.g. Home internet'])

<div class="mt-5 grid gap-5 sm:grid-cols-3">
    <div>
        <x-input-label for="frequency" value="Repeats" />
        <x-select id="frequency" name="frequency" required>
            @foreach (\App\Enums\Frequency::cases() as $frequency)
                <option value="{{ $frequency->value }}" @selected(old('frequency', $rule->frequency?->value) === $frequency->value)>{{ $frequency->label() }}</option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('frequency')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="start_date" value="First date" />
        <x-date-input name="start_date" :value="old('start_date', $rule->start_date?->format('Y-m-d'))" :min="$rule->exists ? null : today()->subYear()->format('Y-m-d')" required />
        <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="end_date" value="Last date (optional)" />
        <x-date-input name="end_date" :value="old('end_date', $rule->end_date?->format('Y-m-d'))" />
        <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
    </div>
</div>

<p class="mt-3 text-xs text-ink-muted">
    The first date also sets the day it repeats on. Dates that have already passed are added to your transactions right away.
</p>
