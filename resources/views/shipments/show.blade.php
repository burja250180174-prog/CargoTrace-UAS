@php
    $latestEvent = $shipment->latestTrackingEvent;
    $currentLocationText = $shipment->currentLocationLabel() ?? 'Lokasi saat ini belum tersedia.';
@endphp

<x-app-layout title="Pengiriman {{ $shipment->shipment_number }}" page-title="Pengiriman {{ $shipment->shipment_number }}">
    <div class="space-y-6">
        {{-- Header Summary --}}
        <div class="ct-surface-card p-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-mono text-lg font-semibold text-sky-400">{{ $shipment->shipment_number }}</span>
                    <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                    <x-status-badge :variant="$etaAnalysis['badge_variant']" :label="($etaAnalysis['delay_status_label'] ?? $etaAnalysis['delay_status']) . (! empty($etaAnalysis['delay_severity_label']) ? ' · ' . $etaAnalysis['delay_severity_label'] : '')" />
                </div>
                <p class="mt-2 text-sm text-slate-300">
                    {{ $shipment->originLocation->displayLabel() }}
                    <span class="mx-2 text-sky-400">→</span>
                    {{ $shipment->destinationLocation->displayLabel() }}
                </p>
                <p class="mt-1 text-xs text-slate-400">
                    Lokasi Saat Ini: <span class="text-slate-100 font-medium">{{ $currentLocationText }}</span>
                    · Total Kejadian Pelacakan: <span class="text-sky-400 font-semibold">{{ $shipment->trackingEvents->count() }}</span>
                    @if ($latestEvent)
                        · Pembaruan Terakhir: <span class="text-slate-200">{{ $latestEvent->occurred_at->translatedFormat('d M Y, H:i') }}</span>
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('shipments.index') }}" class="ct-btn-secondary text-xs">Semua Pengiriman</a>
                <a href="{{ route('shipments.map.show', $shipment) }}" class="ct-btn-secondary text-xs">
                    <x-icon name="locations" class="w-4 h-4" />
                    <span>Peta Rute</span>
                </a>
                <a href="{{ route('shipments.tracking.index', $shipment) }}" class="ct-btn-secondary text-xs">
                    <x-icon name="tracking" class="w-4 h-4" />
                    <span>Riwayat Pelacakan</span>
                </a>
                @can('update', $shipment)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="ct-btn-primary text-xs">
                        <x-icon name="edit" class="w-4 h-4" />
                        <span>Ubah Pengiriman</span>
                    </a>
                @endcan
                @can('delete', $shipment)
                    <button type="button" data-open-modal="delete-shipment-{{ $shipment->id }}" class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/35 bg-red-500/10 px-3.5 py-2 text-xs font-semibold text-red-400 hover:bg-red-500/20">
                        <x-icon name="trash" class="w-4 h-4" />
                        <span>Hapus</span>
                    </button>
                @endcan
            </div>
        </div>

        {{-- Info Cards --}}
        <div class="grid gap-6 md:grid-cols-3">
            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Pelanggan &amp; Pengangkut</h3>
                <p class="font-medium text-slate-100">{{ $shipment->customer->name }}</p>
                <p class="text-slate-400">{{ $shipment->customer->company_name ?: 'Akun Pribadi' }}</p>
                <p class="text-slate-300">Pengangkut: {{ $shipment->carrier->carrier_name }} <span class="font-mono text-sky-400">({{ $shipment->carrier->carrier_code }})</span></p>
                <p class="text-slate-400">Kargo: {{ $shipment->cargo_type }} ({{ number_format((float) $shipment->weight, 2) }} kg · {{ number_format((float) $shipment->volume, 3) }} m³)</p>
            </section>

            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Status Pelacakan Saat Ini</h3>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Status Saat Ini:</span>
                    <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Kejadian Terbaru:</span>
                    <span class="text-slate-100 font-medium">{{ $latestEvent ? $latestEvent->statusLabel() . ' (' . $latestEvent->categoryLabel() . ')' : 'Belum ada' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Waktu Terbaru:</span>
                    <span class="text-slate-200">{{ $latestEvent ? $latestEvent->occurred_at->translatedFormat('d M Y, H:i') : '—' }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Lokasi Terkini:</span>
                    <span class="text-sky-400 text-right">{{ $currentLocationText }}</span>
                </div>
            </section>

            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Analisis ETA &amp; Keterlambatan</h3>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Jadwal Diharapkan:</span>
                    <span class="text-slate-200">{{ $etaAnalysis['expected_arrival'] }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Estimasi Kedatangan (ETA):</span>
                    <span class="font-semibold text-sky-400">{{ $etaAnalysis['estimated_arrival'] }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Status Jadwal:</span>
                    <x-status-badge :variant="$etaAnalysis['badge_variant']" :label="($etaAnalysis['delay_status_label'] ?? $etaAnalysis['delay_status']) . (! empty($etaAnalysis['delay_severity_label']) ? ' · ' . $etaAnalysis['delay_severity_label'] : '')" />
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Durasi:</span>
                    <span class="{{ $etaAnalysis['is_delayed'] ? 'text-amber-400 font-semibold' : 'text-green-400' }}">
                        {{ $etaAnalysis['delay_duration_label_id'] ?? $etaAnalysis['delay_duration_label'] }}
                    </span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-400">Pembaruan ETA Terakhir:</span>
                    <span class="text-slate-300">{{ $shipment->eta_updated_at?->translatedFormat('d M Y, H:i') ?? 'Jadwal awal' }}</span>
                </div>
                @if ($shipment->etaUpdatedBy)
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-400">Diperbarui Oleh:</span>
                        <span class="text-slate-200">{{ $shipment->etaUpdatedBy->name }}</span>
                    </div>
                @endif
                <p class="rounded bg-[#0B1220] p-2 text-[11px] text-slate-300 border border-slate-800">
                    {{ $etaAnalysis['explanation_id'] ?? $etaAnalysis['explanation'] }}<br>
                    <span class="text-slate-500">Ambang batas: {{ $etaAnalysis['threshold_used_id'] ?? $etaAnalysis['threshold_used'] }}</span>
                </p>
                @if ($shipment->delay_reason)
                    <p class="rounded bg-[#0B1220] p-2 text-[11px] text-amber-300 border border-amber-500/20">
                        Alasan: {{ $shipment->delay_reason }}
                    </p>
                @endif
            </section>
        </div>

        {{-- Separate Weather Cards for Origin, Destination & Latest Tracking Location --}}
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
                :location-name="$latestValidTrackingEvent?->resolvedLocationName() ?? ($currentLocationText)"
                :city="$latestValidTrackingEvent?->location?->city ?? ''"
                :country="$latestValidTrackingEvent?->location?->country ?? ''"
            />
        </div>

        {{-- Interactive Shipment Map & Location Information Panel (67% Map / 33% Panel) --}}
        <x-shipment-map
            :map-data="$mapData"
            height-class="min-h-[500px] h-[520px]"
            :full-map-url="route('shipments.map.show', $shipment)"
        />

        {{-- Chronological Vertical Tracking Timeline --}}
        <section class="ct-surface-card p-5 flex flex-col">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-100">Lini Masa Pelacakan</h3>
                    <p class="text-xs text-slate-400">Riwayat kejadian pelacakan kronologis yang bersifat permanen.</p>
                </div>
                <a href="{{ route('shipments.tracking.index', $shipment) }}" class="text-xs text-sky-400 hover:underline">Tampilan Lengkap</a>
            </div>

            <div class="mt-4 flex-1 space-y-4 max-h-96 overflow-y-auto pr-1">
                @forelse ($shipment->trackingEvents as $index => $event)
                    @php
                        $isLatest = $index === $shipment->trackingEvents->count() - 1;
                        $isException = $event->isExceptionCategory();
                    @endphp
                    <div class="relative pl-6 {{ $loop->last ? '' : 'pb-1' }}">
                        @if (! $loop->last)
                            <span class="absolute left-[7px] top-4 bottom-0 w-px bg-slate-700" aria-hidden="true"></span>
                        @endif
                        <span class="absolute left-0 top-1.5 h-3.5 w-3.5 rounded-full border-2 {{ $isException ? 'border-amber-400 bg-amber-500/20' : ($isLatest ? 'border-sky-400 bg-[#2563EB]' : 'border-green-400 bg-green-500/20') }}"></span>

                        <div class="rounded-lg border {{ $isException ? 'border-amber-500/35 bg-amber-500/5' : ($isLatest ? 'border-sky-400/45 bg-[#111C2E]' : 'border-slate-800 bg-[#0B1220]') }} p-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-status-badge :variant="$event->statusBadgeVariant()" :label="$event->statusLabel()" />
                                    <x-status-badge :variant="$isException ? 'warning' : 'info'" :label="$event->categoryLabel()" />
                                    @if ($isLatest)
                                        <x-status-badge variant="success" label="Terbaru" />
                                    @endif
                                </div>
                                <span class="text-[11px] text-slate-400">{{ $event->occurred_at->translatedFormat('d M Y, H:i') }}</span>
                            </div>
                            <p class="mt-1.5 font-medium text-slate-100">{{ $event->resolvedLocationName() ?? 'Lokasi saat ini belum tersedia.' }}</p>
                            <p class="mt-1 text-slate-300">{{ $event->description }}</p>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-400">
                                <span>Dicatat oleh {{ $event->creator->name }}</span>
                                <a href="{{ route('tracking-events.show', $event) }}" class="text-sky-400 hover:underline">Detail</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-slate-800 bg-[#0B1220] p-4 text-xs text-slate-400">
                        Belum ada kejadian pelacakan yang tercatat.
                    </p>
                @endforelse
            </div>
        </section>

        {{-- Operator / Admin Controls: Add Tracking Event, Update ETA, Report Exception --}}
        @can('create', [\App\Models\TrackingEvent::class, $shipment])
            <div class="grid gap-6 lg:grid-cols-12">
                <section class="ct-surface-card p-6 lg:col-span-6 space-y-4">
                    <div class="border-b border-slate-800 pb-3 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-slate-100">Catat Kejadian Pelacakan</h3>
                            <p class="text-xs text-slate-400">Dibuat → Dijadwalkan → Telah Dijemput → Dalam Perjalanan → Terkirim</p>
                        </div>
                        @if ($shipment->isTerminal())
                            <x-status-badge variant="success" label="Status Akhir (Terkirim)" />
                        @endif
                    </div>

                    @if ($shipment->isTerminal())
                        <p class="rounded-lg border border-green-500/25 bg-green-500/10 p-4 text-xs text-green-300">
                            Pengiriman ini sudah mencapai status Terkirim (status akhir). Riwayat kejadian telah dikunci dan tidak dapat ditambah lagi.
                        </p>
                    @else
                        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="space-y-3" data-loading-form>
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="status" class="mb-1 block text-[11px] font-medium text-slate-300">Status Siklus Hidup</label>
                                    <select id="status" name="status" required class="ct-input text-xs py-2">
                                        @foreach ($allowedNextStatuses as $nextStatus)
                                            <option value="{{ $nextStatus }}" @selected(old('status', $shipment->current_status) === $nextStatus)>{{ \App\Support\CargoLabels::shipmentStatus($nextStatus) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="event_category" class="mb-1 block text-[11px] font-medium text-slate-300">Kategori Kejadian</label>
                                    <select id="event_category" name="event_category" required class="ct-input text-xs py-2">
                                        @foreach ($eventCategories as $cat)
                                            <option value="{{ $cat }}" @selected(old('event_category', 'NORMAL') === $cat)>{{ \App\Support\CargoLabels::eventCategory($cat) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="track_location_id" class="mb-1 block text-[11px] font-medium text-slate-300">Hub Terdaftar (Opsional)</label>
                                    <select id="track_location_id" name="location_id" class="ct-input text-xs py-2">
                                        <option value="">Ketik lokasi manual...</option>
                                        @foreach ($locations as $loc)
                                            <option value="{{ $loc->id }}" data-name="{{ $loc->displayLabel() }}" data-lat="{{ $loc->latitude }}" data-lng="{{ $loc->longitude }}">
                                                {{ $loc->displayLabel() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="occurred_at" class="mb-1 block text-[11px] font-medium text-slate-300">Waktu Kejadian</label>
                                    <input id="occurred_at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required class="ct-input text-xs py-2">
                                </div>
                            </div>

                            <div>
                                <label for="track_location_name" class="mb-1 block text-[11px] font-medium text-slate-300">Nama Lokasi Saat Kejadian</label>
                                <div class="flex gap-1.5">
                                    <input id="track_location_name" name="location_name" type="text" value="{{ old('location_name', $shipment->originLocation->displayLabel()) }}" class="ct-input text-xs py-2">
                                    <button type="button" id="ct-geocode-tracking" data-geocode-url="{{ route('geocode.lookup') }}" class="ct-btn-secondary text-[11px] px-2.5 py-2 shrink-0" title="Cari koordinat melalui Geocoding API">
                                        Cari Koordinat
                                    </button>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="track_latitude" class="mb-1 block text-[11px] font-medium text-slate-300">Garis Lintang (Opsional)</label>
                                    <input id="track_latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ old('latitude', $latestEvent?->latitude ?? $shipment->originLocation->latitude) }}" class="ct-input font-mono text-xs py-2">
                                </div>
                                <div>
                                    <label for="track_longitude" class="mb-1 block text-[11px] font-medium text-slate-300">Garis Bujur (Opsional)</label>
                                    <input id="track_longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ old('longitude', $latestEvent?->longitude ?? $shipment->originLocation->longitude) }}" class="ct-input font-mono text-xs py-2">
                                </div>
                            </div>
                            <p id="ct-geocode-feedback" class="hidden text-[11px]"></p>

                            <div>
                                <label for="track_description" class="mb-1 block text-[11px] font-medium text-slate-300">Deskripsi Kejadian</label>
                                <textarea id="track_description" name="description" rows="2" required placeholder="Kontainer berangkat dari terminal / lolos pemeriksaan bea cukai..." class="ct-input text-xs">{{ old('description') }}</textarea>
                            </div>

                            <button type="submit" data-loading-text="Mencatat kejadian..." class="ct-btn-primary text-xs">
                                Tambahkan Kejadian Pelacakan
                            </button>
                        </form>
                    @endif
                </section>

                <div class="lg:col-span-6 space-y-6">
                    <section class="ct-surface-card p-6 space-y-4">
                        <div class="border-b border-slate-800 pb-3">
                            <h3 class="text-base font-semibold text-slate-100">Perbarui Estimasi Kedatangan (ETA)</h3>
                            <p class="text-xs text-slate-400">Menghitung ulang durasi &amp; tingkat keterlambatan secara otomatis terhadap jadwal diharapkan.</p>
                        </div>

                        <form method="POST" action="{{ route('shipments.eta.update', $shipment) }}" class="space-y-3" data-loading-form>
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="estimated_arrival" class="mb-1 block text-[11px] font-medium text-slate-300">Estimasi Kedatangan (ETA)</label>
                                    <input id="estimated_arrival" name="estimated_arrival" type="datetime-local" value="{{ old('estimated_arrival', ($shipment->estimated_arrival ?? $shipment->expected_arrival)->format('Y-m-d\TH:i')) }}" required class="ct-input text-xs py-2">
                                </div>
                                <div>
                                    <label for="delay_reason" class="mb-1 block text-[11px] font-medium text-slate-300">Alasan Keterlambatan (jika terlambat)</label>
                                    <input id="delay_reason" name="delay_reason" type="text" value="{{ old('delay_reason', $shipment->delay_reason) }}" placeholder="cth. Antrean sandar di pelabuhan transit" class="ct-input text-xs py-2">
                                </div>
                            </div>
                            <button type="submit" data-loading-text="Menghitung ulang ETA..." class="ct-btn-secondary text-xs">
                                Hitung Ulang ETA &amp; Keterlambatan
                            </button>
                        </form>
                    </section>

                    <section class="ct-surface-card p-6 space-y-4">
                        <div class="border-b border-slate-800 pb-3">
                            <h3 class="text-base font-semibold text-slate-100">Laporkan Kendala Pengiriman</h3>
                            <p class="text-xs text-slate-400">Catat penahanan bea cukai, kepadatan pelabuhan, penundaan cuaca, atau kerusakan muatan.</p>
                        </div>

                        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="space-y-3" data-loading-form>
                            @csrf
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="exception_type" class="mb-1 block text-[11px] font-medium text-slate-300">Jenis Kendala</label>
                                    <select id="exception_type" name="exception_type" required class="ct-input text-xs py-2">
                                        @foreach ($exceptionTypes as $exType)
                                            <option value="{{ $exType }}">{{ \App\Support\CargoLabels::exceptionType($exType) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="severity" class="mb-1 block text-[11px] font-medium text-slate-300">Tingkat Keparahan</label>
                                    <select id="severity" name="severity" required class="ct-input text-xs py-2">
                                        @foreach ($exceptionSeverities as $sev)
                                            <option value="{{ $sev }}">{{ \App\Support\CargoLabels::severity($sev) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="ex_description" class="mb-1 block text-[11px] font-medium text-slate-300">Deskripsi Kendala</label>
                                <textarea id="ex_description" name="description" rows="2" required placeholder="Jelaskan dampak operasional dan langkah penanganannya..." class="ct-input text-xs"></textarea>
                            </div>
                            <button type="submit" data-loading-text="Melaporkan..." class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-500">
                                Laporkan Kendala
                            </button>
                        </form>
                    </section>
                </div>
            </div>
        @endcan

        {{-- Exceptions List & Cargo Items --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <section class="ct-surface-card overflow-hidden">
                <div class="flex items-center justify-between border-b border-slate-800 p-5">
                    <h3 class="text-base font-semibold text-slate-100">Kendala Pengiriman ({{ $shipment->exceptions->count() }})</h3>
                    <a href="{{ route('shipments.exceptions.index', $shipment) }}" class="text-xs text-sky-400 hover:underline">Riwayat Kendala</a>
                </div>
                <div class="divide-y divide-slate-800/80 text-xs">
                    @forelse ($shipment->exceptions as $ex)
                        <div class="p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <a href="{{ route('exceptions.show', $ex) }}" class="font-semibold text-sky-400 hover:underline">
                                    #{{ $ex->id }} · {{ $ex->typeLabel() }}
                                </a>
                                <div class="flex items-center gap-1.5">
                                    <x-status-badge :variant="$ex->severityBadgeVariant()" :label="$ex->severityLabel()" />
                                    <x-status-badge :variant="$ex->statusBadgeVariant()" :label="$ex->statusLabel()" />
                                </div>
                            </div>
                            <p class="text-slate-300">{{ $ex->description }}</p>
                            <p class="text-[11px] text-slate-500">Terdeteksi: {{ $ex->detected_at->translatedFormat('d M Y, H:i') }} · Dilaporkan oleh {{ $ex->reporter->name }}</p>
                        </div>
                    @empty
                        <p class="p-5 text-xs text-slate-400">Tidak ada kendala yang dilaporkan untuk pengiriman ini.</p>
                    @endforelse
                </div>
            </section>

            <section class="ct-surface-card overflow-hidden">
                <div class="border-b border-slate-800 p-5">
                    <h3 class="text-base font-semibold text-slate-100">Daftar Muatan Kargo ({{ $shipment->items->count() }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                        <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="px-5 py-3">Barang</th>
                                <th class="px-5 py-3">Jumlah</th>
                                <th class="px-5 py-3">Berat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800/80">
                            @foreach ($shipment->items as $item)
                                <tr>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-100">{{ $item->item_name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $item->description }}</p>
                                    </td>
                                    <td class="px-5 py-3 text-slate-200">{{ $item->quantity }} {{ $item->unit }}</td>
                                    <td class="px-5 py-3 text-slate-300">{{ $item->weight !== null ? number_format((float) $item->weight, 2) . ' kg' : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    @can('delete', $shipment)
        <x-confirm-modal
            :id="'delete-shipment-' . $shipment->id"
            title="Hapus Pengiriman {{ $shipment->shipment_number }}?"
            message="Tindakan ini akan menghapus data pengiriman beserta seluruh daftar muatan, riwayat pelacakan, dan kendala secara permanen."
            :action="route('shipments.destroy', $shipment)"
            confirm-label="Hapus Pengiriman"
        />
    @endcan

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            const locSelect = document.getElementById('track_location_id');
            if (locSelect) {
                locSelect.addEventListener('change', () => {
                    const opt = locSelect.selectedOptions[0];
                    if (!opt || !opt.value) return;
                    if (opt.dataset.name) document.getElementById('track_location_name').value = opt.dataset.name;
                    if (opt.dataset.lat) document.getElementById('track_latitude').value = opt.dataset.lat;
                    if (opt.dataset.lng) document.getElementById('track_longitude').value = opt.dataset.lng;
                });
            }

            const geocodeBtn = document.getElementById('ct-geocode-tracking');
            if (geocodeBtn) {
                geocodeBtn.addEventListener('click', async () => {
                    const queryInput = document.getElementById('track_location_name');
                    const latInput = document.getElementById('track_latitude');
                    const lngInput = document.getElementById('track_longitude');
                    const feedback = document.getElementById('ct-geocode-feedback');
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    const query = queryInput?.value.trim() || '';
                    if (query.length < 2) {
                        feedback.classList.remove('hidden', 'text-green-400');
                        feedback.classList.add('text-red-400');
                        feedback.textContent = 'Masukkan kata kunci lokasi minimal 2 karakter untuk mencari koordinat.';
                        return;
                    }
                    geocodeBtn.disabled = true;
                    geocodeBtn.textContent = '...';

                    try {
                        const res = await fetch(geocodeBtn.dataset.geocodeUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrf,
                            },
                            body: JSON.stringify({ query, limit: 1 }),
                        });
                        const data = await res.json();
                        feedback.classList.remove('hidden', 'text-red-400', 'text-green-400');

                        if (res.ok && data.ok) {
                            latInput.value = data.latitude;
                            lngInput.value = data.longitude;
                            feedback.textContent = `Ditemukan: ${data.display_name}`;
                            feedback.classList.add('text-green-400');
                        } else {
                            feedback.textContent = data.error || data.errors?.query?.[0] || data.message || 'Tidak dapat menemukan koordinat.';
                            feedback.classList.add('text-red-400');
                        }
                    } catch {
                        feedback.classList.remove('hidden');
                        feedback.classList.add('text-red-400');
                        feedback.textContent = 'Pencarian koordinat gagal.';
                    } finally {
                        geocodeBtn.disabled = false;
                        geocodeBtn.textContent = 'Cari Koordinat';
                    }
                });
            }
        });
    </script>
</x-app-layout>
