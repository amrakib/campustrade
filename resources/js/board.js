import { revealOnScroll } from './reveal';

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

window.addEventListener('popstate', () => {
    if (document.getElementById('fresh')) loadFresh(window.location.href, { push: false });
});

/*
 * A new listing (live.js tells us) doesn't jump into view while someone is browsing:
 * a button counts them, and a click brings the board up to date.
 */
let newListings = 0;
export function onBoardPosted() {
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
}
