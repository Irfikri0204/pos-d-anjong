/**
 * Grafik dashboard. Instance Chart.js sengaja disimpan di closure (bukan properti Alpine)
 * karena proxy reaktif Alpine merusak internal Chart.js.
 */
const PRIMARY = '#2563EB';
const GRID = '#E2E8F0';
const INK_MUTED = '#64748B';

const rupiah = (n) => (n < 0 ? '-' : '') + 'Rp ' + Math.abs(Math.round(n)).toLocaleString('id-ID');

/** Label sumbu ringkas: 1.500.000 -> "1,5 jt". */
const compact = (n) => {
    if (n >= 1e9) return (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    if (n >= 1e6) return (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (n >= 1e3) return (n / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' rb';
    return String(n);
};

const tooltip = { backgroundColor: '#1E293B', padding: 10, displayColors: false, titleFont: { weight: '600' } };

export default function registerCharts(Alpine, Chart) {
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = INK_MUTED;

    Alpine.data('salesChart', (series) => {
        let chart = null;

        return {
            days: 7,
            get visible() {
                return series.slice(-this.days);
            },
            get total() {
                return rupiah(this.visible.reduce((sum, d) => sum + d.total, 0));
            },
            init() {
                chart = new Chart(this.$refs.canvas, {
                    type: 'line',
                    data: { labels: [], datasets: [{
                        data: [],
                        borderColor: PRIMARY,
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        borderWidth: 2,
                        tension: 0,
                        pointRadius: 0,
                        pointHitRadius: 20,
                        pointHoverRadius: 5,
                        pointHoverBackgroundColor: PRIMARY,
                        pointHoverBorderColor: '#FFFFFF',
                        pointHoverBorderWidth: 2,
                    }] },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: { ...tooltip, callbacks: {
                                label: (ctx) => rupiah(ctx.parsed.y),
                                afterLabel: (ctx) => `${this.visible[ctx.dataIndex].transactions} transaksi`,
                            } },
                        },
                        scales: {
                            x: { grid: { display: false }, border: { color: GRID }, ticks: { maxRotation: 0, autoSkipPadding: 16 } },
                            y: { beginAtZero: true, suggestedMax: 100000, grid: { color: GRID }, border: { display: false }, ticks: { maxTicksLimit: 6, callback: compact } },
                        },
                    },
                });
                this.draw();
                this.$watch('days', () => this.draw());
            },
            draw() {
                chart.data.labels = this.visible.map((d) => d.label);
                chart.data.datasets[0].data = this.visible.map((d) => d.total);
                chart.update();
            },
            destroy() {
                chart?.destroy();
            },
        };
    });

    Alpine.data('topProductsChart', (products) => {
        let chart = null;

        return {
            init() {
                chart = new Chart(this.$refs.canvas, {
                    type: 'bar',
                    data: {
                        labels: products.map((p) => (p.name.length > 20 ? p.name.slice(0, 19).trimEnd() + '…' : p.name)),
                        datasets: [{
                            data: products.map((p) => p.qty),
                            backgroundColor: PRIMARY,
                            hoverBackgroundColor: '#1D4ED8',
                            borderRadius: 4,
                            maxBarThickness: 18,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', axis: 'y', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: { ...tooltip, callbacks: {
                                title: (items) => products[items[0].dataIndex].name,
                                label: (ctx) => `${ctx.parsed.x.toLocaleString('id-ID')} ${products[ctx.dataIndex].unit} terjual`,
                                afterLabel: (ctx) => `Omzet ${rupiah(products[ctx.dataIndex].revenue)}`,
                            } },
                        },
                        scales: {
                            x: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 6 } },
                            y: { grid: { display: false }, border: { color: GRID }, ticks: { autoSkip: false, color: '#334155' } },
                        },
                    },
                });
            },
            destroy() {
                chart?.destroy();
            },
        };
    });
}
