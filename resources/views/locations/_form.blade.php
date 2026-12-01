@php
    $isEdit = isset($location);
@endphp

<div class="space-y-6">
    {{-- Geocoding Search, Results & Preview Panel --}}
    <div class="ct-surface-card p-6 space-y-4">
        <div class="border-b border-slate-800 pb-3">
            <h3 class="text-base font-semibold text-slate-100">Cari Lokasi / Dapatkan Koordinat</h3>
            <p class="text-xs text-slate-400">
                Cari lokasi melalui OpenStreetMap Nominatim via backend Laravel, pratinjau hasil yang cocok, dan konfirmasi sebelum menerapkan koordinat.
            </p>
        </div>

        <div class="flex flex-col gap-3 sm:flex-row">
            <input
                id="ct-geocode-search-query"
                type="text"
                value="{{ old('location_name', $isEdit ? "{$location->location_name}, {$location->city}, {$location->country}" : '') }}"
                placeholder="Masukkan pelabuhan, kota, negara, atau alamat (cth. Pelabuhan Rotterdam, Belanda)"
                class="ct-input flex-1 text-xs"
            >
            <button
                type="button"
                id="ct-geocode-search-btn"
                data-geocode-url="{{ route('geocode.lookup') }}"
                class="ct-btn-secondary text-xs shrink-0"
            >
                <x-icon name="search" class="w-4 h-4" />
                <span>Cari Koordinat</span>
            </button>
        </div>

        <p id="ct-loc-geocode-feedback" class="hidden text-xs"></p>

        {{-- Multiple Results Selection --}}
        <div id="ct-geocode-results" class="hidden space-y-2">
            <p class="text-xs font-medium text-slate-300">Pilih hasil yang cocok untuk pratinjau:</p>
            <div id="ct-geocode-results-list" class="space-y-2"></div>
            <p class="text-[10px] text-slate-500">Data geocoding &copy; kontributor OpenStreetMap (Nominatim, dengan tembolok server &amp; batas laju maks. 1 permintaan/detik).</p>
        </div>

        {{-- Preview & Confirmation Box (plots on OpenStreetMap before confirming; never silently overwrites) --}}
        <div id="ct-geocode-preview" class="hidden rounded-xl border border-sky-400/35 bg-[#0B1220] p-4 space-y-3 text-xs">
            <div class="flex items-center justify-between gap-2">
                <span class="font-semibold text-sky-400">Pratinjau Koordinat (Menunggu Konfirmasi)</span>
                @if ($isEdit)
                    <span class="text-[11px] text-slate-400">Tersimpan: {{ $location->latitude }}, {{ $location->longitude }}</span>
                @endif
            </div>
            <p id="ct-preview-name" class="font-medium text-slate-100"></p>
            <p id="ct-preview-address" class="text-slate-400"></p>
            <p class="font-mono text-slate-200">
                Usulan Lintang: <span id="ct-preview-lat" class="text-sky-400"></span> ·
                Usulan Bujur: <span id="ct-preview-lng" class="text-sky-400"></span>
            </p>
            <div id="ct-geocode-preview-map" class="ct-leaflet-map h-56 w-full rounded-lg border border-slate-800 bg-[#111C2E]"></div>
            <div class="flex flex-wrap gap-2 pt-1">
                <button type="button" id="ct-confirm-geocode" class="ct-btn-primary text-xs py-1.5 px-3">
                    Konfirmasi &amp; Terapkan Koordinat
                </button>
                <button type="button" id="ct-cancel-geocode" class="ct-btn-secondary text-xs py-1.5 px-3">
                    Batal
                </button>
            </div>
        </div>
    </div>

    {{-- Location Record Form --}}
    <div class="ct-surface-card p-6 space-y-5">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="location_name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Lokasi</label>
                <input id="location_name" name="location_name" type="text" value="{{ old('location_name', $isEdit ? $location->location_name : '') }}" required placeholder="cth. Pelabuhan Tanjung Priok" class="ct-input @error('location_name') border-red-500/70 @enderror">
                @error('location_name')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="city" class="mb-1.5 block text-xs font-medium text-slate-300">Kota</label>
                <input id="city" name="city" type="text" value="{{ old('city', $isEdit ? $location->city : '') }}" required placeholder="Jakarta" class="ct-input @error('city') border-red-500/70 @enderror">
                @error('city')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="country" class="mb-1.5 block text-xs font-medium text-slate-300">Negara</label>
                <input id="country" name="country" type="text" value="{{ old('country', $isEdit ? $location->country : '') }}" required placeholder="Indonesia" class="ct-input @error('country') border-red-500/70 @enderror">
                @error('country')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="latitude" class="mb-1.5 block text-xs font-medium text-slate-300">Garis Lintang (-90 hingga 90)</label>
                <input id="latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ old('latitude', $isEdit ? $location->latitude : '') }}" required placeholder="-6.1045000" class="ct-input font-mono @error('latitude') border-red-500/70 @enderror">
                @error('latitude')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="longitude" class="mb-1.5 block text-xs font-medium text-slate-300">Garis Bujur (-180 hingga 180)</label>
                <input id="longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ old('longitude', $isEdit ? $location->longitude : '') }}" required placeholder="106.8805000" class="ct-input font-mono @error('longitude') border-red-500/70 @enderror">
                @error('longitude')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="address" class="mb-1.5 block text-xs font-medium text-slate-300">Alamat Fasilitas</label>
            <textarea id="address" name="address" rows="2" required class="ct-input @error('address') border-red-500/70 @enderror">{{ old('address', $isEdit ? $location->address : '') }}</textarea>
            @error('address')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-xs font-medium text-slate-300">Deskripsi <span class="text-slate-500">(Opsional)</span></label>
            <textarea id="description" name="description" rows="2" class="ct-input">{{ old('description', $isEdit ? $location->description : '') }}</textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('locations.index') }}" class="ct-btn-secondary text-xs">Batal</a>
            <button type="submit" data-loading-text="Menyimpan lokasi..." class="ct-btn-primary text-xs">
                {{ $isEdit ? 'Perbarui Lokasi' : 'Simpan Lokasi' }}
            </button>
        </div>
    </div>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.addEventListener('DOMContentLoaded', () => {
        const searchBtn = document.getElementById('ct-geocode-search-btn');
        const queryInput = document.getElementById('ct-geocode-search-query');
        const feedback = document.getElementById('ct-loc-geocode-feedback');
        const resultsWrap = document.getElementById('ct-geocode-results');
        const resultsList = document.getElementById('ct-geocode-results-list');
        const previewBox = document.getElementById('ct-geocode-preview');
        const confirmBtn = document.getElementById('ct-confirm-geocode');
        const cancelBtn = document.getElementById('ct-cancel-geocode');
        let selectedCandidate = null;
        let previewMap = null;
        let previewMarker = null;

        if (!searchBtn) return;

        const showPreview = (item) => {
            selectedCandidate = item;
            document.getElementById('ct-preview-name').textContent = item.location_name || item.display_name;
            document.getElementById('ct-preview-address').textContent = item.formatted_address || item.display_name;
            document.getElementById('ct-preview-lat').textContent = Number(item.latitude).toFixed(6) + '°';
            document.getElementById('ct-preview-lng').textContent = Number(item.longitude).toFixed(6) + '°';
            previewBox.classList.remove('hidden');

            const mapEl = document.getElementById('ct-geocode-preview-map');
            if (mapEl && window.L) {
                if (!previewMap) {
                    previewMap = window.L.map(mapEl, { scrollWheelZoom: false });
                    window.L.tileLayer(@json(config('cargotrace.map.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png')), {
                        maxZoom: 18,
                        attribution: @json(config('cargotrace.map.attribution', '&copy; OpenStreetMap contributors')),
                    }).addTo(previewMap);
                }

                const lat = Number(item.latitude);
                const lng = Number(item.longitude);
                const previewIcon = window.L.divIcon({
                    className: 'ct-marker-wrapper',
                    html: '<div class="ct-marker-pin ct-marker-pin--current">★ PRATINJAU</div>',
                    iconSize: [null, null],
                    iconAnchor: [0, 0],
                    popupAnchor: [0, -14],
                });

                if (previewMarker) {
                    previewMarker.setLatLng([lat, lng]);
                } else {
                    previewMarker = window.L.marker([lat, lng], { icon: previewIcon }).addTo(previewMap);
                }

                const popupEl = document.createElement('div');
                const titleEl = document.createElement('strong');
                titleEl.textContent = item.location_name || item.display_name;
                const coordEl = document.createElement('div');
                coordEl.style.fontFamily = 'monospace';
                coordEl.textContent = `${lat.toFixed(6)}°, ${lng.toFixed(6)}°`;
                popupEl.append(titleEl, coordEl);
                previewMarker.bindPopup(popupEl).openPopup();

                setTimeout(() => {
                    previewMap.invalidateSize();
                    previewMap.setView([lat, lng], 12);
                }, 60);
            }
        };

        searchBtn.addEventListener('click', async () => {
            const fallbackQuery = [
                document.getElementById('location_name')?.value.trim(),
                document.getElementById('city')?.value.trim(),
                document.getElementById('country')?.value.trim(),
            ].filter(Boolean).join(', ');
            const query = queryInput.value.trim() || fallbackQuery;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (query.length < 2) {
                feedback.classList.remove('hidden', 'text-green-400');
                feedback.classList.add('text-red-400');
                feedback.textContent = 'Masukkan kata kunci lokasi minimal 2 karakter untuk mencari koordinat.';
                return;
            }
            searchBtn.disabled = true;
            previewBox.classList.add('hidden');
            resultsWrap.classList.add('hidden');

            try {
                const res = await fetch(searchBtn.dataset.geocodeUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ query, limit: 5 }),
                });
                const data = await res.json();
                feedback.classList.remove('hidden', 'text-red-400', 'text-green-400');

                if (res.ok && data.ok && Array.isArray(data.results) && data.results.length > 0) {
                    feedback.textContent = `Ditemukan ${data.results.length} lokasi yang cocok. Pilih salah satu untuk pratinjau sebelum diterapkan.`;
                    feedback.classList.add('text-green-400');
                    resultsList.innerHTML = '';

                    data.results.forEach((item) => {
                        const row = document.createElement('button');
                        row.type = 'button';
                        row.className = 'w-full text-left rounded-lg border border-slate-800 bg-[#0B1220] px-3.5 py-2.5 text-xs hover:border-sky-400/50 transition';

                        const nameSpan = document.createElement('span');
                        nameSpan.className = 'block font-medium text-slate-100';
                        nameSpan.textContent = item.display_name;

                        const coordsSpan = document.createElement('span');
                        coordsSpan.className = 'block font-mono text-[11px] text-sky-400 mt-0.5';
                        coordsSpan.textContent = `${Number(item.latitude).toFixed(6)}°, ${Number(item.longitude).toFixed(6)}°`;

                        row.append(nameSpan, coordsSpan);
                        row.addEventListener('click', () => showPreview(item));
                        resultsList.appendChild(row);
                    });

                    resultsWrap.classList.remove('hidden');
                    showPreview(data.results[0]);
                } else {
                    feedback.textContent = data.error || data.errors?.query?.[0] || data.message || 'Tidak ditemukan koordinat yang cocok.';
                    feedback.classList.add('text-red-400');
                }
            } catch {
                feedback.classList.remove('hidden');
                feedback.classList.add('text-red-400');
                feedback.textContent = 'Permintaan layanan geocoding gagal.';
            } finally {
                searchBtn.disabled = false;
            }
        });

        confirmBtn?.addEventListener('click', () => {
            if (!selectedCandidate) return;
            document.getElementById('latitude').value = selectedCandidate.latitude;
            document.getElementById('longitude').value = selectedCandidate.longitude;
            if (!document.getElementById('location_name').value.trim() && selectedCandidate.location_name) {
                document.getElementById('location_name').value = selectedCandidate.location_name;
            }
            if (!document.getElementById('city').value.trim() && selectedCandidate.city) {
                document.getElementById('city').value = selectedCandidate.city;
            }
            if (!document.getElementById('country').value.trim() && selectedCandidate.country) {
                document.getElementById('country').value = selectedCandidate.country;
            }
            if (!document.getElementById('address').value.trim() && selectedCandidate.formatted_address) {
                document.getElementById('address').value = selectedCandidate.formatted_address;
            }
            feedback.classList.remove('hidden', 'text-red-400');
            feedback.classList.add('text-green-400');
            feedback.textContent = `Koordinat terkonfirmasi (${selectedCandidate.latitude}, ${selectedCandidate.longitude}) diterapkan. Simpan formulir untuk menyimpan perubahan.`;
            previewBox.classList.add('hidden');
        });

        cancelBtn?.addEventListener('click', () => {
            selectedCandidate = null;
            previewBox.classList.add('hidden');
        });
    });
</script>
