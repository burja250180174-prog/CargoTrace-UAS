<x-app-layout title="Tambah Pengguna" page-title="Buat Akun Pengguna">
    <div class="space-y-6">
        <a href="{{ route('admin.users.index') }}" class="ct-btn-secondary text-xs">Kembali ke Pengguna</a>
        <form method="POST" action="{{ route('admin.users.store') }}" data-loading-form>
            @csrf
            @include('admin.users._form')
        </form>
    </div>
</x-app-layout>
