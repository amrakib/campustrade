/*
 * F1 listing form (post and edit): fields per type, photos, framing and a live card preview.
 *
 * Photos: the seller adds up to `max`, drags them (or uses Earlier / Later / Make cover) into
 * order (the first is the cover), and frames each one by dragging it inside a card-shaped frame
 * (arrow keys work too). The order and framing travel as layout[i][ref|x|y]: "e{id}" for a kept
 * photo, "n{i}" for the i-th file in the file input, whose files are kept in the same order.
 * Large photos are shrunk to 1600px JPEG in the browser so five fit PHP's upload limits.
 *
 * Without JavaScript the plain file input and remove checkboxes still work, and the server keeps
 * the upload order with every photo centred.
 */
const MAX_EDGE = 1600;
const QUALITY = 0.85;
const SMALL_ENOUGH = 1.5 * 1024 * 1024;
const NUDGE = 5;

export default function listingForm({
    type = 'sale',
    max = 5,
    photos = [],
    removed = [],
    fields = {},
    categories = {},
    conditions = {},
    seller = '',
} = {}) {
    let nextKey = 0;

    return {
        type,
        max,
        fields,
        categories,
        conditions,
        seller,
        items: photos.map((p) => ({ key: `e${p.id}`, kind: 'e', id: p.id, url: p.url, x: p.x, y: p.y, z: p.z })),
        removedIds: [...removed], // carried over when the form comes back with errors
        active: 0,
        dragFrom: null,
        dragOver: null,
        panning: null,
        preparing: false,
        submitting: false,
        photoError: '',

        get slots() {
            return Math.max(0, this.max - this.items.length);
        },

        get current() {
            return this.items[this.active] ?? null;
        },

        /* ---- Live preview ---------------------------------------------------- */

        get previewAmount() {
            const amount = this.type === 'rent' ? this.fields.daily_rate : this.fields.price;
            return 'Tk ' + (String(amount ?? '').replace(/\.$/, '') || '0');
        },

        get previewUnit() {
            return { rent: '/ day', service: '/ session' }[this.type] ?? '';
        },

        get previewDeposit() {
            return 'Tk ' + (String(this.fields.deposit_amount ?? '').replace(/\.$/, '') || '0');
        },

        /** Mirrors ListingImage::cropStyle(): the chosen point stays put, the zoom scales around it. */
        cropStyle(item) {
            if (!item) return '';
            const at = `${item.x}% ${item.y}%`;
            return item.z > 100
                ? `object-position: ${at}; transform: scale(${item.z / 100}); transform-origin: ${at}`
                : `object-position: ${at}`;
        },

        /* ---- Adding and removing photos -------------------------------------- */

        async addPhotos(event) {
            const chosen = Array.from(event.target.files);
            this.photoError = '';
            if (chosen.length === 0) {
                this.syncInput();
                return;
            }
            if (chosen.length > this.slots) {
                this.photoError = this.slots === 0
                    ? `A listing can have up to ${this.max} photos. Remove one to add another.`
                    : `Only ${this.slots} more ${this.slots === 1 ? 'photo fits' : 'photos fit'}, so the first ${this.slots} were added.`;
            }

            this.preparing = true;
            try {
                for (const file of chosen.slice(0, this.slots)) {
                    const photo = await shrink(file);
                    this.items.push({ key: `n${nextKey++}`, kind: 'n', file: photo, url: URL.createObjectURL(photo), x: 50, y: 50, z: 100 });
                }
                if (this.items.length === chosen.length) this.active = 0; // first photos: start on the cover
            } finally {
                this.preparing = false;
                this.syncInput();
            }
        },

        removeAt(index) {
            const [item] = this.items.splice(index, 1);
            if (item.kind === 'e') this.removedIds.push(item.id);
            else URL.revokeObjectURL(item.url);
            this.active = Math.max(0, Math.min(this.active, this.items.length - 1));
            this.photoError = '';
            this.syncInput();
        },

        /** Check in the browser first: a form the server refuses comes back without its new photos. */
        send(event) {
            if (this.items.length === 0) {
                event.preventDefault();
                this.photoError = 'Add at least one photo.';
                this.$refs.photoInput.scrollIntoView({ block: 'center' });
            } else if (!event.target.checkValidity()) {
                event.preventDefault();
                event.target.reportValidity();
            } else {
                this.submitting = true;
            }
        },

        /* ---- Order ----------------------------------------------------------- */

        move(from, to) {
            if (to < 0 || to >= this.items.length || from === to) return;
            const [item] = this.items.splice(from, 1);
            this.items.splice(to, 0, item);
            this.active = to;
            this.syncInput();
        },

        dropOn(index) {
            if (this.dragFrom !== null) this.move(this.dragFrom, index);
            this.dragFrom = null;
            this.dragOver = null;
        },

        /** The reference the server knows a photo by: "e{id}" kept, "n{i}" the i-th new file. */
        ref(item) {
            if (item.kind === 'e') return `e${item.id}`;
            return `n${this.items.filter((i) => i.kind === 'n').indexOf(item)}`;
        },

        /** The file input submits exactly the new photos, in the order shown. */
        syncInput() {
            const files = new DataTransfer();
            this.items.filter((i) => i.kind === 'n').forEach((i) => files.items.add(i.file));
            this.$refs.photoInput.files = files.files;
        },

        /* ---- Framing ---------------------------------------------------------- */

        startPan(event) {
            const img = this.$refs.frameImg;
            if (!this.current || !img?.naturalWidth) return;
            const frame = this.$refs.frame.getBoundingClientRect();
            const fit = Math.max(frame.width / img.naturalWidth, frame.height / img.naturalHeight) * (this.current.z / 100);
            this.panning = {
                pointer: event.pointerId,
                startX: event.clientX,
                startY: event.clientY,
                x: this.current.x,
                y: this.current.y,
                // How far the (zoomed) photo overflows the frame; an axis that fits exactly can't move.
                spareX: img.naturalWidth * fit - frame.width,
                spareY: img.naturalHeight * fit - frame.height,
            };
            this.$refs.frame.setPointerCapture(event.pointerId);
        },

        pan(event) {
            const p = this.panning;
            if (!p || event.pointerId !== p.pointer) return;
            // Dragging the photo right shows more of its left side, so the percentage goes down.
            if (p.spareX > 0.5) this.current.x = clamp(Math.round(p.x - ((event.clientX - p.startX) / p.spareX) * 100));
            if (p.spareY > 0.5) this.current.y = clamp(Math.round(p.y - ((event.clientY - p.startY) / p.spareY) * 100));
        },

        endPan() {
            this.panning = null;
        },

        /** Arrow keys move the photo like a drag would. */
        nudge(dx, dy) {
            if (!this.current) return;
            this.current.x = clamp(this.current.x - dx * NUDGE);
            this.current.y = clamp(this.current.y - dy * NUDGE);
        },

        centre() {
            if (!this.current) return;
            Object.assign(this.current, { x: 50, y: 50, z: 100 });
        },

        /** The ‹ › arrows on the preview card step through the photos (wrapping round). */
        step(by) {
            if (this.items.length) this.active = (this.active + by + this.items.length) % this.items.length;
        },

        /* ---- Amounts ------------------------------------------------------------ */

        /** Put thousands commas in as the seller types, keeping the caret after the same digit. */
        formatMoney(input) {
            const before = input.value.slice(0, input.selectionStart ?? input.value.length).replace(/[^\d.]/g, '').length;
            const formatted = formatAmount(input.value);
            input.value = formatted;

            if (document.activeElement === input) {
                let caret = 0;
                for (let seen = 0; caret < formatted.length && seen < before; caret++) {
                    if (/[\d.]/.test(formatted[caret])) seen++;
                }
                input.setSelectionRange(caret, caret);
            }

            return formatted;
        },
    };
}

/** "1200.5" → "1,200.5": digits and one decimal point (two decimals at most), grouped by thousands. */
export function formatAmount(raw) {
    const clean = String(raw ?? '').replace(/[^\d.]/g, '');
    const dot = clean.indexOf('.');
    const whole = (dot === -1 ? clean : clean.slice(0, dot)).replace(/^0+(?=\d)/, '');
    const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    if (dot === -1) return grouped;

    return `${grouped || '0'}.${clean.slice(dot + 1).replace(/\./g, '').slice(0, 2)}`;
}

function clamp(value) {
    return Math.min(100, Math.max(0, value));
}

/** A smaller JPEG copy of a large photo; anything else (or any failure) is sent as it is. */
async function shrink(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;

    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size <= SMALL_ENOUGH) {
            bitmap.close();
            return file;
        }

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#ffffff'; // transparent PNG areas become white, not black
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close();

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', QUALITY));
        if (!blob) return file;

        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
    } catch {
        return file;
    }
}
