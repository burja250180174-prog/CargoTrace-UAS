@props([
    'pageTitle' => 'Dasbor',
    'searchPlaceholder' => 'Cari...',
    'searchValue' => '',
    'unreadCount' => 0,
    'recentNotifications' => null,
])

@php
    $user = auth()->user();
    $roleBadgeVariant = match ($user->role) {
        \App\Models\User::ROLE_ADMIN => 'admin',
        \App\Models\User::ROLE_OPERATOR => 'operator',
        default => 'customer',
    };
    $recentNotifications = $recentNotifications ?? collect();
@endphp

<header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-800/80 bg-[#111C2E]/95 px-4 backdrop-blur-xs sm:px-6">
    <div class="flex items-center gap-3">
        <button id="ct-open-sidebar" type="button" class="rounded-lg p-2 text-slate-300 hover:bg-slate-800 hover:text-white lg:hidden" aria-label="Buka menu navigasi">
            <x-icon name="menu" class="w-5 h-5" />
        </button>

        <div>
            <h1 class="text-base font-semibold tracking-tight text-slate-50 sm:text-lg">{{ $pageTitle }}</h1>
        </div>
    </div>

    <div class="flex items-center gap-3">
        {{-- Search Form --}}
        <form method="GET" action="{{ route('shipments.index') }}" class="hidden md:block">
            <div class="relative w-64 lg:w-72">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                    <x-icon name="search" class="w-4 h-4" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $searchValue }}"
                    placeholder="{{ $searchPlaceholder }}"
                    class="ct-input pl-9 pr-3 py-1.5 text-xs"
                    aria-label="{{ $searchPlaceholder }}"
                >
            </div>
        </form>

        {{-- Notifications Dropdown --}}
        <div class="relative" id="ct-notifications-wrapper">
            <button
                id="ct-notification-bell-btn"
                type="button"
                data-dropdown-trigger="ct-notifications-panel"
                data-feed-url="{{ route('notifications.feed') }}"
                data-read-all-url="{{ route('notifications.read-all') }}"
                data-poll-interval-ms="15000"
                data-initial-ids='@json($recentNotifications->pluck("id")->values())'
                data-initial-max-id="{{ (int) ($recentNotifications->max('id') ?? 0) }}"
                aria-expanded="false"
                aria-label="Buka notifikasi ({{ $unreadCount }} belum dibaca)"
                class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-slate-700/70 bg-[#17243A] text-slate-300 transition hover:border-sky-400/40 hover:text-white">
                <x-icon name="bell" class="w-4 h-4" />
                <span
                    data-unread-badge
                    class="{{ $unreadCount > 0 ? 'flex' : 'hidden' }} absolute -right-1 -top-1 h-4 min-w-4 items-center justify-center rounded-full bg-[#2563EB] px-1 text-[10px] font-semibold text-white">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            </button>

            <div id="ct-notifications-panel" data-dropdown-panel class="hidden absolute right-0 mt-2 w-96 max-w-[calc(100vw-2rem)] rounded-xl border border-slate-700/80 bg-[#17243A] p-4 shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-700/70 pb-2.5 gap-2">
                    <div class="flex items-center gap-1.5">
                        <span class="text-sm font-semibold text-slate-100">Notifikasi</span>
                        <span
                            data-dropdown-unread-pill
                            class="{{ $unreadCount > 0 ? 'inline-flex' : 'hidden' }} rounded bg-sky-500/20 px-1.5 py-0.5 text-[10px] font-semibold text-sky-300">
                            {{ $unreadCount > 99 ? '99+' : $unreadCount }} belum dibaca
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            id="ct-notif-sound-toggle"
                            aria-pressed="false"
                            aria-label="Ubah suara notifikasi (saat ini dibisukan)"
                            title="Aktifkan/bisukan suara notifikasi (bawaan dibisukan)"
                            class="inline-flex h-6 w-6 items-center justify-center rounded border border-slate-700 bg-[#0B1220] text-slate-400 hover:border-sky-400/40 hover:text-sky-300">
                            <span data-sound-icon-muted><x-icon name="volume-x" class="w-3.5 h-3.5" /></span>
                            <span data-sound-icon-unmuted class="hidden text-sky-400"><x-icon name="volume-2" class="w-3.5 h-3.5" /></span>
                        </button>

                        <button
                            type="button"
                            id="ct-notif-mark-all-btn"
                            data-read-all-url="{{ route('notifications.read-all') }}"
                            class="{{ $unreadCount > 0 ? '' : 'hidden' }} text-[11px] font-medium text-slate-300 hover:text-sky-300">
                            Tandai semua dibaca
                        </button>

                        <a href="{{ route('notifications.index') }}" class="text-xs font-medium text-sky-400 hover:underline">
                            Lihat semua
                        </a>
                    </div>
                </div>

                <div id="ct-notifications-list" class="mt-3 space-y-2 text-xs max-h-80 overflow-y-auto pr-0.5">
                    @forelse ($recentNotifications as $notif)
                        <a href="{{ route('notifications.open', $notif) }}" class="block rounded-lg bg-[#0B1220] p-3 border {{ $notif->is_read ? 'border-slate-800/80 opacity-80' : 'border-sky-400/35' }} hover:border-sky-400 transition">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-start gap-2 min-w-0">
                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded border border-slate-700 bg-[#111C2E] text-sky-400">
                                        <x-icon :name="$notif->iconName()" class="w-3.5 h-3.5" />
                                    </span>
                                    <p class="font-medium text-slate-100 leading-snug">{{ $notif->title }}</p>
                                </div>
                                @if (! $notif->is_read)
                                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-[#38BDF8]" title="Belum dibaca"></span>
                                @endif
                            </div>
                            <p class="mt-1 text-slate-400 line-clamp-2">{{ $notif->message }}</p>
                            <p class="mt-1.5 text-[10px] text-slate-500">
                                {{ $notif->created_at->timezone('Asia/Jakarta')->diffForHumans() }} · {{ $notif->typeLabel() }}
                            </p>
                        </a>
                    @empty
                        <div class="rounded-lg bg-[#0B1220] p-4 text-center border border-slate-800 text-slate-400">
                            Belum ada notifikasi.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- User Account Dropdown --}}
        <div class="relative">
            <button
                type="button"
                data-dropdown-trigger="ct-user-panel"
                aria-expanded="false"
                class="flex items-center gap-2.5 rounded-lg border border-slate-700/70 bg-[#17243A] px-2.5 py-1.5 text-left transition hover:border-sky-400/40">
                <span class="flex h-7 w-7 items-center justify-center rounded-md bg-[#2563EB]/20 text-xs font-semibold text-sky-400">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </span>
                <span class="hidden sm:block">
                    <span class="block text-xs font-semibold text-slate-100">{{ $user->name }}</span>
                </span>
                <x-status-badge :variant="$roleBadgeVariant" :label="$user->roleLabel()" class="hidden md:inline-flex" />
                <x-icon name="chevron-down" class="w-4 h-4 text-slate-400" />
            </button>

            <div id="ct-user-panel" data-dropdown-panel class="hidden absolute right-0 mt-2 w-60 rounded-xl border border-slate-700/80 bg-[#17243A] p-3 shadow-xl">
                <div class="border-b border-slate-700/70 pb-2.5">
                    <p class="text-sm font-semibold text-slate-100">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $user->email }}</p>
                    <div class="mt-2">
                        <x-status-badge :variant="$roleBadgeVariant" :label="$user->roleLabel()" />
                    </div>
                </div>

                <div class="mt-2.5 space-y-1">
                    <a
                        href="{{ route('settings.password.edit') }}"
                        class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium transition {{ request()->routeIs('settings.password.*') ? 'bg-[#2563EB]/15 text-sky-300' : 'text-slate-200 hover:bg-slate-800/70 hover:text-sky-300' }}">
                        <x-icon name="lock" class="w-4 h-4 text-slate-400" />
                        <span>Ganti Password</span>
                    </a>

                    <form method="POST" action="{{ route('logout') }}" data-loading-form>
                        @csrf
                        <button type="submit" data-loading-text="Sedang keluar..." class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-xs font-medium text-red-400 transition hover:bg-red-500/10">
                            <x-icon name="logout" class="w-4 h-4" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
