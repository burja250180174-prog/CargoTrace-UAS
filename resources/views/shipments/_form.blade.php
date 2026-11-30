@php
    $isEdit = isset($shipment);
    $existingItems = old('items', $isEdit
        ? $shipment->items->map(fn ($item) => [
            'item_name' => $item->item_name,
            'description' => $item->description,
            'quantity' => $item->quantity,
            'unit' => $item->unit,
            'weight' => $item->weight,
            'volume' => $item->volume,
        ])->toArray()
        : [[
            'item_name' => '',
            'description' => '',
            'quantity' => 1,
            'unit' => 'Palet',
            'weight' => '',
            'volume' => '',
        ]]
    );
@endphp

<div class="space-y-6">
    <div class="ct-surface-card p-6 space-y-5">
        <h3 class="text-base font-semibold text-slate-100 border-b border-slate-800 pb-3">Detail Pengiriman</h3>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="shipment_number" class="mb-1.5 block text-xs font-medium text-slate-300">Nomor Pengiriman</label>
                <input
                    id="shipment_number"
                    name="shipment_number"
                    type="text"
                    value="{{ old('shipment_number', $isEdit ? $shipment->shipment_number : $generatedNumber) }}"
                    required
                    class="ct-input font-mono @error('shipment_number') border-red-500/70 @enderror"
                >
                @error('shipment_number')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="customer_id" class="mb-1.5 block text-xs font-medium text-slate-300">Pelanggan</label>
                <select id="customer_id" name="customer_id" required class="ct-input @error('customer_id') border-red-500/70 @enderror">
                    <option value="">Pilih pelanggan...</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $isEdit ? $shipment->customer_id : '') === (string) $customer->id)>
                            {{ $customer->name }}{{ $customer->company_name ? " ({$customer->company_name})" : '' }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="carrier_id" class="mb-1.5 block text-xs font-medium text-slate-300">Armada Pengangkut</label>
                <select id="carrier_id" name="carrier_id" required class="ct-input @error('carrier_id') border-red-500/70 @enderror">
                    <option value="">Pilih pengangkut...</option>
                    @foreach ($carriers as $carrier)
                        <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $isEdit ? $shipment->carrier_id : '') === (string) $carrier->id)>
                            {{ $carrier->carrier_name }} ({{ $carrier->carrier_code }})
                        </option>
                    @endforeach
                </select>
                @error('carrier_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="origin_location_id" class="mb-1.5 block text-xs font-medium text-slate-300">Lokasi Asal</label>
                <select id="origin_location_id" name="origin_location_id" required class="ct-input @error('origin_location_id') border-red-500/70 @enderror">
                    <option value="">Pilih lokasi asal...</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) old('origin_location_id', $isEdit ? $shipment->origin_location_id : '') === (string) $location->id)>
                            {{ $location->displayLabel() }}
                        </option>
                    @endforeach
                </select>
                @error('origin_location_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="destination_location_id" class="mb-1.5 block text-xs font-medium text-slate-300">Lokasi Tujuan</label>
                <select id="destination_location_id" name="destination_location_id" required class="ct-input @error('destination_location_id') border-red-500/70 @enderror">
                    <option value="">Pilih lokasi tujuan...</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->id }}" @selected((string) old('destination_location_id', $isEdit ? $shipment->destination_location_id : '') === (string) $location->id)>
                            {{ $location->displayLabel() }}
                        </option>
                    @endforeach
                </select>
                @error('destination_location_id')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="cargo_type" class="mb-1.5 block text-xs font-medium text-slate-300">Jenis Kargo</label>
                <input id="cargo_type" name="cargo_type" type="text" value="{{ old('cargo_type', $isEdit ? $shipment->cargo_type : '') }}" required placeholder="cth. Elektronik Kontainer" class="ct-input @error('cargo_type') border-red-500/70 @enderror">
                @error('cargo_type')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="weight" class="mb-1.5 block text-xs font-medium text-slate-300">Berat Total (kg)</label>
                <input id="weight" name="weight" type="number" step="0.01" min="0.01" value="{{ old('weight', $isEdit ? $shipment->weight : '') }}" required placeholder="1250.00" class="ct-input @error('weight') border-red-500/70 @enderror">
                @error('weight')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="volume" class="mb-1.5 block text-xs font-medium text-slate-300">Volume Total (m³)</label>
                <input id="volume" name="volume" type="number" step="0.001" min="0.001" value="{{ old('volume', $isEdit ? $shipment->volume : '') }}" required placeholder="14.500" class="ct-input @error('volume') border-red-500/70 @enderror">
                @error('volume')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="current_status" class="mb-1.5 block text-xs font-medium text-slate-300">Status Saat Ini</label>
                @if ($isEdit)
                    <input type="hidden" name="current_status" value="{{ $shipment->current_status }}">
                    <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-[#0B1220] px-3 py-2">
                        <x-status-badge :variant="$shipment->statusBadgeVariant()" :label="$shipment->statusLabel()" />
                        <a href="{{ route('shipments.tracking.index', $shipment) }}" class="text-[11px] font-medium text-sky-400 hover:underline">
                            Perbarui lewat Pelacakan →
                        </a>
                    </div>
                @else
                    <input type="hidden" name="current_status" value="{{ \App\Models\Shipment::STATUS_CREATED }}">
                    <div class="flex items-center justify-between rounded-lg border border-slate-800 bg-[#0B1220] px-3 py-2">
                        <x-status-badge variant="neutral" label="Dibuat" />
                        <span class="text-[11px] text-slate-400">Status awal siklus hidup</span>
                    </div>
                @endif
                @error('current_status')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expected_departure" class="mb-1.5 block text-xs font-medium text-slate-300">Perkiraan Keberangkatan</label>
                <input
                    id="expected_departure"
                    name="expected_departure"
                    type="datetime-local"
                    value="{{ old('expected_departure', $isEdit ? $shipment->expected_departure->format('Y-m-d\TH:i') : now()->addDay()->format('Y-m-d\TH:i')) }}"
                    required
                    class="ct-input @error('expected_departure') border-red-500/70 @enderror"
                >
                @error('expected_departure')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="expected_arrival" class="mb-1.5 block text-xs font-medium text-slate-300">Perkiraan Kedatangan</label>
                <input
                    id="expected_arrival"
                    name="expected_arrival"
                    type="datetime-local"
                    value="{{ old('expected_arrival', $isEdit ? $shipment->expected_arrival->format('Y-m-d\TH:i') : now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                    required
                    class="ct-input @error('expected_arrival') border-red-500/70 @enderror"
                >
                @error('expected_arrival')
                    <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="notes" class="mb-1.5 block text-xs font-medium text-slate-300">Catatan Pengiriman <span class="text-slate-500">(Opsional)</span></label>
            <textarea id="notes" name="notes" rows="2" placeholder="Instruksi penanganan khusus, nomor referensi kontainer, atau catatan bea cukai..." class="ct-input">{{ old('notes', $isEdit ? $shipment->notes : '') }}</textarea>
            @error('notes')
                <p class="mt-1 text-xs text-red-400">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Cargo Items Section --}}
    <div class="ct-surface-card p-6 space-y-4">
        <div class="flex flex-col gap-3 border-b border-slate-800 pb-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="text-base font-semibold text-slate-100">Daftar Barang Muatan</h3>
                <p class="text-xs text-slate-400">Tambahkan satu atau lebih rincian muatan yang dibawa dalam pengiriman ini.</p>
            </div>
            <button id="ct-add-shipment-item" type="button" class="ct-btn-secondary text-xs py-1.5 px-3">
                <x-icon name="plus" class="w-4 h-4" />
                <span>Tambah Barang</span>
            </button>
        </div>

        @error('items')
            <p class="text-xs text-red-400">{{ $message }}</p>
        @enderror

        <div id="ct-shipment-items" data-next-index="{{ count($existingItems) }}" class="space-y-4">
            @foreach ($existingItems as $index => $item)
                <div data-item-row class="rounded-lg border border-slate-800 bg-[#0B1220] p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Item Kargo</span>
                        <button type="button" data-remove-item class="text-xs text-red-400 hover:text-red-300 disabled:cursor-not-allowed">
                            Hapus
                        </button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div class="lg:col-span-2">
                            <label class="mb-1 block text-[11px] font-medium text-slate-400">Nama Barang</label>
                            <input type="text" name="items[{{ $index }}][item_name]" value="{{ $item['item_name'] ?? '' }}" required placeholder="cth. Modul Rak Server" class="ct-input text-xs py-2">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-400">Jumlah</label>
                            <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required class="ct-input text-xs py-2">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-400">Satuan</label>
                            <input type="text" name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'Palet' }}" required placeholder="Palet / Peti" class="ct-input text-xs py-2">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-[11px] font-medium text-slate-400">Berat (kg)</label>
                                <input type="number" step="0.01" min="0" name="items[{{ $index }}][weight]" value="{{ $item['weight'] ?? '' }}" class="ct-input text-xs py-2">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-medium text-slate-400">Vol (m³)</label>
                                <input type="number" step="0.001" min="0" name="items[{{ $index }}][volume]" value="{{ $item['volume'] ?? '' }}" class="ct-input text-xs py-2">
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-slate-400">Deskripsi Barang</label>
                        <input type="text" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" required placeholder="Kemasan, batch seri, atau keterangan penanganan" class="ct-input text-xs py-2">
                    </div>
                </div>
            @endforeach
        </div>

        <template id="ct-shipment-item-template">
            <div data-item-row class="rounded-lg border border-slate-800 bg-[#0B1220] p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-sky-400">Item Kargo</span>
                    <button type="button" data-remove-item class="text-xs text-red-400 hover:text-red-300">Hapus</button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-[11px] font-medium text-slate-400">Nama Barang</label>
                        <input type="text" name="items[__INDEX__][item_name]" required placeholder="cth. Modul Rak Server" class="ct-input text-xs py-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-slate-400">Jumlah</label>
                        <input type="number" min="1" name="items[__INDEX__][quantity]" value="1" required class="ct-input text-xs py-2">
                    </div>
                    <div>
                        <label class="mb-1 block text-[11px] font-medium text-slate-400">Satuan</label>
                        <input type="text" name="items[__INDEX__][unit]" value="Palet" required class="ct-input text-xs py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-400">Berat (kg)</label>
                            <input type="number" step="0.01" min="0" name="items[__INDEX__][weight]" class="ct-input text-xs py-2">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-medium text-slate-400">Vol (m³)</label>
                            <input type="number" step="0.001" min="0" name="items[__INDEX__][volume]" class="ct-input text-xs py-2">
                        </div>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-medium text-slate-400">Deskripsi Barang</label>
                    <input type="text" name="items[__INDEX__][description]" required placeholder="Kemasan, batch seri, atau keterangan penanganan" class="ct-input text-xs py-2">
                </div>
            </div>
        </template>
    </div>

    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('shipments.index') }}" class="ct-btn-secondary text-xs">Batal</a>
        <button type="submit" data-loading-text="{{ $isEdit ? 'Menyimpan perubahan...' : 'Membuat pengiriman...' }}" class="ct-btn-primary text-xs">
            {{ $isEdit ? 'Perbarui Pengiriman' : 'Buat Pengiriman' }}
        </button>
    </div>
</div>
