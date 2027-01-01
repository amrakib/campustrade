/*
 * Scroll reveals: mark [data-reveal] / [data-reveal-list] as revealed once
 * they enter the viewport (CSS plays the motion). Without IntersectionObserver
 * everything is revealed at once, so content is never stuck hidden.
 */
export function revealOnScroll() {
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
