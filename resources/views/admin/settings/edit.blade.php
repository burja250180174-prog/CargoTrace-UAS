<x-app-layout title="Pengaturan Sistem" page-title="Konfigurasi Ambang Batas Keterlambatan">
    <div class="space-y-6 max-w-xl">
        <div class="ct-surface-card p-6 space-y-4">
            <div>
                <h2 class="text-base font-semibold text-slate-100">Ambang Batas Keparahan Keterlambatan ETA</h2>
                <p class="mt-1 text-xs text-slate-400">Atur bagaimana durasi keterlambatan diklasifikasikan ke tingkat keparahan Rendah (LOW), Sedang (MEDIUM), dan Tinggi (HIGH).</p>
            </div>

            <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-4" data-loading-form>
                @csrf
                @method('PUT')

                <div>
                    <label for="delay_low_max_hours" class="mb-1.5 block text-xs font-medium text-slate-300">Batas Maksimum Tingkat RENDAH (0 hingga X jam)</label>
                    <input id="delay_low_max_hours" name="delay_low_max_hours" type="number" min="1" max="72" value="{{ old('delay_low_max_hours', $thresholds['low_max_hours']) }}" required class="ct-input">
                    @error('delay_low_max_hours') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="delay_medium_max_hours" class="mb-1.5 block text-xs font-medium text-slate-300">Batas Maksimum Tingkat SEDANG (&gt; RENDAH hingga Y jam; &gt; Y menjadi TINGGI)</label>
                    <input id="delay_medium_max_hours" name="delay_medium_max_hours" type="number" min="2" max="720" value="{{ old('delay_medium_max_hours', $thresholds['medium_max_hours']) }}" required class="ct-input">
                    @error('delay_medium_max_hours') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
                </div>

                <button type="submit" data-loading-text="Menyimpan..." class="ct-btn-primary text-xs">Simpan Konfigurasi</button>
            </form>
        </div>
    </div>
</x-app-layout>
