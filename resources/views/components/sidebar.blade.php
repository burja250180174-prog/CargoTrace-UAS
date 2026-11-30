@php
    $user = auth()->user();

    $primaryLinks = match ($user->role) {
        \App\Models\User::ROLE_ADMIN => [
            ['label' => 'Dasbor Analitik', 'route' => 'admin.dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('admin.dashboard')],
            ['label' => 'Pengiriman', 'route' => 'shipments.index', 'icon' => 'shipments', 'active' => request()->routeIs('shipments.*')],
            ['label' => 'Pelacakan Pengiriman', 'route' => 'tracking-events.index', 'icon' => 'tracking', 'active' => request()->routeIs('tracking-events.*')],
            ['label' => 'Kendala Pengiriman', 'route' => 'exceptions.index', 'icon' => 'exceptions', 'active' => request()->routeIs('exceptions.*')],
            ['label' => 'Armada Pengangkut', 'route' => 'carriers.index', 'icon' => 'carriers', 'active' => request()->routeIs('carriers.*')],
            ['label' => 'Lokasi', 'route' => 'locations.index', 'icon' => 'locations', 'active' => request()->routeIs('locations.*')],
        ],
        \App\Models\User::ROLE_OPERATOR => [
            ['label' => 'Meja Operasional', 'route' => 'operator.dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('operator.dashboard')],
            ['label' => 'Pengiriman', 'route' => 'shipments.index', 'icon' => 'shipments', 'active' => request()->routeIs('shipments.*')],
            ['label' => 'Pelacakan Pengiriman', 'route' => 'tracking-events.index', 'icon' => 'tracking', 'active' => request()->routeIs('tracking-events.*')],
            ['label' => 'Kendala Pengiriman', 'route' => 'exceptions.index', 'icon' => 'exceptions', 'active' => request()->routeIs('exceptions.*')],
            ['label' => 'Armada Pengangkut', 'route' => 'carriers.index', 'icon' => 'carriers', 'active' => request()->routeIs('carriers.*')],
            ['label' => 'Lokasi', 'route' => 'locations.index', 'icon' => 'locations', 'active' => request()->routeIs('locations.*')],
        ],
        default => [
            ['label' => 'Portal Pelanggan', 'route' => 'customer.dashboard', 'icon' => 'dashboard', 'active' => request()->routeIs('customer.dashboard')],
            ['label' => 'Pengiriman Saya', 'route' => 'shipments.index', 'icon' => 'package', 'active' => request()->routeIs('shipments.*')],
            ['label' => 'Riwayat Pelacakan', 'route' => 'tracking-events.index', 'icon' => 'tracking', 'active' => request()->routeIs('tracking-events.*')],
            ['label' => 'Kendala Pengiriman', 'route' => 'exceptions.index', 'icon' => 'exceptions', 'active' => request()->routeIs('exceptions.*')],
            ['label' => 'Notifikasi', 'route' => 'notifications.index', 'icon' => 'bell', 'active' => request()->routeIs('notifications.*')],
        ],
    };

    $adminLinks = $user->isAdmin() ? [
        ['label' => 'Manajemen Pengguna', 'route' => 'admin.users.index', 'icon' => 'users', 'active' => request()->routeIs('admin.users.*')],
        ['label' => 'Log Audit', 'route' => 'admin.audit-logs.index', 'icon' => 'audit', 'active' => request()->routeIs('admin.audit-logs.*')],
        ['label' => 'Pengaturan Sistem', 'route' => 'admin.settings.edit', 'icon' => 'clock', 'active' => request()->routeIs('admin.settings.*')],
        ['label' => 'Notifikasi', 'route' => 'notifications.index', 'icon' => 'bell', 'active' => request()->routeIs('notifications.*')],
        ['label' => 'Ganti Password', 'route' => 'settings.password.edit', 'icon' => 'lock', 'active' => request()->routeIs('settings.password.*')],
    ] : ($user->isOperator() ? [
        ['label' => 'Notifikasi', 'route' => 'notifications.index', 'icon' => 'bell', 'active' => request()->routeIs('notifications.*')],
        ['label' => 'Ganti Password', 'route' => 'settings.password.edit', 'icon' => 'lock', 'active' => request()->routeIs('settings.password.*')],
    ] : [
        ['label' => 'Ganti Password', 'route' => 'settings.password.edit', 'icon' => 'lock', 'active' => request()->routeIs('settings.password.*')],
    ]);
@endphp

<div id="ct-sidebar-backdrop" class="fixed inset-0 z-40 hidden bg-slate-950/70 backdrop-blur-xs lg:hidden" aria-hidden="true"></div>

<aside id="ct-sidebar" class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-800/80 bg-[#111C2E] transition-transform duration-200 ease-out lg:static lg:translate-x-0">
    <div class="flex h-16 items-center justify-between border-b border-slate-800/80 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#2563EB] text-white shadow-xs">
                <x-icon name="tracking" class="w-5 h-5" />
            </div>
            <div>
                <span class="block text-base font-semibold tracking-tight text-slate-50">CargoTrace</span>
                <span class="block text-[11px] font-medium text-sky-400">Platform Visibilitas</span>
            </div>
        </a>

        <button id="ct-close-sidebar" type="button" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-slate-100 lg:hidden" aria-label="Tutup menu navigasi">
            <x-icon name="close" class="w-5 h-5" />
        </button>
    </div>

    <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-5" aria-label="Navigasi Bilah Samping Utama">
        <div>
            <p class="mb-2.5 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                Operasional
            </p>
            <ul class="space-y-1">
                @foreach ($primaryLinks as $item)
                    @php $isActive = $item['active'] ?? false; @endphp
                    <li>
                        <a href="{{ route($item['route']) }}"
                           class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-[#2563EB]/15 text-sky-400 border border-[#2563EB]/30' : 'text-slate-300 hover:bg-slate-800/60 hover:text-slate-50 border border-transparent' }}">
                            <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        @if (count($adminLinks) > 0)
            <div>
                <p class="mb-2.5 px-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    {{ $user->isAdmin() ? 'Tata Kelola & Sistem' : ($user->isOperator() ? 'Peringatan & Akun' : 'Keamanan Akun') }}
                </p>
                <ul class="space-y-1">
                    @foreach ($adminLinks as $item)
                        @php $isActive = $item['active'] ?? false; @endphp
                        <li>
                            <a href="{{ route($item['route']) }}"
                               class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'bg-[#2563EB]/15 text-sky-400 border border-[#2563EB]/30' : 'text-slate-300 hover:bg-slate-800/60 hover:text-slate-50 border border-transparent' }}">
                                <x-icon :name="$item['icon']" class="w-4 h-4 shrink-0" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </nav>

    <div class="border-t border-slate-800/80 p-4">
        <div class="rounded-lg bg-[#0B1220] p-3 border border-slate-800/80">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#2563EB]/20 text-sm font-semibold text-sky-400 border border-[#2563EB]/30">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium text-slate-100">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $user->roleLabel() }}</p>
                </div>
            </div>
        </div>
    </div>
</aside>
