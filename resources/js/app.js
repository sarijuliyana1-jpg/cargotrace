/*
 * CargoTrace front-end behaviour (vanilla JavaScript + Fetch API, no framework).
 * Each feature is activated by a data-* attribute on the element it controls.
 */

const t = (key) => window.CT_LANG?.[key] ?? key;

const PALETTE = { navy: '#5A0A16', teal: '#C9A063', gold: '#C9A063', blue: '#7A0F1F', orange: '#D98324', red: '#C0392B', green: '#2F8F6B', grey: '#B7A7A5' };

/* ---------- Shipment form: add / remove cargo item rows ---------- */
function initItemRows() {
    const box = document.querySelector('[data-items]');
    if (!box) return;
    const template = box.querySelector('template');
    const list = box.querySelector('[data-items-list]');
    let index = list.children.length;

    box.querySelector('[data-add-item]').addEventListener('click', () => {
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index++));
    });
    list.addEventListener('click', (e) => {
        if (e.target.matches('[data-remove-item]')) e.target.closest('.item-row').remove();
    });
}

/* ---------- Shipment form: mixed-mode route legs ---------- */
function initLegRows() {
    const mode = document.querySelector('[data-transport-mode]');
    const box = document.querySelector('[data-leg-editor]');
    if (!mode || !box) return;

    const list = box.querySelector('[data-legs-list]');
    const template = box.querySelector('[data-leg-template]');
    let index = list.children.length;

    const addLeg = (origin = '', destination = '') => {
        const html = template.innerHTML.replaceAll('__INDEX__', index++);
        list.insertAdjacentHTML('beforeend', html);
        const row = list.lastElementChild;
        row.querySelector('[data-leg-origin]').value = origin;
        row.querySelector('[data-leg-destination]').value = destination;
        row.querySelector('strong').textContent = `${t('leg')} ${list.children.length}`;
    };

    const toggle = () => {
        const mixed = mode.value === 'MIXED';
        box.hidden = !mixed;
        box.querySelectorAll('input, select, button').forEach((input) => { input.disabled = !mixed; });
        if (mixed && list.children.length === 0) {
            addLeg(document.querySelector('[name="origin_location_id"]')?.value || '');
            addLeg('', document.querySelector('[name="destination_location_id"]')?.value || '');
        }
    };

    box.querySelector('[data-add-leg]').addEventListener('click', () => addLeg());
    list.addEventListener('click', (event) => {
        if (event.target.matches('[data-remove-leg]')) {
            event.target.closest('[data-leg-row]').remove();
            list.querySelectorAll('[data-leg-row] strong').forEach((label, i) => { label.textContent = `${t('leg')} ${i + 1}`; });
        }
    });
    list.addEventListener('change', (event) => {
        if (event.target.matches('[data-leg-destination]')) {
            const next = event.target.closest('[data-leg-row]').nextElementSibling;
            if (next) next.querySelector('[data-leg-origin]').value = event.target.value;
        }
    });
    document.querySelector('[name="origin_location_id"]')?.addEventListener('change', (event) => {
        const first = list.querySelector('[data-leg-origin]');
        if (first) first.value = event.target.value;
    });
    document.querySelector('[name="destination_location_id"]')?.addEventListener('change', (event) => {
        const rows = list.querySelectorAll('[data-leg-destination]');
        if (rows.length) rows[rows.length - 1].value = event.target.value;
    });
    mode.addEventListener('change', toggle);
    toggle();
}

/* ---------- Login / password pages: password visibility, demo accounts, submit feedback ---------- */
function initLoginForm() {
    const form = document.querySelector('[data-login-form]');
    if (!form) return;

    form.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const field = document.getElementById(toggle.getAttribute('aria-controls'));
        toggle.addEventListener('click', () => {
            const reveal = field.type === 'password';
            field.type = reveal ? 'text' : 'password';
            toggle.setAttribute('aria-label', reveal ? toggle.dataset.labelHide : toggle.dataset.labelShow);
            toggle.setAttribute('aria-pressed', String(reveal));
        });
    });

    document.querySelectorAll('[data-demo-email]').forEach((button) => {
        button.addEventListener('click', () => {
            form.querySelector('#email').value = button.dataset.demoEmail;
            const password = form.querySelector('#password');
            if (password) { password.value = button.dataset.demoPassword || ''; }
            form.querySelector('#email').focus();
        });
    });

    form.addEventListener('submit', () => {
        const submit = form.querySelector('[data-login-submit]');
        submit.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        form.querySelector('[data-login-spinner]').hidden = false;
    });
}

/* ---------- Location form: look coordinates up through the geocoding API ---------- */
function initGeocode() {
    document.querySelectorAll('[data-geocode]').forEach((form) => {
        const button = form.querySelector('[data-geocode-btn]');
        const status = form.querySelector('[data-geocode-status]');
        if (!button) return;

        button.addEventListener('click', async () => {
            const query = ['name', 'city', 'country'].map((n) => form.elements[n]?.value.trim()).filter(Boolean).join(', ');
            if (query.length < 3) { status.textContent = t('fill_location'); return; }

            status.textContent = t('searching');
            try {
                const res = await fetch(`${button.dataset.url}?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' } });
                const body = await res.json();
                if (!res.ok || !body.results?.length) { status.textContent = body.message || t('no_coordinates'); return; }

                form.elements.latitude.value = body.results[0].latitude;
                form.elements.longitude.value = body.results[0].longitude;
                status.textContent = `${t('found')}: ${body.results[0].display_name}`;
            } catch {
                status.textContent = t('geocode_down');
            }
        });
    });
}

/* ---------- Weather at the shipment's current point (context only) ---------- */
const WEATHER_ICONS = {"sun": "<circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M12 2.5V5M12 19v2.5M2.5 12H5M19 12h2.5M5.3 5.3l1.8 1.8M16.9 16.9l1.8 1.8M5.3 18.7l1.8-1.8M16.9 7.1l1.8-1.8\"/>", "cloud": "<path d=\"M7 18a4.5 4.5 0 0 1-.5-9A6 6 0 0 1 18 10a4 4 0 0 1-.5 8H7Z\"/>", "partly": "<circle cx=\"8\" cy=\"8\" r=\"3\"/><path d=\"M8 2v1.5M2 8h1.5M3.8 3.8l1 1M12.2 3.8l-1 1\"/><path d=\"M9 20a3.5 3.5 0 0 1-.3-7A5 5 0 0 1 18 14a3 3 0 0 1-.5 6H9Z\"/>", "fog": "<path d=\"M7 14a4 4 0 0 1-.4-8A5.5 5.5 0 0 1 17 7a3.5 3.5 0 0 1 0 7H7Z\"/><path d=\"M4 18h16M7 21h10\"/>", "rain": "<path d=\"M7 14a4 4 0 0 1-.4-8A5.5 5.5 0 0 1 17 7a3.5 3.5 0 0 1 0 7H7Z\"/><path d=\"m8 17-1 3M12 17l-1 3M16 17l-1 3\"/>", "snow": "<path d=\"M7 14a4 4 0 0 1-.4-8A5.5 5.5 0 0 1 17 7a3.5 3.5 0 0 1 0 7H7Z\"/><path d=\"M8 18v.01M12 20v.01M16 18v.01M10 21v.01M14 21v.01\"/>", "storm": "<path d=\"M7 14a4 4 0 0 1-.4-8A5.5 5.5 0 0 1 17 7a3.5 3.5 0 0 1 0 7H7Z\"/><path d=\"m12 14-2 4h3l-2 4\"/>"};

function weatherIcon(name, size) {
    const svg = `<svg class="wx-icon" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${WEATHER_ICONS[name] || WEATHER_ICONS.cloud}</svg>`;
    return svg;   // static markup only; no server text is inserted here
}

async function initWeather() {
    const locale = document.documentElement.lang || 'en';
    const day = new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric' });

    document.querySelectorAll('[data-weather]').forEach(async (box) => {
        const now = box.querySelector('[data-weather-now]');
        const days = box.querySelector('[data-weather-days]');

        try {
            const res = await fetch(`${box.dataset.url}?lat=${box.dataset.lat}&lon=${box.dataset.lon}`, { headers: { Accept: 'application/json' } });
            const body = await res.json();
            if (!res.ok || !body.available) { now.textContent = body.message || t('weather_down'); return; }

            const d = body.data;
            now.innerHTML = `<span class="wx-now-icon">${weatherIcon(d.icon, 38)}</span><span class="wx-temp"></span><span class="wx-meta"><b></b><small></small></span>`;
            now.querySelector('.wx-temp').textContent = `${Math.round(d.temperature_c)}°C`;
            now.querySelector('.wx-meta b').textContent = d.condition;
            now.querySelector('.wx-meta small').textContent = `${t('wind')} ${d.wind_kmh ?? '–'} km/h · ${t('precipitation')} ${d.precipitation_mm ?? '–'} mm`;

            days.innerHTML = '';
            (d.forecast || []).forEach((f, i) => {
                const cell = document.createElement('div');
                cell.className = 'wx-day';
                cell.innerHTML = `<span class="wx-d"></span>${weatherIcon(f.icon, 24)}<b class="wx-t"></b><small class="wx-r"></small>`;
                cell.querySelector('.wx-d').textContent = i === 0 ? t('today') : day.format(new Date(`${f.date}T12:00:00`));
                cell.querySelector('.wx-t').textContent = `${Math.round(f.max_c)}° / ${Math.round(f.min_c)}°`;
                cell.querySelector('.wx-r').textContent = f.rain_chance !== null ? `${t('rain')} ${f.rain_chance}%` : '';
                cell.title = f.condition;
                days.appendChild(cell);
            });
        } catch {
            now.textContent = t('weather_down');
        }
    });
}

/* ---------- Leaflet map with origin, tracking points and destination ---------- */
function initMap() {
    const el = document.getElementById('shipment-map');
    if (!el || typeof L === 'undefined') return;

    const points = JSON.parse(el.dataset.points || '[]');
    const map = L.map(el).setView([20, 10], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    if (!points.length) {
        el.insertAdjacentHTML('afterend', `<p class="muted small">${t('map_empty')}</p>`);
        return;
    }

    const colours = { origin: PALETTE.green, destination: PALETTE.navy, tracking: PALETTE.blue, exception: PALETTE.red };
    const locationStyles = {
        PORT: { colour: PALETTE.blue, icon: '⚓', className: 'port' },
        AIRPORT: { colour: PALETTE.orange, icon: '✈', className: 'airport' },
        WAREHOUSE: { colour: PALETTE.gold, icon: '▣', className: 'land' },
        BORDER: { colour: PALETTE.gold, icon: '⚑', className: 'land' },
        CUSTOMS: { colour: PALETTE.gold, icon: '⚖', className: 'land' },
    };

    points.forEach((p) => {
        const popup = document.createElement('div');   // built with textContent: no HTML injection
        [['strong', p.name], ['div', `${t('status')}: ${p.status}`], ['div', `${t('time')}: ${p.time}`], ['div', `${t('location')}: ${p.location}`], ...(p.location_type ? [['div', `${t('type')}: ${p.location_type}`]] : [])].forEach(([tag, text]) => {
            const row = document.createElement(tag);
            row.textContent = text;
            popup.appendChild(row);
        });

        const style = locationStyles[p.location_type];
        const marker = style
            ? L.marker([p.lat, p.lng], { icon: L.divIcon({ className: '', html: `<span class="map-marker ${style.className} ${p.kind}">${style.icon}</span>`, iconSize: [32, 32], iconAnchor: [16, 16] }) })
            : L.circleMarker([p.lat, p.lng], { radius: 8, color: '#fff', weight: 2, fillColor: colours[p.kind] || PALETTE.blue, fillOpacity: 1 });
        marker.addTo(map).bindPopup(popup);
    });

    if (points.length > 1) {
        const line = L.polyline(points.map((p) => [p.lat, p.lng]), { color: PALETTE.teal, weight: 3, dashArray: '7 7' }).addTo(map);
        map.fitBounds(line.getBounds().pad(0.2));
    } else {
        map.setView([points[0].lat, points[0].lng], 5);
    }
}

/* ---------- Dashboard charts (Chart.js) ---------- */
function initCharts() {
    if (typeof Chart === 'undefined') return;

    document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
        const cfg = JSON.parse(canvas.dataset.chart);
        const colours = cfg.colours?.length ? cfg.colours : [PALETTE.blue, PALETTE.teal, PALETTE.orange, PALETTE.green, PALETTE.red, PALETTE.navy];
        const isDoughnut = cfg.type === 'doughnut';

        new Chart(canvas, {
            type: cfg.type,
            data: { labels: cfg.labels, datasets: [{ label: cfg.label, data: cfg.values, backgroundColor: colours, borderWidth: isDoughnut ? 2 : 0, borderRadius: isDoughnut ? 0 : 6 }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: isDoughnut, position: 'bottom' } },
                scales: isDoughnut ? {} : { y: { beginAtZero: true, ticks: { precision: 0 } }, x: { grid: { display: false } } },
            },
        });
    });
}

/* ---------- Workspace shell: sidebar toggle and user menu ---------- */
function initShell() {
    const shell = document.querySelector('[data-shell]');
    if (!shell) return;
    const mobile = () => window.matchMedia('(max-width: 960px)').matches;

    try { if (!mobile() && localStorage.getItem('ct-nav') === 'collapsed') shell.classList.add('nav-collapsed'); } catch { /* storage may be blocked */ }

    document.querySelector('[data-sidebar-toggle]')?.addEventListener('click', () => {
        if (mobile()) { shell.classList.toggle('nav-open'); return; }
        const collapsed = shell.classList.toggle('nav-collapsed');
        try { localStorage.setItem('ct-nav', collapsed ? 'collapsed' : 'open'); } catch { /* ignore */ }
    });
    document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => shell.classList.remove('nav-open'));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') shell.classList.remove('nav-open'); });
    document.addEventListener('click', (e) => {
        document.querySelectorAll('.user-menu[open]').forEach((menu) => { if (!menu.contains(e.target)) menu.removeAttribute('open'); });
    });
}

/* ---------- Dashboard: status donut and shipment-overview bars ---------- */
function initDonut() {
    const canvas = document.querySelector('canvas[data-donut]');
    if (!canvas || typeof Chart === 'undefined') return;
    const cfg = JSON.parse(canvas.dataset.donut);
    const empty = cfg.values.every((v) => v === 0);

    new Chart(canvas, {
        type: 'doughnut',
        data: { datasets: [{ data: empty ? [1] : cfg.values, backgroundColor: empty ? ['#EBD9D2'] : cfg.colours, borderWidth: 0, spacing: empty ? 0 : 2, borderRadius: empty ? 0 : 6 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '74%', plugins: { legend: { display: false }, tooltip: { enabled: !empty } } },
    });
}

function initOverview() {
    const canvas = document.querySelector('canvas[data-overview]');
    if (!canvas || typeof Chart === 'undefined') return;
    const ranges = JSON.parse(canvas.dataset.overview);
    const select = document.querySelector('[data-overview-range]');

    const colours = (n) => Array.from({ length: n }, (_, i) => (i === n - 1 ? '#7A0F1F' : '#E7C3CA'));
    const valueLabels = {   // draws each bar's number above it
        id: 'valueLabels',
        afterDatasetsDraw(chart) {
            const { ctx } = chart;
            ctx.save();
            ctx.font = '700 12px Inter, sans-serif';
            ctx.textAlign = 'center';
            chart.getDatasetMeta(0).data.forEach((bar, i) => {
                const text = String(chart.data.datasets[0].data[i]);
                const w = ctx.measureText(text).width + 14;
                const x = bar.x - w / 2;
                const y = bar.y - 28;
                ctx.fillStyle = '#F6E1E4';
                ctx.beginPath(); ctx.roundRect(x, y, w, 20, 10); ctx.fill();
                ctx.fillStyle = '#3E1720';
                ctx.fillText(text, bar.x, y + 14);
            });
            ctx.restore();
        },
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: { labels: ranges.month.labels, datasets: [{ label: canvas.dataset.label, data: ranges.month.values, backgroundColor: colours(ranges.month.values.length), borderRadius: 10, borderSkipped: false, maxBarThickness: 54 }] },
        options: {
            responsive: true, maintainAspectRatio: false, layout: { padding: { top: 30 } },
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1E4DE' }, border: { display: false } }, x: { grid: { display: false }, border: { display: false } } },
        },
        plugins: [valueLabels],
    });

    select?.addEventListener('change', () => {
        const range = ranges[select.value];
        chart.data.labels = range.labels;
        chart.data.datasets[0].data = range.values;
        chart.data.datasets[0].backgroundColor = colours(range.values.length);
        chart.update();
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initShell();
    initLoginForm();
    initItemRows();
    initLegRows();
    initGeocode();
    initWeather();
    initMap();
    initCharts();
    initDonut();
    initOverview();
});
