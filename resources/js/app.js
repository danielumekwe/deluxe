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

/* ---------- Public website ---------- */
document.documentElement.classList.add('js');

// Hero slider: autoplay, arrows, dots, keyboard, swipe, pause on hover/focus/hidden tab
document.querySelectorAll('[data-slider]').forEach((root) => {
    const slides = [...root.querySelectorAll('[data-slide]')];
    const dots = [...root.querySelectorAll('[data-slide-dot]')];
    const delay = 6500;
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let current = 0;
    let timer = null;
    root.style.setProperty('--slide-ms', delay + 'ms');

    const show = (i) => {
        current = (i + slides.length) % slides.length;
        slides.forEach((s, n) => {
            s.classList.toggle('is-active', n === current);
            s.setAttribute('aria-hidden', n === current ? 'false' : 'true');
        });
        dots.forEach((d, n) => {
            d.classList.remove('is-active', 'is-done');
            void d.offsetWidth; // restart progress animation
            if (n === current) d.classList.add('is-active');
            if (n < current) d.classList.add('is-done');
        });
        restart();
    };
    const restart = () => {
        clearTimeout(timer);
        if (!reduce && !root.classList.contains('is-paused')) timer = setTimeout(() => show(current + 1), delay);
    };
    const pause = (on) => { root.classList.toggle('is-paused', on); on ? clearTimeout(timer) : restart(); };

    root.querySelector('[data-slide-next]')?.addEventListener('click', () => show(current + 1));
    root.querySelector('[data-slide-prev]')?.addEventListener('click', () => show(current - 1));
    dots.forEach((d, n) => d.addEventListener('click', () => show(n)));
    root.addEventListener('mouseenter', () => pause(true));
    root.addEventListener('mouseleave', () => pause(false));
    root.addEventListener('focusin', () => pause(true));
    root.addEventListener('focusout', () => pause(false));
    document.addEventListener('visibilitychange', () => pause(document.hidden));
    root.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') show(current + 1);
        if (e.key === 'ArrowLeft') show(current - 1);
    });
    let x0 = null;
    root.addEventListener('touchstart', (e) => (x0 = e.touches[0].clientX), { passive: true });
    root.addEventListener('touchend', (e) => {
        if (x0 === null) return;
        const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
        x0 = null;
    });
    show(0);
});

// Mobile menu
document.querySelectorAll('[data-mobile-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const menu = document.querySelector('[data-mobile-menu]');
        const open = menu.classList.toggle('hidden') === false;
        btn.setAttribute('aria-expanded', String(open));
    });
});

// Header shadow once scrolled
const siteHeader = document.querySelector('[data-site-header]');
if (siteHeader) {
    const onScroll = () => siteHeader.classList.toggle('shadow-lg', window.scrollY > 10);
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

// Reveal on scroll + animated counters
const countUp = (el) => {
    const target = Number(el.dataset.count);
    if (!target || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const start = performance.now();
    const step = (t) => {
        const p = Math.min(1, (t - start) / 1600);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString();
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
};
if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (!e.isIntersecting) return;
            e.target.classList.add('is-visible');
            if (e.target.dataset.count !== undefined) countUp(e.target);
            e.target.querySelectorAll?.('[data-count]').forEach(countUp);
            io.unobserve(e.target);
        });
    }, { threshold: 0.15 });
    document.querySelectorAll('[data-reveal]').forEach((el) => io.observe(el));
    document.querySelectorAll('[data-count]').forEach((el) => { if (!el.closest('[data-reveal]')) io.observe(el); });
} else {
    document.querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-visible'));
}

// Parcel page: show the free-text fields for "Other" and a warning for admin corrections
document.querySelectorAll('[data-event-select]').forEach((select) => {
    const form = select.closest('[data-event-form]');
    const sync = () => {
        form.querySelector('[data-other-fields]')?.classList.toggle('hidden', select.value !== 'other');
        form.querySelector('[data-override-warning]')?.classList.toggle('hidden', !select.value.startsWith('override:'));
        const title = form.querySelector('[name="custom_title"]');
        if (title) title.required = select.value === 'other';
    };
    select.addEventListener('change', sync);
    sync();
});
import './communication';
