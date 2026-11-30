<x-app-layout title="{{ $carrier->carrier_name }}" page-title="Detail Armada Pengangkut">
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="font-mono text-sm font-semibold text-sky-400">{{ $carrier->carrier_code }}</span>
                    <x-status-badge :variant="$carrier->is_active ? 'success' : 'danger'" :label="$carrier->is_active ? 'Aktif' : 'Nonaktif'" />
                </div>
                <h2 class="mt-2 text-xl font-semibold text-slate-50">{{ $carrier->carrier_name }}</h2>
                <p class="mt-1 text-xs text-slate-400">{{ $carrier->shipments_count }} pengiriman ditugaskan</p>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('carriers.index') }}" class="ct-btn-secondary text-xs">Semua Pengangkut</a>
                @can('update', $carrier)
                    <a href="{{ route('carriers.edit', $carrier) }}" class="ct-btn-primary text-xs">Ubah Pengangkut</a>
                @endcan
                @can('delete', $carrier)
                    <button type="button" data-open-modal="delete-carrier-{{ $carrier->id }}" class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/35 bg-red-500/10 px-3.5 py-2 text-xs font-semibold text-red-400 hover:bg-red-500/20">
                        Hapus
                    </button>
                @endcan
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Profil Kontak</h3>
                <p><span class="text-slate-400">Narahubung:</span> <span class="text-slate-100">{{ $carrier->contact_person }}</span></p>
                <p><span class="text-slate-400">Email:</span> <span class="text-slate-100">{{ $carrier->email }}</span></p>
                <p><span class="text-slate-400">Telepon:</span> <span class="text-slate-100">{{ $carrier->phone }}</span></p>
                <p><span class="text-slate-400">Alamat:</span> <span class="text-slate-200">{{ $carrier->address }}</span></p>
            </section>

            <section class="ct-surface-card p-5 space-y-2.5 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Catatan Operasional</h3>
                <p class="leading-relaxed text-slate-300">{{ $carrier->description ?: 'Tidak ada deskripsi pengangkut.' }}</p>
            </section>
        </div>

        <section class="ct-surface-card overflow-hidden">
            <div class="border-b border-slate-800 p-5">
                <h3 class="text-sm font-semibold text-slate-100">Pengiriman Terbaru melalui {{ $carrier->carrier_name }}</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3">No. Pengiriman</th>
                            <th class="px-5 py-3">Rute</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($recentShipments as $shipment)
                            <tr>
                                <td class="px-5 py-3">
                                    <a href="{{ route('shipments.show', $shipment) }}" class="font-semibold text-sky-400 hover:underline">{{ $shipment->shipment_number }}</a>
                                </td>
                                <td class="px-5 py-3 text-slate-300">{{ $shipment->originLocation->city }} → {{ $shipment->destinationLocation->city }}</td>
                                <td class="px-5 py-3"><x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-6 text-center text-slate-400">Belum ada pengiriman yang ditugaskan ke pengangkut ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    @can('delete', $carrier)
        <x-confirm-modal
            :id="'delete-carrier-' . $carrier->id"
            title="Hapus Pengangkut {{ $carrier->carrier_name }}?"
            message="Penghapusan akan diblokir secara otomatis apabila pengangkut ini masih terhubung dengan data pengiriman."
            :action="route('carriers.destroy', $carrier)"
            confirm-label="Hapus Pengangkut"
        />
    @endcan
</x-app-layout>
