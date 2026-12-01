// Self-hosted fonts (no third-party font request). Latin, plus Arabic for GCC readers.
import '@fontsource/ibm-plex-sans/400.css';
import '@fontsource/ibm-plex-sans/500.css';
import '@fontsource/ibm-plex-sans/600.css';
import '@fontsource/ibm-plex-sans-condensed/600.css';
import '@fontsource/ibm-plex-sans-condensed/700.css';
import '@fontsource/ibm-plex-sans-arabic/400.css';
import '@fontsource/ibm-plex-sans-arabic/600.css';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

/** Send a request the controller answers with JSON. Throws when the server says no. */
async function send(url, method = 'POST') {
    const response = await fetch(url, {
        method,
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    });
    if (! response.ok) throw new Error(`Request failed: ${response.status}`);

    return response.json();
}

// The unread count shown in the menu, the tab and the page header. One number, so they never disagree.
Alpine.store('inbox', { unread: 0 });

/**
 * One enquiry. The screen changes the instant you click (optimistic), the request runs in the
 * background, and the change is undone with a message only if the server refuses it.
 */
Alpine.data('enquiry', (read, url) => ({
    read, busy: false, error: false,
    async toggle() {
        if (this.busy) return;
        const next = ! this.read;
        this.read = next;
        Alpine.store('inbox').unread += next ? -1 : 1;
        this.busy = true;
        this.error = false;
        try {
            const result = await send(url, 'PATCH');
            this.read = result.read;
            Alpine.store('inbox').unread = result.unread;   // trust the server's count
        } catch {
            this.read = ! next;
            Alpine.store('inbox').unread += next ? 1 : -1;
            this.error = true;
        } finally {
            this.busy = false;
        }
    },
}));

Alpine.data('markAllRead', (url) => ({
    busy: false,
    async run() {
        if (this.busy) return;
        this.busy = true;
        const before = Alpine.store('inbox').unread;
        Alpine.store('inbox').unread = 0;
        window.dispatchEvent(new CustomEvent('inbox-all-read'));
        try {
            await send(url);
        } catch {
            Alpine.store('inbox').unread = before;
            location.reload();   // simplest honest recovery: show the real state
        } finally {
            this.busy = false;
        }
    },
}));

/** A card that leaves the page when its action succeeds, e.g. "Remove from saved". */
Alpine.data('removable', (url) => ({
    gone: false, busy: false, error: false,
    async remove() {
        if (this.busy) return;
        this.busy = true;
        this.error = false;
        try {
            await send(url);
            this.gone = true;
        } catch {
            this.error = true;
        } finally {
            this.busy = false;
        }
    },
}));

/** Two-step delete: the first press arms the button for a few seconds, the second confirms. No blocking dialog. */
Alpine.data('confirmDelete', () => ({
    armed: false, timer: null,
    press(event) {
        if (this.armed) return;   // second press: let the form submit
        event.preventDefault();
        this.armed = true;
        this.timer = setTimeout(() => this.disarm(), 4000);
    },
    disarm() {
        this.armed = false;
        clearTimeout(this.timer);
    },
}));

// Scroll reveal. Elements marked data-reveal fade up once, when they first come into view.
document.documentElement.classList.add('js');
// Inner pages: each top-level block of the page eases in, one after another (the home page marks its own sections).
document.querySelectorAll('main[data-auto-reveal]').forEach((main) => {
    if (main.querySelector('[data-reveal]')) return;
    [...main.children].slice(0, 8).forEach((el, i) => {
        if (el.matches('script, template, style') || el.classList.contains('panel-lift')) return;
        el.setAttribute('data-reveal', '');
        el.style.setProperty('--d', `${i * 60}ms`);
    });
});
const revealables = document.querySelectorAll('[data-reveal]');
if ('IntersectionObserver' in window && ! matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const seen = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('is-in'); seen.unobserve(e.target); }
    }), { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    revealables.forEach((el) => seen.observe(el));
    // Safety net: anything already on screen is shown after a moment, even if the observer is slow.
    setTimeout(() => revealables.forEach((el) => { if (el.getBoundingClientRect().top < innerHeight) el.classList.add('is-in'); }), 1200);
} else {
    revealables.forEach((el) => el.classList.add('is-in'));
}

// Cursor spotlight: cards glow where the pointer is. Fine pointers only, one frame at a time.
if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let frame = 0;
    document.addEventListener('pointermove', (e) => {
        const el = e.target.closest?.('.panel-lift');
        if (! el || frame) return;
        frame = requestAnimationFrame(() => {
            const r = el.getBoundingClientRect();
            el.style.setProperty('--mx', `${e.clientX - r.left}px`);
            el.style.setProperty('--my', `${e.clientY - r.top}px`);
            frame = 0;
        });
    }, { passive: true });
}

Alpine.start();
