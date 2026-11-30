<x-app-layout title="Buat Pengiriman" page-title="Buat Pengiriman Baru">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Daftarkan pengiriman internasional atau domestik baru beserta muatan kargonya.</p>
            <a href="{{ route('shipments.index') }}" class="ct-btn-secondary text-xs">Kembali ke Daftar</a>
        </div>

        <form method="POST" action="{{ route('shipments.store') }}" data-loading-form>
            @csrf
            @include('shipments._form')
        </form>
    </div>
</x-app-layout>
