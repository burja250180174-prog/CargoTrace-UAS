<x-app-layout title="Ubah {{ $user->name }}" page-title="Ubah Akun Pengguna">
    <div class="space-y-6">
        <a href="{{ route('admin.users.index') }}" class="ct-btn-secondary text-xs">Kembali ke Pengguna</a>
        <form method="POST" action="{{ route('admin.users.update', $user) }}" data-loading-form>
            @csrf
            @method('PUT')
            @include('admin.users._form', ['user' => $user])
        </form>
    </div>
</x-app-layout>
