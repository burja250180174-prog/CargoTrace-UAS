@props([
    'label' => 'KONDISI CUACA',
    'weather' => [],
    'latitude' => null,
    'longitude' => null,
    'locationName' => '',
    'city' => '',
    'country' => '',
])

@php
    $cardId = 'ct-weather-' . uniqid();
    $hasCoords = $latitude !== null && $longitude !== null && empty($weather['missing_coordinates']);
    $autoRefreshMinutes = max(1, (int) config('cargotrace.external_apis.weather.auto_refresh_minutes', 15));

    $status = strtoupper((string) ($weather['data_status'] ?? (! empty($weather['ok']) ? (! empty($weather['stale']) ? 'STALE' : (! empty($weather['cached']) ? 'CACHED' : 'LIVE')) : 'ERROR')));
    $statusLabel = match ($status) {
        'LIVE' => 'LANGSUNG',
        'CACHED' => 'TEMBOLOK',
        'STALE' => 'KEDALUWARSA',
        default => 'GALAT',
    };
    $statusBadgeClass = match ($status) {
        'LIVE' => 'bg-green-500/20 text-green-300 border-green-400/40',
        'CACHED' => 'bg-sky-500/20 text-sky-300 border-sky-400/40',
        'STALE' => 'bg-amber-500/20 text-amber-300 border-amber-400/40',
        default => 'bg-red-500/20 text-red-300 border-red-400/40',
    };

    $resolvedCity = $weather['city'] ?? $city;
    $resolvedCountry = $weather['country'] ?? $country;
    $cityCountry = trim(($resolvedCity ?: '') . ', ' . ($resolvedCountry ?: ''), ', ');
    $refreshUrl = $hasCoords ? route('weather.show', [
        'latitude' => $latitude,
        'longitude' => $longitude,
        'location_name' => $locationName,
        'city' => $resolvedCity,
        'country' => $resolvedCountry,
    ]) : null;
@endphp

<section
    id="{{ $cardId }}"
    class="ct-surface-card p-5 flex flex-col justify-between space-y-3 text-xs"
    data-weather-card="{{ $cardId }}"
    data-refresh-url="{{ $refreshUrl ?? '' }}"
    data-auto-refresh-ms="{{ $autoRefreshMinutes * 60 * 1000 }}"
>
    {{-- Header Row --}}
    <div class="space-y-2 border-b border-slate-800 pb-3">
        <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-sky-400">{{ $label }}</span>
            <span data-weather-status class="inline-flex items-center rounded border px-2 py-0.5 text-[10px] font-bold tracking-wider {{ $statusBadgeClass }}">
                {{ $statusLabel }}
            </span>
        </div>

        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <h3 class="truncate text-sm font-semibold text-slate-100">{{ $weather['location_name'] ?? ($locationName ?: 'Lokasi Tidak Tersedia') }}</h3>
                @if ($cityCountry !== '')
                    <p class="truncate text-[11px] text-slate-400">{{ $cityCountry }}</p>
                @endif
            </div>

            @if ($refreshUrl)
                <button
                    type="button"
                    data-weather-refresh="{{ $cardId }}"
                    class="shrink-0 inline-flex items-center gap-1 rounded border border-sky-400/40 bg-sky-500/10 px-2.5 py-1 text-[10px] font-bold tracking-wide text-sky-300 hover:bg-sky-500/20 transition">
                    <span data-refresh-text>PERBARUI CUACA</span>
                </button>
            @endif
        </div>
    </div>

    {{-- Weather Body --}}
    <div data-weather-body class="space-y-3 flex-1">
        @if (! $hasCoords)
            <div class="rounded-lg border border-amber-500/25 bg-amber-500/10 p-3.5 text-xs text-amber-300">
                Cuaca tidak tersedia karena koordinat geografis tidak lengkap.
            </div>
        @elseif (! empty($weather['ok']))
            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-800 bg-[#0B1220] p-3.5">
                <div class="flex items-center gap-3 min-w-0">
                    <x-weather-icon :type="$weather['icon_type'] ?? 'variable'" :is-day="(bool) ($weather['is_day'] ?? true)" />
                    <div class="min-w-0">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-3xl font-bold tracking-tight text-slate-50">
                                {{ $weather['temperature_c'] !== null ? number_format((float) $weather['temperature_c'], 1) . '°C' : 'Tidak tersedia' }}
                            </span>
                        </div>
                        <p class="text-xs font-semibold text-sky-300">{{ $weather['condition'] ?? 'Kondisi bervariasi' }}</p>
                        <p class="text-[11px] text-slate-400 leading-snug">{{ $weather['description'] ?? '' }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Terasa Seperti</span>
                    <span class="font-semibold text-slate-100">
                        {{ isset($weather['apparent_temperature_c']) && $weather['apparent_temperature_c'] !== null ? number_format((float) $weather['apparent_temperature_c'], 1) . '°C' : 'Tidak tersedia' }}
                    </span>
                </div>
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Kelembapan</span>
                    <span class="font-semibold text-slate-100">
                        {{ isset($weather['humidity_percent']) && $weather['humidity_percent'] !== null ? $weather['humidity_percent'] . '%' : 'Tidak tersedia' }}
                    </span>
                </div>
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Kecepatan Angin</span>
                    <span class="font-semibold text-slate-100">
                        {{ isset($weather['wind_speed_kmh']) && $weather['wind_speed_kmh'] !== null ? number_format((float) $weather['wind_speed_kmh'], 1) . ' km/j' : 'Tidak tersedia' }}
                    </span>
                </div>
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Arah Angin</span>
                    <span class="font-semibold text-slate-100">
                        @if (isset($weather['wind_direction_deg']) && $weather['wind_direction_deg'] !== null)
                            {{ $weather['wind_direction_cardinal'] ?? '' }} ({{ $weather['wind_direction_deg'] }}°)
                        @else
                            Tidak tersedia
                        @endif
                    </span>
                </div>
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Curah Hujan</span>
                    <span class="font-semibold text-slate-100">
                        {{ isset($weather['precipitation_mm']) && $weather['precipitation_mm'] !== null ? number_format((float) $weather['precipitation_mm'], 2) . ' mm' : 'Tidak tersedia' }}
                    </span>
                </div>
                <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                    <span class="block text-[10px] text-slate-400">Tutupan Awan</span>
                    <span class="font-semibold text-slate-100">
                        {{ isset($weather['cloud_cover_percent']) && $weather['cloud_cover_percent'] !== null ? $weather['cloud_cover_percent'] . '%' : 'Tidak tersedia' }}
                    </span>
                </div>
            </div>

            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2 font-mono text-[10px] text-slate-300 space-y-0.5">
                <div>Koordinat: <span class="text-sky-300">{{ number_format((float) $latitude, 6) }}°, {{ number_format((float) $longitude, 6) }}°</span></div>
                <div>Waktu Observasi: <span class="text-slate-100">{{ $weather['observed_at'] ?? 'Tidak tersedia' }} {{ $weather['timezone_abbreviation'] ?? '' }}</span></div>
                <div>Diambil Sistem: <span class="text-slate-200">{{ $weather['fetched_at_label'] ?? ($weather['updated_at'] ?? 'Tidak tersedia') }}</span></div>
                <div>Penyedia Cuaca: <span class="text-slate-200">{{ $weather['source'] ?? 'Open-Meteo' }}</span></div>
            </div>

            @if (! empty($weather['warning']))
                <p class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-2.5 text-[11px] text-amber-300">
                    {{ $weather['warning'] }}
                </p>
            @endif
        @else
            <div class="rounded-lg border border-red-500/30 bg-red-500/10 p-3 text-xs text-red-300 space-y-1">
                <p class="font-semibold">Cuaca tidak tersedia</p>
                <p>{{ $weather['error'] ?? 'Layanan cuaca Open-Meteo tidak dapat dihubungi.' }}</p>
                <p class="font-mono text-[10px] text-slate-300 pt-1">Koordinat: {{ number_format((float) $latitude, 6) }}°, {{ number_format((float) $longitude, 6) }}°</p>
            </div>
        @endif

        <div data-weather-inline-error class="hidden rounded-lg border border-red-500/30 bg-red-500/10 p-2 text-[11px] text-red-300"></div>
    </div>

    <p class="text-[10px] text-slate-500 pt-2 border-t border-slate-800/70 leading-relaxed">
        Cuaca Terkini ({{ $weather['source'] ?? 'Open-Meteo' }} model output) — informasi kontekstual saja, tidak membuktikan atau memprediksi keterlambatan pengiriman.
    </p>
</section>

@once
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    window.ctRenderWeatherSvg = function (iconType, isDay) {
        const night = isDay === false;
        switch (iconType) {
            case 'clear':
                return night
                    ? `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Cerah"><path d="M40.5 14.5A18 18 0 1 0 51 42.2 14.5 14.5 0 0 1 40.5 14.5Z" fill="#FCD34D" stroke="#F59E0B" stroke-width="2.5" stroke-linejoin="round"/><circle cx="47" cy="18" r="2" fill="#FEF08A"/></svg>`
                    : `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Cerah"><circle cx="32" cy="32" r="12" fill="#FBBF24" stroke="#F59E0B" stroke-width="2.5"/><path d="M32 8v6M32 50v6M8 32h6M50 32h6M15.1 15.1l4.2 4.2M44.7 44.7l4.2 4.2M48.9 15.1l-4.2 4.2M19.3 44.7l-4.2 4.2" stroke="#FBBF24" stroke-width="3" stroke-linecap="round"/></svg>`;
            case 'mostly_clear':
            case 'partly_cloudy':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Cerah berawan">${night ? '<path d="M26 14a11 11 0 1 0 10.2 15A9.2 9.2 0 0 1 26 14Z" fill="#FCD34D"/>' : '<circle cx="24" cy="24" r="9" fill="#FBBF24"/>'}<path d="M22 47h24a8 8 0 0 0 1.4-15.9 11 11 0 0 0-21.2-2.2A9 9 0 0 0 22 47Z" fill="#E2E8F0" stroke="#94A3B8" stroke-width="2" stroke-linejoin="round"/></svg>`;
            case 'cloudy':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Berawan"><path d="M18 46h28a9 9 0 0 0 1.6-17.8 12.5 12.5 0 0 0-24.1-2.5A10 10 0 0 0 18 46Z" fill="#CBD5E1" stroke="#94A3B8" stroke-width="2.5" stroke-linejoin="round"/></svg>`;
            case 'fog':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Berkabut"><path d="M18 33h26a7 7 0 0 0 1.2-13.9A9.5 9.5 0 0 0 26.8 17a7.8 7.8 0 0 0-8.8 16Z" fill="#CBD5E1"/><path d="M14 40h36M18 47h28M22 54h20" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/></svg>`;
            case 'drizzle':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Gerimis"><path d="M18 37h27a8 8 0 0 0 1.4-15.9A11 11 0 0 0 25.1 19a9 9 0 0 0-7.1 18Z" fill="#CBD5E1"/><path d="M23 44l-2 5M33 44l-2 5M43 44l-2 5" stroke="#38BDF8" stroke-width="2.8" stroke-linecap="round"/></svg>`;
            case 'rain':
            case 'showers':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Hujan"><path d="M17 36h29a8 8 0 0 0 1.5-15.9A11.5 11.5 0 0 0 25.4 18a9 9 0 0 0-8.4 18Z" fill="#94A3B8"/><path d="M22 42l-3 9M32 42l-3 9M42 42l-3 9" stroke="#38BDF8" stroke-width="3" stroke-linecap="round"/></svg>`;
            case 'snow':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Salju"><path d="M18 36h28a8 8 0 0 0 1.4-15.9A11 11 0 0 0 26.1 18a9 9 0 0 0-8.1 18Z" fill="#E2E8F0"/><circle cx="23" cy="45" r="2.2" fill="#BAE6FD"/><circle cx="32" cy="49" r="2.2" fill="#BAE6FD"/><circle cx="41" cy="45" r="2.2" fill="#BAE6FD"/></svg>`;
            case 'thunderstorm':
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Badai petir"><path d="M17 35h29a8 8 0 0 0 1.5-15.9A11.5 11.5 0 0 0 25.4 17a9 9 0 0 0-8.4 18Z" fill="#64748B"/><path d="M34 36l-6 10h6l-4 10 11-13h-6l4-7h-5Z" fill="#FACC15"/></svg>`;
            default:
                return `<svg viewBox="0 0 64 64" fill="none" class="h-14 w-14 shrink-0" aria-label="Cuaca"><circle cx="24" cy="24" r="8" fill="#FBBF24"/><path d="M20 46h25a8 8 0 0 0 1.4-15.9 10.5 10.5 0 0 0-20.3-2A8.5 8.5 0 0 0 20 46Z" fill="#CBD5E1"/></svg>`;
        }
    };
</script>
@endonce

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    (function () {
        const cardId = @json($cardId);
        const escapeHtml = (v) => {
            const div = document.createElement('div');
            div.textContent = v == null ? '' : String(v);
            return div.innerHTML;
        };

        const statusClasses = {
            LIVE: 'bg-green-500/20 text-green-300 border-green-400/40',
            CACHED: 'bg-sky-500/20 text-sky-300 border-sky-400/40',
            STALE: 'bg-amber-500/20 text-amber-300 border-amber-400/40',
            ERROR: 'bg-red-500/20 text-red-300 border-red-400/40',
        };

        const statusLabels = {
            LIVE: 'LANGSUNG',
            CACHED: 'TEMBOLOK',
            STALE: 'KEDALUWARSA',
            ERROR: 'GALAT',
        };

        const setStatusBadge = (container, statusText) => {
            const badge = container.querySelector('[data-weather-status]');
            if (!badge) return;
            const upper = String(statusText || 'ERROR').toUpperCase();
            badge.textContent = statusLabels[upper] || statusLabels.ERROR;
            badge.className = 'inline-flex items-center rounded border px-2 py-0.5 text-[10px] font-bold tracking-wider ' + (statusClasses[upper] || statusClasses.ERROR);
        };

        const refreshCard = async (force = true) => {
            const container = document.getElementById(cardId);
            if (!container) return;

            const baseUrl = container.dataset.refreshUrl;
            if (!baseUrl) return;

            const btn = container.querySelector(`[data-weather-refresh="${cardId}"]`);
            const btnLabel = btn?.querySelector('[data-refresh-text]');
            const body = container.querySelector('[data-weather-body]');
            const inlineErr = container.querySelector('[data-weather-inline-error]');

            if (btn) btn.disabled = true;
            if (btnLabel) btnLabel.textContent = 'MEMPERBARUI...';
            if (inlineErr) {
                inlineErr.classList.add('hidden');
                inlineErr.textContent = '';
            }

            try {
                const url = baseUrl + (baseUrl.includes('?') ? '&' : '?') + (force ? 'force=1' : 'force=0');
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                const payload = await res.json();
                const w = payload.data || {};

                if (w.ok) {
                    const statusLabel = (w.data_status || (w.stale ? 'stale' : (w.cached ? 'cached' : 'live'))).toUpperCase();
                    setStatusBadge(container, statusLabel);

                    const fmtNum = (val, decimals, unit) => (val === null || val === undefined) ? 'Tidak tersedia' : `${Number(val).toFixed(decimals)}${unit}`;
                    const humidityStr = (w.humidity_percent === null || w.humidity_percent === undefined) ? 'Tidak tersedia' : `${w.humidity_percent}%`;
                    const windDirStr = (w.wind_direction_deg === null || w.wind_direction_deg === undefined)
                        ? 'Tidak tersedia'
                        : `${escapeHtml(w.wind_direction_cardinal || '')} (${w.wind_direction_deg}°)`;
                    const cloudStr = (w.cloud_cover_percent === null || w.cloud_cover_percent === undefined) ? 'Tidak tersedia' : `${w.cloud_cover_percent}%`;
                    const latStr = Number(w.latitude).toFixed(6) + '°';
                    const lngStr = Number(w.longitude).toFixed(6) + '°';
                    const warningHtml = w.warning
                        ? `<p class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-2.5 text-[11px] text-amber-300">${escapeHtml(w.warning)}</p>`
                        : '';

                    body.innerHTML = `
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-800 bg-[#0B1220] p-3.5">
                            <div class="flex items-center gap-3 min-w-0">
                                ${window.ctRenderWeatherSvg(w.icon_type || 'variable', w.is_day !== false)}
                                <div class="min-w-0">
                                    <div class="text-3xl font-bold tracking-tight text-slate-50">${fmtNum(w.temperature_c, 1, '°C')}</div>
                                    <p class="text-xs font-semibold text-sky-300">${escapeHtml(w.condition || '')}</p>
                                    <p class="text-[11px] text-slate-400 leading-snug">${escapeHtml(w.description || '')}</p>
                                </div>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2 text-[11px]">
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Terasa Seperti</span>
                                <span class="font-semibold text-slate-100">${fmtNum(w.apparent_temperature_c, 1, '°C')}</span>
                            </div>
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Kelembapan</span>
                                <span class="font-semibold text-slate-100">${humidityStr}</span>
                            </div>
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Kecepatan Angin</span>
                                <span class="font-semibold text-slate-100">${fmtNum(w.wind_speed_kmh, 1, ' km/j')}</span>
                            </div>
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Arah Angin</span>
                                <span class="font-semibold text-slate-100">${windDirStr}</span>
                            </div>
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Curah Hujan</span>
                                <span class="font-semibold text-slate-100">${fmtNum(w.precipitation_mm, 2, ' mm')}</span>
                            </div>
                            <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2">
                                <span class="block text-[10px] text-slate-400">Tutupan Awan</span>
                                <span class="font-semibold text-slate-100">${cloudStr}</span>
                            </div>
                        </div>
                        <div class="rounded-lg border border-slate-800/80 bg-[#0B1220] px-3 py-2 font-mono text-[10px] text-slate-300 space-y-0.5">
                            <div>Koordinat: <span class="text-sky-300">${latStr}, ${lngStr}</span></div>
                            <div>Waktu Observasi: <span class="text-slate-100">${escapeHtml(w.observed_at || 'Tidak tersedia')} ${escapeHtml(w.timezone_abbreviation || '')}</span></div>
                            <div>Diambil Sistem: <span class="text-slate-200">${escapeHtml(w.fetched_at_label || w.updated_at || 'Tidak tersedia')}</span></div>
                            <div>Penyedia Cuaca: <span class="text-slate-200">${escapeHtml(w.source || 'Open-Meteo')}</span></div>
                        </div>
                        ${warningHtml}
                        <div data-weather-inline-error class="hidden rounded-lg border border-red-500/30 bg-red-500/10 p-2 text-[11px] text-red-300"></div>
                    `;
                } else {
                    setStatusBadge(container, 'ERROR');
                    // Preserve any currently displayed measurements; show understandable retryable error
                    if (inlineErr) {
                        inlineErr.textContent = w.error || 'Gagal memperbarui cuaca dari Open-Meteo. Data sebelumnya dipertahankan.';
                        inlineErr.classList.remove('hidden');
                    }
                }
            } catch {
                // Network error: preserve previously displayed weather card content and notify clearly
                const errBox = container.querySelector('[data-weather-inline-error]');
                if (errBox) {
                    errBox.textContent = 'Gagal terhubung ke server untuk pembaruan cuaca. Silakan coba lagi.';
                    errBox.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
                if (btnLabel) btnLabel.textContent = 'PERBARUI CUACA';
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById(cardId);
            if (!container || !container.dataset.refreshUrl) return;

            const btn = container.querySelector(`[data-weather-refresh="${cardId}"]`);
            btn?.addEventListener('click', () => refreshCard(true));

            const intervalMs = Number(container.dataset.autoRefreshMs || 900000);
            let timerId = null;

            const scheduleNext = () => {
                if (timerId) clearInterval(timerId);
                if (document.visibilityState === 'visible') {
                    timerId = setInterval(() => {
                        if (document.visibilityState === 'visible') {
                            refreshCard(true);
                        }
                    }, intervalMs);
                }
            };

            scheduleNext();
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    scheduleNext();
                } else if (timerId) {
                    clearInterval(timerId);
                    timerId = null;
                }
            });
        });
    })();
</script>
