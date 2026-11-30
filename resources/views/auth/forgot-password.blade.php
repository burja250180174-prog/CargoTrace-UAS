<x-guest-layout title="Atur Ulang Kata Sandi">
    <div class="w-full max-w-md">
        <div class="ct-surface-card p-7 sm:p-8">
            <div class="mb-6">
                <h1 class="text-xl font-semibold tracking-tight text-slate-50">Lupa kata sandi Anda?</h1>
                <p class="mt-1 text-sm text-slate-400">Masukkan alamat email Anda untuk menerima tautan atur ulang kata sandi.</p>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-xs text-green-300">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4" data-loading-form>
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Alamat Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="anda@perusahaan.com" class="ct-input @error('email') border-red-500/70 @enderror">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" data-loading-text="Mengirim tautan..." class="ct-btn-primary w-full">
                    Kirim Tautan Atur Ulang
                </button>
            </form>

            <p class="mt-6 border-t border-slate-800 pt-5 text-center text-xs text-slate-400">
                <a href="{{ route('login') }}" class="font-medium text-sky-400 hover:text-sky-300">Kembali ke Halaman Masuk</a>
            </p>
        </div>
    </div>
</x-guest-layout>
