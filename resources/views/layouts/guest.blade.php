<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name', 'CargoTrace') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B1220] text-[#F8FAFC] antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="border-b border-slate-800/80 bg-[#111C2E]/90 backdrop-blur-xs">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#2563EB] text-white">
                        <x-icon name="tracking" class="w-5 h-5" />
                    </div>
                    <div>
                        <span class="block text-base font-semibold tracking-tight text-slate-50">CargoTrace</span>
                        <span class="block text-[11px] text-slate-400">Global Shipment Visibility</span>
                    </div>
                </a>

                <div class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ct-btn-primary text-xs sm:text-sm">
                            <span>Buka Dasbor</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="ct-btn-secondary text-xs sm:text-sm">Masuk</a>
                        <a href="{{ route('register') }}" class="ct-btn-primary text-xs sm:text-sm">Daftar</a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
            {{ $slot }}
        </main>
    </div>
</body>
</html>
