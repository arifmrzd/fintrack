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
            return ` ${ctx.dataset.label}: ${rupiah.format(ctx.parsed.y)}`;
        },
    },
};

// Month labels stay horizontal; Chart.js skips some when space is tight.
const xAxis = { grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } };
const yAxis = { beginAtZero: true, border: { display: false }, ticks: { callback: (v) => `Rp${compact.format(v)}`, maxTicksLimit: 8 } };

const presets = {
    bar: {
        // 4px rounded ends, flat at the baseline; the gap between bars separates income from expenses.
        datasets: { bar: { borderRadius: 4, maxBarThickness: 28, categoryPercentage: 0.7, barPercentage: 0.85 } },
        scales: { x: xAxis, y: yAxis },
    },
    line: {
        // Monotone curves never swing past the real values the way a free spline does.
        datasets: { line: { cubicInterpolationMode: 'monotone', pointRadius: 4, pointHoverRadius: 6, borderWidth: 2 } },
        scales: { x: xAxis, y: yAxis },
    },
};

/** Render every <canvas data-chart="{type, data, options}"> on the page. Config comes from the server. */
export function renderCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.chart);
        const preset = presets[config.type] ?? {};
        // A chart may tweak one axis; keep the rest of the shared axis setup.
        const scales = { ...preset.scales };
        for (const [axis, options] of Object.entries(config.options?.scales ?? {})) {
            scales[axis] = { ...scales[axis], ...options, ticks: { ...scales[axis]?.ticks, ...options.ticks } };
        }

        new Chart(canvas, {
            type: config.type,
            data: config.data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                ...preset,
                ...config.options,
                scales,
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
