/* Painted picker (resources/views/components/paint-select.blade.php): category, condition, sort. */
export default (options, initial, autosubmit = true) => ({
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
});
