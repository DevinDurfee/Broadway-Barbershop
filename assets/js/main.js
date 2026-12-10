// Broadway Barbershop front-end behaviour. Each feature only runs if its elements exist.

// ---- Mobile navigation toggle ----
(function () {
    const button = document.querySelector('.nav-toggle');
    const nav = document.getElementById('site-nav');
    if (!button || !nav) return;
    button.addEventListener('click', () => {
        const open = nav.classList.toggle('is-open');
        button.setAttribute('aria-expanded', String(open));
    });
})();

// ---- Services page: filter by category ----
(function () {
    const chips = document.querySelectorAll('.chip[data-filter]');
    const categories = document.querySelectorAll('.category[data-category]');
    if (!chips.length) return;
    chips.forEach(chip => chip.addEventListener('click', () => {
        const wanted = chip.dataset.filter;
        chips.forEach(c => c.classList.toggle('is-on', c === chip));
        categories.forEach(cat => { cat.hidden = wanted !== 'all' && cat.dataset.category !== wanted; });
    }));
})();

// ---- Home page: live "Open now" badge, computed in the shop's own time zone ----
(function () {
    const badge = document.getElementById('open-badge');
    if (!badge) return;

    const hours = JSON.parse(badge.dataset.hours || '[]');
    const zone = badge.dataset.timezone || 'America/Denver';
    const parts = new Intl.DateTimeFormat('en-US', {
        timeZone: zone, weekday: 'long', hour: '2-digit', minute: '2-digit', hour12: false,
    }).formatToParts(new Date());
    const get = type => parts.find(p => p.type === type).value;

    const today = hours.find(h => h.day === get('weekday'));
    const now = (parseInt(get('hour'), 10) % 24) * 60 + parseInt(get('minute'), 10);
    const toMinutes = t => { const [h, m] = t.split(':'); return parseInt(h, 10) * 60 + parseInt(m, 10); };
    const label = t => {
        const [h, m] = t.split(':').map(Number);
        return ((h + 11) % 12 + 1) + ':' + String(m).padStart(2, '0') + (h < 12 ? ' AM' : ' PM');
    };

    if (!today || today.closed) {
        badge.textContent = 'Closed today';
        badge.classList.add('is-closed');
        return;
    }
    const open = toMinutes(today.open), close = toMinutes(today.close);
    if (now >= open && now < close) {
        badge.textContent = 'Open now · until ' + label(today.close);
        badge.classList.add('is-open');
    } else if (now < open) {
        badge.textContent = 'Closed · opens today at ' + label(today.open);
        badge.classList.add('is-closed');
    } else {
        badge.textContent = 'Closed for today';
        badge.classList.add('is-closed');
    }
})();

// ---- Admin: confirm before deleting ----
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
