<?php

    use App\Models\Product;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::app')] class extends Component {
        public string $search = '';
        public string $categoryFilter = 'Semua';

        #[Computed]
        public function filteredProducts()
        {
            $q = trim($this->search);

            return Product::query()
                ->where('is_active', true)
                ->when($this->categoryFilter !== 'Semua', fn ($query) => $query->where('category', $this->categoryFilter))
                ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->latest()
                ->get();
        }
    };
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <h1 class="text-3xl font-black uppercase">Semua Kue</h1>
        <div class="w-full md:w-72">
            <x-ui.input wire:model.live="search" placeholder="Cari kue favorit..." />
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['Semua', 'Roll Cake', 'Slice Cake', 'Dessert Box'] as $cat)
            <button type="button" wire:click="$set('categoryFilter', '{{ $cat }}')"
                class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black transition cursor-pointer {{ $categoryFilter === $cat ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-white text-black shadow-[3px_3px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                {{ $cat }}
            </button>
        @endforeach
    </div>

    <div class="grid sm:grid-cols-2 md:grid-cols-4 gap-5">
        @forelse ($this->filteredProducts as $item)
            <x-ui.card wire:key="cust-product-{{ $item->id }}" class="flex flex-col justify-between gap-4 !p-3">
                <div class="space-y-3">
                    {{-- Frame Foto Produk / Fallback Placeholder --}}
                    <div
                        class="relative aspect-square w-full overflow-hidden border-2 border-black bg-[#FFE4EC] shadow-[3px_3px_0px_0px_#000]">
                        @if ($item->image)
                            <img src="{{ asset('storage/' . $item->image) }}" alt="{{ $item->name }}"
                                class="w-full h-full object-cover" loading="lazy" />
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-[#FFE4EC] text-black">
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
                        <p class="font-black text-lg text-[#FF66B2]">Rp {{ number_format($item->price, 0, ',', '.') }}</p>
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
                <p class="font-bold text-neutral-500">Kue yang kamu cari belum ditemukan.</p>
            </x-ui.card>
        @endforelse
    </div>
</div>
