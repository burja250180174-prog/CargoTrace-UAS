@props([
    'mapData',
    'heightClass' => 'min-h-[500px] h-[500px]',
    'fullMapUrl' => null,
    'showPanel' => true,
])

@php
    $mapDomId = 'ct-map-' . uniqid();
    $panelPoints = $mapData['location_panel_points'] ?? [];
@endphp

<section id="{{ $mapDomId }}-wrapper" class="ct-surface-card overflow-hidden">
    <div class="flex flex-col gap-3 border-b border-slate-800 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h3 class="text-base font-semibold text-slate-100">Visualisasi Rute &amp; Peta Pengiriman Interaktif</h3>
            <p class="text-xs text-slate-400">
                Rute visual OpenStreetMap yang menghubungkan koordinat database tervalidasi ({{ $mapData['mapped_events_count'] }} dari {{ $mapData['total_events'] }} titik pelacakan dipetakan).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-fit-bounds="{{ $mapDomId }}" class="ct-btn-secondary text-xs py-1.5 px-3">
                Sesuaikan Tampilan Rute
            </button>
            @if ($fullMapUrl)
                <a href="{{ $fullMapUrl }}" class="ct-btn-primary text-xs py-1.5 px-3">
                    Tampilan Peta Penuh
                </a>
            @endif
        </div>
    </div>

    @if (! empty($mapData['status_message']))
        <div class="border-b border-slate-800 bg-amber-500/10 px-5 py-2.5 text-xs text-amber-300">
            {{ $mapData['status_message'] }}
        </div>
    @endif

    <div id="{{ $mapDomId }}-tile-error" class="hidden border-b border-red-500/30 bg-red-500/10 px-5 py-2.5 text-xs text-red-300">
        Tile peta OpenStreetMap tidak dapat dimuat dengan sempurna. Koordinat basis data dan penanda rute tetap tersedia di panel lokasi.
    </div>

    <div id="{{ $mapDomId }}-copy-toast" class="hidden border-b border-green-500/30 bg-green-500/10 px-5 py-2 text-xs text-green-300"></div>

    <div class="grid {{ $showPanel ? 'lg:grid-cols-12' : 'grid-cols-1' }}">
        {{-- Interactive Map Canvas (~67% width on desktop, min-height 500px) --}}
        <div class="{{ $showPanel ? 'lg:col-span-8' : 'col-span-1' }} relative">
            <div
                id="{{ $mapDomId }}"
                class="ct-leaflet-map {{ $heightClass }} w-full bg-[#0B1220]"
                style="min-height: 500px;"
                aria-label="Peta rute pengiriman interaktif"
            ></div>
        </div>

        {{-- Location Information Panel (~33% width on desktop, stacked below on mobile) --}}
        @if ($showPanel)
            <aside class="lg:col-span-4 border-t lg:border-t-0 lg:border-l border-slate-800 bg-[#111C2E] flex flex-col max-h-[540px]">
                <div class="border-b border-slate-800 px-4 py-3 flex items-center justify-between gap-2 shrink-0">
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-200">Panel Informasi Lokasi</h4>
                        <p class="text-[11px] text-slate-400">Pilih titik mana saja untuk memfokuskan peta atau menyalin koordinat.</p>
                    </div>
                    <span class="rounded bg-slate-800 px-2 py-0.5 font-mono text-[10px] text-sky-400">{{ count($panelPoints) }} titik</span>
                </div>

                <div class="flex-1 overflow-y-auto divide-y divide-slate-800/80" data-location-list="{{ $mapDomId }}">
                    @foreach ($panelPoints as $pt)
                        @php
                            $ptType = $pt['type'] ?? 'TRACKING_POINT';
                            $badgeClasses = match ($ptType) {
                                'ORIGIN' => 'bg-blue-500/20 text-blue-300 border-blue-400/40',
                                'DESTINATION' => 'bg-green-500/20 text-green-300 border-green-400/40',
                                'CURRENT_LOCATION' => 'bg-amber-500/20 text-amber-300 border-amber-400/50',
                                'EXCEPTION' => 'bg-red-500/20 text-red-300 border-red-400/40',
                                default => 'bg-sky-500/15 text-sky-300 border-sky-400/35',
                            };
                        @endphp
                        <div class="p-3.5 space-y-2 transition-colors hover:bg-[#17243A]/70" data-panel-marker="{{ $pt['marker_key'] }}">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <span class="inline-flex items-center rounded border px-2 py-0.5 text-[10px] font-bold tracking-wider {{ $badgeClasses }}">
                                    {{ $pt['role_label_id'] ?? $pt['role_label'] }}
                                </span>
                                @if (! empty($pt['event_date']))
                                    <span class="text-[10px] text-slate-400">{{ $pt['event_date'] }} · {{ $pt['event_time'] }}</span>
                                @elseif (! empty($pt['status_label'] ?? $pt['status']))
                                    <span class="text-[10px] font-medium text-slate-400">{{ $pt['status_label'] ?? $pt['status'] }}</span>
                                @endif
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-slate-100">{{ $pt['location_name'] }}</p>
                                @if (! empty($pt['city']) || ! empty($pt['country']))
                                    <p class="text-[11px] text-slate-400">{{ trim(($pt['city'] ?? '') . ', ' . ($pt['country'] ?? ''), ', ') }}</p>
                                @elseif (! empty($pt['status_label'] ?? $pt['status']))
                                    <p class="text-[11px] text-slate-400">Status: <span class="text-slate-200">{{ $pt['status_label'] ?? $pt['status'] }}</span></p>
                                @endif
                            </div>

                            @if (! empty($pt['valid']))
                                <div class="rounded border border-slate-800 bg-[#0B1220] px-2.5 py-1.5 font-mono text-[11px] text-slate-200 space-y-0.5">
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-400">Lintang:</span>
                                        <span class="text-sky-300 select-all">{{ $pt['lat_formatted'] }}</span>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-400">Bujur:</span>
                                        <span class="text-sky-300 select-all">{{ $pt['lng_formatted'] }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-1.5 pt-0.5">
                                    <button
                                        type="button"
                                        data-focus-map="{{ $mapDomId }}"
                                        data-marker-key="{{ $pt['marker_key'] }}"
                                        class="inline-flex items-center gap-1 rounded border border-sky-400/40 bg-sky-500/15 px-2.5 py-1 text-[10px] font-semibold tracking-wide text-sky-300 hover:bg-sky-500/25 transition">
                                        TAMPILKAN DI PETA
                                    </button>
                                    <button
                                        type="button"
                                        data-copy-coords="{{ $pt['coords_copy'] }}"
                                        data-copy-feedback-id="{{ $mapDomId }}-copy-toast"
                                        class="inline-flex items-center gap-1 rounded border border-slate-700 bg-[#0B1220] px-2.5 py-1 text-[10px] font-semibold tracking-wide text-slate-300 hover:border-slate-500 transition">
                                        <span data-copy-label>SALIN KOORDINAT</span>
                                    </button>
                                </div>
                            @else
                                <p class="rounded border border-amber-500/25 bg-amber-500/10 px-2.5 py-1.5 text-[11px] text-amber-300">
                                    {{ $pt['missing_message'] ?? 'Koordinat geografis tidak tersedia untuk lokasi ini.' }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </aside>
        @endif
    </div>

    {{-- Map Legend & Explicit Data Policy Disclaimer --}}
    <div class="border-t border-slate-800 bg-[#111C2E] px-5 py-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between text-[11px] text-slate-300">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#2563EB] ring-1 ring-white"></span> LOKASI ASAL</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#0284C7] ring-1 ring-white"></span> TITIK PELACAKAN</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#D97706] ring-2 ring-yellow-200"></span> LOKASI SAAT INI</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#DC2626] ring-1 ring-red-200"></span> KENDALA</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#16A34A] ring-1 ring-white"></span> LOKASI TUJUAN</span>
        </div>
        <span class="text-slate-400">Hubungan visual hanya berdasarkan koordinat basis data tercatat — bukan GPS langsung atau jalur pelayaran aktual.</span>
    </div>
</section>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        const mapId = @json($mapDomId);
        const data = @json($mapData);
        const toastId = @json($mapDomId . '-copy-toast');
        const tileErrorId = @json($mapDomId . '-tile-error');

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value == null ? '' : String(value);
            return div.innerHTML;
        };

        const buildPopupHtml = (titleBadge, node, isEvent = false) => {
            const cityCountry = [node.city, node.country].filter(Boolean).join(', ');
            const dateRow = isEvent
                ? `<div class="text-[11px] text-slate-300 mt-1"><span class="text-slate-400">Tanggal &amp; Waktu:</span> ${escapeHtml(node.event_date)} · ${escapeHtml(node.event_time)}</div>`
                : '';
            const descText = isEvent ? (node.description || '') : (node.address || '');
            const descRow = descText
                ? `<div class="text-[11px] text-slate-300 mt-1 leading-snug"><span class="text-slate-400">${isEvent ? 'Detail' : 'Alamat'}:</span> ${escapeHtml(descText)}</div>`
                : '';

            return `
                <div style="min-width: 225px; max-width: 280px; font-family: inherit;">
                    <div style="font-size:10px; font-weight:700; letter-spacing:0.06em; color:#38BDF8; text-transform:uppercase;">
                        ${escapeHtml(titleBadge)}
                    </div>
                    <div style="font-size:13px; font-weight:700; color:#F8FAFC; margin-top:2px;">
                        ${escapeHtml(node.location_name || node.name)}
                    </div>
                    ${cityCountry ? `<div style="font-size:11px; color:#94A3B8;">${escapeHtml(cityCountry)}</div>` : ''}
                    <div style="margin-top:6px; padding-top:6px; border-top:1px solid #334155; font-size:11px; color:#CBD5E1;">
                        <div><span style="color:#94A3B8;">Pengiriman:</span> <strong style="color:#F8FAFC;">${escapeHtml(node.shipment_number || data.shipment_number)}</strong></div>
                        <div><span style="color:#94A3B8;">Status:</span> ${escapeHtml(node.status_label || node.status || data.current_status)}</div>
                        ${dateRow}
                        ${descRow}
                    </div>
                    <div style="margin-top:6px; padding:6px 8px; border-radius:6px; background:#0B1220; border:1px solid #1E293B; font-family:monospace; font-size:11px; color:#E2E8F0;">
                        <div>Garis Lintang: <strong style="color:#38BDF8;">${escapeHtml(node.lat_formatted)}</strong></div>
                        <div>Garis Bujur: <strong style="color:#38BDF8;">${escapeHtml(node.lng_formatted)}</strong></div>
                        <button type="button"
                            data-copy-coords="${escapeHtml(node.coords_copy)}"
                            data-copy-feedback-id="${escapeHtml(toastId)}"
                            style="margin-top:5px; width:100%; padding:3px 6px; border-radius:4px; border:1px solid #475569; background:#17243A; color:#F8FAFC; font-family:sans-serif; font-size:10px; font-weight:600; cursor:pointer;">
                            <span data-copy-label>SALIN KOORDINAT</span>
                        </button>
                    </div>
                </div>
            `;
        };

        const createMarkerIcon = (variantClass, shortText) => {
            return window.L.divIcon({
                className: 'ct-marker-wrapper',
                html: `<div class="ct-marker-pin ${variantClass}">${escapeHtml(shortText)}</div>`,
                iconSize: [null, null],
                iconAnchor: [0, 0],
                popupAnchor: [0, -14],
            });
        };

        const initMap = () => {
            const mapEl = document.getElementById(mapId);
            if (!mapEl || !window.L) return false;
            if (mapEl.dataset.ctInitialized === '1') return true;
            if (mapEl.offsetWidth === 0 || mapEl.offsetHeight === 0) return false;

            mapEl.dataset.ctInitialized = '1';

            const cfg = data.map_config || {};
            const map = window.L.map(mapEl, {
                scrollWheelZoom: false,
                zoomControl: true,
            });

            const tileLayer = window.L.tileLayer(cfg.tile_url || 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 18,
                attribution: cfg.attribution || '&copy; OpenStreetMap contributors',
            });

            tileLayer.on('tileerror', () => {
                document.getElementById(tileErrorId)?.classList.remove('hidden');
            });
            tileLayer.addTo(map);

            const bounds = [];
            const markerRegistry = {};

            const registerMarker = (key, marker, lat, lng) => {
                markerRegistry[key] = { marker, lat, lng };
                bounds.push([lat, lng]);
            };

            if (data.origin && data.origin.valid) {
                const originMarker = window.L.marker([data.origin.latitude, data.origin.longitude], {
                    icon: createMarkerIcon('ct-marker-pin--origin', '● ASAL'),
                    zIndexOffset: 200,
                }).addTo(map).bindPopup(buildPopupHtml('LOKASI ASAL', data.origin, false));
                registerMarker(data.origin.marker_key || 'origin', originMarker, data.origin.latitude, data.origin.longitude);
            }

            (data.tracking_points || []).forEach((pt) => {
                let variant = 'ct-marker-pin--tracking';
                let shortLabel = `● #${pt.sequence}`;
                let zOffset = 100 + (pt.sequence || 0);

                if (pt.is_exception && pt.is_latest) {
                    variant = 'ct-marker-pin--exception';
                    shortLabel = '▲ KENDALA · TERKINI';
                    zOffset = 450;
                } else if (pt.is_exception) {
                    variant = 'ct-marker-pin--exception';
                    shortLabel = `▲ KENDALA #${pt.sequence}`;
                    zOffset = 300;
                } else if (pt.is_latest) {
                    variant = 'ct-marker-pin--current';
                    shortLabel = '★ LOKASI SAAT INI';
                    zOffset = 400;
                }

                const marker = window.L.marker([pt.latitude, pt.longitude], {
                    icon: createMarkerIcon(variant, shortLabel),
                    zIndexOffset: zOffset,
                }).addTo(map).bindPopup(buildPopupHtml(pt.role_label_id || pt.role_label || 'TITIK PELACAKAN', pt, true));

                registerMarker(pt.marker_key || `tracking-${pt.id}`, marker, pt.latitude, pt.longitude);
            });

            if (data.destination && data.destination.valid) {
                const destMarker = window.L.marker([data.destination.latitude, data.destination.longitude], {
                    icon: createMarkerIcon('ct-marker-pin--destination', '◆ TUJUAN'),
                    zIndexOffset: 200,
                }).addTo(map).bindPopup(buildPopupHtml('LOKASI TUJUAN', data.destination, false));
                registerMarker(data.destination.marker_key || 'destination', destMarker, data.destination.latitude, data.destination.longitude);
            }

            if ((data.route_polyline || []).length >= 2) {
                window.L.polyline(data.route_polyline, {
                    color: '#38BDF8',
                    weight: 3,
                    opacity: 0.9,
                    dashArray: '7 7',
                }).addTo(map);
            }

            const fitMap = () => {
                map.invalidateSize();
                if (bounds.length > 0) {
                    map.fitBounds(bounds, { padding: [48, 48], maxZoom: 11 });
                } else {
                    map.setView([cfg.default_latitude || -2.5489, cfg.default_longitude || 118.0149], cfg.default_zoom || 5);
                }
            };

            fitMap();
            setTimeout(() => map.invalidateSize(), 200);

            const focusMarkerOnMap = (markerKey) => {
                const entry = markerRegistry[markerKey];
                if (!entry) return;

                mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                map.invalidateSize();
                map.setView([entry.lat, entry.lng], Math.max(map.getZoom(), 9), { animate: true });

                // Highlight marker icon temporarily and active panel row
                Object.values(markerRegistry).forEach(({ marker }) => {
                    marker.getElement()?.querySelector('.ct-marker-pin')?.classList.remove('ct-marker-pin--highlighted');
                });
                entry.marker.getElement()?.querySelector('.ct-marker-pin')?.classList.add('ct-marker-pin--highlighted');
                entry.marker.openPopup();

                const wrapper = document.getElementById(mapId + '-wrapper');
                wrapper?.querySelectorAll('[data-panel-marker]').forEach((card) => {
                    card.classList.toggle('bg-sky-500/10', card.getAttribute('data-panel-marker') === markerKey);
                });
            };

            // Global expose per map instance for external buttons (e.g. Geographic Summary cards)
            window.ctMapInstances = window.ctMapInstances || {};
            window.ctMapInstances[mapId] = { map, fitMap, focusMarker: focusMarkerOnMap };

            document.querySelector(`[data-fit-bounds="${mapId}"]`)?.addEventListener('click', fitMap);

            document.querySelectorAll(`[data-focus-map="${mapId}"]`).forEach((btn) => {
                btn.addEventListener('click', () => {
                    focusMarkerOnMap(btn.getAttribute('data-marker-key'));
                });
            });

            if (window.ResizeObserver) {
                new window.ResizeObserver(() => map.invalidateSize()).observe(mapEl);
            }

            window.addEventListener('cargotrace:map-visible', () => {
                map.invalidateSize();
            });

            return true;
        };

        document.addEventListener('DOMContentLoaded', () => {
            if (!initMap()) {
                const mapEl = document.getElementById(mapId);
                if (mapEl && window.ResizeObserver) {
                    const obs = new window.ResizeObserver(() => {
                        if (initMap()) obs.disconnect();
                    });
                    obs.observe(mapEl);
                }
                if (mapEl && window.IntersectionObserver) {
                    const io = new window.IntersectionObserver((entries) => {
                        if (entries.some((e) => e.isIntersecting) && initMap()) {
                            io.disconnect();
                        }
                    });
                    io.observe(mapEl);
                }
            }
        });
    })();
</script>
