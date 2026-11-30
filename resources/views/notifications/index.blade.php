<x-app-layout title="Notifikasi" page-title="Pusat Notifikasi">
    @php
        $groupTitles = [
            'TODAY' => 'Hari Ini (Asia/Jakarta)',
            'YESTERDAY' => 'Kemarin',
            'EARLIER' => 'Sebelumnya',
        ];
    @endphp

    <div class="space-y-6 max-w-5xl">
        {{-- Header & Bulk Management Actions --}}
        <div class="ct-surface-card p-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-lg font-semibold text-slate-50">Pusat Notifikasi</h2>
                    @if ($stats['unread'] > 0)
                        <span class="rounded border border-sky-400/40 bg-sky-500/15 px-2 py-0.5 text-[11px] font-semibold text-sky-300">
                            {{ $stats['unread'] }} belum dibaca
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-slate-400">Kelola pembaruan status pengiriman, peringatan keterlambatan, laporan kendala, penyelesaian, dan konfirmasi pengiriman.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($stats['unread'] > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}" data-loading-form>
                        @csrf
                        <button type="submit" data-loading-text="Menandai semua..." class="ct-btn-secondary text-xs">
                            Tandai Semua Dibaca
                        </button>
                    </form>
                @endif

                @if ($stats['read'] > 0)
                    <button
                        type="button"
                        data-open-modal="delete-read-notifications-modal"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-red-500/35 bg-red-500/10 px-3.5 py-2 text-xs font-semibold text-red-400 hover:bg-red-500/20">
                        <x-icon name="trash" class="w-4 h-4" />
                        <span>Hapus yang Terbaca ({{ $stats['read'] }})</span>
                    </button>
                @endif
            </div>
        </div>

        {{-- Database-Driven Notification Statistics --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card title="Total Notifikasi" :value="$stats['total']" subtitle="Semua peringatan akun Anda" icon="bell" accent="blue" />
            <x-stat-card title="Belum Dibaca" :value="$stats['unread']" subtitle="Menunggu tinjauan" icon="clock" accent="cyan" />
            <x-stat-card title="Sudah Dibaca" :value="$stats['read']" subtitle="Telah ditinjau" icon="check" accent="success" />
            <x-stat-card title="Terkini (24 Jam)" :value="$stats['recent_24h']" subtitle="24 jam terakhir (WIB)" icon="tracking" accent="warning" />
        </div>

        {{-- Status Tabs (ALL / UNREAD / READ) & Event Type Filter --}}
        <form method="GET" action="{{ route('notifications.index') }}" class="ct-surface-card p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between text-xs">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Tab status baca notifikasi">
                <a href="{{ route('notifications.index', array_filter(['status' => 'all', 'type' => $filters['type'] ?? ''])) }}"
                   class="rounded-lg px-3.5 py-1.5 font-semibold border transition {{ ($filters['status'] ?? 'all') === 'all' ? 'border-sky-400/60 bg-sky-500/15 text-sky-300' : 'border-slate-700 bg-[#0B1220] text-slate-300 hover:border-slate-500' }}">
                    SEMUA ({{ $stats['total'] }})
                </a>
                <a href="{{ route('notifications.index', array_filter(['status' => 'unread', 'type' => $filters['type'] ?? ''])) }}"
                   class="rounded-lg px-3.5 py-1.5 font-semibold border transition {{ ($filters['status'] ?? '') === 'unread' ? 'border-sky-400/60 bg-sky-500/15 text-sky-300' : 'border-slate-700 bg-[#0B1220] text-slate-300 hover:border-slate-500' }}">
                    BELUM DIBACA ({{ $stats['unread'] }})
                </a>
                <a href="{{ route('notifications.index', array_filter(['status' => 'read', 'type' => $filters['type'] ?? ''])) }}"
                   class="rounded-lg px-3.5 py-1.5 font-semibold border transition {{ ($filters['status'] ?? '') === 'read' ? 'border-sky-400/60 bg-sky-500/15 text-sky-300' : 'border-slate-700 bg-[#0B1220] text-slate-300 hover:border-slate-500' }}">
                    SUDAH DIBACA ({{ $stats['read'] }})
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="status" value="{{ $filters['status'] ?? 'all' }}">
                <label for="ct-notif-type-filter" class="sr-only">Filter berdasarkan jenis notifikasi</label>
                <select id="ct-notif-type-filter" name="type" class="ct-input text-xs py-1.5 min-w-52">
                    <option value="">Semua Jenis Notifikasi</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['type'] ?? '') === $type)>{{ \App\Support\CargoLabels::notificationType($type) }}</option>
                    @endforeach
                </select>
                <button type="submit" class="ct-btn-primary text-xs py-1.5 px-3">Filter</button>
                @if (($filters['status'] ?? 'all') !== 'all' || ! empty($filters['type']))
                    <a href="{{ route('notifications.index') }}" class="ct-btn-secondary text-xs py-1.5 px-3">Atur Ulang</a>
                @endif
            </div>
        </form>

        {{-- Grouped Notification Feed --}}
        @forelse ($groupedNotifications as $groupKey => $items)
            <section class="ct-surface-card overflow-hidden">
                <div class="border-b border-slate-800 bg-[#111C2E] px-5 py-2.5 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-sky-400">
                        {{ $groupTitles[$groupKey] ?? $groupKey }}
                    </h3>
                    <span class="font-mono text-[11px] text-slate-400">{{ $items->count() }} item</span>
                </div>

                <div class="divide-y divide-slate-800/80">
                    @foreach ($items as $notif)
                        <div class="p-5 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between {{ $notif->is_read ? 'opacity-80' : 'bg-[#2563EB]/5 border-l-2 border-l-sky-400' }}">
                            <div class="flex items-start gap-3.5 text-xs min-w-0">
                                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border {{ $notif->is_read ? 'border-slate-700 text-slate-400' : 'border-sky-400/40 text-sky-400' }} bg-[#0B1220]">
                                    <x-icon :name="$notif->iconName()" class="w-4 h-4" />
                                </div>

                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :variant="$notif->badgeVariant()" :label="$notif->typeLabel()" />
                                        @if ($notif->shipment)
                                            <span class="rounded border border-slate-700 bg-[#0B1220] px-2 py-0.5 font-mono text-[10px] text-sky-300">
                                                {{ $notif->shipment->shipment_number }}
                                            </span>
                                        @endif
                                        @if (! $notif->is_read)
                                            <span class="inline-flex items-center gap-1 rounded bg-sky-500/20 px-1.5 py-0.5 text-[10px] font-bold text-sky-300">
                                                <span class="h-1.5 w-1.5 rounded-full bg-sky-400"></span> BELUM DIBACA
                                            </span>
                                        @else
                                            <span class="text-[10px] text-slate-500">
                                                Dibaca {{ $notif->read_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                            </span>
                                        @endif
                                        <span class="text-slate-400">
                                            {{ $notif->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                            ({{ $notif->created_at->timezone('Asia/Jakarta')->diffForHumans() }})
                                        </span>
                                    </div>

                                    <p class="text-sm font-semibold text-slate-100">{{ $notif->title }}</p>
                                    <p class="text-slate-300 leading-relaxed">{{ $notif->message }}</p>

                                    <div class="pt-1 flex flex-wrap items-center gap-3">
                                        <a href="{{ route('notifications.open', $notif) }}" class="font-medium text-sky-400 hover:underline">
                                            Buka {{ $notif->exception_id ? 'Kendala' : 'Pengiriman' }} Terkait →
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (! $notif->is_read)
                                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                        @csrf
                                        <button type="submit" class="ct-btn-secondary text-xs py-1.5 px-3">Tandai Dibaca</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('notifications.unread', $notif) }}">
                                        @csrf
                                        <button type="submit" class="ct-btn-secondary text-xs py-1.5 px-3">Tandai Belum Dibaca</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('notifications.destroy', $notif) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        aria-label="Hapus notifikasi {{ $notif->title }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-500/30 bg-red-500/10 px-2.5 py-1.5 text-xs font-medium text-red-400 hover:bg-red-500/20">
                                        <x-icon name="trash" class="w-3.5 h-3.5" />
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="ct-surface-card p-10 text-center space-y-2 text-sm text-slate-400">
                <p>Tidak ada notifikasi yang sesuai dengan filter yang dipilih.</p>
                @if (($filters['status'] ?? 'all') !== 'all' || ! empty($filters['type']))
                    <a href="{{ route('notifications.index') }}" class="inline-block text-xs font-medium text-sky-400 hover:underline">
                        Tampilkan Semua Notifikasi
                    </a>
                @endif
            </div>
        @endforelse

        @if ($notifications->hasPages())
            <div class="pt-1">{{ $notifications->links() }}</div>
        @endif
    </div>

    @if ($stats['read'] > 0)
        <x-confirm-modal
            id="delete-read-notifications-modal"
            title="Hapus Semua Notifikasi Terbaca?"
            message="Tindakan ini akan menghapus seluruh notifikasi yang sudah dibaca ({{ $stats['read'] }}) dari kotak masuk Anda. Notifikasi belum dibaca, data pengiriman, dan data kendala tidak akan terpengaruh."
            :action="route('notifications.destroy-read')"
            confirm-label="Hapus Notifikasi Terbaca"
        />
    @endif
</x-app-layout>
