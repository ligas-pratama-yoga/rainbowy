<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'rainbowy ADMIN' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    @livewireStyles
</head>

<body class="bg-[#FFFBEB] text-black antialiased min-h-screen flex">
        <x-admin.sidebar />

        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-white border-b-4 border-black px-6 py-4 flex items-center justify-between">
                <h1 class="text-xl font-black uppercase tracking-tight">{{ $header ?? 'Admin Dashboard' }}</h1>
                <div class="flex items-center gap-3">
                    <span
                        class="px-3 py-1 bg-[#FF66B2] text-white font-bold text-xs border-2 border-black shadow-[2px_2px_0px_0px_#000]">
                        ADMIN
                    </span>
                </div>
            </header>

            <main class="flex-1 p-6 overflow-x-auto">
                {{ $slot }}
            </main>
        </div>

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
