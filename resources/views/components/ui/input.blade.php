@props(['label' => null])

<div class="space-y-1">
    @if ($label)
        <label class="block text-xs font-black uppercase tracking-wider">{{ $label }}</label>
    @endif
    <input {{ $attributes->merge(['class' => 'w-full px-3 py-2 bg-white border-2 border-black font-bold text-sm
        focus:outline-none focus:shadow-[3px_3px_0px_0px_#000] transition']) }}>
</div>
