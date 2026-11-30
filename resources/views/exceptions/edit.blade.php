<x-app-layout title="Ubah Kendala #{{ $exception->id }}" page-title="Perbarui Status Kendala">
    <div class="space-y-6 max-w-2xl">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-slate-300">
                    Pengiriman <span class="font-mono text-sky-400">{{ $exception->shipment->shipment_number }}</span> · {{ $exception->typeLabel() }}
                </p>
                <p class="text-xs text-slate-400">Terdeteksi pada {{ $exception->detected_at->translatedFormat('d M Y, H:i') }} oleh {{ $exception->reporter->name }}</p>
            </div>
            <a href="{{ route('exceptions.show', $exception) }}" class="ct-btn-secondary text-xs">Kembali ke Detail</a>
        </div>

        <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="ct-surface-card p-6 space-y-4" data-loading-form>
            @csrf
            @method('PATCH')

            <div class="rounded-lg border border-slate-800 bg-[#0B1220] p-4 text-xs text-slate-300">
                <p class="font-semibold text-slate-200 mb-1">Laporan Kendala Awal</p>
                <p>{{ $exception->description }}</p>
            </div>

            <div>
                <label for="status" class="mb-1.5 block text-xs font-medium text-slate-300">Status Kendala</label>
                <select id="status" name="status" required class="ct-input">
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" @selected(old('status', $exception->status) === $st)>{{ \App\Support\CargoLabels::exceptionStatus($st) }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="resolution_notes" class="mb-1.5 block text-xs font-medium text-slate-300">Catatan Investigasi / Penyelesaian</label>
                <textarea id="resolution_notes" name="resolution_notes" rows="4" class="ct-input">{{ old('resolution_notes', $exception->resolution_notes) }}</textarea>
                @error('resolution_notes') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('exceptions.show', $exception) }}" class="ct-btn-secondary text-xs">Batal</a>
                <button type="submit" data-loading-text="Menyimpan..." class="ct-btn-primary text-xs">Perbarui Kendala</button>
            </div>
        </form>
    </div>
</x-app-layout>
