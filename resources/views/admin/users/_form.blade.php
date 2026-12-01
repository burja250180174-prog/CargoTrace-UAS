@php
    $isEdit = isset($user);
@endphp

<div class="ct-surface-card p-6 space-y-5 max-w-2xl">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $isEdit ? $user->name : '') }}" required class="ct-input">
            @error('name') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $isEdit ? $user->email : '') }}" required class="ct-input">
            @error('email') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="role" class="mb-1.5 block text-xs font-medium text-slate-300">Peran</label>
            <select id="role" name="role" required class="ct-input">
                @foreach ($roles as $r)
                    <option value="{{ $r }}" @selected(old('role', $isEdit ? $user->role : \App\Models\User::ROLE_CUSTOMER) === $r)>
                        {{ \App\Support\CargoLabels::role($r) }}
                    </option>
                @endforeach
            </select>
            @error('role') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="company_name" class="mb-1.5 block text-xs font-medium text-slate-300">Perusahaan</label>
            <input id="company_name" name="company_name" type="text" value="{{ old('company_name', $isEdit ? $user->company_name : '') }}" class="ct-input">
        </div>
        <div>
            <label for="phone" class="mb-1.5 block text-xs font-medium text-slate-300">Telepon</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone', $isEdit ? $user->phone : '') }}" class="ct-input">
        </div>
        <div class="flex items-center pt-6">
            <label class="inline-flex items-center gap-2 text-xs text-slate-200">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $user->is_active : true)) class="h-4 w-4 rounded border-slate-700 bg-[#0B1220] text-[#2563EB]">
                <span>Akun Aktif</span>
            </label>
        </div>
        <div>
            <label for="password" class="mb-1.5 block text-xs font-medium text-slate-300">
                Kata Sandi {{ $isEdit ? '(kosongkan jika tidak ingin mengubah)' : '' }}
            </label>
            <input id="password" name="password" type="password" {{ $isEdit ? '' : 'required' }} class="ct-input">
            @error('password') <p class="mt-1 text-xs text-red-400">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-300">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" name="password_confirmation" type="password" {{ $isEdit ? '' : 'required' }} class="ct-input">
        </div>
    </div>

    <div class="flex justify-end gap-3 pt-2">
        <a href="{{ route('admin.users.index') }}" class="ct-btn-secondary text-xs">Batal</a>
        <button type="submit" data-loading-text="Menyimpan pengguna..." class="ct-btn-primary text-xs">
            {{ $isEdit ? 'Perbarui Pengguna' : 'Buat Pengguna' }}
        </button>
    </div>
</div>
