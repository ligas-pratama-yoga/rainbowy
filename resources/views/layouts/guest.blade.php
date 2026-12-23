<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'rainbowy — Masuk / Daftar' }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-[#FFFBEB] text-black antialiased min-h-screen flex items-center justify-center p-4">
        <main class="w-full max-w-md">
            {{ $slot }}
        </main>

        {{-- Toast Notifikasi --}}
        <x-shared.toast />

        <script>
            document.addEventListener('livewire:navigated', () => {
                if (window.lucide) lucide.createIcons();
            });
            document.addEventListener('DOMContentLoaded', () => {
                if (window.lucide) lucide.createIcons();
            });
        </script>
    </body>

</html>
