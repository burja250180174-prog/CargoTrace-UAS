<x-app-layout title="{{ $location->location_name }}" page-title="Detail Lokasi">
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-sky-400">{{ $location->city }}, {{ $location->country }}</p>
                <h2 class="mt-1 text-xl font-semibold text-slate-50">{{ $location->location_name }}</h2>
                <div class="mt-1.5 flex flex-wrap items-center gap-2 font-mono text-xs text-slate-300">
                    <span>Lintang {{ number_format((float) $location->latitude, 6) }}° · Bujur {{ number_format((float) $location->longitude, 6) }}°</span>
                    <button
                        type="button"
                        data-copy-coords="{{ number_format((float) $location->latitude, 6) }}, {{ number_format((float) $location->longitude, 6) }}"
                        class="rounded border border-slate-700 bg-[#0B1220] px-2 py-0.5 font-sans text-[10px] font-semibold text-sky-300 hover:border-sky-400">
                        <span data-copy-label>SALIN KOORDINAT</span>
                    </button>
                </div>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('locations.index') }}" class="ct-btn-secondary text-xs">Semua Lokasi</a>
                @can('update', $location)
                    <a href="{{ route('locations.edit', $location) }}" class="ct-btn-primary text-xs">Ubah Lokasi</a>
                @endcan
                @can('delete', $location)
                    <button type="button" data-open-modal="delete-location-{{ $location->id }}" class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/35 bg-red-500/10 px-3.5 py-2 text-xs font-semibold text-red-400 hover:bg-red-500/20">
                        Hapus
                    </button>
                @endcan
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Informasi Lokasi</h3>
                <p><span class="text-slate-400">Kota / Negara:</span> <span class="text-slate-100">{{ $location->city }}, {{ $location->country }}</span></p>
                <p><span class="text-slate-400">Alamat:</span> <span class="text-slate-200">{{ $location->address }}</span></p>
                <p><span class="text-slate-400">Penggunaan Asal:</span> <span class="text-slate-200">{{ $location->origin_shipments_count }} pengiriman</span></p>
                <p><span class="text-slate-400">Penggunaan Tujuan:</span> <span class="text-slate-200">{{ $location->destination_shipments_count }} pengiriman</span></p>
            </section>

            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Deskripsi</h3>
                <p class="leading-relaxed text-slate-300">{{ $location->description ?: 'Tidak ada deskripsi fasilitas.' }}</p>
            </section>
        </div>
    </div>

    @can('delete', $location)
        <x-confirm-modal
            :id="'delete-location-' . $location->id"
            title="Hapus {{ $location->location_name }}?"
            message="Penghapusan akan diblokir secara otomatis apabila lokasi ini digunakan sebagai lokasi asal atau tujuan pada pengiriman."
            :action="route('locations.destroy', $location)"
            confirm-label="Hapus Lokasi"
        />
    @endcan
</x-app-layout>
