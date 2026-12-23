<?php

    use Livewire\Attributes\Computed;
    use Livewire\Component;

    new class extends Component {
        public ?array $order = null;
        public int|string|null $cashReceived = 0;

        protected $listeners = ['open-payment' => 'loadOrder'];

        public function loadOrder(array $order): void
        {
            $this->resetErrorBag();
            $this->order = $order;
            $this->cashReceived = $order['total'];
            $this->dispatch('open-modal', name: 'payment-modal');
        }

        public function updatedCashReceived(): void
        {
            $this->resetErrorBag('cashReceived');
        }

        public function setCash(int $amount): void
        {
            $this->cashReceived = $amount;
            $this->resetErrorBag('cashReceived');
        }

        public function confirmPayment(): void
        {
            $this->resetErrorBag();

            $received = (int) ($this->cashReceived ?: 0);
            $total = (int) ($this->order['total'] ?? 0);

            if ($received < $total) {
                $kurang = number_format($total - $received, 0, ',', '.');
                $this->addError('cashReceived', "Uang yang diterima masih kurang Rp {$kurang}.");
                return;
            }

            $this->dispatch(
                'payment-confirmed',
                code: $this->order['code'],
                method: 'TUNAI',
                cashReceived: $received
            );
            $this->dispatch('close-modal', name: 'payment-modal');
            $this->dispatch('toast', message: 'Pembayaran tunai berhasil dikonfirmasi!');
        }

        #[Computed]
        public function change(): int
        {
            $received = (int) ($this->cashReceived ?: 0);
            return max(0, $received - ($this->order['total'] ?? 0));
        }

        #[Computed]
        public function isCashInsufficient(): bool
        {
            if (! $this->order) {
                return false;
            }

            return (int) ($this->cashReceived ?: 0) < (int) $this->order['total'];
        }
    };
?>

<x-ui.modal name="payment-modal" title="Proses Pembayaran Tunai">
    @if ($order)
    <div class="space-y-4">
        <div class="p-3 bg-[#FFFBEB] border-2 border-black flex justify-between font-black">
            <span>{{ $order['code'] }} — {{ $order['customer'] }}</span>
            <span>Rp {{ number_format($order['total'], 0, ',', '.') }}</span>
        </div>

        <div class="space-y-2">
            <x-ui.input label="Uang Diterima (Rp)" type="number" wire:model.live="cashReceived" />

            <div class="grid grid-cols-4 gap-2">
                <button type="button" wire:click="setCash({{ (int) $order['total'] }})"
                    class="px-2 py-1.5 text-xs font-black border-2 border-black transition cursor-pointer {{ (int) ($cashReceived ?: 0) === (int) $order['total'] ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-[#FFFBEB] text-black shadow-[2px_2px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                    Uang Pas
                </button>
                @foreach ([50000 => '50rb', 100000 => '100rb', 200000 => '200rb'] as $val => $label)
                <button type="button" wire:click="setCash({{ $val }})"
                    class="px-2 py-1.5 text-xs font-black border-2 border-black transition cursor-pointer {{ (int) ($cashReceived ?: 0) === $val ? 'bg-black text-white shadow-none translate-x-[2px] translate-y-[2px]' : 'bg-white text-black shadow-[2px_2px_0px_0px_#000] hover:bg-[#FACC15]' }}">
                    {{ $label }}
                </button>
                @endforeach
            </div>

            @error('cashReceived')
            <p class="text-xs font-black text-[#EF4444]">{{ $message }}</p>
            @enderror
        </div>

        @if ($this->isCashInsufficient)
        <div class="p-3 bg-[#EF4444] text-white border-2 border-black font-black flex justify-between">
            <span>Kurang</span>
            <span>Rp {{ number_format((int) $order['total'] - (int) ($cashReceived ?: 0), 0, ',', '.') }}</span>
        </div>
        @else
        <div class="p-3 bg-[#4ADE80] border-2 border-black font-black flex justify-between">
            <span>Kembalian</span>
            <span>Rp {{ number_format($this->change, 0, ',', '.') }}</span>
        </div>
        @endif

        <x-ui.button variant="success"
            class="w-full disabled:opacity-50 disabled:cursor-not-allowed disabled:active:translate-x-0 disabled:active:translate-y-0 disabled:active:shadow-[4px_4px_0px_0px_#000]"
            wire:click="confirmPayment" :disabled="$this->isCashInsufficient">
            Konfirmasi Lunas (Tunai)
        </x-ui.button>
    </div>
    @endif
</x-ui.modal>
