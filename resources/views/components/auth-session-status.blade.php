@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg bg-income-soft px-3 py-2 text-sm font-medium text-income']) }} role="status">
        {{ $status }}
    </div>
@endif
