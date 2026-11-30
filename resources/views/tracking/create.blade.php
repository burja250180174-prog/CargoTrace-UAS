<x-app-layout title="Catat Pelacakan" page-title="Catat Kejadian Pelacakan">
    <div class="space-y-6 max-w-3xl">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Tambahkan catatan tahapan atau kendala yang bersifat permanen pada pengiriman.</p>
            <a href="{{ route('tracking-events.index') }}" class="ct-btn-secondary text-xs">Kembali ke Daftar</a>
        </div>

        <form method="POST" action="{{ route('tracking-events.store') }}" class="ct-surface-card p-6 space-y-5" data-loading-form>
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="shipment_id" class="mb-1.5 block text-xs font-medium text-slate-300">Pengiriman</label>
                    <select id="shipment_id" name="shipment_id" required class="ct-input @error('shipment_id') border-red-500/70 @enderror">
                        <option value="">Pilih pengiriman aktif...</option>
                        @foreach ($shipments as $s)
                            <option value="{{ $s->id }}"
                                    data-current-status="{{ $s->current_status }}"
                                    @selected((string) old('shipment_id', $selectedShipmentId) === (string) $s->id)>
                                {{ $s->shipment_number }} — Status Saat Ini: {{ $s->statusLabel() }} ({{ $s->originLocation->city }} → {{ $s->destinationLocation->city }})
                            </option>
                        @endforeach
                    </select>
                    @error('shipment_id') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-medium text-slate-300">Status Siklus Hidup</label>
                    <select id="status" name="status" required class="ct-input @error('status') border-red-500/70 @enderror">
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}" @selected(old('status') === $st)>{{ \App\Support\CargoLabels::shipmentStatus($st) }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">Urutan yang diizinkan: Dibuat → Dijadwalkan → Telah Dijemput → Dalam Perjalanan → Terkirim.</p>
                    @error('status') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="event_category" class="mb-1.5 block text-xs font-medium text-slate-300">Kategori Kejadian</label>
                    <select id="event_category" name="event_category" required class="ct-input @error('event_category') border-red-500/70 @enderror">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}" @selected(old('event_category', \App\Models\TrackingEvent::CATEGORY_NORMAL) === $cat)>{{ \App\Support\CargoLabels::eventCategory($cat) }}</option>
                        @endforeach
                    </select>
                    @error('event_category') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="occurred_at" class="mb-1.5 block text-xs font-medium text-slate-300">Tanggal &amp; Waktu Kejadian</label>
                    <input id="occurred_at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required class="ct-input @error('occurred_at') border-red-500/70 @enderror">
                    @error('occurred_at') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="location_id" class="mb-1.5 block text-xs font-medium text-slate-300">Lokasi Terdaftar <span class="text-slate-500">(Opsional)</span></label>
                    <select id="location_id" name="location_id" class="ct-input @error('location_id') border-red-500/70 @enderror">
                        <option value="">Ketik lokasi manual...</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}"
                                    data-name="{{ $loc->displayLabel() }}"
                                    data-lat="{{ $loc->latitude }}"
                                    data-lng="{{ $loc->longitude }}"
                                    @selected((string) old('location_id') === (string) $loc->id)>
                                {{ $loc->displayLabel() }}
                            </option>
                        @endforeach
                    </select>
                    @error('location_id') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="location_name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Lokasi Saat Kejadian <span class="text-slate-500">(Tersimpan dalam riwayat)</span></label>
                    <input id="location_name" name="location_name" type="text" value="{{ old('location_name') }}" placeholder="cth. Pelabuhan Singapura (PSA Tuas)" class="ct-input @error('location_name') border-red-500/70 @enderror">
                    @error('location_name') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="latitude" class="mb-1.5 block text-xs font-medium text-slate-300">Garis Lintang <span class="text-slate-500">(Opsional, -90..90)</span></label>
                    <input id="latitude" name="latitude" type="number" step="0.0000001" min="-90" max="90" value="{{ old('latitude') }}" class="ct-input font-mono @error('latitude') border-red-500/70 @enderror">
                    @error('latitude') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="longitude" class="mb-1.5 block text-xs font-medium text-slate-300">Garis Bujur <span class="text-slate-500">(Opsional, -180..180)</span></label>
                    <input id="longitude" name="longitude" type="number" step="0.0000001" min="-180" max="180" value="{{ old('longitude') }}" class="ct-input font-mono @error('longitude') border-red-500/70 @enderror">
                    @error('longitude') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="description" class="mb-1.5 block text-xs font-medium text-slate-300">Deskripsi Kejadian</label>
                    <textarea id="description" name="description" rows="3" required placeholder="Jelaskan kedatangan kapal, pemeriksaan bea cukai, keluar gerbang, atau kendala..." class="ct-input @error('description') border-red-500/70 @enderror">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('tracking-events.index') }}" class="ct-btn-secondary text-xs">Batal</a>
                <button type="submit" data-loading-text="Mencatat kejadian..." class="ct-btn-primary text-xs">Catat Kejadian Pelacakan</button>
            </div>
        </form>
    </div>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', () => {
            const locSelect = document.getElementById('location_id');
            const nameInput = document.getElementById('location_name');
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');

            locSelect?.addEventListener('change', () => {
                const opt = locSelect.selectedOptions[0];
                if (!opt || !opt.value) return;
                if (opt.dataset.name) nameInput.value = opt.dataset.name;
                if (opt.dataset.lat) latInput.value = opt.dataset.lat;
                if (opt.dataset.lng) lngInput.value = opt.dataset.lng;
            });
        });
    </script>
</x-app-layout>
