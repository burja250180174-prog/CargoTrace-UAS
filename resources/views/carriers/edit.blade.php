<x-app-layout title="Ubah {{ $carrier->carrier_name }}" page-title="Ubah Armada Pengangkut">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Perbarui detail untuk {{ $carrier->carrier_name }} ({{ $carrier->carrier_code }}).</p>
            <a href="{{ route('carriers.show', $carrier) }}" class="ct-btn-secondary text-xs">Kembali ke Detail</a>
        </div>

        <form method="POST" action="{{ route('carriers.update', $carrier) }}" data-loading-form>
            @csrf
            @method('PUT')
            @include('carriers._form', ['carrier' => $carrier])
        </form>
    </div>
</x-app-layout>
