import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Filler,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';
import { prefersReducedMotion } from './motion';

Chart.register(ArcElement, BarController, BarElement, CategoryScale, DoughnutController, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const charts = new WeakMap();

/** A theme colour from resources/css/app.css, e.g. token('cerulean-light'). */
function token(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();
}

/** Daily counts (1347): straight segments between days (no smoothing that invents values) and a point for each day. */
function lineChart(data) {
    const blue = token('cerulean-light');

    return {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: [{
                label: data.label,
                data: data.values,
                borderColor: blue,
                borderWidth: 2,
                backgroundColor: `color-mix(in srgb, ${blue} 14%, transparent)`,
                fill: true,
                tension: 0,
                pointRadius: 2.5,
                pointHoverRadius: 4,
                pointBackgroundColor: token('jet'),
                pointBorderColor: blue,
                pointBorderWidth: 1.5,
            }],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: { grid: { display: false }, ticks: { color: token('subtle'), maxRotation: 0, autoSkip: true, maxTicksLimit: 4 } },
                y: { beginAtZero: true, grid: { color: token('line') }, border: { display: false }, ticks: { color: token('subtle'), precision: 0, maxTicksLimit: 4 } },
            },
        },
    };
}

function barChart(data) {
    return {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{ label: data.label, data: data.values, backgroundColor: token('cerulean'), borderRadius: 6, barThickness: 12 }],
        },
        options: {
            indexAxis: 'y',
            scales: {
                x: { beginAtZero: true, grid: { color: token('line') }, border: { display: false }, ticks: { color: token('subtle'), precision: 0 } },
                y: { grid: { display: false }, ticks: { color: token('fg') } },
            },
        },
    };
}

/** Each slice in its own colour (data.colors: theme token names); the numbers are written next to it in the view. */
function doughnutChart(data) {
    return {
        type: 'doughnut',
        data: {
            labels: data.labels,
            datasets: [{ data: data.values, backgroundColor: data.colors.map(token), borderColor: token('surface-1'), borderWidth: 2 }],
        },
        options: { cutout: '72%' },
    };
}

const builders = { line: lineChart, bar: barChart, doughnut: doughnutChart };

export function mountAdminChart(root) {
    const data = JSON.parse(root.dataset.chart);
    const config = builders[data.type](data);

    charts.get(root)?.destroy();
    charts.set(root, new Chart(root.querySelector('canvas'), {
        ...config,
        options: {
            ...config.options,
            responsive: true,
            maintainAspectRatio: false,
            // The entrance animation is decoration: none with reduced motion (1347).
            animation: prefersReducedMotion() ? false : { duration: 450 },
            plugins: { legend: { display: false }, tooltip: { displayColors: false } },
        },
    }));
}
