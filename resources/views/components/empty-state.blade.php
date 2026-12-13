@props(['icon' => 'inbox', 'title'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-4 py-10 text-center']) }}>
    <span class="grid h-11 w-11 place-items-center rounded-xl bg-canvas text-ink-muted">
        <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-sm font-semibold">{{ $title }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-1 max-w-sm text-sm text-ink-muted">{{ $slot }}</div>
    @endif
    {{ $action ?? '' }}
</div>
