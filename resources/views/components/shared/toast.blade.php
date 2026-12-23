<div x-data="{ show: false, message: '' }"
    x-on:toast.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 3000)" x-show="show"
    x-transition x-cloak
    class="fixed top-5 right-5 z-50 bg-[#4ADE80] border-2 border-black shadow-[4px_4px_0px_0px_#000] px-4 py-3 font-black text-sm flex items-center gap-2">
    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
    <span x-text="message"></span>
</div>
