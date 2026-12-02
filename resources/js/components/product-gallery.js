import Swiper from 'swiper';
import { Keyboard } from 'swiper/modules';
import 'swiper/css';

const persianDigits = (value) => String(value).replace(/\d/g, (digit) => '۰۱۲۳۴۵۶۷۸۹'[digit]);

/**
 * Alpine state for the product page gallery (roadmap B9.5): a Swiper of the photos (swipe on touch, arrows on the
 * keyboard; right to left follows the page), thumbnails and dots that pick a photo, a «۱ / ۳» counter, hover zoom
 * on desktop and, on phones and tablets, a full-screen view that zooms on tap and changes photo on a sideways swipe
 * (owner, 2026-11-29; desktop has hover zoom only, a click opens nothing: owner, 2026-12-02).
 * <div x-data="productGallery(3)"> with x-ref="slider".
 */
export default (count = 0) => ({
    swiper: null,
    count,
    active: 0,
    fullscreen: false,
    zoomed: false,
    touch: null,

    init() {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        this.swiper = new Swiper(this.$refs.slider, {
            modules: [Keyboard],
            speed: reducedMotion ? 0 : 300,
            watchOverflow: true,
            touchStartPreventDefault: false,
            keyboard: { enabled: true, onlyInViewport: true },
            on: { slideChange: (swiper) => (this.active = swiper.activeIndex) },
        });
    },

    destroy() {
        this.swiper?.destroy();
    },

    show(index) {
        this.active = index;
        this.swiper?.slideTo(index);
    },

    step(by) {
        this.zoomed = false;
        this.show((this.active + by + this.count) % this.count);
    },

    counter() {
        return `${persianDigits(this.active + 1)} / ${persianDigits(this.count)}`;
    },

    /**
     * The page behind stops scrolling through x-trap.noscroll on the full-screen view. Locking it here as well broke
     * scrolling after closing: the trap saved this "hidden" as the page's own value and put it back on release.
     */
    open() {
        if (this.hoverZoom()) {
            return;
        }

        this.zoomed = false;
        this.fullscreen = true;
    },

    close() {
        this.fullscreen = false;
        this.$refs.slider?.focus();
    },

    /** Desktop: a pointer that hovers on a wide screen. */
    hoverZoom() {
        return window.matchMedia('(hover: hover) and (min-width: 1280px)').matches;
    },

    /** Hover zoom on desktop: the photo doubles around the cursor. */
    lens(event) {
        if (!this.hoverZoom()) {
            return;
        }

        const image = event.currentTarget.querySelector('img');
        const box = event.currentTarget.getBoundingClientRect();

        if (image) {
            image.style.transformOrigin = `${((event.clientX - box.left) / box.width) * 100}% ${((event.clientY - box.top) / box.height) * 100}%`;
            image.style.transform = 'scale(2)';
        }
    },

    unlens(event) {
        const image = event.currentTarget.querySelector('img');

        if (image) {
            image.style.transform = '';
        }
    },

    swipeStart(event) {
        const point = event.changedTouches[0];
        this.touch = { x: point.clientX, y: point.clientY };
    },

    /**
     * Full-screen view: a sideways swipe of at least 50 px, more across than down, shows the next or previous photo.
     * Right to left like the gallery: the next photo comes in from the left, so a swipe to the right shows it.
     */
    swipeEnd(event) {
        if (!this.touch || this.count < 2) {
            this.touch = null;

            return;
        }

        const point = event.changedTouches[0];
        const across = point.clientX - this.touch.x;
        const down = point.clientY - this.touch.y;
        this.touch = null;

        if (Math.abs(across) >= 50 && Math.abs(across) > Math.abs(down) * 1.5) {
            this.step(across > 0 ? 1 : -1);
        }
    },

    /** Full-screen view: a tap zooms in around the tap point, another tap zooms out. */
    toggleZoom(event) {
        const box = event.currentTarget.getBoundingClientRect();
        event.currentTarget.style.transformOrigin = `${((event.clientX - box.left) / box.width) * 100}% ${((event.clientY - box.top) / box.height) * 100}%`;
        this.zoomed = !this.zoomed;
    },
});
