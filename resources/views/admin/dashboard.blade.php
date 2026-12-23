<?php

    use App\Models\Order;
    use App\Models\OrderItem;
    use Livewire\Attributes\Computed;
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts::admin')] class extends Component {
        /** @var string $period */
        public string $period = '7';

        public function updatedPeriod(): void
        {
            $this->dispatch('charts-updated',
                revenue: $this->revenueChartData,
                category: $this->categoryChartData,
            );
        }

        #[Computed]
        public function startDate()
        {
            return now()->subDays((int) $this->period - 1)->startOfDay();
        }

        #[Computed]
        public function kpi(): array
        {
            $orders = Order::where('created_at', '>=', $this->startDate)
                ->where('status', '!=', 'Dibatalkan')
                ->get();

            $paid = $orders->whereNotNull('payment_method');
            $totalRevenue = $paid->sum('total');
            $totalOrders = $orders->count();
            $paidCount = $paid->count();

            return [
                'revenue' => $totalRevenue,
                'orders' => $totalOrders,
                'avg_order' => $paidCount > 0 ? (int) round($totalRevenue / $paidCount) : 0,
                'customers' => $orders->pluck('customer_phone')->filter()->unique()->count(),
            ];
        }

        #[Computed]
        public function revenueChartData(): array
        {
            $days = (int) $this->period;
            $labels = [];
            $values = [];

            $grouped = Order::where('created_at', '>=', $this->startDate)
                ->whereNotNull('payment_method')
                ->selectRaw('DATE(created_at) as date, SUM(total) as sum_total')
                ->groupBy('date')
                ->pluck('sum_total', 'date');

            for ($i = $days - 1; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $key = $date->format('Y-m-d');
                $labels[] = $days === 7 ? $date->translatedFormat('D') : $date->format('d/m');
                $values[] = (int) round(($grouped[$key] ?? 0) / 1000); // dalam ribu Rupiah
            }

            return ['labels' => $labels, 'values' => $values];
        }

        #[Computed]
        public function categoryChartData(): array
        {
            $rows = OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->where('orders.created_at', '>=', $this->startDate)
                ->where('orders.status', '!=', 'Dibatalkan')
                ->selectRaw("COALESCE(products.category, 'Lainnya') as category, SUM(order_items.qty) as total_qty")
                ->groupBy('category')
                ->orderByDesc('total_qty')
                ->get();

            return [
                'labels' => $rows->pluck('category')->values()->all(),
                'values' => $rows->pluck('total_qty')->map(fn ($v) => (int) $v)->values()->all(),
            ];
        }

        #[Computed]
        public function topProducts()
        {
            return OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->where('orders.created_at', '>=', $this->startDate)
                ->where('orders.status', '!=', 'Dibatalkan')
                ->selectRaw("order_items.product_name, COALESCE(products.category, 'Lainnya') as category, SUM(order_items.qty) as sold, SUM(order_items.subtotal) as revenue")
                ->groupBy('order_items.product_name', 'category')
                ->orderByDesc('sold')
                ->limit(5)
                ->get();
        }
    };
?>

<div class="space-y-6">
    {{-- Header & Filter Periode --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-black uppercase">Analisis Penjualan</h2>
            <p class="text-xs font-bold text-neutral-600">Ringkasan performa toko rainbowy langsung dari database.</p>
        </div>
        <div class="flex gap-2">
            <x-ui.button :variant="$period === '7' ? 'warning' : 'secondary'" size="sm"
                wire:click="$set('period', '7')">
                7 Hari Terakhir
            </x-ui.button>
            <x-ui.button :variant="$period === '30' ? 'warning' : 'secondary'" size="sm"
                wire:click="$set('period', '30')">
                30 Hari Terakhir
            </x-ui.button>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <x-ui.card bg="bg-[#FACC15]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Total Omzet</span>
                <i data-lucide="banknote" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-black mt-1">Rp {{ number_format($this->kpi['revenue'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-bold mt-1">{{ $period }} hari terakhir (lunas)</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#4ADE80]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Total Transaksi</span>
                <i data-lucide="shopping-bag" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-black mt-1">{{ $this->kpi['orders'] }}</div>
            <div class="text-[11px] font-bold mt-1">Pesanan aktif & selesai</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#60A5FA]" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Rata-rata Keranjang</span>
                <i data-lucide="trending-up" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-black mt-1">Rp {{ number_format($this->kpi['avg_order'], 0, ',', '.') }}</div>
            <div class="text-[11px] font-bold mt-1">Per transaksi lunas</div>
        </x-ui.card>

        <x-ui.card bg="bg-[#FF66B2] text-white" class="!p-4">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black uppercase">Pelanggan Unik</span>
                <i data-lucide="users" class="w-4 h-4"></i>
            </div>
            <div class="text-2xl font-black mt-1">{{ $this->kpi['customers'] }}</div>
            <div class="text-[11px] font-bold mt-1">Berdasarkan nomor WA</div>
        </x-ui.card>
    </div>

    {{-- Grafik Pendapatan & Doughnut Kategori --}}
    <div class="grid lg:grid-cols-3 gap-6" wire:ignore x-data="{
        revChart: null,
        catChart: null,
        init() {
            this.renderCharts(@js($this->revenueChartData), @js($this->categoryChartData));
            window.addEventListener('charts-updated', (e) => {
                this.renderCharts(e.detail.revenue, e.detail.category);
            });
        },
        renderCharts(revenue, category) {
            if (this.revChart) this.revChart.destroy();
            if (this.catChart) this.catChart.destroy();

            this.revChart = new Chart(this.$refs.revenueChart, {
                type: 'bar',
                data: {
                    labels: revenue.labels,
                    datasets: [{
                            label: 'Omzet (Ribu Rp)',
                            data: revenue.values,
                            backgroundColor: '#FF66B2',
                            borderColor: '#000000',
                            borderWidth: 2
                        }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#e5e5e5' } },
                        x: { grid: { display: false } }
                    }
                }
            });

            const hasCatData = category.labels.length > 0;
            this.catChart = new Chart(this.$refs.categoryChart, {
                type: 'doughnut',
                data: {
                    labels: hasCatData ? category.labels : ['Belum Ada Data'],
                    datasets: [{
                            data: hasCatData ? category.values : [1],
                            backgroundColor: hasCatData ? ['#FF66B2', '#FACC15', '#60A5FA', '#4ADE80'] : ['#e5e5e5'],
                            borderColor: '#000000',
                            borderWidth: 2
                        }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { weight: 'bold' } } }
                    }
                }
            });
        }
    }">
        <x-ui.card class="lg:col-span-2">
            <h3 class="font-black text-base uppercase mb-4">Tren Pendapatan (Ribu Rp)</h3>
            <canvas x-ref="revenueChart" class="max-h-64"></canvas>
        </x-ui.card>

        <x-ui.card>
            <h3 class="font-black text-base uppercase mb-4">Kategori Terlaris</h3>
            <canvas x-ref="categoryChart" class="max-h-64"></canvas>
        </x-ui.card>
    </div>

    {{-- Top 5 Kue Terlaris --}}
    <x-ui.card>
        <h3 class="font-black text-base uppercase mb-4">Top 5 Kue Paling Laris</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#FACC15] border-2 border-black font-black uppercase text-xs">
                    <tr>
                        <th class="p-3">#</th>
                        <th class="p-3">Nama Kue</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Terjual</th>
                        <th class="p-3 text-right">Total Omzet</th>
                    </tr>
                </thead>
                <tbody class="divide-y-2 divide-black font-bold border-x-2 border-b-2 border-black">
                    @forelse ($this->topProducts as $idx => $item)
                    <tr class="hover:bg-[#FFFBEB]">
                        <td class="p-3 font-black">{{ $idx + 1 }}</td>
                        <td class="p-3 font-black">{{ $item->product_name }}</td>
                        <td class="p-3"><x-ui.badge color="blue">{{ $item->category }}</x-ui.badge></td>
                        <td class="p-3">{{ $item->sold }} pcs</td>
                        <td class="p-3 text-right font-black">Rp {{ number_format($item->revenue, 0, ',', '.') }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-neutral-500">Belum ada data penjualan pada periode
                            ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
