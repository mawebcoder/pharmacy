/**
 * Brings a cart or checkout message into view (owner, 2026-12-24): put x-reveal-alert on the alert. When it appears
 * (a Livewire render added it) or a `reveal-alert` window event fires (the same message again, or a tap on a blocked
 * button), the page scrolls smoothly so the alert sits just under the sticky header. An alert already fully in view
 * stays put.
 */
const GAP_PX = 12;

export default function revealAlert(el, _directive, { cleanup }) {
    const reveal = () => {
        const headerHeight = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-height')) || 0;
        const offset = headerHeight + GAP_PX;
        const rect = el.getBoundingClientRect();

        if (rect.top >= offset && rect.bottom <= window.innerHeight) {
            return;
        }

        const smooth = ! window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: rect.top + window.scrollY - offset, behavior: smooth ? 'smooth' : 'auto' });
    };

    // After the morph has laid the page out.
    requestAnimationFrame(reveal);
    window.addEventListener('reveal-alert', reveal);

    cleanup(() => window.removeEventListener('reveal-alert', reveal));
}
