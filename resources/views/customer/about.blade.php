<?php
    use Livewire\Attributes\Layout;
    use Livewire\Component;

    new #[Layout('layouts.app')] class extends Component {};
?>

<x-ui.card bg="bg-white" class="max-w-3xl mx-auto space-y-4">
    <x-ui.badge color="pink">Tentang rainbowy</x-ui.badge>
    <h1 class="text-3xl font-black uppercase">Manis, Cerah, & Dipanggang Setiap Hari</h1>
    <p class="font-bold leading-relaxed">
        <strong>rainbowy</strong> hadir untuk menghadirkan rainbow roll cake berkualitas tinggi dengan tekstur super
        lembut dan krim ringan yang pas di lidah. Semua pesanan dibuat segar sesuai antrean harian.
    </p>
    <div class="grid sm:grid-cols-2 gap-4 pt-4">
        <div class="p-4 border-2 border-black bg-[#FACC15] font-black">
                <div>Jam Operasional</div>
                <div class="text-sm font-bold">Setiap Hari, 08:00 - 21:00 WIB</div>
            </div>
            <div class="p-4 border-2 border-black bg-[#4ADE80] font-black">
                    <div>Kontak WhatsApp</div>
                    <div class="text-sm font-bold">0812-3456-7890</div>
                </div>
    </div>
</x-ui.card>
