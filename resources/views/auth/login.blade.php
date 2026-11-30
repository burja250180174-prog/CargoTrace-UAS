<x-guest-layout title="Masuk">
    <div class="w-full max-w-md">
        <div class="ct-surface-card p-7 sm:p-8">
            <div class="mb-6">
                <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/25 bg-sky-400/10 px-3 py-1 text-xs font-medium text-sky-400">
                    <x-icon name="shield" class="w-3.5 h-3.5" />
                    Portal Logistik Aman
                </span>
                <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-50">Masuk ke CargoTrace</h1>
                <p class="mt-1 text-sm text-slate-400">Akses pusat kendali pengiriman sesuai peran Anda.</p>
            </div>

            @if (session('status'))
                <div class="mb-5 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-xs text-green-300">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" data-loading-form>
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Alamat Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="email"
                        placeholder="anda@perusahaan.com"
                        class="ct-input @error('email') border-red-500/70 @enderror"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="password" class="block text-xs font-medium text-slate-300">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-medium text-sky-400 hover:text-sky-300">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="ct-input @error('password') border-red-500/70 @enderror"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-300">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-700 bg-[#0B1220] text-[#2563EB] focus:ring-[#38BDF8]">
                        <span>Tetap masuk</span>
                    </label>
                </div>

                <button type="submit" data-loading-text="Sedang masuk..." class="ct-btn-primary w-full mt-2">
                    <span>Masuk</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </button>
            </form>

            <p class="mt-6 border-t border-slate-800 pt-5 text-center text-xs text-slate-400">
                Pelanggan baru?
                <a href="{{ route('register') }}" class="font-medium text-sky-400 hover:text-sky-300">Buat akun CargoTrace</a>
            </p>
        </div>
    </div>
</x-guest-layout>
