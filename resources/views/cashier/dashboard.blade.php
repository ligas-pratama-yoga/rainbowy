<?php

    use App\Models\Order;
    use App\Models\OrderItem;
    use App\Models\Product;
    use Illuminate\Support\Facades\DB;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::cashier')] class extends Component {
        public string $search = '';
        public string $activeTab = 'Semua';

        protected $listeners = [
            'payment-confirmed' => 'markPaid',
        ];

        public function setTab(string $tab): void
        {
            $this->activeTab = $tab;
        }

        public function markPaid(string $code, string $method, ?int $cashReceived = null): void
        {
            $order = Order::where('code', $code)->first();
            if (! $order) {
                return;
            }

            $received = $method === 'TUNAI' ? ($cashReceived ?? $order->total) : null;
            $change = $method === 'TUNAI' ? max(0, $received - $order->total) : null;

            $order->update([
                'status' => 'Diproses',
                'payment_method' => $method,
                'cash_received' => $received,
                'change_amount' => $change,
                'paid_at' => now(),
            ]);

            $this->dispatch('toast', message: "Pembayaran {$code} ({$method}) berhasil disimpan!");
        }

        public function updateStatus(string $code, string $status): void
        {
            $order = Order::where('code', $code)->first();
            if (! $order) {
                return;
            }

            $order->update(['status' => $status]);
            $this->dispatch('toast', message: "Status {$code} diubah ke {$status}");
        }

        public function simulateOrder(): void
        {
            $product = Product::where('is_active', true)->inRandomOrder()->first();

            if (! $product) {
                $this->dispatch('toast', message: 'Belum ada produk di database.');
                return;
            }

            $order = DB::transaction(function () use ($product) {
                $code = 'RBW-' . rand(1043, 9999);
                $qty = rand(1, 2);
                $total = $product->price * $qty;

                $order = Order::create([
                    'code' => $code,
                    'user_id' => null,
                    'customer_name' => 'Pelanggan Walk-in',
                    'customer_phone' => '081200000000',
                    'payment_method' => 'TUNAI',
                    'total' => $total,
                    'status' => 'Menunggu Pembayaran',
                    'paid_at' => null,
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'qty' => $qty,
                    'subtotal' => $total,
                ]);

                return $order;
            });

            $this->dispatch('toast', message: "Pesanan baru #{$order->code} masuk!");
        }

        #[Computed]
        public function filteredOrders()
        {
            $q = trim($this->search);

            return Order::with('items')
                ->when($this->activeTab !== 'Semua', fn ($query) => $query->where('status', $this->activeTab))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('code', 'like', "%{$q}%")
                            ->orWhere('customer_name', 'like', "%{$q}%");
                    });
                })
                ->latest()
                ->get();
        }

        #[Computed]
        public function stats(): array
        {
            $all = Order::all();
            $paid = $all->whereNotNull('paid_at');

            return [
                'pending' => $all->where('status', 'Menunggu Pembayaran')->count(),
                'processing' => $all->where('status', 'Diproses')->count(),
                'ready' => $all->where('status', 'Siap')->count(),
                'cash_total' => $paid->where('payment_method', 'TUNAI')->sum('total'),
                'qris_total' => $paid->where('payment_method', 'QRIS')->sum('total'),
                'grand_total' => $paid->sum('total'),
            ];
        }
    };
?>

<div class="space-y-6">
    {{-- KPI Ringkasan Shift --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card bg="bg-[#FACC15]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Menunggu Bayar</span>
                <i data-lucide="clock" class="w-4 h-4"></i>
            </div>
            <div class="text-3xl font-black mt-1">{{ $this->stats['pending'] }}</div>
            <div class="text-[11px] font-bold mt-1">Perlu diproses kasir</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#60A5FA]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Diproses</span>
                <i data-lucide="chef-hat" class="w-4 h-4"></i>
            </div>
            <div class="text-3xl font-black mt-1">{{ $this->stats['processing'] }}</div>
            <div class="text-[11px] font-bold mt-1">Sedang disiapkan dapur</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#4ADE80]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Siap Diambil</span>
                <i data-lucide="package-check" class="w-4 h-4"></i>
            </div>
            <div class="text-3xl font-black mt-1">{{ $this->stats['ready'] }}</div>
            <div class="text-[11px] font-bold mt-1">Menunggu pelanggan</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#FF66B2] text-white" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Omzet Shift</span>
                <i data-lucide="wallet" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-black mt-1">Rp {{ number_format($this->stats['grand_total'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-bold mt-1">
                Tunai: {{ number_format($this->stats['cash_total'] / 1000, 0) }}k · QRIS: {{
                number_format($this->stats['qris_total'] / 1000, 0) }}k
            </div>
        </x-ui.card>
    </div>

    {{-- Toolbar Pencarian & Filter Status --}}
    <x-ui.card bg="bg-white" class="!p-4 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="w-full md:w-80">
                <x-ui.input wire:model.live="search" placeholder="Cari invoice (RBW-...) atau nama..." />
            </div>
            <x-ui.button variant="secondary" size="sm" wire:click="simulateOrder">
                <i data-lucide="plus-circle" class="w-4 h-4"></i>
                Simulasi Pesanan Masuk
            </x-ui.button>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach (['Semua', 'Menunggu Pembayaran', 'Diproses', 'Siap', 'Selesai'] as $tab)
            <button type="button" wire:click="setTab('{{ $tab }}')"
                class="px-3 py-1.5 text-xs font-black uppercase border-2 border-black transition cursor-pointer {{ $activeTab === $tab ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-[#FFFBEB] text-black shadow-[3px_3px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                {{ $tab }}
            </button>
            @endforeach
        </div>
    </x-ui.card>

    {{-- Grid Antrean Transaksi --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse ($this->filteredOrders as $order)
        @php
        $badgeColor = match ($order->status) {
        'Selesai' => 'green',
        'Siap' => 'pink',
        'Diproses' => 'blue',
        default => 'yellow',
        };

        $orderPayload = [
        'code' => $order->code,
        'customer' => $order->customer_name,
        'total' => $order->total,
        'payment_method' => $order->payment_method ?? '-',
        'status' => $order->status,
        ];
        @endphp

        <x-ui.card wire:key="order-{{ $order->id }}" class="flex flex-col justify-between gap-4">
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="font-black text-lg leading-none">{{ $order->code }}</div>
                        <div class="text-xs font-bold text-neutral-600 mt-1">
                            {{ $order->created_at->format('H:i') }} WIB · {{ $order->payment_method ?? 'Belum Lunas' }}
                        </div>
                    </div>
                    <x-ui.badge :color="$badgeColor">{{ $order->status }}</x-ui.badge>
                </div>

                <div class="border-t-2 border-dashed border-black pt-2">
                    <div class="font-black text-sm">{{ $order->customer_name }}</div>
                    <div class="text-xs font-bold text-neutral-600">{{ $order->customer_phone }}</div>
                </div>

                <ul class="bg-[#FFFBEB] border-2 border-black p-2.5 space-y-1 text-xs font-bold">
                    @foreach ($order->items as $item)
                    <li class="flex justify-between gap-2">
                        <span>{{ $item->qty }}x {{ $item->product_name }}</span>
                        <span>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </li>
                    @endforeach
                </ul>

                <div class="flex items-center justify-between pt-1">
                    <span class="text-xs font-black uppercase">Total Tagihan</span>
                    <span class="font-black text-xl text-[#FF66B2]">Rp {{ number_format($order->total, 0, ',', '.')
                        }}</span>
                </div>
            </div>

            <div class="space-y-2 pt-2 border-t-2 border-black">
                @if ($order->status === 'Menunggu Pembayaran')
                @if ($order->payment_method === 'QRIS')
                <div
                    class="w-full px-3 py-2 text-center text-xs font-black uppercase bg-[#E5E7EB] border-2 border-black">
                    Menunggu Customer Bayar QRIS
                </div>
                @else
                <x-ui.button variant="warning" class="w-full"
                    wire:click="$dispatch('open-payment', { order: {{ json_encode($orderPayload) }} })">
                    <i data-lucide="banknote" class="w-4 h-4"></i>
                    Proses Bayar Tunai
                </x-ui.button>
                @endif
                @elseif ($order->status === 'Diproses')
                <x-ui.button variant="primary" class="w-full" wire:click="updateStatus('{{ $order->code }}', 'Siap')">
                    <i data-lucide="package-check" class="w-4 h-4"></i>
                    Tandai Siap Diambil
                </x-ui.button>
                @elseif ($order->status === 'Siap')
                <x-ui.button variant="success" class="w-full"
                    wire:click="updateStatus('{{ $order->code }}', 'Selesai')">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    Selesaikan Pesanan
                </x-ui.button>
                @endif

                <x-ui.button variant="secondary" size="sm" class="w-full"
                    wire:click="$dispatch('open-receipt', { order: {{ json_encode($orderPayload) }} })">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    Cetak Struk
                </x-ui.button>
            </div>
        </x-ui.card>
        @empty
        <x-ui.card bg="bg-white" class="sm:col-span-2 lg:col-span-3 text-center py-12">
            <i data-lucide="inbox" class="w-10 h-10 mx-auto mb-2 text-neutral-400"></i>
            <div class="font-black text-base uppercase">Tidak ada transaksi ditemukan</div>
            <p class="text-xs font-bold text-neutral-500 mt-1">Coba ganti tab status atau kata kunci pencarian.</p>
        </x-ui.card>
        @endforelse
    </div>

    <livewire:cashier.payment-modal />
    <livewire:shared.receipt-modal />
</div>
