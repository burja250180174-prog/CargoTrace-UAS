<x-app-layout title="Tambah Lokasi" page-title="Buat Lokasi Baru">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Daftarkan pelabuhan, terminal, atau hub gudang baru beserta koordinatnya.</p>
            <a href="{{ route('locations.index') }}" class="ct-btn-secondary text-xs">Kembali ke Lokasi</a>
        </div>

        <form method="POST" action="{{ route('locations.store') }}" data-loading-form>
            @csrf
            @include('locations._form')
        </form>
    </div>
</x-app-layout>
