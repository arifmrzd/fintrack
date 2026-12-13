@props(['inverse' => false])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    {{-- Monogram: an F whose middle stroke is a rising line --}}
    <svg class="h-8 w-8 shrink-0" viewBox="0 0 32 32" aria-hidden="true">
        <rect width="32" height="32" rx="9" fill="{{ $inverse ? '#ffffff' : '#0E4A3A' }}" />
        <path d="M10 24V8h12" fill="none" stroke="{{ $inverse ? '#0E4A3A' : '#ffffff' }}" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M10 17.5l5-3 3 2 5-4" fill="none" stroke="#34D399" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <span @class(['text-lg font-bold tracking-tight', 'text-white' => $inverse, 'text-ink' => ! $inverse])>FinTrack</span>
</span>
