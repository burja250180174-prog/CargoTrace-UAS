<x-app-layout title="Riwayat Kendala — {{ $shipment->shipment_number }}" page-title="Riwayat Kendala Pengiriman">
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <span class="font-mono text-lg font-semibold text-sky-400">{{ $shipment->shipment_number }}</span>
                <p class="mt-1 text-sm text-slate-300">
                    {{ $shipment->originLocation->displayLabel() }} → {{ $shipment->destinationLocation->displayLabel() }}
                </p>
                <p class="mt-1 text-xs text-slate-400">Catatan historis lengkap dari seluruh kendala yang tercatat pada pengiriman ini.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn-secondary text-xs">Detail Pengiriman</a>
                @can('create', \App\Models\ShipmentException::class)
                    <a href="{{ route('exceptions.create', ['shipment_id' => $shipment->id]) }}" class="ct-btn-primary text-xs">Laporkan Kendala</a>
                @endcan
            </div>
        </div>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">ID</th>
                            <th class="px-5 py-3.5">Jenis Kendala</th>
                            <th class="px-5 py-3.5">Keparahan</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Terdeteksi</th>
                            <th class="px-5 py-3.5">Diselesaikan</th>
                            <th class="px-5 py-3.5">Dilaporkan Oleh</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($exceptions as $ex)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3.5 font-mono text-slate-400">#{{ $ex->id }}</td>
                                <td class="px-5 py-3.5">
                                    <span class="font-medium text-slate-100">{{ $ex->typeLabel() }}</span>
                                    <p class="text-[11px] text-slate-400 truncate max-w-xs">{{ $ex->description }}</p>
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$ex->severityBadgeVariant()" :label="$ex->severityLabel()" /></td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$ex->statusBadgeVariant()" :label="$ex->statusLabel()" /></td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $ex->detected_at->translatedFormat('d M Y, H:i') }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $ex->resolved_at?->translatedFormat('d M Y, H:i') ?? '—' }}</td>
                                <td class="px-5 py-3.5 text-slate-300">{{ $ex->reporter->name }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('exceptions.show', $ex) }}" class="ct-btn-secondary text-xs py-1 px-3">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-8 text-center text-slate-400">Tidak ada kendala yang tercatat untuk pengiriman ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
