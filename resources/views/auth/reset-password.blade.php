<x-guest-layout title="Buat Kata Sandi Baru">
    <div class="w-full max-w-md">
        <div class="ct-surface-card p-7 sm:p-8">
            <div class="mb-6">
                <h1 class="text-xl font-semibold tracking-tight text-slate-50">Buat kata sandi baru</h1>
                <p class="mt-1 text-sm text-slate-400">Pilih kata sandi yang kuat untuk akun CargoTrace Anda.</p>
            </div>

            <form method="POST" action="{{ route('password.update') }}" class="space-y-4" data-loading-form>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="ct-input">
                    @error('email')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-medium text-slate-300">Kata Sandi Baru</label>
                    <input id="password" name="password" type="password" required class="ct-input">
                    @error('password')
                        <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-300">Konfirmasi Kata Sandi Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required class="ct-input">
                </div>

                <button type="submit" data-loading-text="Memperbarui kata sandi..." class="ct-btn-primary w-full">
                    Atur Ulang Kata Sandi
                </button>
            </form>
        </div>
    </div>
</x-guest-layout>
