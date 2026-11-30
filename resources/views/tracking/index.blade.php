<x-app-layout title="Kejadian Pelacakan" page-title="Buku Besar Kejadian Pelacakan" search-placeholder="Cari nomor pengiriman, lokasi, atau deskripsi..." :search-value="$search">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">Riwayat Kejadian Pelacakan</h2>
                <p class="text-xs text-slate-400">Catatan kronologis permanen dari tahapan pengiriman dan laporan kendala.</p>
            </div>
            @can('create', \App\Models\TrackingEvent::class)
                <a href="{{ route('tracking-events.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Catat Pelacakan</span>
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('tracking-events.index') }}" class="ct-surface-card p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
            <div>
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Pencarian</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="No. pengiriman, lokasi, deskripsi..." class="ct-input text-xs py-2">
            </div>
            <div>
                <label for="shipment_id" class="mb-1 block text-[11px] font-medium text-slate-400">Pengiriman</label>
                <select id="shipment_id" name="shipment_id" class="ct-input text-xs py-2">
                    <option value="">Semua Pengiriman</option>
                    @foreach ($shipments as $s)
                        <option value="{{ $s->id }}" @selected((string) $shipmentId === (string) $s->id)>{{ $s->shipment_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-[11px] font-medium text-slate-400">Status</label>
                <select id="status" name="status" class="ct-input text-xs py-2">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ \App\Support\CargoLabels::shipmentStatus($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="event_category" class="mb-1 block text-[11px] font-medium text-slate-400">Kategori</label>
                <select id="event_category" name="event_category" class="ct-input text-xs py-2">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" @selected($category === $cat)>{{ \App\Support\CargoLabels::eventCategory($cat) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('tracking-events.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Filter</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Waktu Kejadian</th>
                            <th class="px-5 py-3.5">Pengiriman</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Kategori</th>
                            <th class="px-5 py-3.5">Lokasi</th>
                            <th class="px-5 py-3.5">Dicatat Oleh</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($events as $event)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 text-slate-300 whitespace-nowrap">{{ $event->occurred_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('shipments.tracking.index', $event->shipment) }}" class="font-semibold text-sky-400 hover:underline">
                                        {{ $event->shipment->shipment_number }}
                                    </a>
                                    <p class="text-[11px] text-slate-400 truncate max-w-xs">{{ $event->description }}</p>
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$event->statusBadgeVariant()" :label="$event->statusLabel()" /></td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :variant="$event->isExceptionCategory() ? 'warning' : 'info'" :label="$event->categoryLabel()" />
                                </td>
                                <td class="px-5 py-3.5 text-slate-200">{{ $event->resolvedLocationName() ?? 'Tidak ditentukan' }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $event->creator->name }}</td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('tracking-events.show', $event) }}" class="ct-btn-secondary text-xs py-1.5 px-3">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-400">Tidak ada kejadian pelacakan ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($events->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">{{ $events->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
