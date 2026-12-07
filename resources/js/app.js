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
Alpine.data('reelViewer', (enquiryUrl) => ({
    items: [], ownCount: 0, index: 0, asking: false, sent: false, busy: false, error: '',
    paused: false, muted: matchMedia('(pointer: coarse)').matches, copied: false, started: false, stuck: false, waiting: null, swiped: false, frame: null, touchY: null, wheeledAt: 0,
    get current() { return this.items[this.index]; },
    get isYoutube() { return !! this.current?.embed?.includes('youtube'); },
    get position() {
        return this.index < this.ownCount ? `${this.index + 1} of ${this.ownCount} from this advertiser` : 'More from other advertisers';
    },
    async load(url) {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (! res.ok) throw new Error();
            const data = await res.json();
            this.reset();
            this.items = data.items; this.ownCount = data.ownCount;
            this.$root.showModal();
        } catch (e) { window.alert('This reel could not be opened. Please try again.'); }
    },
    reset() { this.items = []; this.index = 0; this.frame = null; this.clear(); },
    clear() { this.asking = false; this.sent = false; this.error = ''; this.paused = false; this.copied = false; this.started = false; this.stuck = false; clearTimeout(this.waiting); },
    go(step) {
        const next = this.index + step;
        if (next < 0 || next >= this.items.length) return;
        this.clear();
        this.swiped = true;
        this.index = next;
    },
    // YouTube loops the clip and hides its own controls, so ours are the only ones.
    source(reel) {
        if (! reel.embed.includes('youtube')) return reel.embed;
        const id = reel.embed.split('/').pop();
        return `${reel.embed}?autoplay=1&controls=0&rel=0&playsinline=1&loop=1&playlist=${id}&enablejsapi=1${this.muted ? '&mute=1' : ''}`;
    },
    tell(message) { this.frame?.contentWindow?.postMessage(JSON.stringify(message), '*'); },
    command(func) { this.tell({ event: 'command', func, args: [] }); },
    listen(frame) {
        this.frame = frame;
        this.tell({ event: 'listening' });
        // Some phones refuse autoplay (low power mode, data saver). Then let the tap reach YouTube's own play button.
        clearTimeout(this.waiting);
        this.waiting = setTimeout(() => { this.stuck = this.isYoutube && ! this.started; }, 4000);
    },
    // The player reports its real state, so the buttons stay right even if the browser blocks autoplay.
    hear(event) {
        if (event.source !== this.frame?.contentWindow || typeof event.data !== 'string') return;
        try {
            const state = JSON.parse(event.data).info?.playerState;
            if (state === 1) { if (! this.started) this.tell({ event: 'command', func: 'unloadModule', args: ['captions'] }); this.paused = false; this.started = true; this.stuck = false; }
            if (state === 2) this.paused = true;
        } catch (e) { /* not a player message */ }
    },
    toggle() {
        if (this.asking || this.sent) { this.asking = false; this.sent = false; return; }
        if (! this.isYoutube) return;
        this.command(this.paused ? 'playVideo' : 'pauseVideo');
        this.paused = ! this.paused;
    },
    toggleSound() { this.muted = ! this.muted; this.command(this.muted ? 'mute' : 'unMute'); },
    swipe(event) {
        const moved = this.touchY === null ? 0 : this.touchY - event.changedTouches[0].clientY;
        this.touchY = null;
        if (Math.abs(moved) < 50) return;
        event.preventDefault();
        this.go(moved > 0 ? 1 : -1);
    },
    // One reel per scroll gesture, however many events a trackpad sends.
    wheel(event) {
        const now = Date.now();
        const quiet = now - this.wheeledAt > 250;
        this.wheeledAt = now;
        if (quiet && Math.abs(event.deltaY) > 5) this.go(event.deltaY > 0 ? 1 : -1);
    },
    key(event) {
        if (['INPUT', 'TEXTAREA'].includes(event.target.tagName)) return;
        if (['ArrowDown', 'ArrowRight'].includes(event.key)) { event.preventDefault(); this.go(1); }
        else if (['ArrowUp', 'ArrowLeft'].includes(event.key)) { event.preventDefault(); this.go(-1); }
        else if (event.key === 'k') this.toggle();
        else if (event.key === 'm' && this.isYoutube) this.toggleSound();
    },
    async share() {
        const link = this.current.url;
        try {
            if (navigator.share) await navigator.share({ title: this.current.name, url: link });
            else { await navigator.clipboard.writeText(link); this.copied = true; }
        } catch (e) { /* the visitor closed the share sheet */ }
    },
    async send() {
        this.busy = true; this.error = '';
        try {
            const res = await fetch(enquiryUrl, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(this.$refs.form) });
            if (res.ok) { this.sent = true; this.asking = false; }
            else if (res.status === 422) { this.error = Object.values((await res.json()).errors)[0][0]; }
            else { this.error = res.status === 429 ? 'Please wait a minute and send it again.' : 'Something went wrong. Please try again.'; }
        } catch (e) { this.error = 'We could not send it. Check your connection.'; }
        this.busy = false;
    },
}));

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
