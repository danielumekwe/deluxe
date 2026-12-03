import Chart from 'chart.js/auto';

window.Chart = Chart;

// Select-all checkbox for bulk tables
document.addEventListener('change', (e) => {
    if (e.target.matches('[data-check-all]')) {
        const scope = e.target.closest('form') || document;
        scope.querySelectorAll('[data-check-item]').forEach((cb) => (cb.checked = e.target.checked));
    }
    if (e.target.matches('[data-check-all], [data-check-item]')) {
        const scope = e.target.closest('form') || document;
        const count = scope.querySelectorAll('[data-check-item]:checked').length;
        scope.querySelectorAll('[data-selected-count]').forEach((el) => (el.textContent = count));
        scope.querySelectorAll('[data-bulk-bar]').forEach((el) => el.classList.toggle('hidden', count === 0));
    }
});

// Confirm dangerous actions
document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
});

// Mobile sidebar
document.addEventListener('click', (e) => {
    const toggle = e.target.closest('[data-sidebar-toggle]');
    if (toggle) document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
});

// Render charts declared as <canvas data-chart='{...}'>
const palette = ['#ea580c', '#0f172a', '#0284c7', '#059669', '#7c3aed', '#e11d48', '#ca8a04', '#64748b', '#0d9488'];
document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const cfg = JSON.parse(canvas.dataset.chart);
    cfg.data.datasets.forEach((ds, i) => {
        const color = ds.color || palette[i % palette.length];
        if (cfg.type === 'doughnut') {
            ds.backgroundColor ??= ds.colors || palette;
            ds.borderWidth ??= 0;
        } else {
            ds.backgroundColor ??= cfg.type === 'line' ? color + '22' : color;
            ds.borderColor ??= color;
            ds.borderWidth ??= 2;
            ds.tension ??= 0.35;
            ds.pointRadius ??= 0;
            ds.fill ??= cfg.type === 'line' && i === 0;
            ds.borderRadius ??= cfg.type === 'bar' ? 4 : 0;
        }
    });
    cfg.options = Object.assign({
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { legend: { display: cfg.data.datasets.length > 1 || cfg.type === 'doughnut', position: 'bottom', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true } } },
        scales: cfg.type === 'doughnut' ? {} : {
            x: { grid: { display: false }, ticks: { maxTicksLimit: 8, color: '#64748b' }, stacked: !!cfg.stacked },
            y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { color: '#64748b', precision: 0 }, stacked: !!cfg.stacked },
        },
    }, cfg.options || {});
    if (cfg.type === 'doughnut') cfg.options.cutout = '68%';
    new Chart(canvas, cfg);
});
