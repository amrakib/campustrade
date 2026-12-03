import './bootstrap';

import Alpine from 'alpinejs';
import listingForm from './listing-form';
import chatScroll from './chat';
import { startLive } from './live';

/*
 * Landing page demo: one real listing walks through the safety mechanism
 * (available, reserved with a 15-minute hold, handover code, handed over).
 * Plays once when it scrolls into view; every step is also a button.
 * Reduced motion: no autoplay, the visitor steps through by hand.
 */
Alpine.data('handoverDemo', () => ({
    step: 0,
    seconds: 15 * 60,
    timers: [],
    ticker: null,
    played: false,

    init() {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced) return;

        const observer = new IntersectionObserver((entries) => {
            if (entries.some((e) => e.isIntersecting) && !this.played) {
                this.played = true;
                this.autoplay();
                observer.disconnect();
            }
        }, { threshold: 0.5 });

        observer.observe(this.$el);
    },

    autoplay() {
        const at = (ms, step) => this.timers.push(setTimeout(() => this.show(step, false), ms));
        at(1200, 1);
        at(4200, 2);
        at(6800, 3);
    },

    show(step, manual = true) {
        if (manual) this.stopAutoplay();
        this.step = step;

        clearInterval(this.ticker);
        if (step === 1) {
            this.seconds = 15 * 60;
            this.ticker = setInterval(() => (this.seconds = Math.max(0, this.seconds - 1)), 1000);
        }
    },

    stopAutoplay() {
        this.timers.forEach(clearTimeout);
        this.timers = [];
    },

    get clock() {
        const m = String(Math.floor(this.seconds / 60)).padStart(2, '0');
        const s = String(this.seconds % 60).padStart(2, '0');
        return `${m}:${s}`;
    },

    destroy() {
        this.stopAutoplay();
        clearInterval(this.ticker);
    },
}));

/*
 * Scroll reveals: mark [data-reveal] / [data-reveal-list] as revealed once
 * they enter the viewport (CSS plays the motion). Without IntersectionObserver
 * everything is revealed at once, so content is never stuck hidden.
 */
function revealOnScroll() {
    const targets = document.querySelectorAll('[data-reveal], [data-reveal-list]');
    if (!('IntersectionObserver' in window)) {
        targets.forEach((el) => el.classList.add('is-revealed'));
        return;
    }
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0, rootMargin: '0px 0px -8% 0px' }); // 0: a long list of cards must not wait for 15% of itself
    targets.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', revealOnScroll);

/* Painted picker (resources/views/components/paint-select.blade.php): category, condition, sort. */
Alpine.data('paintSelect', (options, initial, autosubmit = true) => ({
    options,
    value: initial,
    open: false,
    active: 0,
    up: false,

    get label() {
        return (this.options.find((o) => o.value === this.value) || this.options[0]).label;
    },

    toggle() {
        this.open ? this.close() : this.openList();
    },

    openList() {
        this.active = Math.max(0, this.options.findIndex((o) => o.value === this.value));
        // Open upward when there is not enough room below the button (and more above).
        const rect = this.$refs.button.getBoundingClientRect();
        const needed = Math.min(this.options.length * 44 + 16, 336);
        const below = window.innerHeight - rect.bottom;
        this.up = below < needed && rect.top > below;
        this.open = true;
        // Focus without letting the browser scroll the page to the list.
        this.$nextTick(() => this.$refs.list.focus({ preventScroll: true }));
    },

    close(refocus = false) {
        this.open = false;
        if (refocus) this.$refs.button.focus({ preventScroll: true });
    },

    move(step) {
        this.active = (this.active + step + this.options.length) % this.options.length;
        // Keep the active option visible by scrolling the list only, never the page.
        const list = this.$refs.list;
        const item = list.querySelectorAll('[role=option]')[this.active];
        if (item) {
            if (item.offsetTop < list.scrollTop) list.scrollTop = item.offsetTop - 6;
            else if (item.offsetTop + item.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = item.offsetTop + item.offsetHeight - list.clientHeight + 6;
        }
    },

    choose(i) {
        this.value = this.options[i].value;
        this.close(true);
        // Apply right away: submit the search form, which loads the board in place.
        if (autosubmit) this.$nextTick(() => this.$root.closest('form')?.requestSubmit());
    },
}));

// F2: whether the board's filter bar is open (closed at first). A store, so it stays open while the board reloads in place.
Alpine.store('boardFilters', { open: false });

/*
 * F2 price slider: two thumbs over one track, kept in step with the Tk boxes.
 * An empty box means "no limit", so a full-range price never lands in the URL.
 */
Alpine.data('priceRange', (ceiling, min, max) => ({
    ceiling,
    min: min ?? '',
    max: max ?? '',

    amount(text, fallback) {
        const n = parseFloat(String(text).replace(/[, ]/g, ''));
        return Number.isNaN(n) ? fallback : Math.min(Math.max(n, 0), this.ceiling);
    },
    get loVal() { return this.amount(this.min, 0); },
    get hiVal() { return this.amount(this.max, this.ceiling); },

    // The thumbs never cross: each stops at the other.
    slideMin(event) {
        const v = Math.min(Number(event.target.value), this.hiVal);
        event.target.value = v;
        this.min = v > 0 ? String(v) : '';
    },
    slideMax(event) {
        const v = Math.max(Number(event.target.value), this.loVal);
        event.target.value = v;
        this.max = v < this.ceiling ? String(v) : '';
    },
}));

/*
 * In-place filtering: chips, pagination and the hero search load only the
 * listings board (X-Fragment: fresh) instead of reloading the page. The URL
 * and the Back button keep working; any failure falls back to a normal load.
 */
const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

async function loadFresh(url, { push = true, scroll = false } = {}) {
    const board = document.getElementById('fresh');
    if (!board) {
        window.location.href = url;
        return;
    }

    // Paging from the bottom of the board: come back up to its heading once the new page is in.
    if (scroll === 'if-above') scroll = board.getBoundingClientRect().top < 0;

    board.classList.add('is-loading');
    board.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, { headers: { 'X-Fragment': 'fresh', Accept: 'text/html' } });
        if (!response.ok || response.redirected) throw new Error('fallback');
        const html = await response.text();

        const swap = () => {
            board.outerHTML = html;
            revealOnScroll();
        };

        if (document.startViewTransition && !prefersReducedMotion()) {
            await document.startViewTransition(swap).updateCallbackDone;
        } else {
            swap();
        }

        if (push) history.pushState({ fresh: true }, '', url);

        const params = new URL(url, window.location.origin).searchParams;
        window.dispatchEvent(new CustomEvent('fresh-loaded', {
            detail: { category: params.get('category') ?? '', q: params.get('q') ?? '' },
        }));

        if (scroll) {
            document.getElementById('fresh')?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            // The clicked link was replaced; put keyboard focus on the board heading instead.
            document.getElementById('fresh-title')?.focus({ preventScroll: true });
        }
    } catch {
        window.location.href = url;
    }
}

document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-fresh-link]');
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
    event.preventDefault();
    loadFresh(link.href, { scroll: 'if-above' });
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-fresh-form]');
    if (!form) return;
    event.preventDefault();
    const params = new URLSearchParams();
    for (const [key, value] of new FormData(form)) {
        if (String(value).trim() !== '') params.set(key, value);
    }
    // Keep the chosen page size when searching from the hero.
    const perPage = new URL(window.location.href).searchParams.get('per_page');
    if (perPage && !params.has('per_page')) params.set('per_page', perPage);
    const query = params.toString();
    loadFresh(form.action.split('#')[0] + (query ? '?' + query : '') + '#fresh', { scroll: true });
});

/*
 * F6 cart: "Add to cart" and "Remove" forms update in place. The server answers
 * "X-Fragment: cart" requests with elements carrying id + data-swap; each replaces
 * the element with the same id. A network failure falls back to a normal submit.
 */
// One cart request at a time, so responses can never arrive out of order and show a stale total.
let cartQueue = Promise.resolve();

function announce(message) {
    const live = document.getElementById('cart-live');
    if (!live) return;
    live.textContent = '';
    requestAnimationFrame(() => { live.textContent = message; });
}

function swapFragments(doc) {
    doc.body.querySelectorAll('[data-swap][id]').forEach((fresh) => {
        const current = document.getElementById(fresh.id);
        if (current) current.replaceWith(fresh);
        fresh.classList.add('is-swapped'); // lets CSS play "just changed" animations only after an in-place update

        if (fresh.id === 'cart-count') {
            // Phone copies of the badge mirror the desktop one, and every badge pops.
            document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                if (badge !== fresh) {
                    badge.innerHTML = fresh.innerHTML;
                    badge.className = fresh.className;
                }
                badge.classList.remove('anim-pop');
                void badge.offsetWidth; // restart the animation
                badge.classList.add('anim-pop');
            });
        }

        if (fresh.id === 'cart-board') {
            fresh.querySelector('.cart-total')?.classList.add('is-updated');
        }
    });
}

function resetCartForm(form, row) {
    row?.classList.remove('is-leaving');
    form.dispatchEvent(new CustomEvent('cart-done'));
}

function showCartError(form, message) {
    form.parentElement?.querySelector('[data-inline-error]')?.remove();
    const note = document.createElement('p');
    note.dataset.inlineError = '';
    note.setAttribute('role', 'alert');
    note.className = 'anim-nudge text-sm font-semibold text-danger';
    note.textContent = message;
    form.after(note);
}

// Keep keyboard focus where the student was: the new button, or the next Remove button.
function restoreCartFocus(containerId, rowIndex) {
    let target = null;
    if (containerId) {
        target = document.getElementById(containerId)?.querySelector('a, button');
    } else if (rowIndex >= 0) {
        const removes = document.querySelectorAll('#cart-board .cart-row button[type="submit"]');
        target = removes[Math.min(rowIndex, removes.length - 1)] ?? document.querySelector('#cart-board a');
    }
    target?.focus({ preventScroll: true });
}

async function sendCartForm(form) {
    const containerId = form.closest('[id^="add-to-cart-"]')?.id ?? null;
    const row = form.closest('.cart-row');
    const rowIndex = row ? [...document.querySelectorAll('#cart-board .cart-row')].indexOf(row) : -1;

    let response;
    try {
        response = await fetch(form.action, {
            method: 'POST', // _method=DELETE travels in the form data
            headers: { 'X-Fragment': 'cart', Accept: 'text/html' },
            body: new URLSearchParams(new FormData(form)), // plain form encoding: no files here, and every server parses it
        });
    } catch {
        form.submit(); // network failure: let the browser do a normal request
        return;
    }

    if (response.redirected) {
        window.location.assign(response.url);
        return;
    }
    if (response.status === 401 || response.status === 419) {
        window.location.reload(); // signed out or session expired
        return;
    }
    if (!response.ok && response.status !== 422) {
        resetCartForm(form, row);
        announce('Something went wrong. Please try again.');
        return;
    }

    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    swapFragments(doc);

    const error = doc.querySelector('[data-cart-error]')?.textContent.trim();
    if (error && form.isConnected) {
        resetCartForm(form, row);
        showCartError(form, error);
    }

    const message = doc.querySelector('[data-announce]')?.textContent.trim();
    if (message) announce(message);

    restoreCartFocus(containerId, rowIndex);
}

document.addEventListener('submit', (event) => {
    const form = event.target.closest('form[data-cart-form]');
    if (!form) return;
    event.preventDefault();

    // A removed row slides out right away; the server recalculates in order.
    form.closest('.cart-row')?.classList.add('is-leaving');
    cartQueue = cartQueue.then(() => sendCartForm(form)).catch((error) => console.error(error));
});

window.addEventListener('popstate', () => {
    if (document.getElementById('fresh')) loadFresh(window.location.href, { push: false });
});

window.Alpine = Alpine;

Alpine.data('listingForm', listingForm);
Alpine.data('chatScroll', chatScroll);

Alpine.start();

/*
 * Live updates (live.js). On the home board a new listing doesn't jump into view while someone is
 * browsing: a button counts them, and a click brings the board up to date.
 */
let newListings = 0;
startLive({
    onBoardPosted() {
        newListings += 1;
        let bar = document.getElementById('new-listings');
        if (!bar) {
            bar = document.createElement('div');
            bar.id = 'new-listings';
            bar.className = 'pointer-events-none fixed inset-x-0 top-24 z-40 flex justify-center px-4';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'anim-pop pointer-events-auto btn-paint btn-marigold !min-h-10 !py-2 shadow-[0_14px_32px_-14px_rgb(22_18_15/0.5)]';
            button.addEventListener('click', () => {
                bar.remove();
                newListings = 0;
                loadFresh(window.location.href.split('#')[0] + '#fresh', { push: false, scroll: true });
            });
            bar.append(button);
            document.body.append(bar);
        }
        bar.firstElementChild.textContent = `${newListings} new ${newListings === 1 ? 'listing' : 'listings'} · Show`;
    },
});

/*
 * Navbar scroll-progress path: a line 5px below the painted navbar stripe that
 * follows it down and around the logo tab's S-curves (same arcs as the
 * .hood-shoulder SVGs: radius 20.68 +/- 5, over 36px, 21px drop).
 */
function layoutHoodProgress() {
    const path = document.querySelector('.hood-progress-path');
    const header = path?.closest('header');
    const tab = header?.querySelector('.hood-tab');
    if (!path || !tab) return;

    const h = header.getBoundingClientRect();
    const t = tab.getBoundingClientRect();
    const width = h.width;
    const xs = t.left - h.left - 42;   // left curve starts
    const xr = t.right - h.left + 6;   // right curve starts
    const top = h.height + 2;            // tape centre: flush under the navbar stripe (5.5px below its centre)
    const low = top + 21;
    const f = (n) => n.toFixed(2);

    const d = [
        `M0 ${f(top)}`, `H${f(xs)}`,
        `A15.18 15.18 0 0 1 ${f(xs + 13.21)} ${f(top + 7.71)}`,
        `A26.18 26.18 0 0 0 ${f(xs + 36)} ${f(low)}`,
        `H${f(xr)}`,
        `A26.18 26.18 0 0 0 ${f(xr + 22.79)} ${f(top + 7.71)}`,
        `A15.18 15.18 0 0 1 ${f(xr + 36)} ${f(top)}`,
        `H${f(width)}`,
    ].join(' ');
    // The same path draws the tape (black base + yellow stripes) and the mask that reveals it with scroll.
    header.querySelectorAll('.hood-progress path').forEach((p) => p.setAttribute('d', d));
}

document.addEventListener('DOMContentLoaded', () => {
    layoutHoodProgress();
    const header = document.querySelector('.hood-progress')?.closest('header');
    if (header && 'ResizeObserver' in window) new ResizeObserver(layoutHoodProgress).observe(header);
    document.fonts?.ready.then(layoutHoodProgress);
});


