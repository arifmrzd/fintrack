@props(['config', 'label'])

{{-- Rendered by resources/js/charts.js. The same numbers are always shown as text nearby. --}}
<div {{ $attributes->merge(['class' => 'relative h-64']) }}>
    <canvas data-chart="{{ json_encode($config) }}" role="img" aria-label="{{ $label }}"></canvas>
</div>
