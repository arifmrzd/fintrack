@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'input pr-9']) }}>
    {{ $slot }}
</select>
