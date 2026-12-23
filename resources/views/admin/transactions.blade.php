<?php

    use App\Models\Order;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::admin')] class extends Component {
        public string $statusFilter = 'Semua';
        public string $search = '';
        public ?int $selectedOrderId = null;

        public function openDetail(int $id): void
        {
            $this->selectedOrderId = $id;
        }

        public function closeDetail(): void
        {
            $this->selectedOrderId = null;
        }

        public function updateStatus(int $id, string $status): void
        {
            $order = Order::find($id);
            if (! $order) {
                return;
            }

            $order->update(['status' => $status]);
            $this->dispatch('toast', message: "Status {$order->code} diubah ke {$status}");
        }

        #[Computed]
        public function transactions()
        {
            $q = trim($this->search);

            return Order::with('items')
                ->when($this->statusFilter !== 'Semua', fn ($query) => $query->where('status', $this->statusFilter))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('code', 'like', "%{$q}%")
                            ->orWhere('customer_name', 'like', "%{$q}%")
                            ->orWhere('customer_phone', 'like', "%{$q}%");
                    });
                })
                ->latest()
                ->get();
        }

        #[Computed]
        public function selectedOrder(): ?Order
        {
            if (! $this->selectedOrderId) {
                return null;
            }

            return Order::with('items')->find($this->selectedOrderId);
        }
    };
?>

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <h2 class="text-2xl font-black uppercase">Daftar Transaksi</h2>
        <div class="w-full sm:w-72">
            <x-ui.input wire:model.live.debounce.300ms="search" placeholder="Cari invoice, nama, atau WA..." />
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach (['Semua', 'Menunggu Pembayaran', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'] as $status)
            <button type="button" wire:click="$set('statusFilter', '{{ $status }}')"
                class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black cursor-pointer {{ $statusFilter === $status ? 'bg-black text-white' : 'bg-white shadow-[2px_2px_0px_0px_#000]' }}">
                {{ $status }}
            </button>
        @endforeach
    </div>

    <div class="overflow-x-auto border-2 border-black shadow-[5px_5px_0px_0px_#000] bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FACC15] border-b-2 border-black font-black uppercase text-xs">
                        <tr>
                            <th class="p-3">Invoice</th>
                            <th class="p-3">Pelanggan</th>
                            <th class="p-3">Metode</th>
                            <th class="p-3">Total</th>
                            <th class="p-3">Status</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black font-bold">
                        @forelse ($this->transactions as $trx)
                            @php
                                $badgeColor = match ($trx->status) {
                                'Selesai' => 'green',
                                'Siap' => 'pink',
                                'Diproses' => 'blue',
                                'Dibatalkan' => 'red',
                                default => 'yellow',
                                };

                                $receiptPayload = [
                                'code' => $trx->code,
                                'customer' => $trx->customer_name,
                                'payment_method' => $trx->payment_method ?? 'Belum Lunas',
                                'status' => $trx->status,
                                'total' => $trx->total,
                                ];
                            @endphp
                            <tr wire:key="admin-trx-{{ $trx->id }}" class="hover:bg-[#FFFBEB]">
                                    <td class="p-3 font-black">{{ $trx->code }}</td>
                                    <td class="p-3">
                                        <div>{{ $trx->customer_name }}</div>
                                        <div class="text-xs text-neutral-500">{{ $trx->created_at->format('d M Y · H:i') }}</div>
                                    </td>
                                    <td class="p-3">{{ $trx->payment_method ?? 'Belum Lunas' }}</td>
                                    <td class="p-3 font-black">Rp {{ number_format($trx->total, 0, ',', '.') }}</td>
                                    <td class="p-3"><x-ui.badge :color="$badgeColor">{{ $trx->status }}</x-ui.badge></td>
                                    <td class="p-3 text-right space-x-1 whitespace-nowrap">
                                        <x-ui.button size="sm" variant="primary" wire:click="openDetail({{ $trx->id }})">
                                            Detail
                                        </x-ui.button>
                                        <x-ui.button size="sm" variant="secondary"
                                            wire:click="$dispatch('open-receipt', { order: {{ json_encode($receiptPayload) }} })">
                                            <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                                        </x-ui.button>
                                    </td>
                                </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-8 text-center text-neutral-500">Belum ada transaksi yang sesuai.</td>
                            </tr>
                        @endforelse
                    </tbody>
            </table>
        </div>

        {{-- Slide-Over Detail Transaksi --}}
        @if ($this->selectedOrder)
            @php
                $sel = $this->selectedOrder;
                $selPayload = [
                'code' => $sel->code,
                'customer' => $sel->customer_name,
                'payment_method' => $sel->payment_method ?? 'Belum Lunas',
                'status' => $sel->status,
                'total' => $sel->total,
                ];
            @endphp
            <div class="fixed inset-0 z-50 flex justify-end bg-black/50">
                <div class="w-full max-w-md bg-white border-l-4 border-black h-full flex flex-col">
                    <div class="p-4 border-b-4 border-black bg-[#FACC15] flex items-center justify-between">
                            <div>
                                <h3 class="font-black text-lg uppercase">{{ $sel->code }}</h3>
                                <div class="text-xs font-bold">{{ $sel->created_at->format('d M Y · H:i') }} WIB</div>
                            </div>
                            <button wire:click="closeDetail"
                                class="p-1 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                        </div>

                        <div class="flex-1 overflow-y-auto p-5 space-y-4">
                            <div class="p-3 border-2 border-black bg-[#FFFBEB] text-sm font-bold space-y-1">
                                    <div>Pelanggan: <strong>{{ $sel->customer_name }}</strong></div>
                                    <div>WhatsApp: <strong>{{ $sel->customer_phone }}</strong></div>
                                    <div>Pembayaran: <strong>{{ $sel->payment_method ?? 'Belum Lunas' }}</strong></div>
                                </div>

                                <div class="space-y-2">
                                    <div class="text-xs font-black uppercase">Rincian Item</div>
                                    <ul class="border-2 border-black divide-y-2 divide-black text-sm font-bold">
                                        @foreach ($sel->items as $item)
                                            <li class="p-3 flex justify-between gap-2">
                                                <span>{{ $item->qty }}x {{ $item->product_name }}</span>
                                                <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <div class="flex justify-between font-black text-lg pt-2">
                                        <span>Total</span>
                                        <span class="text-[#FF66B2]">Rp {{ number_format($sel->total, 0, ',', '.') }}</span>
                                    </div>
                                </div>

                                <div class="space-y-2 pt-3 border-t-2 border-black">
                                    <div class="text-xs font-black uppercase">Ubah Status Pesanan</div>
                                    <div class="grid grid-cols-2 gap-2">
                                        @foreach (['Menunggu Pembayaran', 'Diproses', 'Siap', 'Selesai'] as $st)
                                            <x-ui.button size="sm" :variant="$sel->status === $st ? 'warning' : 'secondary'"
                                                wire:click="updateStatus({{ $sel->id }}, '{{ $st }}')">
                                                {{ $st }}
                                            </x-ui.button>
                                        @endforeach
                                    </div>
                                </div>
                        </div>

                        <div class="p-4 border-t-4 border-black bg-[#FFFBEB]">
                                <x-ui.button variant="primary" class="w-full"
                                    wire:click="$dispatch('open-receipt', { order: {{ json_encode($selPayload) }} })">
                                    <i data-lucide="printer" class="w-4 h-4"></i> Cetak Invoice
                                </x-ui.button>
                            </div>
                </div>
            </div>
        @endif

        <livewire:shared.receipt-modal />
</div>
