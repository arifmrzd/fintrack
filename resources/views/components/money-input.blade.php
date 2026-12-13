@props(['name' => 'amount', 'value' => null, 'id' => null])

{{-- Shows 1.500.000 while typing; submits 1500000 in a hidden field. --}}
<div x-data="moneyInput(@js($value))" class="relative">
    <span class="pointer-events-none absolute inset-y-0 left-0 grid place-items-center pl-3 text-sm font-medium text-ink-muted">Rp</span>
    <input
        type="text"
        inputmode="decimal"
        id="{{ $id ?? $name }}"
        autocomplete="off"
        :value="display"
        @input="update($event)"
        placeholder="0"
        {{ $attributes->merge(['class' => 'input num pl-10']) }}
    >
    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
