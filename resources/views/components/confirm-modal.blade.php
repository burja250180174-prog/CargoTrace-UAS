@props([
    'id',
    'title' => 'Konfirmasi Penghapusan',
    'message' => 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.',
    'action',
    'confirmLabel' => 'Hapus',
])

<div id="{{ $id }}" data-modal-backdrop class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title">
    <div class="w-full max-w-md rounded-xl border border-slate-700/80 bg-[#17243A] p-6 shadow-2xl">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-red-500/30 bg-red-500/10 text-red-400">
                <x-icon name="exceptions" class="w-5 h-5" />
            </div>
            <div>
                <h3 id="{{ $id }}-title" class="text-base font-semibold text-slate-100">{{ $title }}</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-400">{{ $message }}</p>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-end gap-3">
            <button type="button" data-close-modal="{{ $id }}" class="ct-btn-secondary text-xs">
                Batal
            </button>
            <form method="POST" action="{{ $action }}" data-loading-form>
                @csrf
                @method('DELETE')
                <button type="submit" data-loading-text="Menghapus..." class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-red-500">
                    {{ $confirmLabel }}
                </button>
            </form>
        </div>
    </div>
</div>
