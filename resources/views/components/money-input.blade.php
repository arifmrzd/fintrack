@props(['name' => 'amount', 'value' => null, 'id' => null, 'size' => 'base'])

{{-- Shows 1.500.000 while typing; submits 1500000 in a hidden field. size="lg" for a form's main amount. --}}
<div x-data="moneyInput(@js($value))" class="relative">
    <span @class([
        'pointer-events-none absolute inset-y-0 left-0 grid place-items-center font-medium text-ink-muted',
        'pl-3 text-sm' => $size !== 'lg',
        'pl-4 text-base' => $size === 'lg',
    ])>Rp</span>
    <input
        type="text"
        inputmode="decimal"
        id="{{ $id ?? $name }}"
        autocomplete="off"
        :value="display"
        @input="update($event)"
        placeholder="0"
        {{ $attributes->merge(['class' => 'input num '.($size === 'lg' ? 'py-3 pl-12 text-2xl font-semibold tracking-tight' : 'pl-10')]) }}
    >
    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
