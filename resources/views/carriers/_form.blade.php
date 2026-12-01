@php
    $isEdit = isset($carrier);
@endphp

<div class="ct-surface-card p-6 space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="carrier_name" class="mb-1.5 block text-xs font-medium text-slate-300">Nama Pengangkut</label>
            <input id="carrier_name" name="carrier_name" type="text" value="{{ old('carrier_name', $isEdit ? $carrier->carrier_name : '') }}" required placeholder="cth. Maersk Line Global" class="ct-input @error('carrier_name') border-red-500/70 @enderror">
            @error('carrier_name')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="carrier_code" class="mb-1.5 block text-xs font-medium text-slate-300">Kode Pengangkut</label>
            <input id="carrier_code" name="carrier_code" type="text" value="{{ old('carrier_code', $isEdit ? $carrier->carrier_code : '') }}" required placeholder="cth. MAEU" class="ct-input font-mono @error('carrier_code') border-red-500/70 @enderror">
            @error('carrier_code')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="contact_person" class="mb-1.5 block text-xs font-medium text-slate-300">Narahubung</label>
            <input id="contact_person" name="contact_person" type="text" value="{{ old('contact_person', $isEdit ? $carrier->contact_person : '') }}" required placeholder="Hendrik Santoso" class="ct-input @error('contact_person') border-red-500/70 @enderror">
            @error('contact_person')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Email Kontak</label>
            <input id="email" name="email" type="email" value="{{ old('email', $isEdit ? $carrier->email : '') }}" required placeholder="operasional@pengangkut.com" class="ct-input @error('email') border-red-500/70 @enderror">
            @error('email')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="mb-1.5 block text-xs font-medium text-slate-300">Nomor Telepon</label>
            <input id="phone" name="phone" type="text" value="{{ old('phone', $isEdit ? $carrier->phone : '') }}" required placeholder="+62 21 5550 9001" class="ct-input @error('phone') border-red-500/70 @enderror">
            @error('phone')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center pt-6">
            <label class="inline-flex items-center gap-2.5 text-xs font-medium text-slate-200">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $carrier->is_active : true)) class="h-4 w-4 rounded border-slate-700 bg-[#0B1220] text-[#2563EB] focus:ring-[#38BDF8]">
                <span>Pengangkut Aktif (tersedia untuk pengiriman baru)</span>
            </label>
        </div>
    </div>

    <div>
        <label for="address" class="mb-1.5 block text-xs font-medium text-slate-300">Alamat Kantor Pusat / Operasional</label>
        <textarea id="address" name="address" rows="2" required class="ct-input @error('address') border-red-500/70 @enderror">{{ old('address', $isEdit ? $carrier->address : '') }}</textarea>
        @error('address')
            <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="description" class="mb-1.5 block text-xs font-medium text-slate-300">Deskripsi <span class="text-slate-500">(Opsional)</span></label>
        <textarea id="description" name="description" rows="2" class="ct-input">{{ old('description', $isEdit ? $carrier->description : '') }}</textarea>
    </div>

    <div class="flex items-center justify-end gap-3 pt-2">
        <a href="{{ route('carriers.index') }}" class="ct-btn-secondary text-xs">Batal</a>
        <button type="submit" data-loading-text="Menyimpan pengangkut..." class="ct-btn-primary text-xs">
            {{ $isEdit ? 'Perbarui Pengangkut' : 'Simpan Pengangkut' }}
        </button>
    </div>
</div>
