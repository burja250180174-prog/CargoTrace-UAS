<x-app-layout title="Kendala #{{ $exception->id }}" page-title="Detail Kendala Pengiriman">
    <div class="space-y-6 max-w-5xl">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-mono text-base font-semibold text-sky-400">#{{ $exception->id }} · {{ $exception->typeLabel() }}</span>
                    <x-status-badge :variant="$exception->severityBadgeVariant()" :label="$exception->severityLabel()" />
                    <x-status-badge :variant="$exception->statusBadgeVariant()" :label="$exception->statusLabel()" />
                </div>
                <p class="mt-2 text-xs text-slate-300">
                    Pengiriman:
                    <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-semibold text-sky-400 hover:underline">
                        {{ $exception->shipment->shipment_number }}
                    </a>
                    ({{ $exception->shipment->originLocation->city }} → {{ $exception->shipment->destinationLocation->city }})
                    · Status: <span class="font-medium text-slate-100">{{ $exception->shipment->statusLabel() }}</span>
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('shipments.exceptions.index', $exception->shipment) }}" class="ct-btn-secondary text-xs">Riwayat Kendala</a>
                @can('update', $exception)
                    <a href="{{ route('exceptions.edit', $exception) }}" class="ct-btn-primary text-xs">Ubah Kendala</a>
                @endcan
                <a href="{{ route('exceptions.index') }}" class="ct-btn-secondary text-xs">Semua Kendala</a>
            </div>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            <section class="ct-surface-card p-5 space-y-3 text-xs">
                <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Detail Insiden</h3>
                <p class="leading-relaxed text-slate-200">{{ $exception->description }}</p>
                <dl class="pt-2 space-y-1.5 text-slate-400">
                    <div class="flex justify-between gap-2">
                        <dt>Waktu Terdeteksi</dt>
                        <dd class="text-slate-200">{{ $exception->detected_at->translatedFormat('d M Y, H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt>Dilaporkan Oleh</dt>
                        <dd class="text-slate-200">{{ $exception->reporter->name }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt>Waktu Diselesaikan</dt>
                        <dd class="text-slate-200">{{ $exception->resolved_at?->translatedFormat('d M Y, H:i') ?? 'Menunggu penyelesaian' }}</dd>
                    </div>
                    @if ($exception->resolver)
                        <div class="flex justify-between gap-2">
                            <dt>Diselesaikan Oleh</dt>
                            <dd class="text-slate-200">{{ $exception->resolver->name }}</dd>
                        </div>
                    @endif
                </dl>
                @if ($exception->resolution_notes)
                    <div class="rounded-lg bg-[#0B1220] p-3 border border-slate-800">
                        <p class="font-semibold text-slate-300">Catatan Penyelesaian</p>
                        <p class="mt-1 text-slate-400">{{ $exception->resolution_notes }}</p>
                    </div>
                @endif
            </section>

            @can('update', $exception)
                <section class="ct-surface-card p-5 space-y-4">
                    <h3 class="text-sm font-semibold text-slate-100 border-b border-slate-800 pb-2">Perbarui Status Kendala</h3>
                    <form method="POST" action="{{ route('exceptions.update', $exception) }}" class="space-y-3" data-loading-form>
                        @csrf
                        @method('PATCH')
                        <div>
                            <label for="status" class="mb-1 block text-xs font-medium text-slate-300">Status</label>
                            <select id="status" name="status" required class="ct-input text-xs">
                                @foreach ($statuses as $st)
                                    <option value="{{ $st }}" @selected(old('status', $exception->status) === $st)>{{ \App\Support\CargoLabels::exceptionStatus($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="resolution_notes" class="mb-1 block text-xs font-medium text-slate-300">Catatan Penyelesaian / Investigasi</label>
                            <textarea id="resolution_notes" name="resolution_notes" rows="3" class="ct-input text-xs">{{ old('resolution_notes', $exception->resolution_notes) }}</textarea>
                        </div>
                        <button type="submit" data-loading-text="Memperbarui..." class="ct-btn-primary text-xs">Simpan Status</button>
                    </form>
                </section>
            @endcan
        </div>

        {{-- Related Shipment Tracking Timeline --}}
        <section class="ct-surface-card p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-100">Lini Masa Pelacakan Pengiriman Terkait</h3>
                    <p class="text-xs text-slate-400">Tahapan kronologis dan catatan kendala untuk {{ $exception->shipment->shipment_number }}.</p>
                </div>
                <a href="{{ route('shipments.tracking.index', $exception->shipment) }}" class="text-xs text-sky-400 hover:underline">Lini Masa Lengkap →</a>
            </div>

            <div class="space-y-3">
                @forelse ($exception->shipment->trackingEvents as $event)
                    <div class="rounded-lg border {{ $event->isExceptionCategory() ? 'border-amber-500/35 bg-amber-500/5' : 'border-slate-800 bg-[#0B1220]' }} p-3.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-status-badge :variant="$event->statusBadgeVariant()" :label="$event->statusLabel()" />
                                <x-status-badge :variant="$event->isExceptionCategory() ? 'warning' : 'info'" :label="$event->categoryLabel()" />
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $event->occurred_at->translatedFormat('d M Y, H:i') }}</span>
                        </div>
                        <p class="mt-1.5 font-medium text-slate-100">{{ $event->resolvedLocationName() ?? 'Titik Periksa' }}</p>
                        <p class="mt-1 text-slate-300">{{ $event->description }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada kejadian pelacakan yang tercatat.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
