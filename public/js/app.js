// Offline support: register the service worker (public/sw.js) and show a
// banner while offline. Saved pages still open; forms can't be sent.
(() => {
    if ('serviceWorker' in navigator && window.isSecureContext) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
        });
    }

    const root = document.documentElement;
    const sync = () => root.classList.toggle('is-offline', !navigator.onLine);
    sync();
    window.addEventListener('online', sync);
    window.addEventListener('offline', sync);

    // A form sent offline would only show the browser's error page.
    document.addEventListener('submit', (event) => {
        if (navigator.onLine) return;
        const form = event.target;
        // Plain GET forms (date pickers) can still open saved pages.
        if ((form.getAttribute('method') || 'GET').toUpperCase() === 'GET') return;
        event.preventDefault();
        event.stopPropagation();
        const bar = document.querySelector('.offline-bar');
        if (bar) {
            bar.textContent = "You're offline, so this change wasn't saved. Try again when you're back online.";
            bar.scrollIntoView({ block: 'nearest' });
        }
    }, true);
})();

// HourTrack Alpine components. Loaded before Alpine (both deferred).
document.addEventListener('alpine:init', () => {
    const pad = (n) => String(n).padStart(2, '0');

    // Live elapsed counter. Uses the server-computed elapsed seconds so a
    // wrong phone clock does not skew the display.
    Alpine.data('elapsed', (initialSeconds) => ({
        base: Date.now() - initialSeconds * 1000,
        display: '',
        timer: null,
        init() {
            this.tick();
            this.timer = setInterval(() => this.tick(), 1000);
        },
        destroy() {
            clearInterval(this.timer);
        },
        tick() {
            const s = Math.max(0, Math.floor((Date.now() - this.base) / 1000));
            const h = Math.floor(s / 3600);
            this.display = `${pad(h)}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
            document.title = `${this.display} · HourTrack`;
        },
    }));

    // Ring tooltip: hover previews an hour, tap/click/focus pins it.
    Alpine.data('ring', (hours) => ({
        hours,
        selected: null,
        hovered: null,
        get current() {
            const h = this.hovered ?? this.selected;
            return h === null ? null : this.hours[h];
        },
        hover(h) {
            this.hovered = h;
        },
        unhover() {
            this.hovered = null;
        },
        select(h) {
            this.selected = h;
        },
    }));

    // "Now" hand: advances once a minute without a reload.
    Alpine.data('nowHand', (startAngle) => ({
        angle: startAngle,
        timer: null,
        init() {
            const started = Date.now();
            this.timer = setInterval(() => {
                this.angle = (startAngle + ((Date.now() - started) / 86400000) * 360) % 360;
            }, 60000);
        },
        destroy() {
            clearInterval(this.timer);
        },
    }));

    // Daily planner: "Planned only" filter (remembered per browser) and,
    // on today's plan, scroll to the current hour unless a #hNN link
    // already points somewhere.
    Alpine.data('planner', (currentHour) => ({
        onlyPlanned: false,
        init() {
            try {
                this.onlyPlanned = localStorage.getItem('ht.plan.onlyPlanned') === '1';
            } catch (e) {}
            if (currentHour !== null && !location.hash) {
                this.$nextTick(() => {
                    const el = document.getElementById('h' + pad(currentHour));
                    if (el && el.offsetParent !== null) el.scrollIntoView({ block: 'start' });
                });
            }
        },
        setOnlyPlanned(value) {
            this.onlyPlanned = value;
            try {
                localStorage.setItem('ht.plan.onlyPlanned', value ? '1' : '0');
            } catch (e) {}
        },
    }));
});
