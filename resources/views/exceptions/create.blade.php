<x-app-layout title="Laporkan Kendala" page-title="Laporkan Kendala Pengiriman">
    <div class="space-y-6 max-w-2xl">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Catat kendala operasional baru pada pengiriman aktif.</p>
            <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs">Kembali ke Kendala</a>
        </div>

        <form method="POST" action="{{ route('exceptions.store') }}" class="ct-surface-card p-6 space-y-4" data-loading-form>
            @csrf

            <div>
                <label for="shipment_id" class="mb-1.5 block text-xs font-medium text-slate-300">Pengiriman</label>
                <select id="shipment_id" name="shipment_id" required class="ct-input">
                    <option value="">Pilih pengiriman...</option>
                    @foreach ($shipments as $shipment)
                        <option value="{{ $shipment->id }}" @selected((string) old('shipment_id', $selectedShipmentId) === (string) $shipment->id)>
                            {{ $shipment->shipment_number }} ({{ $shipment->statusLabel() }})
                        </option>
                    @endforeach
                </select>
                @error('shipment_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="exception_type" class="mb-1.5 block text-xs font-medium text-slate-300">Jenis Kendala</label>
                    <select id="exception_type" name="exception_type" required class="ct-input">
                        @foreach ($types as $t)
                            <option value="{{ $t }}" @selected(old('exception_type') === $t)>{{ \App\Support\CargoLabels::exceptionType($t) }}</option>
                        @endforeach
                    </select>
                    @error('exception_type')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="severity" class="mb-1.5 block text-xs font-medium text-slate-300">Tingkat Keparahan</label>
                    <select id="severity" name="severity" required class="ct-input">
                        @foreach ($severities as $s)
                            <option value="{{ $s }}" @selected(old('severity') === $s)>{{ \App\Support\CargoLabels::severity($s) }}</option>
                        @endforeach
                    </select>
                    @error('severity')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="detected_at" class="mb-1.5 block text-xs font-medium text-slate-300">Waktu Terdeteksi</label>
                    <input id="detected_at" name="detected_at" type="datetime-local" value="{{ old('detected_at', now()->format('Y-m-d\TH:i')) }}" class="ct-input">
                    @error('detected_at')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-xs font-medium text-slate-300">Deskripsi Kendala</label>
                <textarea id="description" name="description" rows="3" required placeholder="Jelaskan insiden, akar masalah, dan perkiraan dampak operasional..." class="ct-input">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                <input type="hidden" name="log_tracking_event" value="0">
                <input type="checkbox" name="log_tracking_event" value="1" @checked(old('log_tracking_event', '1') == '1') class="h-4 w-4 rounded border-slate-700 bg-[#0B1220] text-[#2563EB]">
                <span>Catat kejadian kendala pada lini masa pelacakan pengiriman</span>
            </label>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs">Batal</a>
                <button type="submit" data-loading-text="Mengirim..." class="ct-btn-primary text-xs">Kirim Laporan Kendala</button>
            </div>
        </form>
    </div>
</x-app-layout>
