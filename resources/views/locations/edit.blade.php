<x-app-layout title="Ubah {{ $location->location_name }}" page-title="Ubah Lokasi">
    <div class="space-y-6">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-400">Perbarui detail dan koordinat untuk {{ $location->location_name }}.</p>
            <a href="{{ route('locations.show', $location) }}" class="ct-btn-secondary text-xs">Kembali ke Detail</a>
        </div>

        <form method="POST" action="{{ route('locations.update', $location) }}" data-loading-form>
            @csrf
            @method('PUT')
            @include('locations._form', ['location' => $location])
        </form>
    </div>
</x-app-layout>
