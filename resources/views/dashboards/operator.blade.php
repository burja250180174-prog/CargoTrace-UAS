<x-app-layout
    title="Dasbor Operator"
    page-title="Meja Operasional Logistik"
    search-placeholder="Cari nomor pengiriman..."
    :search-value="$search"
>
    <div class="space-y-6">
        {{-- Top Banner & Quick Operational Actions --}}
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-status-badge variant="operator" label="Operator Logistik" />
                    <span class="text-xs text-slate-400">
                        Ambang Batas: Rendah ≤ {{ $delayThresholds['low_max_hours'] }} jam · Sedang ≤ {{ $delayThresholds['medium_max_hours'] }} jam
                        · Rasio Terlambat: {{ $stats['delay_rate'] }}%
                    </span>
                </div>
                <h2 class="mt-2 text-xl font-semibold text-slate-50">Koordinasi Pengiriman, Pelacakan &amp; Penanganan Kendala</h2>
                <p class="mt-1 text-sm text-slate-400">Pantau jalur aktif, kelola tahapan pelacakan, dan selesaikan kendala pengiriman.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('shipments.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Buat Pengiriman</span>
                </a>
                <a href="{{ route('shipments.index') }}" class="ct-btn-secondary text-xs">Kelola Pengiriman</a>
                <a href="{{ route('tracking-events.create') }}" class="ct-btn-secondary text-xs">Tambah Pelacakan</a>
                <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs">Kelola Kendala</a>
            </div>
        </div>

        {{-- Date Filter Toolbar --}}
        <x-dashboard-filter-bar :action="route('operator.dashboard')" :filter="$filter" :search="$search" />

        {{-- Operational KPI Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card title="Pengiriman Operasional" :value="$stats['total_shipments']" :subtitle="$stats['active_carriers'] . ' pengangkut aktif'" icon="shipments" accent="blue" />
            <x-stat-card title="Dalam Perjalanan" :value="$stats['in_transit']" :subtitle="$stats['total_locations'] . ' lokasi hub terdaftar'" icon="tracking" accent="cyan" />
            <x-stat-card title="Terkirim" :value="$stats['delivered']" subtitle="Pengiriman selesai" icon="check" accent="success" />
            <x-stat-card title="Terlambat" :value="$stats['delayed']" :subtitle="'Rasio keterlambatan ' . $stats['delay_rate'] . '%'" icon="clock" accent="warning" />
            <x-stat-card title="Kendala Terbuka" :value="$stats['open_exceptions']" :subtitle="'Rasio kendala ' . $stats['exception_rate'] . '%'" icon="exceptions" accent="danger" />
        </div>

        {{-- Chart.js Analytics --}}
        <x-dashboard-charts :charts="$charts" :kpis="$stats" :show-carrier="true" />

        {{-- Tracking Activities & Recent Operational Exceptions --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <section class="ct-surface-card p-5 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Aktivitas Pelacakan Terbaru</h3>
                    <a href="{{ route('tracking-events.index') }}" class="text-xs text-sky-400 hover:underline">Semua Kejadian</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                    @forelse ($recentActivities as $ev)
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-[#0B1220] p-3 border border-slate-800">
                            <div>
                                <a href="{{ route('shipments.show', $ev->shipment_id) }}" class="font-semibold text-sky-400 hover:underline">{{ $ev->shipment->shipment_number }}</a>
                                <span class="mx-1 text-slate-500">·</span>
                                <span class="text-slate-200">{{ $ev->statusLabel() }}</span>
                                <p class="mt-0.5 text-slate-400">{{ $ev->resolvedLocationName() ?? 'Titik Periksa' }} — {{ $ev->description }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] text-slate-500">{{ $ev->occurred_at->translatedFormat('d M, H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada kejadian pelacakan pada periode ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="ct-surface-card p-5 lg:col-span-6">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Kendala Operasional Terbaru</h3>
                    <a href="{{ route('exceptions.index') }}" class="text-xs text-sky-400 hover:underline">Semua Kendala</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-72 overflow-y-auto">
                    @forelse ($recentExceptions as $ex)
                        <div class="flex items-start justify-between gap-3 rounded-lg bg-[#0B1220] p-3 border border-slate-800">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('exceptions.show', $ex) }}" class="font-semibold text-sky-400 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                                    <x-status-badge :variant="$ex->severityBadgeVariant()" :label="$ex->severityLabel()" />
                                    <x-status-badge :variant="$ex->statusBadgeVariant()" :label="$ex->statusLabel()" />
                                </div>
                                <p class="text-slate-200">{{ $ex->typeLabel() }} — {{ $ex->description }}</p>
                            </div>
                            <span class="shrink-0 text-[11px] text-slate-500">{{ $ex->detected_at->translatedFormat('d M, H:i') }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada kendala yang tercatat pada periode ini.</p>
                    @endforelse
                </div>
            </section>
        </div>

        {{-- Recently Updated Shipments Queue --}}
        <section class="ct-surface-card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-800 p-5">
                <h3 class="text-base font-semibold text-slate-100">Pengiriman Terbaru Diperbarui</h3>
                <a href="{{ route('shipments.index') }}" class="text-xs font-medium text-sky-400 hover:text-sky-300">Buka Daftar Lengkap</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3">No. Pengiriman</th>
                            <th class="px-5 py-3">Pelanggan</th>
                            <th class="px-5 py-3">Rute</th>
                            <th class="px-5 py-3">ETA</th>
                            <th class="px-5 py-3">Keterlambatan</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($recentShipments as $shipment)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-semibold"><a href="{{ route('shipments.show', $shipment) }}" class="text-sky-400 hover:underline">{{ $shipment->shipment_number }}</a></td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $shipment->customer->name }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $shipment->originLocation->city }} → {{ $shipment->destinationLocation->city }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ ($shipment->estimated_arrival ?? $shipment->expected_arrival)->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($shipment->is_delayed)
                                        <x-status-badge :variant="$shipment->delayBadgeVariant()" :label="$shipment->formattedDelayDuration()" />
                                    @else
                                        <x-status-badge variant="success" label="Sesuai Jadwal" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-6 text-center text-slate-400">Tidak ada pengiriman ditemukan pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
