<nav class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t-4 border-black z-40 grid grid-cols-4">
    <a href="{{ route('customer.home') }}" wire:navigate
        class="flex flex-col items-center py-2.5 text-[11px] font-black {{ request()->routeIs('customer.home') ? 'bg-[#FF66B2] text-white' : '' }}">
        <i data-lucide="house" class="w-5 h-5"></i>
        <span>Beranda</span>
    </a>
    <a href="{{ route('customer.products') }}" wire:navigate
        class="flex flex-col items-center py-2.5 text-[11px] font-black border-l-2 border-black {{ request()->routeIs('customer.products') ? 'bg-[#FF66B2] text-white' : '' }}">
        <i data-lucide="cake-slice" class="w-5 h-5"></i>
        <span>Produk</span>
    </a>
    <a href="{{ route('customer.orders') }}" wire:navigate
        class="flex flex-col items-center py-2.5 text-[11px] font-black border-l-2 border-black {{ request()->routeIs('customer.orders') ? 'bg-[#FF66B2] text-white' : '' }}">
        <i data-lucide="table-properties" class="w-5 h-5"></i>
        <span>Transaksi</span>
    </a>
    <a href="{{ route('customer.about') }}" wire:navigate
        class="flex flex-col items-center py-2.5 text-[11px] font-black border-l-2 border-black {{ request()->routeIs('customer.about') ? 'bg-[#FF66B2] text-white' : '' }}">
        <i data-lucide="info" class="w-5 h-5"></i>
        <span>Tentang</span>
    </a>
</nav>
