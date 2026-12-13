@props(['active' => false, 'icon'])

<a {{ $attributes->class([
    'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand',
    'bg-brand-50 text-brand' => $active,
    'text-ink-muted hover:bg-canvas hover:text-ink' => ! $active,
]) }} @if ($active) aria-current="page" @endif>
    <x-dynamic-component :component="'lucide-'.$icon" @class(['h-5 w-5 shrink-0', 'text-brand' => $active, 'text-ink-muted group-hover:text-ink' => ! $active]) />
    {{ $slot }}
</a>
