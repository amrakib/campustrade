/*
 * Live updates over Reverb (Echo). Pages mark regions with an id and data-live="topic topic …"; when a nudge
 * names one of their topics, the page is fetched again and only those regions are swapped in (Alpine starts
 * the new markup by itself). A region someone is typing in is left alone; a note offers a reload instead.
 * - Public "listings.{id}": the listing (or its questions) changed. Anyone viewing it listens, guests too.
 * - Public "board": a new listing was posted (the home board shows a "Show" button).
 * - Private "App.Models.User.{id}": my topics, my navbar counts and a short message.
 * Echo loads only on pages that use it. If Reverb is down, nothing breaks: pages just stop updating live.
 */
const LISTING_TOPIC = /^(listing|questions):(\d+)$/;
const DISMISS_AFTER = 8000;

const pending = new Set();
let refreshTimer = null;

export function startLive({ onBoardPosted } = {}) {
    const userId = document.querySelector('meta[name="user-id"]')?.content;
    const listingIds = new Set(topicsOnPage().flatMap((t) => t.match(LISTING_TOPIC)?.[2] ?? []));
    const board = document.querySelector('[data-live-board]');
    if (!userId && listingIds.size === 0 && !board) return;

    import('./echo').then(() => {
        listingIds.forEach((id) => {
            window.Echo.channel(`listings.${id}`).listen('.live', (e) => refresh([`${e.part}:${id}`]));
        });
        if (board) window.Echo.channel('board').listen('.live', () => onBoardPosted?.());
        if (userId) {
            window.Echo.private(`App.Models.User.${userId}`).listen('.live', (e) => {
                updateCounts(e.counts ?? {});
                if (e.message && !isOpenChat(e.url)) toast(e.message, e.url);
                refresh(e.topics ?? []);
            });
        }
    }).catch(() => {}); // no live updates, the page still works
}

/** F16: a chat message for the thread I am reading is already on screen (the thread refreshes), so no note. */
function isOpenChat(url) {
    return Boolean(url) && url.startsWith('/messages/') && url === window.location.pathname;
}

function topicsOnPage() {
    return [...document.querySelectorAll('[data-live][id]')].flatMap((r) => r.dataset.live.split(/\s+/).filter(Boolean));
}

/** Swap the regions that show any of these topics. Several nudges close together become one fetch. */
function refresh(topics) {
    document.querySelectorAll('[data-live][id]').forEach((region) => {
        if (region.dataset.live.split(/\s+/).some((t) => topics.includes(t))) pending.add(region.id);
    });
    if (pending.size === 0) return;
    clearTimeout(refreshTimer);
    refreshTimer = setTimeout(swapPending, 300);
}

async function swapPending() {
    const ids = [...pending];
    pending.clear();

    let doc;
    try {
        const response = await fetch(window.location.href, { headers: { Accept: 'text/html' } });
        if (!response.ok || response.redirected) throw new Error('changed'); // e.g. the listing was deleted
        doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    } catch {
        offerReload();
        return;
    }

    ids.forEach((id) => {
        const current = document.getElementById(id);
        const fresh = doc.getElementById(id);
        if (!current) return;
        if (!fresh || isBusy(current)) {
            offerReload();
            return;
        }
        current.replaceWith(fresh);
    });
}

/** Someone is typing here, or changed a field: don't throw their input away. */
function isBusy(region) {
    const active = document.activeElement;
    if (active && region.contains(active) && active.matches('input, textarea, select')) return true;

    return [...region.querySelectorAll('input:not([type="hidden"]), textarea, select')].some((field) => {
        if (field.tagName === 'SELECT') return [...field.options].some((o) => o.selected !== o.defaultSelected);
        if (field.type === 'checkbox' || field.type === 'radio') return field.checked !== field.defaultChecked;
        return field.value !== field.defaultValue;
    });
}

/** Navbar bubbles (partials/nav-badge) and the cart count follow the server's counts. */
function updateCounts(counts) {
    // Phones: the menu button's dot stands in for the Messages and Notifications badges inside the menu.
    if ('messages' in counts || 'notifications' in counts) {
        const waiting = (counts.messages ?? 0) + (counts.notifications ?? 0) > 0;
        document.querySelectorAll('[data-menu-dot]').forEach((dot) => { dot.hidden = !waiting; });
    }

    Object.entries(counts).forEach(([key, count]) => {
        if (key === 'cart') {
            document.querySelectorAll('[data-cart-count]').forEach((badge) => {
                badge.firstChild.textContent = count;
                badge.querySelector('.sr-only').textContent = ` ${count === 1 ? 'item' : 'items'} in cart`;
                badge.classList.toggle('hidden', count < 1);
            });
            return;
        }

        document.querySelectorAll(`[data-live-badge="${key}"]`).forEach((badge) => {
            const bubble = badge.firstElementChild;
            const grew = count > Number(bubble.textContent);
            const [one, many] = badge.dataset.label.split('|');

            bubble.textContent = count;
            badge.lastElementChild.textContent = count > 0 ? `, ${count} ${count === 1 ? one : many}` : '';
            badge.hidden = count < 1;
            if (grew) {
                bubble.classList.remove('anim-pop');
                void bubble.offsetWidth; // restart the animation
                bubble.classList.add('anim-pop');
            }
        });
    });
}

function toast(message, url) {
    const box = document.getElementById('live-toasts');
    if (!box) return;

    const note = document.createElement('div');
    note.className = 'anim-pop pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-[var(--radius-control)] border-2 border-ink bg-plate px-4 py-3 text-sm shadow-[0_14px_32px_-14px_rgb(22_18_15/0.5)]';

    const text = document.createElement('p');
    text.className = 'min-w-0 flex-1 font-semibold';
    text.textContent = message;
    note.append(text);

    if (url) {
        const link = document.createElement('a');
        link.href = url;
        link.className = 'link-paint shrink-0 font-semibold text-cobalt underline';
        link.textContent = 'View';
        note.append(link);
    }

    note.append(closeButton(note));
    box.append(note);

    let timer = setTimeout(() => note.remove(), DISMISS_AFTER);
    // Hovering or focusing it keeps it up, so it can be read and clicked.
    note.addEventListener('pointerenter', () => clearTimeout(timer));
    note.addEventListener('focusin', () => clearTimeout(timer));
    note.addEventListener('pointerleave', () => { timer = setTimeout(() => note.remove(), DISMISS_AFTER); });
}

/** One note at most: something on this page changed but couldn't be swapped in. */
function offerReload() {
    const box = document.getElementById('live-toasts');
    if (!box || box.querySelector('[data-reload-note]')) return;

    const note = document.createElement('div');
    note.dataset.reloadNote = '';
    note.className = 'anim-pop pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-[var(--radius-control)] border-2 border-ink bg-plate px-4 py-3 text-sm shadow-[0_14px_32px_-14px_rgb(22_18_15/0.5)]';

    const text = document.createElement('p');
    text.className = 'min-w-0 flex-1 font-semibold';
    text.textContent = 'This page has changed.';

    const reload = document.createElement('button');
    reload.type = 'button';
    reload.className = 'btn-paint btn-plate !min-h-8 shrink-0 !px-3 !py-1 text-sm hover:!translate-none';
    reload.textContent = 'Reload';
    reload.addEventListener('click', () => window.location.reload());

    note.append(text, reload, closeButton(note));
    box.append(note);
}

function closeButton(note) {
    const close = document.createElement('button');
    close.type = 'button';
    close.className = '-mr-1 grid size-6 shrink-0 place-items-center rounded-full text-base font-bold leading-none text-ink-soft hover:text-ink';
    close.setAttribute('aria-label', 'Dismiss');
    close.textContent = '×';
    close.addEventListener('click', () => note.remove());

    return close;
}
