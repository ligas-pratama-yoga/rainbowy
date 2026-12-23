@props(['name', 'title' => ''])

<div x-data="{ open: false }" x-on:open-modal.window="if ($event.detail.name === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail.name === '{{ $name }}') open = false" x-show="open" x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
    <div @click.outside="open = false"
        class="bg-white border-4 border-black shadow-[8px_8px_0px_0px_#000] w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between px-5 py-3 border-b-4 border-black bg-[#FACC15]">
            <h3 class="font-black text-lg uppercase">{{ $title }}</h3>
            <button @click="open = false"
                class="p-1 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
