<?php

    use App\Models\Order;
    use App\Models\OrderItem;
    use App\Models\Product;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\DB;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Validate;
    use Livewire\Component;

    new class extends Component {
        public array $items = [];

        #[Validate('required|string|max:100')]
        public string $customerName = '';

        #[Validate('required|string|min:8|max:20')]
        public string $customerPhone = '';

        #[Validate('required|in:TUNAI,QRIS')]
        public string $paymentMethod = 'TUNAI';

        // Menyimpan data order QRIS yang sedang menunggu pembayaran di drawer
        public ?array $pendingQrisOrder = null;

        protected $listeners = ['add-to-cart' => 'addItem'];

        private function syncCartCount(): void
        {
            $this->dispatch('cart-updated', count: collect($this->items)->sum('qty'));
        }

        public function addItem(int $id, string $name, int $price): void
        {
            // Jika masih ada tampilan QRIS yang belum selesai, tutup dulu saat user belanja lagi
            $this->pendingQrisOrder = null;

            if (isset($this->items[$id])) {
                $this->items[$id]['qty']++;
            } else {
                $this->items[$id] = [
                    'id' => $id,
                    'name' => $name,
                    'price' => $price,
                    'qty' => 1,
                ];
            }

            $this->syncCartCount();
            $this->dispatch('toast', message: "{$name} ditambahkan ke keranjang!");
        }

        public function updateQty(int $id, int $delta): void
        {
            if (! isset($this->items[$id])) {
                return;
            }

            $newQty = $this->items[$id]['qty'] + $delta;

            if ($newQty <= 0) {
                unset($this->items[$id]);
            } else {
                $this->items[$id]['qty'] = $newQty;
            }

            $this->syncCartCount();
        }

        public function removeItem(int $id): void
        {
            unset($this->items[$id]);
            $this->syncCartCount();
        }

        public function checkout(): void
        {
            if (empty($this->items)) {
                return;
            }

            $this->validate();

            $order = DB::transaction(function () {
                $code = 'RBW-' . rand(1000, 9999);
                $total = 0;

                $order = Order::create([
                    'code' => $code,
                    'user_id' => Auth::id(),
                    'customer_name' => $this->customerName,
                    'customer_phone' => preg_replace('/[^0-9]/', '', $this->customerPhone),
                    'payment_method' => $this->paymentMethod,
                    'total' => 0,
                    'status' => 'Menunggu Pembayaran',
                    'paid_at' => null,
                ]);

                foreach ($this->items as $item) {
                    $product = Product::find($item['id']);
                    $unitPrice = $product ? $product->price : $item['price'];
                    $productName = $product ? $product->name : $item['name'];
                    $qty = (int) $item['qty'];
                    $subtotal = $unitPrice * $qty;
                    $total += $subtotal;

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product?->id,
                        'product_name' => $productName,
                        'unit_price' => $unitPrice,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                    ]);

                    if ($product && $product->stock >= $qty) {
                        $product->decrement('stock', $qty);
                    }
                }

                $order->update(['total' => $total]);

                return $order;
            });

            // Kosongkan keranjang & reset counter navbar
            $this->reset(['items', 'customerName', 'customerPhone']);
            $this->syncCartCount();

            if ($this->paymentMethod === 'QRIS') {
                // Tampilkan layar QRIS di dalam drawer
                $this->pendingQrisOrder = [
                    'id' => $order->id,
                    'code' => $order->code,
                    'total' => $order->total,
                    'customer_name' => $order->customer_name,
                ];
                $this->dispatch('toast', message: "Silakan scan QRIS untuk pesanan #{$order->code}.");
                return;
            }

            // Jika TUNAI, tutup drawer dan arahkan bayar di kasir
            $this->dispatch('close-cart');
            $this->dispatch('toast', message: "Pesanan #{$order->code} dibuat! Silakan bayar Tunai di kasir.");
        }

        public function confirmQrisPaid(): void
        {
            if (! $this->pendingQrisOrder) {
                return;
            }

            $order = Order::find($this->pendingQrisOrder['id']);
            if (! $order) {
                $this->pendingQrisOrder = null;
                return;
            }

            $order->update([
                'status' => 'Diproses',
                'payment_method' => 'QRIS',
                'paid_at' => now(),
            ]);

            $code = $order->code;
            $this->pendingQrisOrder = null;
            $this->paymentMethod = 'TUNAI';

            $this->dispatch('close-cart');
            $this->dispatch('toast', message: "Pembayaran QRIS #{$code} berhasil! Pesanan sedang diproses.");
        }

        public function closeQrisView(): void
        {
            $this->pendingQrisOrder = null;
            $this->dispatch('close-cart');
        }

        #[Computed]
        public function total(): int
        {
            return collect($this->items)->sum(fn ($i) => $i['price'] * $i['qty']);
        }
    };
?>

<div x-data="{ open: false }" x-on:open-cart.window="open = true" x-on:close-cart.window="open = false" x-show="open"
    x-cloak class="fixed inset-0 z-50 flex justify-end bg-black/50">
    <div @click.outside="open = false" class="w-full max-w-md bg-white border-l-4 border-black h-full flex flex-col">
        <div class="p-4 border-b-4 border-black bg-[#FACC15] flex items-center justify-between">
            <h2 class="font-black text-lg uppercase">
                {{ $pendingQrisOrder ? 'Pembayaran QRIS' : 'Keranjang Belanja' }}
            </h2>
            <button @click="open = false"
                class="p-1 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] cursor-pointer">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        @if ($pendingQrisOrder)
        {{-- Tampilan Scan QRIS setelah checkout --}}
        <div class="flex-1 overflow-y-auto p-5 space-y-4 flex flex-col items-center justify-center text-center">
            <div class="w-full p-3 bg-[#FFFBEB] border-2 border-black flex justify-between font-black text-sm">
                <span>{{ $pendingQrisOrder['code'] }}</span>
                <span class="text-[#FF66B2]">Rp {{ number_format($pendingQrisOrder['total'], 0, ',', '.') }}</span>
            </div>

            <div class="w-full p-5 border-2 border-dashed border-black bg-neutral-50 space-y-3">
                <div
                    class="w-48 h-48 mx-auto bg-white border-4 border-black shadow-[4px_4px_0px_0px_#000] flex items-center justify-center">
                    <i data-lucide="qr-code" class="w-32 h-32"></i>
                </div>
                <div class="text-xs font-black uppercase">Scan QRIS rainbowy</div>
                <p class="text-xs font-bold text-neutral-600">
                    Total yang harus dibayar:<br>
                    <span class="text-base font-black text-black">
                        Rp {{ number_format($pendingQrisOrder['total'], 0, ',', '.') }}
                    </span>
                </p>
            </div>

            <div class="w-full space-y-2 pt-2">
                <x-ui.button variant="success" class="w-full" wire:click="confirmQrisPaid">
                    <i data-lucide="check-circle-2" class="w-4 h-4"></i>
                    <span wire:loading.remove wire:target="confirmQrisPaid">Saya Sudah Bayar</span>
                    <span wire:loading wire:target="confirmQrisPaid">Memverifikasi...</span>
                </x-ui.button>

                <x-ui.button variant="secondary" size="sm" class="w-full" wire:click="closeQrisView">
                    Bayar Nanti (Tutup)
                </x-ui.button>
            </div>
        </div>
        @else
        {{-- Tampilan Keranjang & Form Checkout --}}
        <div class="flex-1 overflow-y-auto p-4 space-y-3">
            @forelse ($items as $item)
            <div wire:key="cart-item-{{ $item['id'] }}"
                class="border-2 border-black p-3 flex items-center justify-between gap-2 shadow-[3px_3px_0px_0px_#000]">
                <div class="min-w-0">
                    <div class="font-black text-sm truncate">{{ $item['name'] }}</div>
                    <div class="text-xs font-bold">Rp {{ number_format($item['price'], 0, ',', '.') }}</div>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" wire:click="updateQty({{ $item['id'] }}, -1)"
                        class="w-7 h-7 bg-white border-2 border-black font-black cursor-pointer">-</button>
                    <span class="w-6 text-center font-black text-sm">{{ $item['qty'] }}</span>
                    <button type="button" wire:click="updateQty({{ $item['id'] }}, 1)"
                        class="w-7 h-7 bg-[#FACC15] border-2 border-black font-black cursor-pointer">+</button>
                    <x-ui.button variant="danger" size="sm" wire:click="removeItem({{ $item['id'] }})">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                    </x-ui.button>
                </div>
            </div>
            @empty
            <div class="text-center py-10 font-bold text-neutral-500">Keranjang masih kosong.</div>
            @endforelse
        </div>

        @if (count($items) > 0)
        <form wire:submit="checkout" class="p-4 border-t-4 border-black space-y-3 bg-[#FFFBEB]">
            <div class="space-y-1">
                <x-ui.input label="Nama Lengkap" wire:model="customerName" placeholder="Budi Santoso" />
                @error('customerName') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>
            <div class="space-y-1">
                <x-ui.input label="No. WhatsApp" wire:model="customerPhone" placeholder="081234567890" />
                @error('customerPhone') <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p> @enderror
            </div>

            {{-- Pilihan Metode Pembayaran --}}
            <div class="space-y-1.5">
                <label class="block text-xs font-black uppercase">Metode Pembayaran</label>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" wire:click="$set('paymentMethod', 'TUNAI')"
                        class="px-3 py-2 text-xs font-black uppercase border-2 border-black flex items-center justify-center gap-1.5 transition cursor-pointer {{ $paymentMethod === 'TUNAI' ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-white text-black shadow-[3px_3px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                        <i data-lucide="banknote" class="w-4 h-4"></i> Tunai
                    </button>
                    <button type="button" wire:click="$set('paymentMethod', 'QRIS')"
                        class="px-3 py-2 text-xs font-black uppercase border-2 border-black flex items-center justify-center gap-1.5 transition cursor-pointer {{ $paymentMethod === 'QRIS' ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-white text-black shadow-[3px_3px_0px_0px_#000] hover:bg-[#60A5FA]' }}">
                        <i data-lucide="qr-code" class="w-4 h-4"></i> QRIS
                    </button>
                </div>
            </div>

            <div class="flex justify-between font-black text-lg pt-2 border-t-2 border-dashed border-black">
                <span>Total</span>
                <span>Rp {{ number_format($this->total, 0, ',', '.') }}</span>
            </div>

            <x-ui.button type="submit" variant="success" class="w-full">
                <span wire:loading.remove wire:target="checkout">
                    {{ $paymentMethod === 'QRIS' ? 'Checkout & Tampilkan QRIS' : 'Checkout (Bayar Tunai di Kasir)' }}
                </span>
                <span wire:loading wire:target="checkout">Menyimpan Pesanan...</span>
            </x-ui.button>
        </form>
        @endif
        @endif
    </div>
</div>
