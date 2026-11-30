<x-app-layout title="Peta — {{ $shipment->shipment_number }}" page-title="Peta Rute Pengiriman">
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-mono text-lg font-semibold text-sky-400">{{ $shipment->shipment_number }}</span>
                    <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                </div>
                <p class="mt-1.5 text-sm text-slate-300">
                    {{ $shipment->originLocation->displayLabel() }} → {{ $shipment->destinationLocation->displayLabel() }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn-secondary text-xs">Detail Pengiriman</a>
                <a href="{{ route('shipments.tracking.index', $shipment) }}" class="ct-btn-secondary text-xs">Lini Masa Pelacakan</a>
            </div>
        </div>

        <x-shipment-map :map-data="$mapData" height-class="min-h-[520px] h-[540px]" />

        {{-- Origin & Destination Geographic Info Cards --}}
        <div class="grid gap-6 md:grid-cols-2">
            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-400">HUB LOKASI ASAL</p>
                <h3 class="text-base font-semibold text-slate-100">{{ $mapData['origin']['name'] }}</h3>
                <p class="text-slate-300">{{ $mapData['origin']['city'] }}, {{ $mapData['origin']['country'] }}</p>
                <p class="text-slate-400">{{ $mapData['origin']['address'] }}</p>
                @if ($mapData['origin']['valid'])
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded bg-[#0B1220] px-3 py-2 border border-slate-800 font-mono text-slate-200">
                        <span>{{ $mapData['origin']['lat_formatted'] }}, {{ $mapData['origin']['lng_formatted'] }}</span>
                        <button type="button" data-copy-coords="{{ $mapData['origin']['coords_copy'] }}" class="rounded border border-slate-700 px-2 py-0.5 text-[10px] font-sans font-semibold text-sky-300 hover:border-sky-400">
                            <span data-copy-label>SALIN KOORDINAT</span>
                        </button>
                    </div>
                @else
                    <p class="text-amber-300">Koordinat geografis tidak tersedia untuk lokasi ini.</p>
                @endif
            </section>

            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-green-400">HUB LOKASI TUJUAN</p>
                <h3 class="text-base font-semibold text-slate-100">{{ $mapData['destination']['name'] }}</h3>
                <p class="text-slate-300">{{ $mapData['destination']['city'] }}, {{ $mapData['destination']['country'] }}</p>
                <p class="text-slate-400">{{ $mapData['destination']['address'] }}</p>
                @if ($mapData['destination']['valid'])
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded bg-[#0B1220] px-3 py-2 border border-slate-800 font-mono text-slate-200">
                        <span>{{ $mapData['destination']['lat_formatted'] }}, {{ $mapData['destination']['lng_formatted'] }}</span>
                        <button type="button" data-copy-coords="{{ $mapData['destination']['coords_copy'] }}" class="rounded border border-slate-700 px-2 py-0.5 text-[10px] font-sans font-semibold text-sky-300 hover:border-sky-400">
                            <span data-copy-label>SALIN KOORDINAT</span>
                        </button>
                    </div>
                @else
                    <p class="text-amber-300">Koordinat geografis tidak tersedia untuk lokasi ini.</p>
                @endif
            </section>
        </div>

        {{-- Separate Contextual Weather Cards --}}
        <div class="grid gap-6 md:grid-cols-3">
            <x-weather-card
                label="CUACA LOKASI ASAL"
                :weather="$originWeather"
                :latitude="$mapData['origin']['latitude']"
                :longitude="$mapData['origin']['longitude']"
                :location-name="$shipment->originLocation->location_name"
                :city="$shipment->originLocation->city"
                :country="$shipment->originLocation->country"
            />
            <x-weather-card
                label="CUACA LOKASI TUJUAN"
                :weather="$destinationWeather"
                :latitude="$mapData['destination']['latitude']"
                :longitude="$mapData['destination']['longitude']"
                :location-name="$shipment->destinationLocation->location_name"
                :city="$shipment->destinationLocation->city"
                :country="$shipment->destinationLocation->country"
            />
            <x-weather-card
                label="CUACA LOKASI TERKINI"
                :weather="$latestTrackingWeather"
                :latitude="$latestValidTrackingEvent?->latitude"
                :longitude="$latestValidTrackingEvent?->longitude"
                :location-name="$latestValidTrackingEvent?->resolvedLocationName() ?? ($shipment->currentLocationLabel() ?? 'Lokasi Pelacakan Terkini')"
                :city="$latestValidTrackingEvent?->location?->city ?? ''"
                :country="$latestValidTrackingEvent?->location?->country ?? ''"
            />
        </div>

        {{-- Tracking Points Table --}}
        <section class="ct-surface-card overflow-hidden">
            <div class="border-b border-slate-800 p-5">
                <h3 class="text-base font-semibold text-slate-100">Titik Pemeriksaan Pelacakan Tercatat ({{ count($mapData['tracking_points']) }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Waktu Kejadian</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Lokasi</th>
                            <th class="px-5 py-3">Koordinat</th>
                            <th class="px-5 py-3">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($mapData['tracking_points'] as $pt)
                            <tr>
                                <td class="px-5 py-3 text-slate-300 whitespace-nowrap">{{ $pt['occurred_at'] }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <x-status-badge :variant="$pt['is_exception'] ? 'warning' : 'info'" :label="($pt['status_label'] ?? $pt['status']) . ' · ' . ($pt['category_label'] ?? $pt['category'])" />
                                </td>
                                <td class="px-5 py-3 text-slate-100">{{ $pt['location_name'] }}</td>
                                <td class="px-5 py-3 font-mono text-slate-300">{{ $pt['latitude'] }}, {{ $pt['longitude'] }}</td>
                                <td class="px-5 py-3 text-slate-300">{{ $pt['description'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-slate-400">Belum ada titik pelacakan dengan koordinat yang tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-app-layout>
