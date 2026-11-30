<x-app-layout title="Keamanan Akun" page-title="Keamanan Akun">
    <div class="space-y-6 max-w-2xl">
        {{-- Account Ownership Context --}}
        <section class="ct-surface-card p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#2563EB]/40 bg-[#2563EB]/15 text-sky-400">
                    <x-icon name="shield" class="w-5 h-5" />
                </div>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-100">{{ $user->name }}</p>
                    <p class="truncate text-xs text-slate-400">{{ $user->email }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @php
                    $roleVariant = match ($user->role) {
                        \App\Models\User::ROLE_ADMIN => 'admin',
                        \App\Models\User::ROLE_OPERATOR => 'operator',
                        default => 'customer',
                    };
                @endphp
                <x-status-badge :variant="$roleVariant" :label="$user->roleLabel()" />
            </div>
        </section>

        {{-- Self-Service Password Change Form --}}
        <section class="ct-surface-card p-6 space-y-5">
            <div class="border-b border-slate-800/80 pb-4">
                <div class="flex items-center gap-2">
                    <x-icon name="lock" class="w-4 h-4 text-sky-400" />
                    <h2 class="text-base font-semibold text-slate-100">Ganti Password</h2>
                </div>
                <p class="mt-1 text-xs text-slate-400 leading-relaxed">
                    Anda dapat memperbarui kata sandi akun Anda sendiri secara langsung di halaman ini.
                    Demi keamanan, setelah password berhasil diubah, seluruh token API Sanctum dan sesi aktif pada perangkat lain akan dicabut secara otomatis sementara sesi browser Anda saat ini tetap aktif.
                </p>
            </div>

            <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-5" data-loading-form>
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-1.5 block text-xs font-medium text-slate-300">
                        Password Saat Ini <span class="text-red-400">*</span>
                    </label>
                    <div class="relative">
                        <input
                            id="current_password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            maxlength="255"
                            required
                            class="ct-input pr-11"
                            placeholder="Masukkan password saat ini">
                        <button
                            type="button"
                            data-toggle-password="current_password"
                            aria-pressed="false"
                            aria-label="Tampilkan password"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-sky-300 transition">
                            <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                            <span data-eye-hide class="hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2.5">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-slate-300">
                            Password Baru <span class="text-red-400">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                maxlength="128"
                                required
                                aria-describedby="ct-password-requirements"
                                class="ct-input pr-11"
                                placeholder="Minimal 8 karakter dengan huruf besar, huruf kecil, dan angka">
                            <button
                                type="button"
                                data-toggle-password="password"
                                aria-pressed="false"
                                aria-label="Tampilkan password"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-sky-300 transition">
                                <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                                <span data-eye-hide class="hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div id="ct-password-requirements" class="rounded-lg border border-slate-800 bg-[#0B1220] p-3.5 text-xs text-slate-300 space-y-1.5">
                        <p class="font-semibold text-sky-300">Persyaratan Password Baru:</p>
                        <ul class="list-disc pl-5 space-y-0.5 text-slate-400">
                            <li>Minimal 8 karakter (maksimal 128 karakter).</li>
                            <li>Mengandung kombinasi huruf besar (<span class="font-mono text-slate-200">A–Z</span>) dan huruf kecil (<span class="font-mono text-slate-200">a–z</span>).</li>
                            <li>Mengandung minimal satu angka (<span class="font-mono text-slate-200">0–9</span>).</li>
                            <li>Harus berbeda dari password Anda saat ini.</li>
                        </ul>
                    </div>
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-300">
                        Konfirmasi Password Baru <span class="text-red-400">*</span>
                    </label>
                    <div class="relative">
                        <input
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            maxlength="128"
                            required
                            class="ct-input pr-11"
                            placeholder="Ulangi password baru dengan tepat">
                        <button
                            type="button"
                            data-toggle-password="password_confirmation"
                            aria-pressed="false"
                            aria-label="Tampilkan password"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-sky-300 transition">
                            <span data-eye-show><x-icon name="eye" class="w-4 h-4" /></span>
                            <span data-eye-hide class="hidden"><x-icon name="eye-off" class="w-4 h-4" /></span>
                        </button>
                    </div>
                    @error('password_confirmation')
                        <p class="mt-1.5 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-800/80 pt-4">
                    <a href="{{ route('dashboard') }}" class="ct-btn-secondary text-xs">
                        Kembali ke Dasbor
                    </a>
                    <button
                        type="submit"
                        data-loading-text="Menyimpan password baru..."
                        class="ct-btn-primary text-xs">
                        Simpan Password Baru
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-app-layout>
