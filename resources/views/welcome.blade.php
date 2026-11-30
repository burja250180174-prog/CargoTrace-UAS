<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CargoTrace — Global Shipment Visibility &amp; Tracking Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#0B1220] text-[#F8FAFC] antialiased">
    <header class="border-b border-slate-800/80 bg-[#111C2E]/90 backdrop-blur-xs">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#2563EB] text-white">
                    <x-icon name="tracking" class="w-5 h-5" />
                </div>
                <div>
                    <span class="block text-base font-semibold tracking-tight text-slate-50">CargoTrace</span>
                    <span class="block text-[11px] font-medium text-sky-400">Platform Logistik SaaS</span>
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
                    <a href="{{ route('register') }}" class="ct-btn-primary text-xs sm:text-sm">Buat Akun</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:py-20">
        <div class="grid items-center gap-10 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/25 bg-sky-400/10 px-3 py-1 text-xs font-medium text-sky-400">
                    <x-icon name="shield" class="w-3.5 h-3.5" />
                    Global Shipment Visibility &amp; Tracking Platform
                </span>

                <h1 class="mt-5 text-3xl font-semibold tracking-tight text-slate-50 sm:text-5xl sm:leading-[1.12]">
                    Visibilitas terpadu untuk setiap tahapan, pengangkut, dan rute pengiriman.
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-relaxed text-slate-400">
                    CargoTrace menghadirkan pengawasan operasional secara waktu nyata bagi administrator, operator logistik, dan pelanggan—menggabungkan pelacakan siklus hidup pengiriman, deteksi keterlambatan ETA deterministik, manajemen kendala, serta pemetaan rute interaktif.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="ct-btn-primary">
                            <span>Buka Ruang Kerja {{ auth()->user()->roleLabel() }}</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="ct-btn-primary">
                            <span>Masuk ke Platform</span>
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                        <a href="{{ route('register') }}" class="ct-btn-secondary">
                            <span>Daftar Portal Pelanggan</span>
                        </a>
                    @endauth
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="ct-surface-card p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-800 pb-4">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Arsitektur Platform</p>
                            <h2 class="mt-1 text-base font-semibold text-slate-100">Ruang Kerja Berbasis Peran</h2>
                        </div>
                        <x-status-badge variant="success" label="Sistem Aktif" />
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="rounded-lg border border-slate-800 bg-[#0B1220] p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-slate-100">Administrator</span>
                                <x-status-badge variant="admin" label="Kontrol Penuh" />
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Analitik sistem, kontrol akses pengguna &amp; peran, data armada pengangkut, lokasi, dan log audit.</p>
                        </div>

                        <div class="rounded-lg border border-slate-800 bg-[#0B1220] p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-slate-100">Operator Logistik</span>
                                <x-status-badge variant="operator" label="Operasional" />
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Koordinasi pengiriman, transisi status siklus hidup, kejadian pelacakan, serta penyelesaian kendala.</p>
                        </div>

                        <div class="rounded-lg border border-slate-800 bg-[#0B1220] p-3.5">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-slate-100">Pelanggan</span>
                                <x-status-badge variant="customer" label="Akses Terisolasi" />
                            </div>
                            <p class="mt-1 text-xs text-slate-400">Portal pelacakan khusus yang hanya menampilkan data pengiriman milik organisasi Anda.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
