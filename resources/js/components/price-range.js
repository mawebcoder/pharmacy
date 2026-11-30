import { persianDigits } from '../jalali';

/**
 * The price filter (owner, 2026-11-30): «از» and «تا» amounts in Persian digits with «٬» between thousands, and a
 * two-handle slider under them, «ارزان‌ترین» to «گران‌ترین». It starts at the cheapest and dearest price of the
 * products the other filters leave; a side at its end is no limit, so $wire gets null there. Persian, Arabic and Latin
 * digits can be typed; the caret keeps its place as the separators move. Livewire hears about a change after a pause.
 * <div x-data="priceRange({ floor: 15300, ceiling: 163000 })" wire:key="price-15300-163000"> (toman; a new key when
 * the bounds change, so it starts again from them).
 */
const toLatin = (value) => String(value)
    .replace(/[۰-۹]/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))
    .replace(/[٠-٩]/g, (digit) => '٠١٢٣٤٥٦٧٨٩'.indexOf(digit));

const digitsOf = (value) => (value === null || value === undefined ? '' : toLatin(value).replace(/\D/g, ''));

const format = (amount) => (amount === null || amount === '' ? '' : persianDigits(String(amount).replace(/\B(?=(\d{3})+(?!\d))/g, '٬')));

export default ({ floor, ceiling }) => ({
    floor,
    ceiling,
    min: floor,
    max: ceiling,
    timer: null,

    init() {
        this.sync();
    },

    destroy() {
        clearTimeout(this.timer);
    },

    /**
     * Follows $wire when the server changes the filter (a removed chip, «حذف همه»), but not while a change of the
     * shopper's own is waiting to be sent.
     */
    sync() {
        const min = this.$wire.minPrice ?? null;
        const max = this.$wire.maxPrice ?? null;

        if (this.timer !== null) {
            return;
        }

        this.min = this.clamp(min ?? this.floor);
        this.max = this.clamp(max ?? this.ceiling);
        this.$refs.min.value = format(this.min);
        this.$refs.max.value = format(this.max);
    },

    /**
     * Where an amount sits on the track, 0 to 100.
     */
    percent(amount) {
        return this.ceiling > this.floor ? ((amount - this.floor) * 100) / (this.ceiling - this.floor) : 0;
    },

    type(event, side) {
        const input = event.target;
        const digitsBeforeCaret = digitsOf(input.value.slice(0, input.selectionStart ?? input.value.length)).length;
        const digits = digitsOf(input.value).replace(/^0+(?=\d)/, '').slice(0, 12);
        input.value = format(digits);

        let caret = 0;
        for (let seen = 0; caret < input.value.length && seen < digitsBeforeCaret; caret++) {
            if (input.value[caret] !== '٬') seen++;
        }
        input.setSelectionRange(caret, caret);

        if (digits !== '') {
            this[side] = this.clamp(Number(digits));
        }

        this.send(900);
    },

    /**
     * A typed amount outside the products' prices, or past the other side, is put back in range once typing stops.
     */
    settle() {
        this.min = this.clamp(Math.min(this.min, this.max));
        this.max = this.clamp(Math.max(this.max, this.min));
        this.$refs.min.value = format(this.min);
        this.$refs.max.value = format(this.max);
    },

    slide(side, value) {
        let amount = Number(value);
        // Round thousands while dragging, except at the ends.
        if (amount !== this.floor && amount !== this.ceiling && this.ceiling - this.floor > 20000) {
            amount = Math.round(amount / 1000) * 1000;
        }

        this[side] = side === 'min' ? Math.min(amount, this.max) : Math.max(amount, this.min);
        this.$refs[side].value = format(this[side]);
        this.send(400);
    },

    send(delay) {
        clearTimeout(this.timer);
        this.timer = setTimeout(() => {
            this.settle();
            this.timer = null;
            this.$wire.set('minPrice', this.min > this.floor ? this.min : null, false);
            this.$wire.set('maxPrice', this.max < this.ceiling ? this.max : null);
        }, delay);
    },

    clamp(amount) {
        return Math.min(this.ceiling, Math.max(this.floor, amount));
    },
});
