@props(['icon', 'color', 'size' => 'md'])

<span {{ $attributes->class([
    'grid shrink-0 place-items-center',
    'h-9 w-9 rounded-lg' => $size === 'md',
    'h-7 w-7 rounded-md' => $size === 'sm',
]) }} style="background-color: {{ $color }}1A; color: {{ $color }}">
    <x-dynamic-component :component="'lucide-'.$icon" @class(['h-[18px] w-[18px]' => $size === 'md', 'h-4 w-4' => $size === 'sm']) />
</span>
