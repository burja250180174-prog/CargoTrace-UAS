<x-guest-layout title="Buat Akun">
    <div class="w-full max-w-lg">
        <div class="ct-surface-card p-7 sm:p-8">
            <div class="mb-6">
                <span class="inline-flex items-center gap-2 rounded-full border border-blue-500/25 bg-blue-500/10 px-3 py-1 text-xs font-medium text-blue-400">
                    <x-icon name="user" class="w-3.5 h-3.5" />
                    Registrasi Pelanggan
                </span>
                <h1 class="mt-4 text-2xl font-semibold tracking-tight text-slate-50">Buat akun CargoTrace Anda</h1>
                <p class="mt-1 text-sm text-slate-400">Pantau pengiriman, estimasi kedatangan (ETA), rute, dan peringatan kendala Anda.</p>
            </div>

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4" data-loading-form>
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus placeholder="Daniel Tanuwijaya" class="ct-input @error('name') border-red-500/70 @enderror">
                        @error('name')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Email Kerja</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@perusahaan.com" class="ct-input @error('email') border-red-500/70 @enderror">
                        @error('email')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="company_name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Perusahaan <span class="text-slate-500">(Opsional)</span></label>
                        <input id="company_name" name="company_name" type="text" value="{{ old('company_name') }}" placeholder="PT Nusantara Logistik" class="ct-input">
                        @error('company_name')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-1.5 block text-xs font-medium text-slate-300">Nomor Telepon <span class="text-slate-500">(Opsional)</span></label>
                        <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="+62 812 0000 0000" class="ct-input">
                        @error('phone')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-slate-300">Kata Sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" placeholder="Minimal 8 karakter" class="ct-input @error('password') border-red-500/70 @enderror">
                        @error('password')
                            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-300">Konfirmasi Kata Sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Ulangi kata sandi" class="ct-input">
                    </div>
                </div>

                <button type="submit" data-loading-text="Membuat akun..." class="ct-btn-primary w-full mt-2">
                    <span>Buat Akun Pelanggan</span>
                    <x-icon name="arrow-right" class="w-4 h-4" />
                </button>
            </form>

            <p class="mt-6 border-t border-slate-800 pt-5 text-center text-xs text-slate-400">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-medium text-sky-400 hover:text-sky-300">Masuk di sini</a>
            </p>
        </div>
    </div>
</x-guest-layout>
