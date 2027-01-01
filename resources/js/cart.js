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
