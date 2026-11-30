<x-app-layout title="Kendala" page-title="Kendala Pengiriman" search-placeholder="Cari nomor pengiriman atau deskripsi..." :search-value="$search">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">Manajemen Kendala</h2>
                <p class="text-xs text-slate-400">Pantau penahanan bea cukai, penundaan cuaca, kepadatan pelabuhan, dan insiden kargo.</p>
            </div>
            @can('create', \App\Models\ShipmentException::class)
                <a href="{{ route('exceptions.create') }}" class="ct-btn-primary text-xs">
                    <x-icon name="plus" class="w-4 h-4" />
                    <span>Laporkan Kendala</span>
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('exceptions.index') }}" class="ct-surface-card p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
            <div>
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Pencarian</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="No. pengiriman atau kata kunci..." class="ct-input text-xs py-2">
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
                <label for="type" class="mb-1 block text-[11px] font-medium text-slate-400">Jenis</label>
                <select id="type" name="type" class="ct-input text-xs py-2">
                    <option value="">Semua Jenis</option>
                    @foreach ($types as $t)
                        <option value="{{ $t }}" @selected($type === $t)>{{ \App\Support\CargoLabels::exceptionType($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="severity" class="mb-1 block text-[11px] font-medium text-slate-400">Tingkat Keparahan</label>
                <select id="severity" name="severity" class="ct-input text-xs py-2">
                    <option value="">Semua Tingkat</option>
                    @foreach ($severities as $s)
                        <option value="{{ $s }}" @selected($severity === $s)>{{ \App\Support\CargoLabels::severity($s) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status" class="mb-1 block text-[11px] font-medium text-slate-400">Status</label>
                <select id="status" name="status" class="ct-input text-xs py-2">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ \App\Support\CargoLabels::exceptionStatus($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Filter</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-4 py-3.5">ID</th>
                            <th class="px-4 py-3.5">No. Pengiriman</th>
                            <th class="px-4 py-3.5">Jenis Kendala</th>
                            <th class="px-4 py-3.5">Keparahan</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Terdeteksi</th>
                            <th class="px-4 py-3.5">Diselesaikan</th>
                            <th class="px-4 py-3.5">Dilaporkan Oleh</th>
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($exceptions as $exception)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-4 py-3.5 font-mono text-slate-400">#{{ $exception->id }}</td>
                                <td class="px-4 py-3.5">
                                    <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-semibold text-sky-400 hover:underline">
                                        {{ $exception->shipment->shipment_number }}
                                    </a>
                                    <p class="text-[11px] text-slate-400 truncate max-w-[14rem]">{{ $exception->description }}</p>
                                </td>
                                <td class="px-4 py-3.5 font-medium text-slate-200 whitespace-nowrap">{{ $exception->typeLabel() }}</td>
                                <td class="px-4 py-3.5 whitespace-nowrap"><x-status-badge :variant="$exception->severityBadgeVariant()" :label="$exception->severityLabel()" /></td>
                                <td class="px-4 py-3.5 whitespace-nowrap"><x-status-badge :variant="$exception->statusBadgeVariant()" :label="$exception->statusLabel()" /></td>
                                <td class="px-4 py-3.5 text-slate-300 whitespace-nowrap">{{ $exception->detected_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-4 py-3.5 text-slate-300 whitespace-nowrap">{{ $exception->resolved_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                <td class="px-4 py-3.5 text-slate-300 whitespace-nowrap">{{ $exception->reporter->name }}</td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('exceptions.show', $exception) }}" class="ct-btn-secondary text-xs py-1 px-2.5">Detail</a>
                                        @can('update', $exception)
                                            <a href="{{ route('exceptions.edit', $exception) }}" class="ct-btn-primary text-xs py-1 px-2.5">Ubah</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-10 text-center text-slate-400">Tidak ada kendala ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($exceptions->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">{{ $exceptions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
