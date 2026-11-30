<x-app-layout title="Log Audit" page-title="Log Audit Sistem" search-placeholder="Cari deskripsi aktivitas..." :search-value="$search">
    <div class="space-y-6">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="ct-surface-card p-4 grid gap-3 sm:grid-cols-4 items-end">
            <div>
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Deskripsi</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Cari catatan log..." class="ct-input text-xs py-2">
            </div>
            <div>
                <label for="action" class="mb-1 block text-[11px] font-medium text-slate-400">Aksi</label>
                <select id="action" name="action" class="ct-input text-xs py-2">
                    <option value="">Semua Aksi</option>
                    @foreach ($actions as $act)
                        <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="entity" class="mb-1 block text-[11px] font-medium text-slate-400">Entitas</label>
                <select id="entity" name="entity" class="ct-input text-xs py-2">
                    <option value="">Semua Entitas</option>
                    @foreach ($entities as $ent)
                        <option value="{{ $ent }}" @selected($entity === $ent)>{{ $ent }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.audit-logs.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Filter</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Waktu</th>
                            <th class="px-5 py-3.5">Pelaku</th>
                            <th class="px-5 py-3.5">Aksi</th>
                            <th class="px-5 py-3.5">Entitas</th>
                            <th class="px-5 py-3.5">Deskripsi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3 text-slate-400 whitespace-nowrap">{{ $log->created_at->translatedFormat('d M Y, H:i:s') }}</td>
                                <td class="px-5 py-3 text-slate-200">{{ $log->user?->name ?? 'Sistem' }}</td>
                                <td class="px-5 py-3 font-mono text-sky-400">{{ $log->action }}</td>
                                <td class="px-5 py-3 text-slate-300">{{ $log->entity_type }}{{ $log->entity_id ? " #{$log->entity_id}" : '' }}</td>
                                <td class="px-5 py-3 text-slate-300">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada catatan log audit yang terekam.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
