import Chart from 'chart.js/auto';

/**
 * Dibuja los gráficos del dashboard (panel maestro y panel del miembro).
 * Cada <canvas data-chart="..."> trae su configuración en JSON desde Blade.
 */
const money = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });

Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
Chart.defaults.color = '#6c757d';
Chart.defaults.plugins.legend.display = false;
Chart.defaults.maintainAspectRatio = false;

const grid = { color: '#e9ecef' };

const builders = {
    bar: ({ labels, series }) => ({
        type: 'bar',
        data: {
            labels,
            datasets: series.map((serie) => ({
                label: serie.label,
                data: serie.values,
                backgroundColor: serie.color,
                borderRadius: 3,
                maxBarThickness: 14,
            })),
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grace: '10%', grid, ticks: { precision: 0 } },
            },
        },
    }),

    line: ({ labels, values, color }) => ({
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Ingresos',
                data: values,
                borderColor: color,
                backgroundColor: `${color}26`,
                pointBackgroundColor: color,
                borderWidth: 3,
                pointRadius: 4,
                fill: true,
                tension: 0.3,
                cubicInterpolationMode: 'monotone',
            }],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, grid, ticks: { callback: (value) => money.format(value) } },
            },
            plugins: {
                tooltip: { callbacks: { label: (item) => money.format(item.parsed.y) } },
            },
        },
    }),

    doughnut: ({ labels, values, colors }) => ({
        type: 'doughnut',
        data: {
            labels,
            datasets: [{ data: values, backgroundColor: colors, borderColor: '#fff', borderWidth: 2 }],
        },
        options: { cutout: '62%' },
    }),
};

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const config = JSON.parse(canvas.dataset.chart);
    const build = builders[config.type];

    if (build) {
        new Chart(canvas, build(config));
    }
});
