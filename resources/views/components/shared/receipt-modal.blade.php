<?php
    use Livewire\Component;

    new class extends Component {
        public ?array $order = null;

        protected $listeners = ['open-receipt' => 'loadOrder'];

        public function loadOrder(array $order): void
        {
            $this->order = $order;
            $this->dispatch('open-modal', name: 'receipt-modal');
        }
    };
?>

<x-ui.modal name="receipt-modal" title="Struk Transaksi">
    @if ($order)
        <div class="font-mono text-sm space-y-3 border-2 border-dashed border-black p-4 bg-[#FFFBEB]">
                <div class="text-center border-b-2 border-dashed border-black pb-2">
                    <div class="font-black text-lg">RAINBOWY BAKERY</div>
                    <div>Invoice: {{ $order['code'] }}</div>
                </div>
                <div class="space-y-1">
                    <div>Pelanggan: <strong>{{ $order['customer'] }}</strong></div>
                    <div>Metode: <strong>{{ $order['payment_method'] }}</strong></div>
                    <div>Status: <strong>{{ $order['status'] }}</strong></div>
                </div>
                <div class="border-t-2 border-dashed border-black pt-2 flex justify-between font-black text-base">
                    <span>TOTAL</span>
                    <span>Rp {{ number_format($order['total'], 0, ',', '.') }}</span>
                </div>
            </div>
            <div class="mt-4 flex justify-end gap-2">
                <x-ui.button variant="secondary" onclick="window.print()">
                    <i data-lucide="printer" class="w-4 h-4"></i> Cetak
                </x-ui.button>
            </div>
    @endif
</x-ui.modal>
