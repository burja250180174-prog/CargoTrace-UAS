<x-app-layout title="Kejadian Pelacakan #{{ $event->id }}" page-title="Detail Kejadian Pelacakan">
    <div class="space-y-6 max-w-3xl">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-status-badge :variant="$event->statusBadgeVariant()" :label="$event->statusLabel()" />
                    <x-status-badge :variant="$event->isExceptionCategory() ? 'warning' : 'info'" :label="$event->categoryLabel()" />
                    <span class="text-xs text-slate-400">{{ $event->occurred_at->translatedFormat('d M Y, H:i') }}</span>
                </div>
                <h2 class="mt-2 text-lg font-semibold text-slate-50">
                    Pengiriman:
                    <a href="{{ route('shipments.tracking.index', $event->shipment) }}" class="text-sky-400 hover:underline">
                        {{ $event->shipment->shipment_number }}
                    </a>
                </h2>
                <p class="mt-1 text-xs text-slate-400">Bukti historis pelacakan yang bersifat permanen (hanya baca).</p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('shipments.tracking.index', $event->shipment) }}" class="ct-btn-primary text-xs">Lini Masa Lengkap</a>
                <a href="{{ route('tracking-events.index') }}" class="ct-btn-secondary text-xs">Semua Kejadian</a>
            </div>
        </div>

        <div class="ct-surface-card p-6 space-y-4 text-xs">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-slate-400">Lokasi Saat Kejadian</dt>
                    <dd class="mt-1 font-medium text-slate-100">{{ $event->resolvedLocationName() ?? 'Lokasi saat ini belum tersedia.' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Hub Terdaftar</dt>
                    <dd class="mt-1 text-slate-200">{{ $event->location?->displayLabel() ?? 'Lokasi kustom' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Koordinat</dt>
                    <dd class="mt-1 font-mono text-slate-200">
                        {{ $event->latitude !== null && $event->longitude !== null ? "{$event->latitude}, {$event->longitude}" : 'Tidak tercatat' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-slate-400">Dicatat Oleh</dt>
                    <dd class="mt-1 text-slate-200">{{ $event->creator->name }} ({{ $event->creator->roleLabel() }})</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Waktu Kejadian</dt>
                    <dd class="mt-1 text-slate-200">{{ $event->occurred_at->translatedFormat('d M Y, H:i:s') }}</dd>
                </div>
                <div>
                    <dt class="text-slate-400">Waktu Pencatatan Sistem</dt>
                    <dd class="mt-1 text-slate-400">{{ $event->created_at->translatedFormat('d M Y, H:i:s') }}</dd>
                </div>
            </dl>

            <div class="border-t border-slate-800 pt-4">
                <p class="text-slate-400">Deskripsi Kejadian</p>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-100">{{ $event->description }}</p>
            </div>
        </div>
    </div>
</x-app-layout>
