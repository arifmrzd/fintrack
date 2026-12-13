@props(['name', 'value' => null, 'id' => null, 'min' => null, 'max' => null])

{{-- Shows and accepts DD/MM/YYYY in every browser and submits Y-m-d through a hidden input.
     The calendar button opens the browser's own picker on an invisible native date field. --}}
<div x-data="dateInput(@js($value ?: ''), @js($min), @js($max))" class="relative">
    <input
        type="text"
        id="{{ $id ?? $name }}"
        x-ref="text"
        inputmode="numeric"
        autocomplete="off"
        placeholder="DD/MM/YYYY"
        maxlength="10"
        :value="display"
        x-on:input="type($event.target.value)"
        x-on:blur="tidy()"
        {{ $attributes->merge(['class' => 'input num pr-10']) }}
    >
    <button type="button" x-on:click="openPicker()" aria-label="Choose a date from the calendar"
        class="absolute inset-y-0 right-0 grid w-10 place-items-center rounded-r-lg text-ink-muted hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
        <x-lucide-calendar class="h-4 w-4" />
    </button>
    <input type="date" x-ref="picker" tabindex="-1" aria-hidden="true" :value="raw" x-on:change="pick($event.target.value)"
        @if ($min) min="{{ $min }}" @endif @if ($max) max="{{ $max }}" @endif
        class="pointer-events-none absolute bottom-0 right-0 h-px w-10 opacity-0">
    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
