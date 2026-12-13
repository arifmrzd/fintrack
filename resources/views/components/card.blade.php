@props(['title' => null, 'subtitle' => null, 'padded' => true])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($action))
        <header class="flex items-start justify-between gap-4 px-5 pt-5">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-base font-semibold">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="mt-0.5 text-sm text-ink-muted">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $action ?? '' }}
        </header>
    @endif

    <div @class(['p-5' => $padded])>
        {{ $slot }}
    </div>
</section>
