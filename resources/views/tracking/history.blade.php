<x-app-layout title="Riwayat Pelacakan — {{ $shipment->shipment_number }}" page-title="Riwayat Pelacakan Pengiriman">
    <div class="space-y-6">
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-mono text-lg font-semibold text-sky-400">{{ $shipment->shipment_number }}</span>
                    <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                </div>
                <p class="mt-1.5 text-sm text-slate-300">
                    {{ $shipment->originLocation->displayLabel() }} → {{ $shipment->destinationLocation->displayLabel() }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn-secondary text-xs">Detail Pengiriman</a>
                @can('create', [\App\Models\TrackingEvent::class, $shipment])
                    @if (! $shipment->isTerminal())
                        <a href="{{ route('tracking-events.create', ['shipment_id' => $shipment->id]) }}" class="ct-btn-primary text-xs">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Catat Pelacakan</span>
                        </a>
                    @endif
                @endcan
            </div>
        </div>

        {{-- Current Status & Location Summary --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card
                title="Status Saat Ini"
                :value="$shipment->statusLabel()"
                :subtitle="$shipment->isTerminal() ? 'Status akhir tercapai' : 'Tahap siklus hidup aktif'"
                icon="shipments"
                accent="blue"
            />
            <x-stat-card
                title="Kejadian Pelacakan Terbaru"
                :value="$latestEvent ? $latestEvent->statusLabel() : 'Belum ada'"
                :subtitle="$latestEvent ? $latestEvent->occurred_at->translatedFormat('d M Y, H:i') : 'Belum ada kejadian'"
                icon="clock"
                accent="cyan"
            />
            <x-stat-card
                title="Lokasi Saat Ini"
                :value="$currentLocation ?? 'Tidak tersedia'"
                :subtitle="$currentLocation ? 'Diambil dari kejadian sah terakhir' : 'Lokasi saat ini belum tersedia.'"
                icon="locations"
                accent="success"
            />
            <x-stat-card
                title="Total Kejadian Pelacakan"
                :value="$shipment->trackingEvents->count()"
                subtitle="Catatan kronologis permanen"
                icon="tracking"
                accent="warning"
            />
        </div>

        {{-- Vertical Timeline --}}
        <div class="grid gap-6 lg:grid-cols-12">
            <section class="ct-surface-card p-6 lg:col-span-8">
                <div class="border-b border-slate-800 pb-3 mb-5 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100">Lini Masa Pelacakan Kronologis</h3>
                        <p class="text-xs text-slate-400">Seluruh kejadian disusun secara kronologis dan tersimpan secara permanen.</p>
                    </div>
                </div>

                @if ($shipment->trackingEvents->isEmpty())
                    <div class="rounded-lg border border-slate-800 bg-[#0B1220] p-6 text-center text-sm text-slate-400">
                        Belum ada riwayat pelacakan yang tercatat untuk pengiriman ini.
                    </div>
                @else
                    <div class="space-y-5">
                        @foreach ($shipment->trackingEvents as $index => $event)
                            @php
                                $isLatest = $index === $shipment->trackingEvents->count() - 1;
                                $isException = $event->isExceptionCategory();
                            @endphp
                            <div class="relative pl-8 {{ $loop->last ? '' : 'pb-2' }}">
                                @if (! $loop->last)
                                    <span class="absolute left-[11px] top-6 bottom-0 w-px bg-slate-700" aria-hidden="true"></span>
                                @endif
                                <span class="absolute left-1 top-1.5 flex h-5 w-5 items-center justify-center rounded-full border-2 {{ $isException ? 'border-amber-400 bg-amber-500/20' : ($isLatest ? 'border-sky-400 bg-[#2563EB]' : 'border-green-400 bg-green-500/20') }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $isException ? 'bg-amber-400' : ($isLatest ? 'bg-white' : 'bg-green-400') }}"></span>
                                </span>

                                <div class="rounded-xl border {{ $isLatest ? 'border-sky-400/50 bg-[#111C2E]' : 'border-slate-800 bg-[#0B1220]' }} p-4 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-status-badge :variant="$event->statusBadgeVariant()" :label="$event->statusLabel()" />
                                            <x-status-badge :variant="$isException ? 'warning' : 'info'" :label="$event->categoryLabel()" />
                                            @if ($isLatest)
                                                <x-status-badge variant="success" label="Kejadian Terbaru" />
                                            @endif
                                        </div>
                                        <span class="text-[11px] text-slate-400">
                                            {{ $event->occurred_at->translatedFormat('d M Y · H:i') }} WIB
                                        </span>
                                    </div>

                                    <p class="mt-2.5 text-sm font-medium text-slate-100">
                                        {{ $event->resolvedLocationName() ?? 'Lokasi saat ini belum tersedia.' }}
                                    </p>
                                    <p class="mt-1 text-slate-300 leading-relaxed">{{ $event->description }}</p>

                                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800/80 pt-2 text-[11px] text-slate-400">
                                        <span>Dicatat oleh: <span class="text-slate-200">{{ $event->creator->name }}</span></span>
                                        <a href="{{ route('tracking-events.show', $event) }}" class="text-sky-400 hover:underline">Lihat Catatan →</a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="ct-surface-card p-6 lg:col-span-4 space-y-4">
                <h3 class="text-base font-semibold text-slate-100 border-b border-slate-800 pb-3">Progres Siklus Hidup</h3>
                <div class="space-y-2.5 text-xs">
                    @php
                        $currentIndex = array_search($shipment->current_status, \App\Models\Shipment::STATUSES, true);
                    @endphp
                    @foreach (\App\Models\Shipment::STATUSES as $idx => $stage)
                        @php
                            $completed = $currentIndex !== false && $idx < $currentIndex;
                            $current = $stage === $shipment->current_status;
                        @endphp
                        <div class="flex items-center justify-between rounded-lg border px-3.5 py-2.5 {{ $current ? 'border-sky-400/50 bg-[#2563EB]/15 text-sky-300' : ($completed ? 'border-green-500/30 bg-green-500/10 text-green-300' : 'border-slate-800 bg-[#0B1220] text-slate-400') }}">
                            <span class="font-medium">{{ \App\Support\CargoLabels::shipmentStatus($stage) }}</span>
                            <span class="text-[11px]">
                                {{ $current ? 'Saat Ini' : ($completed ? 'Selesai' : 'Menunggu') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
