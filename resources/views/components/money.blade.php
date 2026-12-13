@props(['amount', 'type' => null])

{{-- type: income (+, green), expense (−, red), or null (plain) --}}
@php $type = $type instanceof \BackedEnum ? $type->value : $type; @endphp
<span {{ $attributes->class([
    'num whitespace-nowrap',
    'text-income' => $type === 'income',
    'text-expense' => $type === 'expense',
]) }}>{{ match ($type) { 'income' => '+', 'expense' => '−', default => '' } }}{{ rupiah($amount) }}</span>
