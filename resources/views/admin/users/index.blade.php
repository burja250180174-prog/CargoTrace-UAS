<x-app-layout title="Manajemen Pengguna" page-title="Manajemen Pengguna &amp; Peran" search-placeholder="Cari pengguna..." :search-value="$search">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-semibold text-slate-50">Pengguna Platform</h2>
                <p class="text-xs text-slate-400">Buat akun, tetapkan peran, dan aktifkan atau nonaktifkan akses.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="ct-btn-primary text-xs">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Pengguna</span>
            </a>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="ct-surface-card p-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="mb-1 block text-[11px] font-medium text-slate-400">Pencarian</label>
                <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Nama, email, atau perusahaan..." class="ct-input text-xs py-2">
            </div>
            <div class="sm:w-48">
                <label for="role" class="mb-1 block text-[11px] font-medium text-slate-400">Peran</label>
                <select id="role" name="role" class="ct-input text-xs py-2">
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r }}" @selected($role === $r)>{{ \App\Support\CargoLabels::role($r) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.users.index') }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
                <button type="submit" class="ct-btn-primary text-xs py-2 px-4">Filter</button>
            </div>
        </form>

        <div class="ct-surface-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-800 text-left text-xs">
                    <thead class="bg-[#111C2E] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="px-5 py-3.5">Pengguna</th>
                            <th class="px-5 py-3.5">Perusahaan / Telepon</th>
                            <th class="px-5 py-3.5">Peran</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/80">
                        @foreach ($users as $account)
                            <tr class="hover:bg-slate-800/35">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-slate-100">{{ $account->name }}</p>
                                    <p class="text-slate-400">{{ $account->email }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-300">
                                    <span class="block">{{ $account->company_name ?: '—' }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ $account->phone ?: '' }}</span>
                                </td>
                                <td class="px-5 py-3.5"><x-status-badge :variant="$account->role" :label="$account->roleLabel()" /></td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :variant="$account->is_active ? 'success' : 'danger'" :label="$account->is_active ? 'Aktif' : 'Nonaktif'" />
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('admin.users.edit', $account) }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-blue-400/50 hover:text-blue-400" title="Ubah pengguna">
                                            <x-icon name="edit" class="w-4 h-4" />
                                        </a>
                                        @if ($account->id !== auth()->id())
                                            <button type="button" data-open-modal="delete-user-{{ $account->id }}" class="rounded-lg border border-slate-700/70 bg-[#0B1220] p-1.5 text-slate-300 hover:border-red-400/50 hover:text-red-400" title="Hapus pengguna">
                                                <x-icon name="trash" class="w-4 h-4" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="border-t border-slate-800 px-5 py-4">{{ $users->links() }}</div>
            @endif
        </div>
    </div>

    @foreach ($users as $account)
        @if ($account->id !== auth()->id())
            <x-confirm-modal
                :id="'delete-user-' . $account->id"
                title="Hapus {{ $account->name }}?"
                message="Pengguna yang terhubung dengan pengiriman, pelacakan, atau kendala tidak dapat dihapus dan sebaiknya dinonaktifkan saja."
                :action="route('admin.users.destroy', $account)"
                confirm-label="Hapus Pengguna"
            />
        @endif
    @endforeach
</x-app-layout>
