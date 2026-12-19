/**
 * Modul Dashboard Analytics & Grafik K3 / Lingkungan (Chart.js + Alpine.js)
 * Mendukung Light/Dark Mode dinamis serta ekspor PNG latar bersih untuk slide RTM.
 */

const themedCanvasBgPlugin = {
    id: 'themedCanvasBg',
    beforeDraw(chart) {
        const { ctx, width, height } = chart;
        const isDark = document.documentElement.classList.contains('dark');
        ctx.save();
        ctx.globalCompositeOperation = 'destination-over';
        ctx.fillStyle = isDark ? '#0f172a' : '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.restore();
    },
};

function chartThemeColors() {
    const isDark = document.documentElement.classList.contains('dark');
    return {
        isDark,
        text: isDark ? '#cbd5e1' : '#475569',
        mutedText: isDark ? '#94a3b8' : '#64748b',
        grid: isDark ? '#1e293b' : '#f1f5f9',
        donutBorder: isDark ? '#0f172a' : '#ffffff',
        emptySlice: isDark ? '#334155' : '#cbd5e1',
    };
}

export function registerAnalyticsComponent(Alpine) {
    Alpine.data('k3AnalyticsApp', (config) => {
        const charts = {
            donut: null,
            trend: null,
            deptIssues: null,
            deptCompliance: null,
            ltifrTrifr: null,
            accClassification: null,
            accCategory: null,
            accByDept: null,
            accByMonth: null,
            accByEmployment: null,
        };

        let ChartClass = null;

        return {
            loading: false,
            errorMessage: '',
            trendType: 'bar', // 'bar' (stacked) | 'line'
            includeOkInDeptChart: false,
            dataUrl: config.dataUrl,
            pageUrl: config.pageUrl,
            calendarUrl: config.calendarUrl,
            filters: {
                year: String(config.initialData.filters.year),
                month: config.initialData.filters.month ? String(config.initialData.filters.month) : '',
                department_id: config.initialData.filters.department_id
                    ? String(config.initialData.filters.department_id)
                    : '',
            },
            meta: {
                period_label: config.initialData.filters.period_label,
                department_label: config.initialData.filters.department_label,
            },
            kpi: config.initialData.kpi,
            donut: config.initialData.donut,
            monthlyTrend: config.initialData.monthly_trend,
            departmentIssues: config.initialData.department_issues,
            departmentCompliance: config.initialData.department_compliance,
            k3Metrics: config.initialData.k3_metrics,
            accidentCharts: config.initialData.accident_charts,

            async init() {
                const mod = await import('chart.js/auto');
                ChartClass = mod.default;
                ChartClass.defaults.font.family = "'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif";

                window.addEventListener('k3-theme-changed', () => {
                    this.$nextTick(() => this.renderAllCharts());
                });

                this.$nextTick(() => {
                    this.renderAllCharts();
                });
            },

            get deptChartHeight() {
                const count = Math.max(1, this.departmentIssues.length);
                return `${Math.max(250, count * 34 + 70)}px`;
            },

            get complianceChartHeight() {
                const count = Math.max(1, this.departmentCompliance.length);
                return `${Math.max(250, count * 34 + 70)}px`;
            },

            get accDeptChartHeight() {
                const count = Math.max(1, this.accidentCharts?.by_department?.labels?.length || 1);
                return `${Math.max(250, count * 32 + 70)}px`;
            },

            async fetchAnalytics() {
                this.loading = true;
                this.errorMessage = '';

                const params = {
                    year: this.filters.year,
                    month: this.filters.month || '',
                    department_id: this.filters.department_id || '',
                };

                try {
                    const response = await window.axios.get(this.dataUrl, { params });
                    const payload = response.data;

                    this.meta = {
                        period_label: payload.filters.period_label,
                        department_label: payload.filters.department_label,
                    };
                    this.kpi = payload.kpi;
                    this.donut = payload.donut;
                    this.monthlyTrend = payload.monthly_trend;
                    this.departmentIssues = payload.department_issues;
                    this.departmentCompliance = payload.department_compliance;
                    this.k3Metrics = payload.k3_metrics;
                    this.accidentCharts = payload.accident_charts;

                    this.syncUrlParams();

                    this.$nextTick(() => {
                        this.renderAllCharts();
                    });
                } catch (err) {
                    this.errorMessage = err.response?.data?.message || 'Gagal memuat data analitik. Silakan coba lagi.';
                    window.showK3Toast?.(this.errorMessage, 'error');
                } finally {
                    this.loading = false;
                }
            },

            syncUrlParams() {
                const url = new URL(this.pageUrl, window.location.origin);
                url.searchParams.set('year', this.filters.year);
                if (this.filters.month) {
                    url.searchParams.set('month', this.filters.month);
                } else {
                    url.searchParams.delete('month');
                }
                url.searchParams.set('department_id', this.filters.department_id);
                window.history.replaceState({}, '', url.toString());
            },

            setDepartmentAndFetch(deptId) {
                this.filters.department_id = deptId ? String(deptId) : '';
                this.fetchAnalytics();
            },

            resetFilters(currentYear) {
                this.filters.year = String(currentYear);
                this.filters.month = '';
                this.filters.department_id = '';
                this.fetchAnalytics();
            },

            setTrendType(type) {
                if (this.trendType === type) return;
                this.trendType = type;
                this.$nextTick(() => this.renderTrendChart());
            },

            toggleOkInDeptChart() {
                this.includeOkInDeptChart = !this.includeOkInDeptChart;
                this.$nextTick(() => this.renderDeptIssuesChart());
            },

            renderAllCharts() {
                if (!ChartClass) return;
                const theme = chartThemeColors();
                ChartClass.defaults.color = theme.text;
                this.renderDonutChart();
                this.renderTrendChart();
                this.renderDeptIssuesChart();
                this.renderDeptComplianceChart();
                this.renderLtifrTrifrChart();
                this.renderAccClassificationChart();
                this.renderAccCategoryChart();
                this.renderAccByDeptChart();
                this.renderAccByMonthChart();
                this.renderAccByEmploymentChart();
                this.renderAccByYearChart();
            },

            renderDonutChart() {
                const canvas = this.$refs.donutCanvas;
                if (!canvas || !ChartClass) return;

                if (charts.donut) {
                    charts.donut.destroy();
                }

                const theme = chartThemeColors();
                const values = this.donut.values || [0, 0, 0, 0];
                const units = this.donut.units || ['hari', 'kejadian', 'kejadian', 'hari'];
                const total = values.reduce((acc, v) => acc + Number(v || 0), 0);
                const colors = ['#16a34a', '#f97316', '#dc2626', theme.emptySlice];

                charts.donut = new ChartClass(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: this.donut.labels,
                        datasets: [
                            {
                                data: values,
                                backgroundColor: colors,
                                borderColor: theme.donutBorder,
                                borderWidth: 2.5,
                                hoverOffset: 8,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '64%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: theme.text,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    padding: 16,
                                    font: { size: 12, weight: '600' },
                                },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (ctx) => {
                                        const val = Number(ctx.raw || 0);
                                        const unit = units[ctx.dataIndex] || 'item';
                                        const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                        return ` ${ctx.label}: ${val.toLocaleString('id-ID')} ${unit} (${pct}%)`;
                                    },
                                },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderTrendChart() {
                const canvas = this.$refs.trendCanvas;
                if (!canvas || !ChartClass) return;

                if (charts.trend) {
                    charts.trend.destroy();
                }

                const theme = chartThemeColors();
                const isLine = this.trendType === 'line';
                const trend = this.monthlyTrend;

                const datasets = [
                    {
                        label: 'Kejadian Lingkungan (Oranye)',
                        data: trend.env_issue,
                        backgroundColor: isLine ? 'rgba(249, 115, 22, 0.14)' : '#f97316',
                        borderColor: '#f97316',
                        borderWidth: isLine ? 2.5 : 0,
                        borderRadius: isLine ? 0 : 4,
                        tension: 0.3,
                        fill: isLine,
                        pointRadius: isLine ? 4 : 0,
                        pointHoverRadius: 6,
                    },
                    {
                        label: 'Kejadian K3 (Merah)',
                        data: trend.k3_issue,
                        backgroundColor: isLine ? 'rgba(220, 38, 38, 0.14)' : '#dc2626',
                        borderColor: '#dc2626',
                        borderWidth: isLine ? 2.5 : 0,
                        borderRadius: isLine ? 0 : 4,
                        tension: 0.3,
                        fill: isLine,
                        pointRadius: isLine ? 4 : 0,
                        pointHoverRadius: 6,
                    },
                ];

                charts.trend = new ChartClass(canvas, {
                    type: isLine ? 'line' : 'bar',
                    data: {
                        labels: trend.labels,
                        datasets,
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            x: {
                                stacked: !isLine,
                                grid: { display: false },
                                ticks: { color: theme.text, font: { size: 12, weight: '600' } },
                            },
                            y: {
                                stacked: !isLine,
                                beginAtZero: true,
                                ticks: { color: theme.text, precision: 0 },
                                grid: { color: theme.grid },
                                title: {
                                    display: true,
                                    text: 'Jumlah Kejadian',
                                    font: { size: 11, weight: '600' },
                                    color: theme.mutedText,
                                },
                            },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: theme.text,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    padding: 16,
                                    font: { size: 12, weight: '600' },
                                },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderDeptIssuesChart() {
                const canvas = this.$refs.deptIssuesCanvas;
                if (!canvas || !ChartClass) return;

                if (charts.deptIssues) {
                    charts.deptIssues.destroy();
                }

                const theme = chartThemeColors();
                const items = this.departmentIssues || [];
                const labels = items.map((d) => `${d.code} — ${d.name}`);

                const datasets = [
                    {
                        label: 'Kejadian K3 (Merah)',
                        data: items.map((d) => d.k3_issue),
                        backgroundColor: '#dc2626',
                        borderRadius: 4,
                        barThickness: 18,
                    },
                    {
                        label: 'Kejadian Lingkungan (Oranye)',
                        data: items.map((d) => d.env_issue),
                        backgroundColor: '#f97316',
                        borderRadius: 4,
                        barThickness: 18,
                    },
                ];

                if (this.includeOkInDeptChart) {
                    datasets.push({
                        label: 'Hari OK (Hijau)',
                        data: items.map((d) => d.ok),
                        backgroundColor: '#16a34a',
                        borderRadius: 4,
                        barThickness: 18,
                    });
                }

                charts.deptIssues = new ChartClass(canvas, {
                    type: 'bar',
                    data: { labels, datasets },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            x: {
                                stacked: true,
                                beginAtZero: true,
                                ticks: { color: theme.text, precision: 0 },
                                grid: { color: theme.grid },
                                title: {
                                    display: true,
                                    text: this.includeOkInDeptChart ? 'Jumlah Kejadian & Hari OK' : 'Jumlah Kejadian (Merah + Oranye)',
                                    font: { size: 11, weight: '600' },
                                    color: theme.mutedText,
                                },
                            },
                            y: {
                                stacked: true,
                                grid: { display: false },
                                ticks: {
                                    color: theme.text,
                                    font: { size: 11, weight: '600' },
                                    autoSkip: false,
                                },
                            },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: theme.text,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    padding: 16,
                                    font: { size: 12, weight: '600' },
                                },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    afterBody: (ctxItems) => {
                                        const idx = ctxItems[0]?.dataIndex;
                                        const dept = items[idx];
                                        if (!dept) return '';
                                        return [
                                            `Total Kejadian (Merah+Oranye): ${dept.total_issues}`,
                                            `Hari OK: ${dept.ok} | Kepatuhan: ${dept.completion_rate}%`,
                                        ];
                                    },
                                },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderDeptComplianceChart() {
                const canvas = this.$refs.deptComplianceCanvas;
                if (!canvas || !ChartClass) return;

                if (charts.deptCompliance) {
                    charts.deptCompliance.destroy();
                }

                const theme = chartThemeColors();
                const items = this.departmentCompliance || [];
                const labels = items.map((d) => `${d.code} — ${d.name}`);
                const rates = items.map((d) => d.completion_rate);
                const colors = items.map((d) => {
                    if (d.completion_rate >= 80) return '#16a34a';
                    if (d.completion_rate >= 50) return '#f59e0b';
                    if (d.completion_rate > 0) return '#dc2626';
                    return theme.emptySlice;
                });

                charts.deptCompliance = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [
                            {
                                label: 'Tingkat Kepatuhan Pengisian (%)',
                                data: rates,
                                backgroundColor: colors,
                                borderRadius: 6,
                                barThickness: 18,
                            },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                beginAtZero: true,
                                max: 100,
                                grid: { color: theme.grid },
                                ticks: {
                                    color: theme.text,
                                    callback: (val) => `${val}%`,
                                    font: { size: 11 },
                                },
                                title: {
                                    display: true,
                                    text: 'Persentase Kepatuhan (%)',
                                    font: { size: 11, weight: '600' },
                                    color: theme.mutedText,
                                },
                            },
                            y: {
                                grid: { display: false },
                                ticks: {
                                    color: theme.text,
                                    font: { size: 11, weight: '600' },
                                    autoSkip: false,
                                },
                            },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (ctx) => {
                                        const dept = items[ctx.dataIndex];
                                        if (!dept) return `${ctx.raw}%`;
                                        return ` Kepatuhan: ${dept.completion_rate}% (${dept.filled} / ${dept.total_days} hari terisi)`;
                                    },
                                },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderLtifrTrifrChart() {
                const canvas = this.$refs.ltifrTrifrCanvas;
                if (!canvas || !ChartClass || !this.k3Metrics?.trend) return;

                if (charts.ltifrTrifr) {
                    charts.ltifrTrifr.destroy();
                }

                const theme = chartThemeColors();
                const trend = this.k3Metrics.trend;

                charts.ltifrTrifr = new ChartClass(canvas, {
                    type: 'line',
                    data: {
                        labels: trend.labels,
                        datasets: [
                            {
                                label: 'LTIFR (per 1.000.000 jam)',
                                data: trend.ltifr,
                                borderColor: '#dc2626',
                                backgroundColor: 'rgba(220, 38, 38, 0.14)',
                                borderWidth: 2.5,
                                tension: 0.3,
                                fill: true,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                            },
                            {
                                label: 'TRIFR (per 1.000.000 jam)',
                                data: trend.trifr,
                                borderColor: '#f97316',
                                backgroundColor: 'rgba(249, 115, 22, 0.12)',
                                borderWidth: 2.5,
                                borderDash: [6, 4],
                                tension: 0.3,
                                fill: false,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        scales: {
                            x: {
                                grid: { display: false },
                                ticks: { color: theme.text, font: { size: 12, weight: '600' } },
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: theme.grid },
                                ticks: { color: theme.text },
                                title: {
                                    display: true,
                                    text: 'Rate per 1.000.000 Man-Hours',
                                    font: { size: 11, weight: '600' },
                                    color: theme.mutedText,
                                },
                            },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: theme.text,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    padding: 16,
                                    font: { size: 12, weight: '600' },
                                },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    afterBody: (ctxItems) => {
                                        const idx = ctxItems[0]?.dataIndex;
                                        const mh = trend.man_hours?.[idx] ?? 0;
                                        return `Man-Hours bulan ini: ${Number(mh).toLocaleString('id-ID')} jam`;
                                    },
                                },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccClassificationChart() {
                const canvas = this.$refs.accClassificationCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.classification) return;
                if (charts.accClassification) charts.accClassification.destroy();

                const theme = chartThemeColors();
                const cfg = this.accidentCharts.classification;
                const total = (cfg.values || []).reduce((a, b) => a + Number(b || 0), 0);

                charts.accClassification = new ChartClass(canvas, {
                    type: 'doughnut',
                    data: {
                        labels: cfg.labels,
                        datasets: [{
                            data: cfg.values,
                            backgroundColor: cfg.colors,
                            borderColor: theme.donutBorder,
                            borderWidth: 2.5,
                            hoverOffset: 8,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '60%',
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: theme.text, usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12, weight: '600' } },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    label: (ctx) => {
                                        const v = Number(ctx.raw || 0);
                                        const pct = total > 0 ? ((v / total) * 100).toFixed(1) : '0.0';
                                        return ` ${ctx.label}: ${v} kasus (${pct}%)`;
                                    },
                                },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccCategoryChart() {
                const canvas = this.$refs.accCategoryCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.category) return;
                if (charts.accCategory) charts.accCategory.destroy();

                const theme = chartThemeColors();
                const cfg = this.accidentCharts.category;

                charts.accCategory = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels: cfg.labels,
                        datasets: [{
                            label: 'Jumlah Kasus',
                            data: cfg.values,
                            backgroundColor: cfg.colors,
                            borderRadius: 6,
                            barThickness: 22,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { beginAtZero: true, ticks: { color: theme.text, precision: 0 }, grid: { color: theme.grid } },
                            y: { grid: { display: false }, ticks: { color: theme.text, font: { size: 11, weight: '600' }, autoSkip: false } },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: { label: (ctx) => ` ${ctx.raw} kasus` },
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccByDeptChart() {
                const canvas = this.$refs.accByDeptCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.by_department) return;
                if (charts.accByDept) charts.accByDept.destroy();

                const theme = chartThemeColors();
                const cfg = this.accidentCharts.by_department;

                charts.accByDept = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels: cfg.labels,
                        datasets: [
                            { label: 'Workplace Incident', data: cfg.workplace, backgroundColor: '#dc2626', borderRadius: 4, barThickness: 18 },
                            { label: 'Commuting Accident', data: cfg.commuting, backgroundColor: '#0ea5e9', borderRadius: 4, barThickness: 18 },
                        ],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, beginAtZero: true, ticks: { color: theme.text, precision: 0 }, grid: { color: theme.grid } },
                            y: { stacked: true, grid: { display: false }, ticks: { color: theme.text, font: { size: 11, weight: '600' }, autoSkip: false } },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: theme.text, usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12, weight: '600' } },
                            },
                            tooltip: { backgroundColor: '#0f172a', padding: 12, cornerRadius: 10 },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccByMonthChart() {
                const canvas = this.$refs.accByMonthCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.by_month) return;
                if (charts.accByMonth) charts.accByMonth.destroy();

                const theme = chartThemeColors();
                const cfg = this.accidentCharts.by_month;

                charts.accByMonth = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels: cfg.labels,
                        datasets: [
                            { label: 'Workplace Incident', data: cfg.workplace, backgroundColor: '#dc2626', borderRadius: 4 },
                            { label: 'Commuting Accident', data: cfg.commuting, backgroundColor: '#0ea5e9', borderRadius: 4 },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, grid: { display: false }, ticks: { color: theme.text, font: { size: 11, weight: '600' } } },
                            y: { stacked: true, beginAtZero: true, ticks: { color: theme.text, precision: 0 }, grid: { color: theme.grid } },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: theme.text, usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12, weight: '600' } },
                            },
                            tooltip: { backgroundColor: '#0f172a', padding: 12, cornerRadius: 10 },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccByEmploymentChart() {
                const canvas = this.$refs.accByEmploymentCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.by_employment_status) return;
                if (charts.accByEmployment) charts.accByEmployment.destroy();

                const theme = chartThemeColors();
                const cfg = this.accidentCharts.by_employment_status;

                charts.accByEmployment = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels: cfg.labels,
                        datasets: (cfg.datasets || []).map((ds) => ({
                            label: ds.label,
                            data: ds.data,
                            backgroundColor: ds.color,
                            borderRadius: 4,
                        })),
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { stacked: true, grid: { display: false }, ticks: { color: theme.text, font: { size: 11, weight: '600' } } },
                            y: { stacked: true, beginAtZero: true, ticks: { color: theme.text, precision: 0 }, grid: { color: theme.grid } },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: { color: theme.text, usePointStyle: true, pointStyle: 'circle', padding: 14, font: { size: 12, weight: '600' } },
                            },
                            tooltip: { backgroundColor: '#0f172a', padding: 12, cornerRadius: 10 },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            renderAccByYearChart() {
                const canvas = this.$refs.accByYearCanvas;
                if (!canvas || !ChartClass || !this.accidentCharts?.by_year) return;

                if (charts.accByYear) {
                    charts.accByYear.destroy();
                }

                const theme = chartThemeColors();
                const yoy = this.accidentCharts.by_year;

                charts.accByYear = new ChartClass(canvas, {
                    type: 'bar',
                    data: {
                        labels: yoy.labels || [],
                        datasets: [
                            {
                                type: 'bar',
                                label: 'Workplace Incident (Work Accident)',
                                data: yoy.workplace || [],
                                backgroundColor: '#dc2626',
                                borderRadius: 4,
                                stack: 'yoy',
                            },
                            {
                                type: 'bar',
                                label: 'Commuting Accident',
                                data: yoy.commuting || [],
                                backgroundColor: '#0ea5e9',
                                borderRadius: 4,
                                stack: 'yoy',
                            },
                            {
                                type: 'line',
                                label: 'Total Kecelakaan (Tren)',
                                data: yoy.totals || [],
                                borderColor: '#f59e0b',
                                backgroundColor: 'rgba(245, 158, 11, 0.15)',
                                borderWidth: 3,
                                tension: 0.3,
                                pointRadius: 5,
                                pointHoverRadius: 7,
                                fill: false,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                ticks: { color: theme.text, font: { size: 12, weight: '700' } },
                            },
                            y: {
                                stacked: false,
                                beginAtZero: true,
                                ticks: { color: theme.text, precision: 0 },
                                grid: { color: theme.grid },
                                title: {
                                    display: true,
                                    text: 'Jumlah Kejadian',
                                    font: { size: 11, weight: '600' },
                                    color: theme.mutedText,
                                },
                            },
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    color: theme.text,
                                    usePointStyle: true,
                                    pointStyle: 'circle',
                                    padding: 16,
                                    font: { size: 12, weight: '600' },
                                },
                            },
                            tooltip: {
                                backgroundColor: '#0f172a',
                                padding: 12,
                                cornerRadius: 10,
                            },
                        },
                    },
                    plugins: [themedCanvasBgPlugin],
                });
            },

            downloadChart(key, filenamePrefix) {
                const chart = charts[key];
                if (!chart) {
                    window.showK3Toast?.('Grafik belum siap diunduh.', 'warning');
                    return;
                }

                const periodSlug = this.filters.month
                    ? `${this.filters.year}-${String(this.filters.month).padStart(2, '0')}`
                    : `${this.filters.year}-tahunan`;

                const link = document.createElement('a');
                link.href = chart.toBase64Image('image/png', 1.0);
                link.download = `${filenamePrefix}_${periodSlug}.png`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);

                window.showK3Toast?.('Grafik berhasil diunduh dalam format PNG.', 'success');
            },

            complianceBadgeClass(rate) {
                if (rate >= 80) return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300';
                if (rate >= 50) return 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300';
                if (rate > 0) return 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300';
                return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
            },

            complianceBarClass(rate) {
                if (rate >= 80) return 'bg-emerald-500';
                if (rate >= 50) return 'bg-amber-500';
                if (rate > 0) return 'bg-red-500';
                return 'bg-slate-300 dark:bg-slate-700';
            },

            departmentCalendarHref(deptId) {
                const url = new URL(this.calendarUrl, window.location.origin);
                url.searchParams.set('department_id', deptId);
                url.searchParams.set('year', this.filters.year);
                if (this.filters.month) {
                    url.searchParams.set('month', this.filters.month);
                }
                return url.toString();
            },
        };
    });
}
