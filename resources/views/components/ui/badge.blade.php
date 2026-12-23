@props(['color' => 'yellow'])

@php
    $colors = [
    'yellow' => 'bg-[#FACC15] text-black',
    'green' => 'bg-[#4ADE80] text-black',
    'pink' => 'bg-[#FF66B2] text-white',
    'blue' => 'bg-[#60A5FA] text-black',
    'red' => 'bg-[#EF4444] text-white',
    'gray' => 'bg-neutral-200 text-black',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2.5 py-0.5 text-xs font-black uppercase border-2
    border-black shadow-[2px_2px_0px_0px_#000] ' . ($colors[$color] ?? $colors['yellow'])]) }}>
    {{ $slot }}
</span>
