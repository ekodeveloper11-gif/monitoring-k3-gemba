@extends('layouts.app')

@section('title', 'Grafik & Statistik Gemba Walk')

@section('content')
<div x-data="gembaAnalyticsDashboard(@js($initialData), '{{ route('gemba.analytics.data') }}', {{ $selectedYear }}, '{{ $selectedMonth }}', '{{ $selectedLocation }}', '{{ $selectedCategory }}')"
     x-init="init()"
     class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Grafik &amp; Statistik Gemba Walk</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                Monitoring jumlah pelaksanaan Gemba Walk, partisipasi user (sudah/belum), sebaran departemen, tren bulanan/tahunan, dan status closing.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <a :href="'{{ route('gemba.analytics.export.pdf') }}?' + new URLSearchParams(filters).toString()"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-medium rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                Ekspor PDF
            </a>
            <a :href="'{{ route('gemba.analytics.export.excel') }}?' + new URLSearchParams(filters).toString()"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-medium rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                Ekspor Excel
            </a>
            <a href="{{ route('gemba.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 text-xs sm:text-sm font-medium rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                ← Daftar Gemba Walk
            </a>
        </div>
    </div>

    {{-- Global Filter --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Jenis Gemba</label>
                <select x-model="filters.category" @change="fetchData()"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    <option value="">Semua Gemba</option>
                    @foreach($categories as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Tahun</label>
                <select x-model="filters.year" @change="fetchData()"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    @foreach($years as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Bulan</label>
                <select x-model="filters.month" @change="fetchData()"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    <option value="all">Semua Bulan (Tahunan)</option>
                    @foreach($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}">{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-1">Lokasi</label>
                <select x-model="filters.gemba_location_id" @change="fetchData()"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white">
                    <option value="">Semua Lokasi</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jumlah Gemba</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-blue-600 dark:text-blue-400" x-text="data.kpi.total_gemba"></span>
                <span class="text-xs text-slate-400">dokumen</span>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">% Gemba (Partisipasi User)</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400" x-text="data.kpi.gemba_percent + '%'"></span>
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Sudah: <strong class="text-emerald-600 dark:text-emerald-400" x-text="data.kpi.users_done_count"></strong> •
                Belum: <strong class="text-red-600 dark:text-red-400" x-text="data.kpi.users_not_done_count"></strong>
                (dari <span x-text="data.kpi.total_users"></span> user)
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Temuan (NOT OK)</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-amber-600 dark:text-amber-400" x-text="data.kpi.total_findings"></span>
                <span class="text-xs text-slate-400">temuan</span>
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Selesai/Closed: <strong x-text="data.kpi.closed_count"></strong> •
                Approved: <strong class="text-emerald-600 dark:text-emerald-400" x-text="data.kpi.approved_count"></strong>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">% Closing Gemba</div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-indigo-600 dark:text-indigo-400" x-text="data.kpi.closing_percent + '%'"></span>
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Approved: <strong class="text-emerald-600 dark:text-emerald-400" x-text="data.kpi.approved_percent + '%'"></strong>
            </div>
        </div>
    </div>

    {{-- Perbandingan 3 Jenis Gemba (K3 vs Quality vs Energi) --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <template x-for="cat in data.by_category" :key="cat.key">
            <div class="rounded-2xl bg-white dark:bg-slate-900 border p-4 shadow-sm flex items-center justify-between gap-3"
                 :class="{
                    'border-emerald-200 dark:border-emerald-900/50': cat.key === 'k3',
                    'border-blue-200 dark:border-blue-900/50': cat.key === 'quality',
                    'border-amber-200 dark:border-amber-900/50': cat.key === 'energi'
                 }">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider"
                         :class="{
                            'text-emerald-600 dark:text-emerald-400': cat.key === 'k3',
                            'text-blue-600 dark:text-blue-400': cat.key === 'quality',
                            'text-amber-600 dark:text-amber-400': cat.key === 'energi'
                         }"
                         x-text="cat.label"></div>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-slate-900 dark:text-white" x-text="cat.total_gemba"></span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">dokumen</span>
                    </div>
                    <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Temuan NOT OK: <strong x-text="cat.total_findings"></strong>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-[11px] font-semibold text-slate-400 uppercase">% Closing</div>
                    <div class="text-xl font-extrabold"
                         :class="{
                            'text-emerald-600 dark:text-emerald-400': cat.key === 'k3',
                            'text-blue-600 dark:text-blue-400': cat.key === 'quality',
                            'text-amber-600 dark:text-amber-400': cat.key === 'energi'
                         }"
                         x-text="cat.closing_percent + '%'"></div>
                </div>
            </div>
        </template>
    </div>

    {{-- Row 1: Tren per Bulan & Status Closing --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Tren Gemba per Bulan (<span x-text="filters.year"></span>)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Jumlah pelaksanaan Gemba Walk Januari–Desember</p>
                </div>
                <button type="button" @click="downloadChart('monthly', 'tren-gemba-bulanan.png')"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                    Download PNG
                </button>
            </div>
            <div class="h-72">
                <canvas x-ref="monthlyChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Status Closing Gemba</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Distribusi status temuan NOT OK</p>
                </div>
                <button type="button" @click="downloadChart('closing', 'status-closing-gemba.png')"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                    PNG
                </button>
            </div>
            <div class="h-72">
                <canvas x-ref="closingChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Row 2: Gemba per Departemen & Tren per Tahun --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Gemba per Departemen</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Distribusi pelaksanaan Gemba Walk per departemen</p>
                </div>
                <button type="button" @click="downloadChart('department', 'gemba-per-departemen.png')"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                    Download PNG
                </button>
            </div>
            <div class="h-72">
                <canvas x-ref="departmentChart"></canvas>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm">
            <div class="flex items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Tren Gemba per Tahun</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Perbandingan total Gemba Walk dari tahun ke tahun</p>
                </div>
                <button type="button" @click="downloadChart('yearly', 'tren-gemba-tahunan.png')"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                    Download PNG
                </button>
            </div>
            <div class="h-72">
                <canvas x-ref="yearlyChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Row 3: Gemba per User (Semua User: Sudah vs Belum) --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Gemba per User</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Menampilkan seluruh user aktif — hijau sudah melakukan Gemba, merah belum (0)</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    Sudah Gemba: <span x-text="data.kpi.users_done_count"></span>
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 border border-red-200 dark:border-red-800">
                    <span class="w-2 h-2 rounded-full bg-red-500"></span>
                    Belum Gemba: <span x-text="data.kpi.users_not_done_count"></span>
                </span>
                <button type="button" @click="downloadChart('user', 'gemba-per-user.png')"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800">
                    Download PNG
                </button>
            </div>
        </div>

        <div class="h-72">
            <canvas x-ref="userChart"></canvas>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const gembaChartInstances = {};

function gembaAnalyticsDashboard(initialData, dataUrl, initialYear, initialMonth, initialLocation, initialCategory) {
    return {
        data: initialData,
        filters: {
            year: String(initialYear),
            month: String(initialMonth),
            gemba_location_id: String(initialLocation || ''),
            category: String(initialCategory || ''),
        },

        init() {
            this.$nextTick(() => this.renderCharts());
            const observer = new MutationObserver(() => this.renderCharts());
            observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        async fetchData() {
            const params = new URLSearchParams(this.filters);
            const res = await fetch(`${dataUrl}?${params.toString()}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (res.ok) {
                this.data = await res.json();
                this.$nextTick(() => this.renderCharts());
            }
        },

        themeColors() {
            const isDark = document.documentElement.classList.contains('dark');
            return {
                text: isDark ? '#cbd5e1' : '#334155',
                grid: isDark ? 'rgba(148, 163, 184, 0.15)' : 'rgba(148, 163, 184, 0.25)',
            };
        },

        destroyChart(key) {
            if (gembaChartInstances[key]) {
                gembaChartInstances[key].destroy();
                delete gembaChartInstances[key];
            }
        },

        plain(arr) {
            return Array.isArray(arr) ? arr.map(v => v) : [];
        },

        renderCharts() {
            if (typeof Chart === 'undefined') return;
            const c = this.themeColors();

            // 1. Tren per Bulan (Stacked Bar perbandingan K3 vs Quality vs Energi)
            this.destroyChart('monthly');
            gembaChartInstances.monthly = new Chart(this.$refs.monthlyChart, {
                type: 'bar',
                data: {
                    labels: this.plain(this.data.monthly_trend.labels),
                    datasets: [
                        {
                            label: 'Gemba K3',
                            data: this.plain(this.data.monthly_trend.k3),
                            backgroundColor: '#10b981',
                            borderRadius: 4,
                        },
                        {
                            label: 'Gemba Quality',
                            data: this.plain(this.data.monthly_trend.quality),
                            backgroundColor: '#2563eb',
                            borderRadius: 4,
                        },
                        {
                            label: 'Gemba Energi',
                            data: this.plain(this.data.monthly_trend.energi),
                            backgroundColor: '#f59e0b',
                            borderRadius: 4,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: c.text, boxWidth: 12 } },
                    },
                    scales: {
                        x: { stacked: true, ticks: { color: c.text }, grid: { display: false } },
                        y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } },
                    },
                },
            });

            // 2. Status Closing Gemba (Donut)
            this.destroyChart('closing');
            gembaChartInstances.closing = new Chart(this.$refs.closingChart, {
                type: 'doughnut',
                data: {
                    labels: this.plain(this.data.closing_status.labels),
                    datasets: [{
                        data: this.plain(this.data.closing_status.values),
                        backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6', '#10b981'],
                        borderWidth: 0,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { color: c.text, boxWidth: 12 } },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                                    const pct = total > 0 ? ((ctx.raw / total) * 100).toFixed(1) : '0.0';
                                    return ` ${ctx.label}: ${ctx.raw} (${pct}%)`;
                                },
                            },
                        },
                    },
                },
            });

            // 3. Gemba per Departemen
            this.destroyChart('department');
            gembaChartInstances.department = new Chart(this.$refs.departmentChart, {
                type: 'bar',
                data: {
                    labels: this.plain(this.data.by_department.labels),
                    datasets: [{
                        label: 'Jumlah Gemba',
                        data: this.plain(this.data.by_department.values),
                        backgroundColor: '#0ea5e9',
                        borderRadius: 6,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } },
                        y: { ticks: { color: c.text }, grid: { display: false } },
                    },
                },
            });

            // 4. Tren per Tahun
            this.destroyChart('yearly');
            gembaChartInstances.yearly = new Chart(this.$refs.yearlyChart, {
                type: 'bar',
                data: {
                    labels: this.plain(this.data.yearly_trend.labels),
                    datasets: [{
                        label: 'Total Gemba',
                        data: this.plain(this.data.yearly_trend.values),
                        backgroundColor: '#6366f1',
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { color: c.text }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } },
                    },
                },
            });

            // 5. Gemba per User (semua user aktif: hijau sudah, merah belum)
            this.destroyChart('user');
            const userValues = this.plain(this.data.by_user.values);
            gembaChartInstances.user = new Chart(this.$refs.userChart, {
                type: 'bar',
                data: {
                    labels: this.plain(this.data.by_user.labels),
                    datasets: [{
                        label: 'Jumlah Gemba',
                        data: userValues,
                        backgroundColor: userValues.map(v => v > 0 ? '#10b981' : '#ef4444'),
                        borderRadius: 6,
                        minBarLength: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => ctx.raw > 0
                                    ? ` Sudah Gemba: ${ctx.raw}x`
                                    : ' Belum Melakukan Gemba (0)',
                            },
                        },
                    },
                    scales: {
                        x: { ticks: { color: c.text, autoSkip: false }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { precision: 0, color: c.text }, grid: { color: c.grid } },
                    },
                },
            });
        },

        downloadChart(key, filename) {
            const chart = gembaChartInstances[key];
            if (!chart) return;
            const link = document.createElement('a');
            link.href = chart.toBase64Image();
            link.download = filename;
            link.click();
        },
    };
}
</script>
@endpush
@endsection
