/*
 * F2 price slider: two thumbs over one track, kept in step with the Tk boxes.
 * An empty box means "no limit", so a full-range price never lands in the URL.
 */
export default (ceiling, min, max) => ({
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
});
