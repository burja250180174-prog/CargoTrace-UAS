<x-app-layout
    title="Portal Pelanggan"
    page-title="Portal Visibilitas Pelanggan"
    search-placeholder="Masukkan nomor pelacakan (cth. CT-2026-...)..."
    :search-value="$trackingQuery"
>
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-status-badge variant="customer" label="Akun Pelanggan" />
                    @if ($user->company_name)
                        <span class="text-xs text-slate-400">{{ $user->company_name }}</span>
                    @endif
                </div>
                <h2 class="mt-2 text-xl font-semibold text-slate-50">Selamat datang, {{ $user->name }}</h2>
                <p class="mt-1 text-sm text-slate-400">Pantau pengiriman, estimasi kedatangan (ETA), peta rute, dan notifikasi pengiriman Anda.</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('shipments.index') }}" class="ct-btn-primary text-xs">Pengiriman Saya</a>
                <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs">Kendala ({{ $stats['open_exceptions'] }})</a>
                <a href="{{ route('notifications.index') }}" class="ct-btn-secondary text-xs">Notifikasi ({{ $unreadNotificationsCount }})</a>
            </div>
        </div>

        {{-- Date Filter Toolbar --}}
        <x-dashboard-filter-bar :action="route('customer.dashboard')" :filter="$filter" :search="$trackingQuery" />

        {{-- Customer Scoped KPI Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card title="Total Pengiriman Saya" :value="$stats['total_shipments']" subtitle="Tercatat pada akun Anda" icon="package" accent="blue" />
            <x-stat-card title="Dalam Perjalanan" :value="$stats['in_transit']" subtitle="Pengiriman aktif" icon="tracking" accent="cyan" />
            <x-stat-card title="Terkirim" :value="$stats['delivered']" subtitle="Pengiriman selesai" icon="check" accent="success" />
            <x-stat-card title="Terlambat" :value="$stats['delayed']" :subtitle="'Rasio keterlambatan ' . $stats['delay_rate'] . '%'" icon="clock" accent="warning" />
            <x-stat-card title="Kendala Terbuka" :value="$stats['open_exceptions']" :subtitle="'Rasio kendala ' . $stats['exception_rate'] . '%'" icon="exceptions" accent="danger" />
        </div>

        {{-- Quick Track Search --}}
        <section id="quick-track" class="ct-surface-card p-6">
            <h3 class="text-base font-semibold text-slate-100">Lacak Pengiriman Berdasarkan Nomor</h3>
            <form method="GET" action="{{ route('customer.dashboard') }}" class="mt-3 flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="search" class="w-4 h-4" />
                    </span>
                    <input type="search" name="q" value="{{ $trackingQuery }}" placeholder="Masukkan nomor pengiriman CargoTrace..." class="ct-input pl-9">
                </div>
                <button type="submit" class="ct-btn-primary shrink-0">Cari Pengiriman</button>
            </form>
        </section>

        {{-- Scoped Chart.js Analytics --}}
        <x-dashboard-charts :charts="$charts" :kpis="$stats" :show-carrier="false" />

        {{-- Recent Tracking Activities & Recent Shipment Notifications --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <section class="ct-surface-card p-5 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Aktivitas Pelacakan Terbaru</h3>
                    <a href="{{ route('shipments.index') }}" class="text-xs text-sky-400 hover:underline">Pengiriman Saya</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                    @forelse ($recentActivities as $activity)
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-[#0B1220] p-3 border border-slate-800">
                            <div>
                                <a href="{{ route('shipments.tracking.index', $activity->shipment_id) }}" class="font-semibold text-sky-400 hover:underline">
                                    {{ $activity->shipment->shipment_number }}
                                </a>
                                <span class="mx-1 text-slate-500">·</span>
                                <span class="text-slate-200">{{ $activity->statusLabel() }}</span>
                                <p class="mt-0.5 text-slate-400">{{ $activity->resolvedLocationName() ?? 'Titik Periksa' }} — {{ $activity->description }}</p>
                            </div>
                            <span class="shrink-0 text-[10px] text-slate-500">{{ $activity->occurred_at->translatedFormat('d M, H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada aktivitas pelacakan tercatat.</p>
                    @endforelse
                </div>
            </section>

            <section class="ct-surface-card p-5 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Notifikasi Pengiriman Terbaru</h3>
                    <a href="{{ route('notifications.index') }}" class="text-xs text-sky-400 hover:underline">Pusat Notifikasi</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                    @forelse ($recentNotifications as $notif)
                        <a href="{{ route('notifications.open', $notif) }}" class="block rounded-lg bg-[#0B1220] p-3 border {{ $notif->is_read ? 'border-slate-800 opacity-80' : 'border-sky-400/35' }} hover:border-sky-400 transition">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5">
                                    <x-status-badge :variant="$notif->badgeVariant()" :label="$notif->typeLabel()" />
                                    @if (! $notif->is_read)
                                        <span class="h-2 w-2 rounded-full bg-[#38BDF8]"></span>
                                    @endif
                                </div>
                                <span class="text-[10px] text-slate-500">{{ $notif->created_at->translatedFormat('d M, H:i') }}</span>
                            </div>
                            <p class="mt-1 font-semibold text-slate-100">{{ $notif->title }}</p>
                            <p class="mt-0.5 text-slate-400">{{ $notif->message }}</p>
                        </a>
                    @empty
                        <p class="text-slate-400">Belum ada notifikasi.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- My Shipments Table --}}
        <section class="ct-surface-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-800 p-5">
                <h3 class="text-base font-semibold text-slate-100">Pengiriman Terbaru Saya</h3>
                <a href="{{ route('shipments.index') }}" class="text-xs font-medium text-sky-400 hover:text-sky-300">Semua Pengiriman Saya</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3">No. Pengiriman</th>
                            <th class="px-5 py-3">Rute</th>
                            <th class="px-5 py-3">Lokasi Saat Ini</th>
                            <th class="px-5 py-3">Estimasi Kedatangan</th>
                            <th class="px-5 py-3">Keterlambatan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($shipments as $shipment)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-semibold"><a href="{{ route('shipments.show', $shipment) }}" class="text-sky-400 hover:underline">{{ $shipment->shipment_number }}</a></td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $shipment->originLocation->city }} → {{ $shipment->destinationLocation->city }}</td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $shipment->latestTrackingEvent?->resolvedLocationName() ?? $shipment->originLocation->location_name }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ ($shipment->estimated_arrival ?? $shipment->expected_arrival)->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($shipment->is_delayed)
                                        <x-status-badge :variant="$shipment->delayBadgeVariant()" :label="$shipment->formattedDelayDuration()" />
                                    @else
                                        <x-status-badge variant="success" label="Sesuai Jadwal" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" /></td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="text-sky-400 hover:underline mr-2">Detail</a>
                                    <a href="{{ route('shipments.tracking.index', $shipment) }}" class="text-slate-300 hover:text-sky-300">Lini Masa</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">Tidak ada pengiriman yang cocok dengan pencarian Anda.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
