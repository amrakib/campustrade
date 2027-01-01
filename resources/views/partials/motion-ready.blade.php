{{--
    Entrance animations wait (paused on their first frame, see resources/css/motion.css) until the page is really on screen:
    its first frame painted and, when arriving through a page-to-page transition, that transition started.
    Otherwise the browser runs them while it is still busy loading and you only see their end.
--}}
<script>
    (() => {
        const root = document.documentElement;
        root.classList.add('js');
        let started = false;
        // Two painted frames later, so the browser is drawing again and no frame of the entrance is lost.
        const start = () => { if (! started) { started = true; requestAnimationFrame(() => requestAnimationFrame(() => root.classList.add('ready'))); } };
        const whenShown = (transition) => (transition ? transition.ready.catch(() => {}) : Promise.resolve()).then(start);
        if ('onpagereveal' in window) {
            addEventListener('pagereveal', (event) => whenShown(event.viewTransition), { once: true });
        } else {
            addEventListener('DOMContentLoaded', () => whenShown(), { once: true });
        }
        setTimeout(start, 600); // never keep the page waiting long
    })();
</script>
