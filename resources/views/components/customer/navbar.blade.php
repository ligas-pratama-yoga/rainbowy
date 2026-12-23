<header class="bg-white border-b-4 border-black sticky top-0 z-30">
    <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between">
        <a href="{{ route('customer.home') }}" wire:navigate
            class="font-black text-2xl tracking-tight flex items-center gap-2">
            <span
                class="px-2 py-0.5 bg-[#FF66B2] text-white border-2 border-black shadow-[3px_3px_0px_0px_#000]">rainbowy</span>
        </a>

        <nav class="hidden md:flex items-center gap-6 font-black text-sm uppercase">
            <a href="{{ route('customer.home') }}" wire:navigate class="hover:text-[#FF66B2]">Beranda</a>
                <a href="{{ route('customer.products') }}" wire:navigate class="hover:text-[#FF66B2]">Produk</a>
                    <a href="{{ route('customer.orders') }}" wire:navigate class="hover:text-[#FF66B2]">Pesanan</a>
                        <a href="{{ route('customer.about') }}" wire:navigate class="hover:text-[#FF66B2]">Tentang</a>
        </nav>

        <div class="flex items-center gap-2">
            <x-ui.button variant="warning" size="sm" @click="$dispatch('open-cart')">
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                <span class="hidden sm:inline">Keranjang</span>
            </x-ui.button>

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="sm">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">Logout</span>
                    </x-ui.button>
                </form>
            @else
                <a href="{{ route('login') }}" wire:navigate>
                    <x-ui.button variant="secondary" size="sm">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span class="hidden sm:inline">Masuk</span>
                    </x-ui.button>
                </a>
            @endauth
        </div>

    </div>
</header>
