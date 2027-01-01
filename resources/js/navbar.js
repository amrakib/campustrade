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
