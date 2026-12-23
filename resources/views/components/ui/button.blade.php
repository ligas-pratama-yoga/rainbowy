@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variants = [
    'primary' => 'bg-[#FF66B2] text-white hover:bg-[#ff4da6]',
    'secondary' => 'bg-white text-black hover:bg-neutral-100',
    'warning' => 'bg-[#FACC15] text-black hover:bg-[#eab308]',
    'success' => 'bg-[#4ADE80] text-black hover:bg-[#22c55e]',
    'danger' => 'bg-[#EF4444] text-white hover:bg-[#dc2626]',
    ];
    $sizes = [
    'sm' => 'px-3 py-1.5 text-xs',
    'md' => 'px-4 py-2 text-sm',
    'lg' => 'px-6 py-3 text-base',
    ];
@endphp

<button type="{{ $type }}" {{ $attributes->merge([
    'class' => 'inline-flex items-center justify-center gap-2 font-black border-2 border-black
    shadow-[4px_4px_0px_0px_#000] active:translate-x-[3px] active:translate-y-[3px] active:shadow-none transition
        cursor-pointer ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md'])
    ]) }}
>
    {{ $slot }}
</button>
