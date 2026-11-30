@props([
    'charts',
    'kpis',
    'showCarrier' => true,
])

@php
    $chartPrefix = 'ct-chart-' . uniqid();
@endphp

<div class="space-y-6">
    {{-- Row 1: Shipments by Status (Doughnut) & Shipments by Carrier (Bar, if authorized) / Monthly Trends --}}
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- A. Shipment by Status (Doughnut) --}}
        <section class="ct-surface-card p-5">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-semibold text-slate-100">Pengiriman Berdasarkan Status</h3>
                    <p class="text-xs text-slate-400">Distribusi data siklus hidup pengiriman dari basis data.</p>
                </div>
                <span class="font-mono text-xs text-sky-400">{{ $kpis['total_shipments'] ?? 0 }} total</span>
            </div>
            @if (! empty($charts['status']['empty']))
                <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-700 bg-[#0B1220] p-6 text-center text-xs text-slate-400">
                    Tidak ada data pengiriman ditemukan untuk periode laporan yang dipilih.
                </div>
            @else
                <div class="h-64">
                    <canvas id="{{ $chartPrefix }}-status" aria-label="Grafik Donat Pengiriman Berdasarkan Status"></canvas>
                </div>
            @endif
        </section>

        @if ($showCarrier)
            {{-- B. Shipment by Carrier (Bar) --}}
            <section class="ct-surface-card p-5">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100">Pengiriman per Armada Pengangkut</h3>
                        <p class="text-xs text-slate-400">Volume pengiriman berdasarkan mitra pengangkut terdaftar.</p>
                    </div>
                    <span class="font-mono text-xs text-slate-400">{{ count($charts['carrier']['labels'] ?? []) }} pengangkut</span>
                </div>
                @if (! empty($charts['carrier']['empty']))
                    <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-700 bg-[#0B1220] p-6 text-center text-xs text-slate-400">
                        Belum ada data pengiriman per armada pengangkut pada periode ini.
                    </div>
                @else
                    <div class="h-64">
                        <canvas id="{{ $chartPrefix }}-carrier" aria-label="Grafik Batang Pengiriman per Pengangkut"></canvas>
                    </div>
                @endif
            </section>
        @else
            {{-- Customer Monthly Trend paired in Row 1 --}}
            <section class="ct-surface-card p-5">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100">Tren Pengiriman Bulanan Saya</h3>
                        <p class="text-xs text-slate-400">Jumlah pengiriman yang dibuat per bulan.</p>
                    </div>
                </div>
                @if (! empty($charts['trends']['empty']))
                    <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-700 bg-[#0B1220] p-6 text-center text-xs text-slate-400">
                        Belum ada data tren pengiriman bulanan pada periode yang dipilih.
                    </div>
                @else
                    <div class="h-64">
                        <canvas id="{{ $chartPrefix }}-trends" aria-label="Grafik Garis Tren Pengiriman Bulanan"></canvas>
                    </div>
                @endif
            </section>
        @endif
    </div>

    {{-- Row 2: Monthly Shipment Trends (Line) & Delay/Exception Analytics --}}
    <div class="grid gap-6 lg:grid-cols-12">
        @if ($showCarrier)
            <section class="ct-surface-card p-5 lg:col-span-6">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold text-slate-100">Tren Pengiriman Bulanan</h3>
                        <p class="text-xs text-slate-400">Jumlah pengiriman yang dibuat per bulan (Asia/Jakarta).</p>
                    </div>
                    <span class="font-mono text-xs text-slate-400">{{ count($charts['trends']['months'] ?? []) }} bulan</span>
                </div>
                @if (! empty($charts['trends']['empty']))
                    <div class="flex h-64 items-center justify-center rounded-lg border border-dashed border-slate-700 bg-[#0B1220] p-6 text-center text-xs text-slate-400">
                        Belum ada catatan tren pembuatan pengiriman.
                    </div>
                @else
                    <div class="h-64">
                        <canvas id="{{ $chartPrefix }}-trends" aria-label="Grafik Garis Tren Pengiriman Bulanan"></canvas>
                    </div>
                @endif
            </section>
        @endif

        {{-- D. Delay & Exception Analytics --}}
        <section class="ct-surface-card p-5 {{ $showCarrier ? 'lg:col-span-6' : 'lg:col-span-12' }} space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-3">
                <div>
                    <h3 class="text-base font-semibold text-slate-100">Analitik Keterlambatan &amp; Kendala</h3>
                    <p class="text-xs text-slate-400">Distribusi berdasarkan jenis dan tingkat keparahan kendala dari basis data.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px]">
                    <span class="rounded border border-amber-400/40 bg-amber-500/15 px-2.5 py-1 font-semibold text-amber-300">
                        Terlambat: {{ $kpis['delayed'] ?? 0 }} ({{ $kpis['delay_rate'] ?? 0 }}%)
                    </span>
                    <span class="rounded border border-red-400/40 bg-red-500/15 px-2.5 py-1 font-semibold text-red-300">
                        Kendala Terbuka: {{ $kpis['open_exceptions'] ?? 0 }} ({{ $kpis['exception_rate'] ?? 0 }}%)
                    </span>
                </div>
            </div>

            @if (! empty($charts['exceptions_by_type']['empty']) && ! empty($charts['exceptions_by_severity']['empty']))
                <div class="flex h-48 items-center justify-center rounded-lg border border-dashed border-slate-700 bg-[#0B1220] p-6 text-center text-xs text-slate-400">
                    Tidak ada kejadian kendala yang tercatat pada periode laporan yang dipilih.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-12">
                    <div class="sm:col-span-8 h-52">
                        <canvas id="{{ $chartPrefix }}-ex-type" aria-label="Grafik Kendala Berdasarkan Jenis"></canvas>
                    </div>
                    <div class="sm:col-span-4 h-52">
                        <canvas id="{{ $chartPrefix }}-ex-severity" aria-label="Grafik Kendala Berdasarkan Keparahan"></canvas>
                    </div>
                </div>
            @endif
        </section>
    </div>
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
    document.addEventListener('DOMContentLoaded', () => {
        if (!window.Chart) return;
        const prefix = @json($chartPrefix);
        const charts = @json($charts);
        const gridColor = 'rgba(148, 163, 184, 0.1)';
        const tickColor = '#94A3B8';

        const statusEl = document.getElementById(`${prefix}-status`);
        if (statusEl && charts.status && !charts.status.empty) {
            new window.Chart(statusEl, {
                type: 'doughnut',
                data: {
                    labels: charts.status.labels,
                    datasets: [{
                        data: charts.status.values,
                        backgroundColor: ['#64748B', '#2563EB', '#F59E0B', '#38BDF8', '#22C55E'],
                        borderColor: '#17243A',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'right', labels: { color: '#CBD5E1', font: { size: 11 } } },
                    },
                },
            });
        }

        const carrierEl = document.getElementById(`${prefix}-carrier`);
        if (carrierEl && charts.carrier && !charts.carrier.empty) {
            new window.Chart(carrierEl, {
                type: 'bar',
                data: {
                    labels: charts.carrier.labels,
                    datasets: [{
                        label: 'Total Pengiriman',
                        data: charts.carrier.values,
                        backgroundColor: '#2563EB',
                        borderColor: '#38BDF8',
                        borderWidth: 1,
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: tickColor, font: { size: 10 } }, grid: { color: gridColor } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
                    },
                },
            });
        }

        const trendEl = document.getElementById(`${prefix}-trends`);
        if (trendEl && charts.trends && !charts.trends.empty) {
            new window.Chart(trendEl, {
                type: 'line',
                data: {
                    labels: charts.trends.labels,
                    datasets: [{
                        label: 'Pengiriman Dibuat',
                        data: charts.trends.values,
                        borderColor: '#38BDF8',
                        backgroundColor: 'rgba(56, 189, 248, 0.16)',
                        tension: 0.3,
                        fill: true,
                        pointRadius: 4,
                        pointBackgroundColor: '#2563EB',
                        pointBorderColor: '#F8FAFC',
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { labels: { color: '#CBD5E1', font: { size: 11 } } } },
                    scales: {
                        x: { ticks: { color: tickColor, font: { size: 10 } }, grid: { color: gridColor } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
                    },
                },
            });
        }

        const exTypeEl = document.getElementById(`${prefix}-ex-type`);
        if (exTypeEl && charts.exceptions_by_type && !charts.exceptions_by_type.empty) {
            new window.Chart(exTypeEl, {
                type: 'bar',
                data: {
                    labels: charts.exceptions_by_type.labels,
                    datasets: [{
                        label: 'Kendala',
                        data: charts.exceptions_by_type.values,
                        backgroundColor: '#F59E0B',
                        borderRadius: 5,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: tickColor, font: { size: 9 } }, grid: { color: gridColor } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: tickColor }, grid: { color: gridColor } },
                    },
                },
            });
        }

        const exSevEl = document.getElementById(`${prefix}-ex-severity`);
        if (exSevEl && charts.exceptions_by_severity && !charts.exceptions_by_severity.empty) {
            new window.Chart(exSevEl, {
                type: 'doughnut',
                data: {
                    labels: charts.exceptions_by_severity.labels,
                    datasets: [{
                        data: charts.exceptions_by_severity.values,
                        backgroundColor: ['#38BDF8', '#F59E0B', '#EF4444'],
                        borderColor: '#17243A',
                        borderWidth: 2,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: '#CBD5E1', font: { size: 10 } } },
                    },
                },
            });
        }
    });
</script>
