@props(['config', 'label'])

{{-- Rendered by resources/js/charts.js. The table carries the same numbers for screen readers. --}}
<div {{ $attributes->merge(['class' => 'relative h-64']) }}>
    <canvas data-chart="{{ json_encode($config) }}" role="img" aria-label="{{ $label }}"></canvas>
</div>
<table class="sr-only">
    <caption>{{ $label }}</caption>
    <thead>
        <tr>
            <th scope="col">Period</th>
            @foreach ($config['data']['datasets'] as $dataset)
                <th scope="col">{{ $dataset['label'] ?? 'Value' }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach (collect($config['data']['labels'])->values() as $i => $rowLabel)
            <tr>
                <th scope="row">{{ $rowLabel }}</th>
                @foreach ($config['data']['datasets'] as $dataset)
                    <td>{{ rupiah(collect($dataset['data'])->values()[$i] ?? 0) }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>
