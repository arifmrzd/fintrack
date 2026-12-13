import Chart from 'chart.js/auto';

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });

Chart.defaults.font.family = '"Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.color = '#5B6B63';
Chart.defaults.borderColor = '#E3E8E4';
Chart.defaults.plugins.legend.labels.boxWidth = 10;
Chart.defaults.plugins.legend.labels.boxHeight = 10;
Chart.defaults.plugins.legend.labels.useBorderRadius = true;
Chart.defaults.plugins.legend.labels.borderRadius = 3;
Chart.defaults.plugins.tooltip.backgroundColor = '#14231C';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;

if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    Chart.defaults.animation = false;
}

const moneyTooltip = {
    callbacks: {
        label(ctx) {
            const value = ctx.parsed.y ?? ctx.parsed;
            const name = ctx.chart.config.type === 'doughnut' ? ctx.label : ctx.dataset.label;
            return ` ${name}: ${rupiah.format(value)}`;
        },
    },
};

const presets = {
    bar: {
        datasets: { bar: { borderRadius: 6, maxBarThickness: 28, categoryPercentage: 0.7 } },
        scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, border: { display: false }, ticks: { callback: (v) => `Rp${compact.format(v)}` } },
        },
    },
    line: {
        datasets: { line: { tension: 0.35, pointRadius: 3, pointHoverRadius: 5, borderWidth: 2 } },
        scales: {
            x: { grid: { display: false } },
            y: { border: { display: false }, ticks: { callback: (v) => `Rp${compact.format(v)}` } },
        },
    },
    doughnut: {
        cutout: '68%',
        plugins: { legend: { display: false } },
        datasets: { doughnut: { borderWidth: 2, borderColor: '#ffffff', hoverOffset: 6 } },
    },
};

/** Render every <canvas data-chart="{type, data, options}"> on the page. Config comes from the server. */
export function renderCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.chart);
        const preset = presets[config.type] ?? {};

        new Chart(canvas, {
            type: config.type,
            data: config.data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: config.type === 'doughnut' ? 'nearest' : 'index', intersect: false },
                ...preset,
                ...config.options,
                plugins: {
                    legend: { position: 'bottom', align: 'start' },
                    ...preset.plugins,
                    tooltip: moneyTooltip,
                    ...config.options?.plugins,
                },
            },
        });
    });
}
