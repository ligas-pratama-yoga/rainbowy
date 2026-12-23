<aside class="hidden md:flex flex-col w-64 bg-white border-r-4 border-black min-h-screen">
    <div class="p-5 border-b-4 border-black bg-[#FF66B2] text-white">
            <div class="font-black text-2xl tracking-tight">rainbowy</div>
            <div class="text-xs font-bold uppercase">Admin Panel</div>
        </div>
        <nav class="flex-1 p-4 space-y-2 font-black text-sm">
            <a href="{{ route('admin.dashboard') }}" wire:navigate
                class="flex items-center gap-3 px-3 py-2.5 border-2 border-black {{ request()->routeIs('admin.dashboard') ? 'bg-[#FACC15] shadow-[3px_3px_0px_0px_#000]' : 'hover:bg-neutral-100' }}">
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i> Analisis Penjualan
            </a>
            <a href="{{ route('admin.products') }}" wire:navigate
                class="flex items-center gap-3 px-3 py-2.5 border-2 border-black {{ request()->routeIs('admin.products') ? 'bg-[#FACC15] shadow-[3px_3px_0px_0px_#000]' : 'hover:bg-neutral-100' }}">
                <i data-lucide="package" class="w-4 h-4"></i> Kelola Produk
            </a>
            <a href="{{ route('admin.users') }}" wire:navigate
                class="flex items-center gap-3 px-3 py-2.5 border-2 border-black {{ request()->routeIs('admin.users') ? 'bg-[#FACC15] shadow-[3px_3px_0px_0px_#000]' : 'hover:bg-neutral-100' }}">
                <i data-lucide="users" class="w-4 h-4"></i> Pengguna
            </a>
            <a href="{{ route('admin.transactions') }}" wire:navigate
                class="flex items-center gap-3 px-3 py-2.5 border-2 border-black {{ request()->routeIs('admin.transactions') ? 'bg-[#FACC15] shadow-[3px_3px_0px_0px_#000]' : 'hover:bg-neutral-100' }}">
                <i data-lucide="receipt" class="w-4 h-4"></i> Transaksi
            </a>
        </nav>
        {{-- Bagian bawah sidebar --}}
        <div class="p-4 border-t-4 border-black bg-[#FFFBEB] space-y-2">
                <div class="text-xs font-black truncate">
                    {{ auth()->user()->name ?? 'Admin' }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="sm" class="w-full">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        Logout
                    </x-ui.button>
                </form>
            </div>
</aside>

</aside>
