<x-app-layout title="Ubah {{ $shipment->shipment_number }}" page-title="Ubah Pengiriman {{ $shipment->shipment_number }}">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Perbarui rute pengiriman, jadwal, pengangkut, atau daftar barang muatan.</p>
            <a href="{{ route('shipments.show', $shipment) }}" class="ct-btn-secondary text-xs">Kembali ke Detail</a>
        </div>

        <form method="POST" action="{{ route('shipments.update', $shipment) }}" data-loading-form>
            @csrf
            @method('PUT')
            @include('shipments._form', ['shipment' => $shipment])
        </form>
    </div>
</x-app-layout>
