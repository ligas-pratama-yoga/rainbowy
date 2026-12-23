<x-ui.card>
    <h3 class="font-black text-base uppercase mb-4">Grafik Pendapatan 7 Hari Terakhir</h3>
    <div wire:ignore x-data="{
        init() {
            new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
                    datasets: [{
                            label: 'Omzet (Ribu Rp)',
                            data: [1200, 1900, 1500, 2400, 3100, 4200, 3800],
                            backgroundColor: '#FF66B2',
                            borderColor: '#000',
                            borderWidth: 2
                        }]
                },
                options: { responsive: true, plugins: { legend: { display: false } } }
            });
        }
    }">
        <canvas x-ref="canvas" class="max-h-64"></canvas>
    </div>
</x-ui.card>
