import './bootstrap';

import Alpine from 'alpinejs';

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
    }, { threshold: 0.15, rootMargin: '0px 0px -8% 0px' });
    targets.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', revealOnScroll);

window.Alpine = Alpine;

Alpine.start();
