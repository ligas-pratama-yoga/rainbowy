@props(['bg' => 'bg-white'])

<div {{ $attributes->merge(['class' => "$bg border-2 border-black shadow-[5px_5px_0px_0px_#000] p-5"]) }}>
    {{ $slot }}
</div>
