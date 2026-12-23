<?php

    use App\Models\Order;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::cashier')] class extends Component {
        public string $search = '';
        public string $methodFilter = 'SEMUA';

        #[Computed]
        public function filtered()
        {
            $q = trim($this->search);

            return Order::with('items')
                ->where('status', 'Selesai')
                ->when($this->methodFilter !== 'SEMUA', fn ($query) => $query->where('payment_method', $this->methodFilter))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('code', 'like', "%{$q}%")
                            ->orWhere('customer_name', 'like', "%{$q}%")
                            ->orWhere('customer_phone', 'like', "%{$q}%");
                    });
                })
                ->latest('paid_at')
                ->get();
        }

        #[Computed]
        public function summary(): array
        {
            $items = $this->filtered;

            return [
                'count' => $items->count(),
                'total' => $items->sum('total'),
                'cash' => $items->where('payment_method', 'TUNAI')->sum('total'),
                'qris' => $items->where('payment_method', 'QRIS')->sum('total'),
            ];
        }
    };
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl md:text-3xl font-black uppercase">Riwayat Transaksi Selesai</h1>
            <p class="text-xs font-bold text-neutral-600">Daftar pesanan yang sudah lunas dan selesai diproses.</p>
        </div>
        <a href="{{ route('cashier.dashboard') }}" wire:navigate>
            <x-ui.button variant="secondary" size="sm">
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
                Kembali ke Antrean
            </x-ui.button>
        </a>
    </div>

    {{-- Ringkasan Cepat --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card bg="bg-[#4ADE80]" class="!p-4">
                <div class="text-xs font-black uppercase">Total Selesai</div>
                <div class="text-3xl font-black mt-1">{{ $this->summary['count'] }}</div>
            </x-ui.card>
            <x-ui.card bg="bg-[#FACC15]" class="!p-4">
                    <div class="text-xs font-black uppercase">Total Nominal</div>
                    <div class="text-2xl font-black mt-1">Rp {{ number_format($this->summary['total'], 0, ',', '.') }}</div>
                </x-ui.card>
                <x-ui.card bg="bg-white" class="!p-4">
                    <div class="text-xs font-black uppercase">Total Tunai</div>
                    <div class="text-2xl font-black mt-1">Rp {{ number_format($this->summary['cash'], 0, ',', '.') }}</div>
                </x-ui.card>
                <x-ui.card bg="bg-[#60A5FA]" class="!p-4">
                        <div class="text-xs font-black uppercase">Total QRIS</div>
                        <div class="text-2xl font-black mt-1">Rp {{ number_format($this->summary['qris'], 0, ',', '.') }}</div>
                    </x-ui.card>
    </div>

    {{-- Pencarian & Filter Metode --}}
    <x-ui.card bg="bg-white" class="!p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="w-full md:w-80">
            <x-ui.input wire:model.live.debounce.300ms="search" placeholder="Cari invoice atau nama pelanggan..." />
        </div>
        <div class="flex flex-wrap gap-2">
            @foreach (['SEMUA', 'TUNAI', 'QRIS'] as $method)
                <button type="button" wire:click="$set('methodFilter', '{{ $method }}')"
                    class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black transition cursor-pointer {{ $methodFilter === $method ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-[#FFFBEB] text-black shadow-[3px_3px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                    {{ $method }}
                </button>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Tabel Riwayat Selesai --}}
    <div class="overflow-x-auto border-2 border-black shadow-[5px_5px_0px_0px_#000] bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FACC15] border-b-2 border-black font-black uppercase text-xs">
                        <tr>
                            <th class="p-3">Invoice</th>
                            <th class="p-3">Waktu Lunas</th>
                            <th class="p-3">Pelanggan</th>
                            <th class="p-3">Metode</th>
                            <th class="p-3">Total</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black font-bold">
                        @forelse ($this->filtered as $order)
                            @php
                                $receiptPayload = [
                                'code' => $order->code,
                                'customer' => $order->customer_name,
                                'payment_method' => $order->payment_method ?? '-',
                                'status' => $order->status,
                                'total' => $order->total,
                                ];
                            @endphp
                            <tr wire:key="history-order-{{ $order->id }}" class="hover:bg-[#FFFBEB]">
                                    <td class="p-3 font-black">{{ $order->code }}</td>
                                    <td class="p-3 text-xs">{{ ($order->paid_at ?? $order->updated_at)->format('d M Y · H:i') }}</td>
                                    <td class="p-3">
                                        <div>{{ $order->customer_name }}</div>
                                        <div class="text-xs text-neutral-500">{{ $order->customer_phone }}</div>
                                    </td>
                                    <td class="p-3">
                                        <x-ui.badge :color="$order->payment_method === 'QRIS' ? 'blue' : 'green'">
                                            {{ $order->payment_method ?? '-' }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="p-3 font-black">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right">
                                        <x-ui.button variant="secondary" size="sm"
                                            wire:click="$dispatch('open-receipt', { order: {{ json_encode($receiptPayload) }} })">
                                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                            Struk
                                        </x-ui.button>
                                    </td>
                                </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center font-bold text-neutral-500">
                                    Belum ada transaksi selesai yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
            </table>
        </div>

        <livewire:shared.receipt-modal />
</div>
