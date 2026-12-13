@props(['value', 'tone' => 'brand', 'label' => 'Progress'])

{{-- tone: brand | safe | warning | exceeded --}}
<div {{ $attributes->merge(['class' => 'h-2 w-full overflow-hidden rounded-full bg-canvas']) }}
     role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ min(100, round($value)) }}">
    <div @class([
        'h-full rounded-full',
        'bg-brand' => $tone === 'brand',
        'bg-income-chart' => $tone === 'safe',
        'bg-warn-chart' => $tone === 'warning',
        'bg-expense-chart' => $tone === 'exceeded',
    ]) style="width: {{ max(0, min(100, $value)) }}%"></div>
</div>
