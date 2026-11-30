<x-app-layout title="Lokasi" page-title="Lokasi &amp; Hub Logistik Global" search-placeholder="Cari nama lokasi, kota, atau negara..." :search-value="$search">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">Pelabuhan, Terminal &amp; Hub Logistik</h2>
                <p class="text-xs text-slate-400">Simpul lokasi asal dan tujuan lengkap dengan koordinat geografis.</p>
            </div>
            @can('create', \App\Models\Location::class)
                <a href="{{ route('locations.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah Lokasi</span>
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('locations.index') }}" class="ct-surface-card p-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Cari Lokasi</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Cari berdasarkan nama lokasi, kota, atau negara..." class="ct-input text-xs py-2">
            </div>
            <div class="flex gap-2">
                <a href="{{ route('locations.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Cari</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Nama Lokasi</th>
                            <th class="px-5 py-3.5">Kota</th>
                            <th class="px-5 py-3.5">Negara</th>
                            <th class="px-5 py-3.5">Koordinat</th>
                            <th class="px-5 py-3.5">Pengiriman</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($locations as $location)
                            <tr class="transition hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-medium text-slate-100">
                                    <a href="{{ route('locations.show', $location) }}" class="text-sky-400 hover:underline">
                                        {{ $location->location_name }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $location->city }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $location->country }}</td>
                                <td class="px-5 py-3.5 font-mono text-slate-300">{{ $location->latitude }}, {{ $location->longitude }}</td>
                                <td class="px-5 py-3.5 text-slate-300">
                                    {{ $location->origin_shipments_count }} asal · {{ $location->destination_shipments_count }} tujuan
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('locations.show', $location) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-sky-400/50 hover:text-sky-400" title="Lihat lokasi">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        @can('update', $location)
                                            <a href="{{ route('locations.edit', $location) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-blue-400/50 hover:text-blue-400" title="Ubah lokasi">
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </a>
                                        @endcan
                                        @can('delete', $location)
                                            <button type="button" data-open-modal="delete-location-{{ $location->id }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-red-400/50 hover:text-red-400" title="Hapus lokasi">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada lokasi ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($locations->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">
                    {{ $locations->links() }}
                </div>
            @endif
        </div>
    </div>

    @foreach ($locations as $location)
        @can('delete', $location)
            <x-confirm-modal
                :id="'delete-location-' . $location->id"
                title="Hapus {{ $location->location_name }}?"
                message="Penghapusan akan diblokir secara otomatis apabila lokasi ini digunakan sebagai lokasi asal atau tujuan pada pengiriman."
                :action="route('locations.destroy', $location)"
                confirm-label="Hapus Lokasi"
            />
        @endcan
    @endforeach
</x-app-layout>
