<x-app-layout title="Armada Pengangkut" page-title="Daftar Armada Pengangkut" search-placeholder="Cari nama pengangkut, kode, atau kontak..." :search-value="$search">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">Armada Pengangkut Logistik</h2>
                <p class="text-xs text-slate-400">Mitra pengangkutan laut, udara, dan multimoda yang terdaftar.</p>
            </div>
            @can('create', \App\Models\Carrier::class)
                <a href="{{ route('carriers.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Tambah Pengangkut</span>
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('carriers.index') }}" class="ct-surface-card p-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Cari Pengangkut</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nama pengangkut, kode, narahubung, atau email..." class="ct-input text-xs py-2">
            </div>
            <div class="sm:w-44">
                <label for="status" class="mb-1 block text-[11px] font-medium text-slate-400">Status</label>
                <select id="status" name="status" class="ct-input text-xs py-2">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($statusFilter === 'active')>Aktif</option>
                    <option value="inactive" @selected($statusFilter === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('carriers.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Filter</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Nama Pengangkut</th>
                            <th class="px-5 py-3.5">Kode</th>
                            <th class="px-5 py-3.5">Narahubung</th>
                            <th class="px-5 py-3.5">Email</th>
                            <th class="px-5 py-3.5">Telepon</th>
                            <th class="px-5 py-3.5">Pengiriman</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($carriers as $carrier)
                            <tr class="transition hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-medium text-slate-100">
                                    <a href="{{ route('carriers.show', $carrier) }}" class="text-sky-400 hover:underline">
                                        {{ $carrier->carrier_name }}
                                    </a>
                                </td>
                                <td class="px-5 py-3.5 font-mono text-slate-300">{{ $carrier->carrier_code }}</td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $carrier->contact_person }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $carrier->email }}</td>
                                <td class="px-5 py-3.5 text-slate-300 whitespace-nowrap">{{ $carrier->phone }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $carrier->shipments_count }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($carrier->is_active)
                                        <x-status-badge variant="success" label="Aktif" />
                                    @else
                                        <x-status-badge variant="danger" label="Nonaktif" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('carriers.show', $carrier) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-sky-400/50 hover:text-sky-400" title="Lihat pengangkut">
                                            <x-icon name="eye" class="w-4 h-4" />
                                        </a>
                                        @can('update', $carrier)
                                            <a href="{{ route('carriers.edit', $carrier) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-blue-400/50 hover:text-blue-400" title="Ubah pengangkut">
                                                <x-icon name="edit" class="w-4 h-4" />
                                            </a>
                                        @endcan
                                        @can('delete', $carrier)
                                            <button type="button" data-open-modal="delete-carrier-{{ $carrier->id }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-red-400/50 hover:text-red-400" title="Hapus pengangkut">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-sm text-slate-400">Tidak ada armada pengangkut ditemukan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($carriers->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">
                    {{ $carriers->links() }}
                </div>
            @endif
        </div>
    </div>

    @foreach ($carriers as $carrier)
        @can('delete', $carrier)
            <x-confirm-modal
                :id="'delete-carrier-' . $carrier->id"
                title="Hapus Pengangkut {{ $carrier->carrier_name }}?"
                message="Penghapusan akan diblokir secara otomatis apabila pengangkut ini masih terhubung dengan data pengiriman."
                :action="route('carriers.destroy', $carrier)"
                confirm-label="Hapus Pengangkut"
            />
        @endcan
    @endforeach
</x-app-layout>
