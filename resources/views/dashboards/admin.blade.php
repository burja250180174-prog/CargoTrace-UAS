<x-app-layout
    title="Dasbor Admin"
    page-title="Dasbor Analitik Administrator"
    search-placeholder="Cari nomor pengiriman..."
    :search-value="$search"
>
    <div class="space-y-6">
        {{-- Top Banner --}}
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-status-badge variant="admin" label="Administrator" />
                    <span class="text-xs text-slate-400">
                        Tingkat Keterlambatan: <strong class="text-amber-300">{{ $stats['delay_rate'] }}%</strong>
                        · Tingkat Kendala: <strong class="text-red-300">{{ $stats['exception_rate'] }}%</strong>
                    </span>
                </div>
                <h2 class="mt-2 text-xl font-semibold text-slate-50">Analitik Logistik Global &amp; Ringkasan Operasional</h2>
                <p class="mt-1 text-sm text-slate-400">Indikator KPI berbasis basis data untuk pengiriman, armada pengangkut, pelanggan, keterlambatan, dan kendala.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('shipments.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Buat Pengiriman</span>
                </a>
                <a href="{{ route('admin.users.index') }}" class="ct-btn-secondary text-xs">Pengguna ({{ $stats['total_users'] }})</a>
                <a href="{{ route('carriers.index') }}" class="ct-btn-secondary text-xs">Pengangkut ({{ $stats['total_carriers'] }})</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="ct-btn-secondary text-xs">Log Audit</a>
            </div>
        </div>

        {{-- Date Filter Toolbar --}}
        <x-dashboard-filter-bar :action="route('admin.dashboard')" :filter="$filter" :search="$search" />

        {{-- Primary 5 KPI Cards --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <x-stat-card title="Total Pengiriman" :value="$stats['total_shipments']" subtitle="Seluruh pengiriman tercatat" icon="shipments" accent="blue" />
            <x-stat-card title="Dalam Perjalanan" :value="$stats['in_transit']" subtitle="Pengiriman sedang berjalan" icon="tracking" accent="cyan" />
            <x-stat-card title="Terkirim" :value="$stats['delivered']" subtitle="Pengiriman berhasil diselesaikan" icon="check" accent="success" />
            <x-stat-card title="Terlambat" :value="$stats['delayed']" :subtitle="'Rasio keterlambatan ' . $stats['delay_rate'] . '%'" icon="clock" accent="warning" />
            <x-stat-card title="Kendala Terbuka" :value="$stats['open_exceptions']" :subtitle="'Rasio kendala ' . $stats['exception_rate'] . '%'" icon="exceptions" accent="danger" />
        </div>

        {{-- Secondary 4 KPI Cards (Customers, Carriers, Delay Rate, Exception Rate) --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card title="Total Pelanggan" :value="$stats['total_customers']" :subtitle="$stats['active_customers'] . ' akun aktif'" icon="users" accent="blue" />
            <x-stat-card title="Total Pengangkut" :value="$stats['total_carriers']" :subtitle="$stats['active_carriers'] . ' mitra pengangkut aktif'" icon="carriers" accent="cyan" />
            <x-stat-card title="Tingkat Keterlambatan" :value="$stats['delay_rate'] . '%'" :subtitle="$stats['delayed'] . ' terlambat / ' . $stats['total_shipments'] . ' total'" icon="clock" accent="warning" />
            <x-stat-card title="Tingkat Kendala" :value="$stats['exception_rate'] . '%'" :subtitle="$stats['shipments_with_open_exceptions'] . ' pengiriman terdampak'" icon="exceptions" accent="danger" />
        </div>

        {{-- Chart.js Analytics Suite --}}
        <x-dashboard-charts :charts="$charts" :kpis="$stats" :show-carrier="true" />

        {{-- Operational Monitoring: Recent Shipments, Activities, and Exceptions --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <section class="ct-surface-card overflow-hidden lg:col-span-6">
                <div class="flex items-center justify-between border-b border-slate-800 p-5">
                    <h3 class="text-base font-semibold text-slate-100">Pengiriman Terbaru</h3>
                    <a href="{{ route('shipments.index') }}" class="text-xs font-medium text-sky-400 hover:underline">Lihat Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                        <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Pengiriman</th>
                                <th class="px-5 py-3">Rute</th>
                                <th class="px-5 py-3">Keterlambatan</th>
                                <th class="px-5 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @forelse ($recentShipments as $shipment)
                                <tr class="hover:bg-slate-800/35">
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('shipments.show', $shipment) }}" class="font-semibold text-sky-400 hover:underline">{{ $shipment->shipment_number }}</a>
                                        <p class="text-slate-400">{{ $shipment->customer->name }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-300">{{ $shipment->originLocation->city }} → {{ $shipment->destinationLocation->city }}</td>
                                    <td class="px-5 py-3.5">
                                        @if ($shipment->is_delayed)
                                            <x-status-badge :variant="$shipment->delayBadgeVariant()" :label="$shipment->formattedDelayDuration()" />
                                        @else
                                            <x-status-badge variant="success" label="Tepat Waktu" />
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5"><x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-5 py-6 text-center text-slate-400">Tidak ada pengiriman pada periode yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="ct-surface-card p-5 lg:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Aktivitas Pelacakan</h3>
                    <a href="{{ route('tracking-events.index') }}" class="text-xs text-sky-400 hover:underline">Semua</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-80 overflow-y-auto">
                    @forelse ($recentActivities as $activity)
                        <div class="rounded-lg bg-[#0B1220] p-3 border border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('shipments.show', $activity->shipment_id) }}" class="font-semibold text-sky-400 hover:underline">
                                    {{ $activity->shipment->shipment_number }}
                                </a>
                                <span class="text-[10px] text-slate-400">{{ $activity->occurred_at->translatedFormat('d M, H:i') }}</span>
                            </div>
                            <p class="mt-1 text-slate-200">{{ $activity->statusLabel() }} · {{ $activity->resolvedLocationName() ?? 'Hub' }}</p>
                            <p class="mt-0.5 text-slate-400 truncate">{{ $activity->description }}</p>
                        </div>
                    @empty
                        <p class="text-slate-400">Belum ada kejadian pelacakan tercatat pada periode ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="ct-surface-card p-5 lg:col-span-3">
                <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                    <h3 class="text-base font-semibold text-slate-100">Kendala Terbaru</h3>
                    <a href="{{ route('exceptions.index') }}" class="text-xs text-sky-400 hover:underline">Kelola</a>
                </div>
                <div class="mt-3 space-y-2.5 text-xs max-h-80 overflow-y-auto">
                    @forelse ($recentExceptions as $ex)
                        <div class="rounded-lg bg-[#0B1220] p-3 border border-slate-800 space-y-1">
                            <div class="flex items-center justify-between gap-1.5">
                                <a href="{{ route('exceptions.show', $ex) }}" class="font-semibold text-sky-400 hover:underline">{{ $ex->shipment->shipment_number }}</a>
                                <x-status-badge :variant="$ex->statusBadgeVariant()" :label="$ex->statusLabel()" />
                            </div>
                            <p class="font-medium text-slate-200">{{ $ex->typeLabel() }} · {{ $ex->severityLabel() }}</p>
                            <p class="text-slate-400 truncate">{{ $ex->description }}</p>
                        </div>
                    @empty
                        <p class="text-slate-400">Tidak ada kendala yang dilaporkan pada periode ini.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
