<x-app-layout title="Tambah Pengangkut" page-title="Daftarkan Armada Pengangkut">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Tambahkan mitra armada pengangkut baru untuk pengiriman CargoTrace.</p>
            <a href="{{ route('carriers.index') }}" class="ct-btn-secondary text-xs">Kembali ke Pengangkut</a>
        </div>

        <form method="POST" action="{{ route('carriers.store') }}" data-loading-form>
            @csrf
            @include('carriers._form')
        </form>
    </div>
</x-app-layout>
