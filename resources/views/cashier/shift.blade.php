<?php

    use App\Models\Order;
    use App\Models\Shift;
    use Illuminate\Support\Facades\Auth;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::cashier')] class extends Component {
        public int|string|null $openingCash = 300000;
        public int|string|null $actualCash = 0;

        public function mount(): void
        {
            $this->actualCash = (int) $this->openingCash + $this->shiftStats['cash_sales'];
        }

        #[Computed]
        public function shiftStats(): array
        {
            $paidToday = Order::whereNotNull('payment_method')
                ->whereDate('paid_at', today())
                ->get();

            $cashSales = (int) $paidToday->where('payment_method', 'TUNAI')->sum('total');
            $qrisSales = (int) $paidToday->where('payment_method', 'QRIS')->sum('total');

            return [
                'total_orders' => $paidToday->count(),
                'cash_sales' => $cashSales,
                'qris_sales' => $qrisSales,
                'total_revenue' => $cashSales + $qrisSales,
            ];
        }

        #[Computed]
        public function expectedCash(): int
        {
            return (int) ($this->openingCash ?: 0) + $this->shiftStats['cash_sales'];
        }

        #[Computed]
        public function difference(): int
        {
            return (int) ($this->actualCash ?: 0) - $this->expectedCash;
        }

        #[Computed]
        public function shiftHistory()
        {
            return Shift::with('user')
                ->latest('closed_at')
                ->limit(10)
                ->get();
        }

        public function closeShift(): void
        {
            Shift::create([
                'user_id' => Auth::id(),
                'opening_cash' => (int) ($this->openingCash ?: 0),
                'cash_sales' => $this->shiftStats['cash_sales'],
                'qris_sales' => $this->shiftStats['qris_sales'],
                'total_revenue' => $this->shiftStats['total_revenue'],
                'total_orders' => $this->shiftStats['total_orders'],
                'expected_cash' => $this->expectedCash,
                'actual_cash' => (int) ($this->actualCash ?: 0),
                'difference' => $this->difference,
                'closed_at' => now(),
            ]);

            unset($this->shiftHistory); // refresh computed list
            $this->dispatch('toast', message: 'Laporan tutup shift berhasil disimpan ke database!');
        }
    };
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl md:text-3xl font-black uppercase">Ringkasan Shift Kasir</h1>
            <p class="text-xs font-bold text-neutral-600">
                {{ auth()->user()->name ?? 'Kasir' }} · Rekap Hari Ini ({{ today()->format('d M Y') }})
            </p>
        </div>
        <x-ui.button variant="secondary" size="sm" onclick="window.print()">
            <i data-lucide="printer" class="w-4 h-4"></i>
            Cetak Laporan Shift
        </x-ui.button>
    </div>

    {{-- KPI Utama Shift --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card bg="bg-[#FF66B2] text-white" class="!p-4">
                <div class="text-xs font-black uppercase">Total Omzet Hari Ini</div>
                <div class="text-2xl font-black mt-1">Rp {{ number_format($this->shiftStats['total_revenue'], 0, ',', '.')
                    }}</div>
                <div class="text-[11px] font-bold mt-1">{{ $this->shiftStats['total_orders'] }} transaksi lunas</div>
            </x-ui.card>

            <x-ui.card bg="bg-[#4ADE80]" class="!p-4">
                    <div class="text-xs font-black uppercase">Penjualan Tunai</div>
                    <div class="text-2xl font-black mt-1">Rp {{ number_format($this->shiftStats['cash_sales'], 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] font-bold mt-1">Masuk ke laci kasir</div>
                </x-ui.card>

                <x-ui.card bg="bg-[#60A5FA]" class="!p-4">
                        <div class="text-xs font-black uppercase">Penjualan QRIS</div>
                        <div class="text-2xl font-black mt-1">Rp {{ number_format($this->shiftStats['qris_sales'], 0, ',', '.') }}
                        </div>
                        <div class="text-[11px] font-bold mt-1">Masuk ke rekening toko</div>
                    </x-ui.card>

                    <x-ui.card bg="bg-[#FACC15]" class="!p-4">
                            <div class="text-xs font-black uppercase">Modal Awal Kas</div>
                            <div class="text-2xl font-black mt-1">Rp {{ number_format((int) ($openingCash ?: 0), 0, ',', '.') }}</div>
                            <div class="text-[11px] font-bold mt-1">Uang kembalian awal</div>
                        </x-ui.card>
    </div>

    {{-- Rekonsiliasi Uang Fisik di Laci --}}
    <div class="grid lg:grid-cols-2 gap-6">
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-black uppercase border-b-2 border-black pb-2">Rekonsiliasi Laci Kas (Tunai)</h2>

            <x-ui.input label="Modal Awal Kas (Rp)" type="number" wire:model.live="openingCash" />

            <div class="space-y-2 text-sm font-bold pt-1">
                <div class="flex justify-between">
                    <span>Modal Awal</span>
                    <span>Rp {{ number_format((int) ($openingCash ?: 0), 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Penjualan Tunai</span>
                    <span>+ Rp {{ number_format($this->shiftStats['cash_sales'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t-2 border-dashed border-black pt-2 text-base font-black">
                    <span>Seharusnya di Laci</span>
                    <span>Rp {{ number_format($this->expectedCash, 0, ',', '.') }}</span>
                </div>
            </div>

            <x-ui.input label="Uang Fisik Aktual di Laci (Rp)" type="number" wire:model.live="actualCash" />

            @php
                $diffColor = $this->difference === 0 ? 'bg-[#4ADE80]' : ($this->difference > 0 ? 'bg-[#60A5FA]' :
                'bg-[#EF4444] text-white');
                $diffLabel = $this->difference === 0 ? 'PAS / SEIMBANG' : ($this->difference > 0 ? 'LEBIH' : 'KURANG');
            @endphp

            <div class="p-3 border-2 border-black font-black flex items-center justify-between {{ $diffColor }}">
                <span class="text-xs uppercase">Selisih Kas ({{ $diffLabel }})</span>
                <span class="text-lg">
                    {{ $this->difference >= 0 ? '+' : '-' }} Rp {{ number_format(abs($this->difference), 0, ',', '.') }}
                </span>
            </div>

            <x-ui.button variant="warning" class="w-full" wire:click="closeShift"
                wire:confirm="Simpan laporan tutup shift hari ini ke database?">
                <i data-lucide="lock" class="w-4 h-4"></i>
                Tutup Shift & Simpan Laporan
            </x-ui.button>
        </x-ui.card>

        <x-ui.card bg="bg-[#FFFBEB]" class="space-y-4">
                <h2 class="text-lg font-black uppercase border-b-2 border-black pb-2">Rincian Metode Pembayaran</h2>
                @php
                    $totalRev = $this->shiftStats['total_revenue'];
                    $cashPct = $totalRev > 0 ? round(($this->shiftStats['cash_sales'] / $totalRev) * 100) : 0;
                    $qrisPct = $totalRev > 0 ? (100 - $cashPct) : 0;
                @endphp

                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-xs font-black uppercase mb-1">
                            <span>Tunai</span>
                            <span>{{ $cashPct }}% (Rp {{ number_format($this->shiftStats['cash_sales'], 0, ',', '.')
                            }})</span>
                        </div>
                        <div class="w-full h-5 bg-white border-2 border-black">
                            <div class="h-full bg-[#4ADE80] border-r-2 border-black" style="width: {{ $cashPct }}%"></div>
                        </div>
                    </div>

                    <div>
                        <div class="flex justify-between text-xs font-black uppercase mb-1">
                            <span>QRIS (Non-Tunai)</span>
                            <span>{{ $qrisPct }}% (Rp {{ number_format($this->shiftStats['qris_sales'], 0, ',', '.')
                            }})</span>
                        </div>
                        <div class="w-full h-5 bg-white border-2 border-black">
                            <div class="h-full bg-[#60A5FA] border-r-2 border-black" style="width: {{ $qrisPct }}%"></div>
                        </div>
                    </div>
                </div>
            </x-ui.card>
    </div>

    {{-- Riwayat Tutup Shift Terbaru --}}
    <x-ui.card class="space-y-4">
        <h2 class="text-lg font-black uppercase border-b-2 border-black pb-2">Riwayat Tutup Shift Terbaru</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FACC15] border-2 border-black font-black uppercase text-xs">
                        <tr>
                            <th class="p-3">Waktu Tutup</th>
                            <th class="p-3">Kasir</th>
                            <th class="p-3">Transaksi</th>
                            <th class="p-3">Total Omzet</th>
                            <th class="p-3">Aktual di Laci</th>
                            <th class="p-3">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y-2 divide-black font-bold border-x-2 border-b-2 border-black">
                        @forelse ($this->shiftHistory as $shift)
                            @php
                                $sColor = $shift->difference === 0 ? 'green' : ($shift->difference > 0 ? 'blue' : 'red');
                            @endphp
                            <tr wire:key="shift-{{ $shift->id }}" class="hover:bg-[#FFFBEB]">
                                    <td class="p-3 text-xs whitespace-nowrap">{{ $shift->closed_at->format('d M Y · H:i') }}</td>
                                    <td class="p-3">{{ $shift->user?->name ?? '-' }}</td>
                                    <td class="p-3">{{ $shift->total_orders }}x</td>
                                    <td class="p-3 font-black">Rp {{ number_format($shift->total_revenue, 0, ',', '.') }}</td>
                                    <td class="p-3">Rp {{ number_format($shift->actual_cash, 0, ',', '.') }}</td>
                                    <td class="p-3">
                                        <x-ui.badge :color="$sColor">
                                            {{ $shift->difference >= 0 ? '+' : '-' }} Rp {{ number_format(abs($shift->difference),
                                            0, ',', '.') }}
                                        </x-ui.badge>
                                    </td>
                                </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-neutral-500">Belum ada riwayat tutup shift
                                    tersimpan.</td>
                            </tr>
                        @endforelse
                    </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
