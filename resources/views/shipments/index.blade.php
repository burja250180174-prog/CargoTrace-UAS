@php
    $activeFilterLabels = [];
    if (! empty($filters['q'])) $activeFilterLabels[] = 'Pencarian: "' . $filters['q'] . '"';
    if (! empty($filters['status'])) $activeFilterLabels[] = 'Status: ' . \App\Support\CargoLabels::shipmentStatus($filters['status']);
    if (! empty($filters['carrier_id'])) {
        $c = $carriers->firstWhere('id', (int) $filters['carrier_id']);
        $activeFilterLabels[] = 'Pengangkut: ' . ($c?->carrier_name ?? '#' . $filters['carrier_id']);
    }
    if (! empty($filters['origin_location_id'])) {
        $o = $locations->firstWhere('id', (int) $filters['origin_location_id']);
        $activeFilterLabels[] = 'Asal: ' . ($o?->location_name ?? '#' . $filters['origin_location_id']);
    }
    if (! empty($filters['destination_location_id'])) {
        $d = $locations->firstWhere('id', (int) $filters['destination_location_id']);
        $activeFilterLabels[] = 'Tujuan: ' . ($d?->location_name ?? '#' . $filters['destination_location_id']);
    }
    $delayVal = strtoupper((string) ($filters['delay_status'] ?? 'ALL'));
    if ($delayVal !== '' && $delayVal !== 'ALL') {
        $activeFilterLabels[] = 'Keterlambatan: ' . \App\Support\CargoLabels::delayStatus($delayVal);
    }
    if (! empty($filters['date_from']) || ! empty($filters['date_to'])) {
        $activeFilterLabels[] = 'Rentang ETA: ' . ($filters['date_from'] ?: '...') . ' s/d ' . ($filters['date_to'] ?: '...');
    }
@endphp

<x-app-layout
    title="Pengiriman"
    page-title="Daftar Pengiriman"
    search-placeholder="{{ auth()->user()->isCustomer() ? 'Cari nomor pengiriman atau pengangkut...' : 'Cari nomor pengiriman, pelanggan, atau pengangkut...' }}"
    :search-value="$filters['q'] ?? ''"
>
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">
                    {{ auth()->user()->isCustomer() ? 'Pengiriman Saya' : 'Seluruh Pengiriman Operasional' }}
                </h2>
                <p class="text-xs text-slate-400">
                    Menampilkan {{ $shipments->firstItem() ?? 0 }}–{{ $shipments->lastItem() ?? 0 }} dari {{ $shipments->total() }} pengiriman · Halaman {{ $shipments->currentPage() }} dari {{ $shipments->lastPage() }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="ct-toggle-shipment-filters"
                    class="ct-btn-secondary text-xs lg:hidden"
                    aria-expanded="false">
                    Tampilkan Filter ({{ count($activeFilterLabels) }})
                </button>
                @can('create', \App\Models\Shipment::class)
                    <a href="{{ route('shipments.create') }}" class="ct-btn-primary text-xs">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Buat Pengiriman</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- Filters & Sorting Toolbar --}}
        <form id="ct-shipment-filters-form" method="GET" action="{{ route('shipments.index') }}" class="hidden lg:block ct-surface-card p-5 space-y-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">
                        {{ auth()->user()->isCustomer() ? 'No. Pengiriman / Pengangkut / Kargo' : 'No. Pengiriman / Pelanggan / Pengangkut' }}
                    </label>
                    <input
                        id="q"
                        type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="{{ auth()->user()->isCustomer() ? 'CT-2026-... atau Maersk' : 'CT-2026-..., pelanggan, atau pengangkut' }}"
                        class="ct-input text-xs py-2"
                    >
                </div>

                <div>
                    <label for="status" class="mb-1 block text-[11px] font-medium text-slate-400">Status Pengiriman</label>
                    <select id="status" name="status" class="ct-input text-xs py-2">
                        <option value="">Semua Status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \App\Support\CargoLabels::shipmentStatus($status) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="carrier_id" class="mb-1 block text-[11px] font-medium text-slate-400">Armada Pengangkut</label>
                    <select id="carrier_id" name="carrier_id" class="ct-input text-xs py-2">
                        <option value="">Semua Pengangkut</option>
                        @foreach ($carriers as $carrier)
                            <option value="{{ $carrier->id }}" @selected((string) ($filters['carrier_id'] ?? '') === (string) $carrier->id)>
                                {{ $carrier->carrier_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="delay_status" class="mb-1 block text-[11px] font-medium text-slate-400">Status Keterlambatan</label>
                    <select id="delay_status" name="delay_status" class="ct-input text-xs py-2">
                        <option value="ALL" @selected($delayVal === '' || $delayVal === 'ALL')>Semua Jadwal</option>
                        <option value="EARLY" @selected($delayVal === 'EARLY')>Lebih Awal</option>
                        <option value="ON_TIME" @selected($delayVal === 'ON_TIME')>Tepat Waktu</option>
                        <option value="DELAYED" @selected($delayVal === 'DELAYED')>Terlambat</option>
                    </select>
                </div>

                <div>
                    <label for="origin_location_id" class="mb-1 block text-[11px] font-medium text-slate-400">Lokasi Asal</label>
                    <select id="origin_location_id" name="origin_location_id" class="ct-input text-xs py-2">
                        <option value="">Semua Lokasi Asal</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) ($filters['origin_location_id'] ?? '') === (string) $location->id)>
                                {{ $location->location_name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="destination_location_id" class="mb-1 block text-[11px] font-medium text-slate-400">Lokasi Tujuan</label>
                    <select id="destination_location_id" name="destination_location_id" class="ct-input text-xs py-2">
                        <option value="">Semua Lokasi Tujuan</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected((string) ($filters['destination_location_id'] ?? '') === (string) $location->id)>
                                {{ $location->location_name }} ({{ $location->city }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="date_from" class="mb-1 block text-[11px] font-medium text-slate-400">Jadwal Dari</label>
                        <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="ct-input text-xs py-2">
                    </div>
                    <div>
                        <label for="date_to" class="mb-1 block text-[11px] font-medium text-slate-400">Jadwal Sampai</label>
                        <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="ct-input text-xs py-2">
                    </div>
                </div>

                <div>
                    <label for="sort_by" class="mb-1 block text-[11px] font-medium text-slate-400">Urutkan &amp; Jumlah Data</label>
                    <div class="flex gap-1.5">
                        <select id="sort_by" name="sort_by" class="ct-input text-xs py-2">
                            <option value="created_at" @selected(($filters['sort_by'] ?? 'created_at') === 'created_at')>Tanggal Dibuat</option>
                            <option value="shipment_number" @selected(($filters['sort_by'] ?? '') === 'shipment_number')>No. Pengiriman</option>
                            <option value="expected_departure" @selected(($filters['sort_by'] ?? '') === 'expected_departure')>Jadwal Berangkat</option>
                            <option value="expected_arrival" @selected(($filters['sort_by'] ?? '') === 'expected_arrival')>Jadwal Tiba</option>
                            <option value="estimated_arrival" @selected(($filters['sort_by'] ?? '') === 'estimated_arrival')>Estimasi Tiba (ETA)</option>
                            <option value="current_status" @selected(($filters['sort_by'] ?? '') === 'current_status')>Status Saat Ini</option>
                        </select>
                        <select name="sort_dir" aria-label="Arah pengurutan" class="ct-input w-24 text-xs py-2">
                            <option value="desc" @selected(($filters['sort_dir'] ?? 'desc') === 'desc')>Terbaru</option>
                            <option value="asc" @selected(($filters['sort_dir'] ?? '') === 'asc')>Terlama</option>
                        </select>
                        <select name="per_page" aria-label="Jumlah data per halaman" class="ct-input w-24 text-xs py-2">
                            @foreach ([10, 25, 50] as $size)
                                <option value="{{ $size }}" @selected(($perPage ?? 10) === $size)>{{ $size }}/hal</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1 border-t border-slate-800/80">
                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                    @foreach ($activeFilterLabels as $chip)
                        <span class="rounded border border-sky-400/35 bg-sky-500/10 px-2 py-0.5 text-sky-300">{{ $chip }}</span>
                    @endforeach
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('shipments.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang Filter</a>
                    <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Terapkan Filter</button>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] font-semibold uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">No. Pengiriman</th>
                            <th class="px-5 py-3.5">Pelanggan</th>
                            <th class="px-5 py-3.5">Pengangkut</th>
                            <th class="px-5 py-3.5">Rute</th>
                            <th class="px-5 py-3.5">ETA / Jadwal</th>
                            <th class="px-5 py-3.5">Keterlambatan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($shipments as $shipment)
                            <tr class="transition hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-semibold whitespace-nowrap">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="text-sky-400 hover:underline">
                                        {{ $shipment->shipment_number }}
                                    </a>
                                    <span class="block text-[11px] font-normal text-slate-400">{{ $shipment->cargo_type }} · {{ $shipment->items_count }} item</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-200">
                                    <span class="block font-medium">{{ $shipment->customer->name }}</span>
                                    @if ($shipment->customer->company_name)
                                        <span class="block text-[11px] text-slate-400">{{ $shipment->customer->company_name }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $shipment->carrier->carrier_name }}</td>
                                <td class="px-5 py-3.5 text-slate-300">
                                    <span class="block">{{ $shipment->originLocation->city }} → {{ $shipment->destinationLocation->city }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ number_format((float) $shipment->weight, 2) }} kg</span>
                                </td>
                                <td class="px-5 py-3.5 text-slate-300 whitespace-nowrap">
                                    <span class="block">{{ ($shipment->estimated_arrival ?? $shipment->expected_arrival)->translatedFormat('d M Y, H:i') }}</span>
                                    <span class="block text-[11px] text-slate-400">Rencana: {{ $shipment->expected_arrival->translatedFormat('d M Y') }}</span>
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if ($shipment->is_delayed)
                                        <x-status-badge :variant="$shipment->delayBadgeVariant()" :label="($shipment->delaySeverityLabel() ?? $shipment->delay_severity) . ' (' . $shipment->formattedDelayDuration() . ')'" />
                                    @else
                                        <x-status-badge variant="success" label="Sesuai Jadwal" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('shipments.show', $shipment) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-sky-400/50 hover:text-sky-400" title="Lihat detail">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        @can('update', $shipment)
                                            <a href="{{ route('shipments.edit', $shipment) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-blue-400/50 hover:text-blue-400" title="Ubah pengiriman">
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </a>
                                        @endcan
                                        @can('delete', $shipment)
                                            <button type="button" data-open-modal="delete-shipment-{{ $shipment->id }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-red-400/50 hover:text-red-400" title="Hapus pengiriman">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center space-y-2 text-sm text-slate-400">
                                    <p>Tidak ada pengiriman yang cocok dengan pencarian atau filter Anda.</p>
                                    @if (count($activeFilterLabels) > 0)
                                        <a href="{{ route('shipments.index') }}" class="inline-block text-xs font-medium text-sky-400 hover:underline">Hapus Filter Aktif</a>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($shipments->hasPages())
                <div class="border-t border-slate-800 px-5 py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-400">
                        Halaman {{ $shipments->currentPage() }} dari {{ $shipments->lastPage() }} · {{ $shipments->total() }} total data
                    </p>
                    <div>{{ $shipments->links() }}</div>
                </div>
            @endif
        </div>
    </div>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            const toggleBtn = document.getElementById('ct-toggle-shipment-filters');
            const filterForm = document.getElementById('ct-shipment-filters-form');
            if (!toggleBtn || !filterForm) return;

            toggleBtn.addEventListener('click', () => {
                const isHidden = filterForm.classList.contains('hidden');
                filterForm.classList.toggle('hidden', !isHidden);
                toggleBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            });
        });
    </script>

    @foreach ($shipments as $shipment)
        @can('delete', $shipment)
            <x-confirm-modal
                :id="'delete-shipment-' . $shipment->id"
                title="Hapus Pengiriman {{ $shipment->shipment_number }}?"
                message="Tindakan ini menghapus data pengiriman beserta riwayat pelacakan, kendala, dan daftar barang muatan secara permanen."
                :action="route('shipments.destroy', $shipment)"
                confirm-label="Hapus Pengiriman"
            />
        @endcan
    @endforeach
</x-app-layout>
