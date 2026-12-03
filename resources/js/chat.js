/*
 * F16 chat: keep the thread scrolled to the newest message. When a live update swaps new messages in
 * (live.js), follow them, unless the student scrolled up to read older ones.
 */
export default () => ({
    init() {
        const box = this.$refs.scroller;
        let stick = true;

        const toBottom = () => {
            box.scrollTop = box.scrollHeight;
        };

        box.addEventListener('scroll', () => {
            stick = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
        }, { passive: true });

        new MutationObserver(() => {
            if (stick) toBottom();
        }).observe(box, { childList: true, subtree: true });

        toBottom();
    },
});
