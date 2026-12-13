@props(['items', 'limit' => 6])

{{-- Share of spending per category as ranked bars: easier to compare than doughnut slices. --}}
<ol {{ $attributes->merge(['class' => 'space-y-4']) }}>
    @foreach ($items->take($limit) as $item)
        <li>
            <div class="flex items-baseline gap-3 text-sm">
                <span class="min-w-0 flex-1 truncate font-medium">{{ $item->name }}</span>
                <span class="num text-xs text-ink-muted">{{ percent($item->share) }}</span>
                <span class="num shrink-0 font-semibold">{{ rupiah($item->total) }}</span>
            </div>
            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-canvas" aria-hidden="true">
                <div class="h-full rounded-full" style="width: {{ max(1, min(100, $item->share)) }}%; background-color: {{ $item->color }}"></div>
            </div>
        </li>
    @endforeach
</ol>
@if ($items->count() > $limit)
    <p class="mt-4 text-sm text-ink-muted">+ {{ $items->count() - $limit }} more {{ str('category')->plural($items->count() - $limit) }}, {{ rupiah($items->slice($limit)->sum('total')) }} in total</p>
@endif
