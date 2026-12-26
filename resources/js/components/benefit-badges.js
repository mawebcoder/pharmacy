// «کاربرد» badges on a product card (owner, 2026-12-25). Shows as many badges as fit on the row, the rest behind a «…»
// badge, and all of them in a tooltip on hover (mouse) or on a tap (phones). The tooltip never lingers: one opened by
// hover closes when the mouse leaves; any closes on a scroll, on a tap on it or on the badges again, and on Escape. A tap
// elsewhere while a tapped-open tooltip shows only closes it: that press never reaches a link or button, so it does not
// open another product by surprise. The card clips what overflows it, so the tooltip takes at most the room above the
// badges and its list scrolls inside.
const ELLIPSIS_WIDTH = 28;
const HOVER_TAP_GAP_MS = 400;
const SWALLOW_MS = 700;
const TIP_GAP = 12;

export default () => ({
    truncated: false,
    open: false,
    maxHeight: null,
    hoveredAt: 0,
    openedByHover: false,
    stopGuarding: null,
    init() {
        this.measure();
        this.$watch('open', (open) => {
            if (open) {
                this.place();
            } else if (this.stopGuarding) {
                this.stopGuarding();
            }
        });
    },
    destroy() {
        this.stopGuarding?.();
    },
    measure() {
        const row = this.$refs.row;
        const badges = [...row.querySelectorAll('[data-benefit]')];
        badges.forEach((badge) => (badge.hidden = false));
        this.truncated = row.scrollWidth > row.clientWidth;
        if (!this.truncated) {
            return;
        }

        // Hide every badge from the first that does not leave room for «…», so they never skip one.
        const rtl = getComputedStyle(row).direction === 'rtl';
        const box = row.getBoundingClientRect();
        const fits = badges.map((badge) => {
            const rect = badge.getBoundingClientRect();
            return rtl ? rect.left >= box.left + ELLIPSIS_WIDTH : rect.right <= box.right - ELLIPSIS_WIDTH;
        });
        const firstHidden = Math.max(1, fits.indexOf(false));
        badges.forEach((badge, index) => (badge.hidden = index >= firstHidden));
    },
    place() {
        const card = this.$root.closest('.overflow-hidden');
        this.maxHeight = card ? `${this.$root.getBoundingClientRect().top - card.getBoundingClientRect().top - TIP_GAP}px` : null;
    },
    hover(event) {
        if (event.pointerType === 'mouse' && this.truncated) {
            this.open = true;
            this.openedByHover = true;
            this.hoveredAt = Date.now();
        }
    },
    leave(event) {
        if (event.pointerType === 'mouse' && this.openedByHover) {
            this.open = false;
        }
    },
    tap(event) {
        if (!this.truncated) {
            return;
        }
        event.preventDefault();
        // A click right after the hover that opened it is the same gesture: keep it open, as a hover tooltip.
        if (this.open && this.openedByHover && Date.now() - this.hoveredAt < HOVER_TAP_GAP_MS) {
            return;
        }
        this.open = !this.open;
        if (this.open) {
            this.openedByHover = false;
            this.guardOutsidePresses();
        }
    },
    close() {
        this.open = false;
    },
    // While open, the next press outside the badges only closes the tooltip: its pointerdown, mousedown, mouseup and
    // click are stopped before the page sees them (wire:navigate opens a link on mousedown and mouseup, not on click).
    guardOutsidePresses() {
        if (this.stopGuarding) {
            return;
        }

        let swallowing = false;
        let timer = null;
        const outside = (event) => !this.$root.contains(event.target);
        const block = (event) => {
            if (swallowing && outside(event)) {
                event.preventDefault();
                event.stopPropagation();
                if (event.type === 'click') {
                    stop();
                }
            }
        };
        const press = (event) => {
            if (!outside(event)) {
                return;
            }
            swallowing = true;
            event.stopPropagation();
            timer = setTimeout(stop, SWALLOW_MS);
            this.open = false;
        };
        const types = ['mousedown', 'mouseup', 'click'];
        const stop = () => {
            clearTimeout(timer);
            window.removeEventListener('pointerdown', press, true);
            types.forEach((type) => window.removeEventListener(type, block, true));
            this.stopGuarding = null;
        };

        window.addEventListener('pointerdown', press, true);
        types.forEach((type) => window.addEventListener(type, block, true));
        this.stopGuarding = () => {
            if (!swallowing) {
                stop();
            }
        };
    },
});
