<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'rainbowy — Toko Kue Neo-Brutalism' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    @livewireStyles
</head>

<body class="bg-[#FFE4EC] text-black antialiased pb-20 md:pb-0 min-h-screen flex flex-col">
        <x-customer.navbar />

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 py-6">
            {{ $slot }}
        </main>

        <x-customer.bottom-nav />
        <livewire:customer.cart-drawer />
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
