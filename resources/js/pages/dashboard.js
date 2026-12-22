import {
    Chart, CategoryScale, LinearScale, BarController, BarElement, DoughnutController, ArcElement, Tooltip,
} from 'chart.js';

Chart.register(CategoryScale, LinearScale, BarController, BarElement, DoughnutController, ArcElement, Tooltip);
Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
Chart.defaults.color = '#627995';
Chart.defaults.animation = false;

const daily = document.querySelector('#daily');
const ring = document.querySelector('#channels');
const currency = new Intl.NumberFormat('id-ID');
const fmt = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });

if (daily) {
    const series = JSON.parse(daily.dataset.series);
    new Chart(daily, {
        type: 'bar',
        data: {
            labels: series.map(row => fmt.format(new Date(row.day + 'T00:00:00'))),
            datasets: [{
                label: 'Nominal',
                data: series.map(row => Number(row.total)),
                maxBarThickness: 52,
                borderRadius: 7,
                backgroundColor: ctx => {
                    const { ctx: canvas, chartArea } = ctx.chart;
                    if (!chartArea) return '#087ce7';
                    const color = canvas.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    color.addColorStop(0, '#065fc5');
                    color.addColorStop(1, '#29b5fb');
                    return color;
                },
            }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { tooltip: { callbacks: { label: item => 'Rp' + currency.format(item.raw) } } },
            scales: {
                y: {
                    beginAtZero: true, grace: '8%',
                    border: { display: false }, grid: { color: '#ecf1f8' },
                    ticks: { maxTicksLimit: 5, callback: value => currency.format(value) },
                },
                x: { grid: { display: false }, border: { display: false } },
            },
        },
    });
}

const counts = JSON.parse(ring.dataset.series);
const labels = ['ON US', 'OFF US', 'MINI ATM'];
const values = labels.map(name => counts[name]?.qty || 0);
const empty = !values.some(Boolean);
new Chart(ring, {
    type: 'doughnut',
    data: {
        labels,
        datasets: [{
            data: empty ? [1] : values,
            backgroundColor: empty ? ['#e9f1fa'] : ['#097be0', '#13b9ad', '#8872ee'],
            borderWidth: 0, spacing: empty ? 0 : 3, borderRadius: 4,
        }],
    },
    options: {
        cutout: '76%', maintainAspectRatio: false,
        plugins: { tooltip: { enabled: !empty } },
    },
});
