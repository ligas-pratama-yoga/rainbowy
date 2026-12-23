<?php

    use App\Models\Product;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::app')] class extends Component {
        #[Computed]
        public function featuredProducts()
        {
            return Product::query()
                ->where('is_active', true)
                ->orderByRaw('CASE WHEN badge IS NOT NULL THEN 0 ELSE 1 END')
                ->latest()
                ->limit(4)
                ->get();
        }

        #[Computed]
        public function heroProduct(): ?Product
        {
            return $this->featuredProducts->first();
        }
    };
?>

<div class="space-y-10">
    {{-- Hero Section Neo-Brutalist --}}
    <section class="grid lg:grid-cols-12 gap-6 items-center">
        <div class="lg:col-span-7 space-y-5">
            <div
                class="inline-flex items-center gap-2 px-3 py-1 bg-[#FACC15] border-2 border-black shadow-[3px_3px_0px_0px_#000] text-xs font-black uppercase">
                <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                Fresh Baked Every Day · rainbowy
            </div>

            <h1 class="text-4xl md:text-6xl font-black uppercase leading-[0.98] tracking-tight">
                Kue Gulung <span
                    class="bg-[#FF66B2] text-white px-2 border-4 border-black inline-block shadow-[4px_4px_0px_0px_#000] -rotate-1">Pelangi</span>
                Super Lembut!
            </h1>

            <p class="text-sm md:text-base font-bold text-neutral-700 max-w-xl">
                Pesan langsung tanpa ribet — cukup pilih kue favoritmu, checkout cepat tanpa wajib login, lalu bayar
                Tunai atau QRIS di kasir.
            </p>

            <div class="flex flex-wrap gap-3 pt-1">
                <a href="{{ route('customer.products') }}" wire:navigate>
                    <x-ui.button variant="primary" size="lg">
                        <i data-lucide="shopping-bag" class="w-4 h-4"></i>
                        Lihat Semua Kue
                    </x-ui.button>
                </a>
                <a href="{{ route('customer.orders') }}" wire:navigate>
                    <x-ui.button variant="secondary" size="lg">
                        <i data-lucide="receipt" class="w-4 h-4"></i>
                        Lacak Pesanan
                    </x-ui.button>
                </a>
            </div>
        </div>

        {{-- Hero Featured Card --}}
        <div class="lg:col-span-5">
            @if ($this->heroProduct)
                @php $hero = $this->heroProduct; @endphp
                <div class="bg-[#FFFBEB] border-4 border-black shadow-[8px_8px_0px_0px_#000] p-4 rotate-1">
                        <div class="relative aspect-[4/3] w-full overflow-hidden border-2 border-black bg-[#FFE4EC]">
                                @if ($hero->image)
                                    <img src="{{ asset('storage/' . $hero->image) }}" alt="{{ $hero->name }}"
                                        class="w-full h-full object-cover" />
                                @else
                                    <div class="w-full h-full flex flex-col items-center justify-center gap-2 bg-[#FFE4EC] text-black">
                                            <i data-lucide="cake-slice" class="w-16 h-16 stroke-[2.2]"></i>
                                            <span class="text-xs font-black uppercase tracking-widest">rainbowy signature</span>
                                        </div>
                                @endif

                                @if ($hero->badge)
                                    <div class="absolute top-3 left-3">
                                        <x-ui.badge color="yellow">{{ $hero->badge }}</x-ui.badge>
                                    </div>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-3 pt-4">
                                <div>
                                    <div class="text-xs font-black uppercase text-neutral-500">{{ $hero->category }}</div>
                                    <div class="font-black text-lg leading-tight">{{ $hero->name }}</div>
                                    <div class="font-black text-xl text-[#FF66B2]">Rp {{ number_format($hero->price, 0, ',', '.') }}
                                        </div>
                                </div>
                                <x-ui.button variant="warning" size="sm" :disabled="$hero->stock <= 0"
                                    wire:click="$dispatch('add-to-cart', { id: {{ $hero->id }}, name: '{{ addslashes($hero->name) }}', price: {{ $hero->price }} })">
                                    + Pesan
                                </x-ui.button>
                            </div>
                    </div>
            @endif
        </div>
    </section>

    {{-- Keunggulan Singkat --}}
    <section class="grid sm:grid-cols-3 gap-4">
        <x-ui.card bg="bg-[#4ADE80]" class="!p-4 flex items-center gap-3">
                <div class="p-2 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000]">
                        <i data-lucide="clock" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="font-black text-sm uppercase">Siap Cepat</div>
                        <div class="text-xs font-bold">Dipanggang fresh tiap pagi</div>
                    </div>
            </x-ui.card>

            <x-ui.card bg="bg-[#FACC15]" class="!p-4 flex items-center gap-3">
                    <div class="p-2 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000]">
                            <i data-lucide="qr-code" class="w-5 h-5"></i>
                        </div>
                        <div>
                            <div class="font-black text-sm uppercase">Tunai & QRIS</div>
                            <div class="text-xs font-bold">Bayar mudah langsung di kasir</div>
                        </div>
                </x-ui.card>

                <x-ui.card bg="bg-[#60A5FA]" class="!p-4 flex items-center gap-3">
                        <div class="p-2 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000]">
                                <i data-lucide="zap" class="w-5 h-5"></i>
                            </div>
                            <div>
                                <div class="font-black text-sm uppercase">Tanpa Wajib Login</div>
                                <div class="text-xs font-bold">Checkout cukup nama & WA</div>
                            </div>
                    </x-ui.card>
    </section>

    {{-- Produk Unggulan --}}
    <section class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 border-b-4 border-black pb-3">
            <div>
                <h2 class="text-2xl md:text-3xl font-black uppercase">Menu Unggulan</h2>
                <p class="text-xs font-bold text-neutral-600">Pilihan kue paling laris dan direkomendasikan di rainbowy.
                </p>
            </div>
            <a href="{{ route('customer.products') }}" wire:navigate
                class="text-xs font-black uppercase hover:text-[#FF66B2] inline-flex items-center gap-1">
                Lihat Semua Menu
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <div class="grid sm:grid-cols-2 md:grid-cols-4 gap-5">
            @forelse ($this->featuredProducts as $item)
                <x-ui.card wire:key="home-featured-{{ $item->id }}" class="flex flex-col justify-between gap-4 !p-3">
                    <div class="space-y-3">
                        <div
                            class="relative aspect-square w-full overflow-hidden border-2 border-black bg-[#FFE4EC] shadow-[3px_3px_0px_0px_#000]">
                            @if ($item->image)
                                <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}"
                                    class="w-full h-full object-cover" loading="lazy" />
                            @else
                                <div
                                    class="w-full h-full flex flex-col items-center justify-center gap-1 bg-[#FFE4EC] text-black">
                                    <i data-lucide="cake-slice" class="w-10 h-10 stroke-[2.2]"></i>
                                    <span class="text-[10px] font-black uppercase tracking-wider">rainbowy</span>
                                </div>
                            @endif

                            @if ($item->badge)
                                <div class="absolute top-2 left-2">
                                    <x-ui.badge color="pink">{{ $item->badge }}</x-ui.badge>
                                </div>
                            @endif
                        </div>

                        <div class="space-y-1">
                            <x-ui.badge color="blue">{{ $item->category }}</x-ui.badge>
                            <h3 class="font-black text-base leading-tight pt-1">{{ $item->name }}</h3>
                            <p class="font-black text-lg text-[#FF66B2]">Rp {{ number_format($item->price, 0, ',', '.') }}
                                </p>
                                <p class="text-xs font-bold {{ $item->stock > 0 ? 'text-neutral-600' : 'text-[#EF4444]' }}">
                                    {{ $item->stock > 0 ? "Stok: {$item->stock} pcs" : 'Habis' }}
                                </p>
                        </div>
                    </div>

                    <x-ui.button variant="primary" size="sm" :disabled="$item->stock <= 0"
                        class="w-full disabled:opacity-50 disabled:cursor-not-allowed"
                        wire:click="$dispatch('add-to-cart', { id: {{ $item->id }}, name: '{{ addslashes($item->name) }}', price: {{ $item->price }} })">
                        {{ $item->stock > 0 ? '+ Keranjang' : 'Stok Habis' }}
                    </x-ui.button>
                </x-ui.card>
            @empty
                <x-ui.card class="sm:col-span-2 md:col-span-4 text-center py-10">
                    <p class="font-bold text-neutral-500">Belum ada produk unggulan yang tersedia.</p>
                </x-ui.card>
            @endforelse
        </div>
    </section>
</div>
