import Swiper from 'swiper';
import { Autoplay, Keyboard, Navigation } from 'swiper/modules';
import 'swiper/css';

/**
 * Alpine state for Swiper sliders: the home page banners (<x-content::banners>) and the collection rows. Swiper
 * handles swiping with touch, pen and mouse in every browser, the side arrows (x-ref previous / next) and the
 * keyboard; right to left follows the page. Bullets under the banners (one per banner, owner, 2026-12-23) call goTo and
 * read active. Options are passed to Swiper, e.g.
 * x-data="slider({ rewind: true })" or x-data="slider({ slidesPerView: 2.3, breakpoints: { … } })".
 * autoplay: { delay: 5000 } moves it forward on its own (the banners; owner, 2026-11-30) until the shopper's first
 * swipe, arrow, bullet, key or hover, then never again on that page; it is off for reduced motion.
 */
export default (options = {}) => ({
    swiper: null,
    active: 0,

    init() {
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const autoplay = options.autoplay && ! reducedMotion
            ? { disableOnInteraction: true, ...options.autoplay }
            : false;

        this.swiper = new Swiper(this.$refs.slider, {
            modules: [Autoplay, Keyboard, Navigation],
            speed: reducedMotion ? 0 : 400,
            grabCursor: true,
            watchOverflow: true,
            // Let the press through: wire:navigate opens links on mousedown + mouseup, which Swiper would cancel.
            touchStartPreventDefault: false,
            keyboard: { enabled: true, onlyInViewport: true },
            navigation: { prevEl: this.$refs.previous, nextEl: this.$refs.next },
            ...options,
            autoplay,
        });

        this.swiper.on('slideChange', () => {
            this.active = this.swiper.realIndex;
        });

        if (autoplay) {
            const stop = () => this.swiper.autoplay.stop();
            ['sliderFirstMove', 'navigationNext', 'navigationPrev', 'keyPress'].forEach((event) => this.swiper.on(event, stop));
            this.$el.addEventListener('mouseenter', stop, { once: true });
        }
    },

    goTo(index) {
        this.swiper.autoplay?.stop();
        this.swiper.slideTo(index);
    },

    destroy() {
        this.swiper?.destroy();
    },
});
