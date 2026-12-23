<?php

    use App\Models\Order;
    use Illuminate\Support\Facades\Auth;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::app')] class extends Component {
        public string $trackCode = '';

        public function resetFilter(): void
        {
            $this->trackCode = '';
        }

        #[Computed]
        public function orders()
        {
            $q = trim($this->trackCode);

            // Jika kolom lacak diisi, cari berdasarkan kode invoice atau nomor WhatsApp
            if ($q !== '') {
                return Order::with('items')
                    ->where(function ($query) use ($q) {
                        $query->where('code', 'like', "%{$q}%")
                            ->orWhere('customer_phone', 'like', "%{$q}%");
                    })
                    ->latest()
                    ->get();
            }

            // Jika tidak mencari & user sedang login, tampilkan riwayat milik user tersebut
            if (Auth::check()) {
                return Order::with('items')
                    ->where('user_id', Auth::id())
                    ->latest()
                    ->get();
            }

            // Guest tanpa pencarian: kembalikan koleksi kosong
            return collect();
        }
    };
?>

<div class="space-y-6">
    <div class="space-y-1">
        <h1 class="text-3xl font-black uppercase">Pesanan Aktif & Riwayat</h1>
        <p class="text-xs font-bold text-neutral-600">
            @auth
                Menampilkan riwayat pesanan akunmu, atau cari pesanan lain dengan kode invoice/WhatsApp.
            @else
                Masukkan kode invoice (contoh: RBW-1042) atau nomor WhatsApp untuk melacak pesananmu.
            @endauth
        </p>
    </div>

    {{-- Bar Pencarian / Lacak Pesanan --}}
    <x-ui.card bg="bg-[#FFFBEB]" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1">
                <x-ui.input wire:model.live.debounce.300ms="trackCode"
                    placeholder="Masukkan Kode Invoice (RBW-...) atau No. WhatsApp" />
            </div>
            @if ($trackCode !== '')
                <x-ui.button variant="secondary" wire:click="resetFilter">
                    <i data-lucide="x" class="w-4 h-4"></i> Reset
                </x-ui.button>
            @else
                <x-ui.button variant="warning" type="button">
                    <i data-lucide="search" class="w-4 h-4"></i> Lacak Pesanan
                </x-ui.button>
            @endif
        </x-ui.card>

        {{-- Tabel Riwayat Pesanan --}}
        <div class="overflow-x-auto border-2 border-black shadow-[5px_5px_0px_0px_#000] bg-white">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#FACC15] border-b-2 border-black font-black uppercase text-xs">
                            <tr>
                                <th class="p-3">Invoice</th>
                                <th class="p-3">Waktu</th>
                                <th class="p-3">Pesanan</th>
                                <th class="p-3">Pembayaran</th>
                                <th class="p-3">Total</th>
                                <th class="p-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y-2 divide-black font-bold">
                            @forelse ($this->orders as $order)
                                @php
                                    $badgeColor = match ($order->status) {
                                    'Selesai' => 'green',
                                    'Siap' => 'pink',
                                    'Diproses' => 'blue',
                                    'Dibatalkan' => 'red',
                                    default => 'yellow',
                                    };
                                @endphp
                                <tr wire:key="cust-order-{{ $order->id }}" class="hover:bg-[#FFFBEB]">
                                        <td class="p-3 font-black whitespace-nowrap">{{ $order->code }}</td>
                                        <td class="p-3 text-xs whitespace-nowrap">{{ $order->created_at->format('d M Y, H:i') }}</td>
                                        <td class="p-3">
                                            <ul class="space-y-0.5 text-xs">
                                                @foreach ($order->items as $item)
                                                    <li>{{ $item->qty }}x {{ $item->product_name }}</li>
                                                @endforeach
                                            </ul>
                                        </td>
                                        <td class="p-3 text-xs whitespace-nowrap">
                                            {{ $order->payment_method ?? 'Belum Lunas' }}
                                        </td>
                                        <td class="p-3 font-black whitespace-nowrap">
                                            Rp {{ number_format($order->total, 0, ',', '.') }}
                                        </td>
                                        <td class="p-3 whitespace-nowrap">
                                            <x-ui.badge :color="$badgeColor">{{ $order->status }}</x-ui.badge>
                                        </td>
                                    </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-10 text-center">
                                        @if ($trackCode !== '')
                                            <div class="font-black text-base uppercase">Pesanan tidak ditemukan</div>
                                            <p class="text-xs font-bold text-neutral-500 mt-1">
                                                Pastikan kode invoice atau nomor WhatsApp yang dimasukkan sudah benar.
                                            </p>
                                        @elseif (auth()->check())
                                            <div class="font-black text-base uppercase">Belum ada riwayat pesanan</div>
                                            <p class="text-xs font-bold text-neutral-500 mt-1">
                                                Yuk pesan kue pertamamu di halaman Produk!
                                            </p>
                                        @else
                                            <div class="font-black text-base uppercase">Lacak Pesananmu</div>
                                            <p class="text-xs font-bold text-neutral-500 mt-1">
                                                Ketik kode invoice atau nomor WhatsApp pada kolom di atas untuk melihat status pesanan.
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                </table>
            </div>
</div>
