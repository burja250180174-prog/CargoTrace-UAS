@props([
    'action',
    'filter',
    'search' => '',
])

@php
    $periods = \App\Services\DashboardService::PERIOD_LABELS;
    $currentPeriod = $filter['period'] ?? 'all';
    $startDate = $filter['start_date'] ?? '';
    $endDate = $filter['end_date'] ?? '';
@endphp

<form method="GET" action="{{ $action }}" class="ct-surface-card p-4 space-y-3" data-dashboard-filter-form>
    @if ($search !== '')
        <input type="hidden" name="q" value="{{ $search }}">
    @endif

    <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-sky-400">Periode Laporan:</span>
            <span class="rounded-md border border-slate-700 bg-[#0B1220] px-2.5 py-1 text-xs font-medium text-slate-200">
                {{ $filter['period_label'] ?? 'Semua Waktu' }} · {{ $filter['range_display'] ?? 'Asia/Jakarta' }}
            </span>
        </div>

        <div class="flex flex-wrap items-end gap-2.5">
            <div>
                <label for="ct-dash-period" class="mb-1 block text-[11px] font-medium text-slate-400">Filter Tanggal</label>
                <select id="ct-dash-period" name="period" class="ct-input text-xs py-1.5 min-w-40" data-period-select>
                    @foreach ($periods as $key => $label)
                        <option value="{{ $key }}" @selected($currentPeriod === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="{{ $currentPeriod === 'custom' ? 'flex' : 'hidden' }} flex-wrap items-end gap-2" data-custom-dates>
                <div>
                    <label for="ct-dash-start" class="mb-1 block text-[11px] font-medium text-slate-400">Dari Tanggal</label>
                    <input id="ct-dash-start" type="date" name="start_date" value="{{ $startDate }}" class="ct-input text-xs py-1.5">
                </div>
                <div>
                    <label for="ct-dash-end" class="mb-1 block text-[11px] font-medium text-slate-400">Sampai Tanggal</label>
                    <input id="ct-dash-end" type="date" name="end_date" value="{{ $endDate }}" class="ct-input text-xs py-1.5">
                </div>
            </div>

            <button type="submit" class="ct-btn-primary text-xs py-2 px-3.5">Terapkan Filter</button>
            @if ($currentPeriod !== 'all' || $search !== '')
                <a href="{{ $action }}" class="ct-btn-secondary text-xs py-2 px-3">Atur Ulang</a>
            @endif
        </div>
    </div>
</form>

@once
<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-dashboard-filter-form]').forEach((form) => {
            const select = form.querySelector('[data-period-select]');
            const customWrap = form.querySelector('[data-custom-dates]');
            if (!select || !customWrap) return;

            const syncCustom = () => {
                const isCustom = select.value === 'custom';
                customWrap.classList.toggle('hidden', !isCustom);
                customWrap.classList.toggle('flex', isCustom);
            };

            select.addEventListener('change', () => {
                syncCustom();
                if (select.value !== 'custom') {
                    form.submit();
                }
            });
        });
    });
</script>
@endonce
