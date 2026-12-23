<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'rainbowy KASIR' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    @livewireStyles
</head>

<body class="bg-[#F0FDF4] text-black antialiased min-h-screen flex flex-col">
        <header class="bg-[#FACC15] border-b-4 border-black px-6 py-3 flex items-center justify-between sticky top-0 z-30">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 bg-white border-2 border-black shadow-[2px_2px_0px_0px_#000] flex items-center justify-center">
                        <i data-lucide="store" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <div class="font-black text-lg leading-none uppercase">rainbowy KASIR</div>
                        <div class="text-xs font-bold">Mode Operasional POS</div>
                    </div>
                </div>

                <nav class="hidden md:flex items-center gap-2 font-black text-xs uppercase">
                    <a href="{{ route('cashier.dashboard') }}" wire:navigate
                        class="px-3 py-1.5 border-2 border-black {{ request()->routeIs('cashier.dashboard') ? 'bg-black text-white' : 'bg-white shadow-[2px_2px_0px_0px_#000]' }}">
                        Antrean
                    </a>
                    <a href="{{ route('cashier.history') }}" wire:navigate
                        class="px-3 py-1.5 border-2 border-black {{ request()->routeIs('cashier.history') ? 'bg-black text-white' : 'bg-white shadow-[2px_2px_0px_0px_#000]' }}">
                        Riwayat Selesai
                    </a>
                    <a href="{{ route('cashier.shift') }}" wire:navigate
                        class="px-3 py-1.5 border-2 border-black {{ request()->routeIs('cashier.shift') ? 'bg-black text-white' : 'bg-white shadow-[2px_2px_0px_0px_#000]' }}">
                        Ringkasan Shift
                    </a>
                </nav>
                <div class="flex items-center gap-2">
                    <a href="{{ route('customer.home') }}" wire:navigate
                        class="px-3 py-1.5 bg-white border-2 border-black font-bold text-sm shadow-[3px_3px_0px_0px_#000] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none transition">
                        Lihat Toko
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-ui.button type="submit" variant="danger" size="sm">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                            Logout
                        </x-ui.button>
                    </form>
                </div>

            </header>

            <main class="flex-1 max-w-7xl w-full mx-auto p-4 md:p-6">
                {{ $slot }}
            </main>

            <x-shared.toast />
            @livewireScripts
            <script>
                document.addEventListener('livewire:navigated', () => lucide.createIcons());
                document.addEventListener('DOMContentLoaded', () => lucide.createIcons());
                document.addEventListener('livewire:initialized', () => {
                    Livewire.hook('morph.updated', () => lucide.createIcons());
                });
            </script>
    </body>

</html>
