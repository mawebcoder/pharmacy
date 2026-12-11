/**
 * The storefront's side of Google Tag Manager (owner, 2026-12-11). Livewire components (SendsAnalyticsEvents) and
 * Alpine clicks dispatch an `analytics` browser event with { name, params }; this pushes it to GTM's dataLayer, where
 * the container's GA4 tags send it on. E-commerce events go in GA4's shape: the previous `ecommerce` object cleared
 * first, then { event, ecommerce: params }; other events as { event, ...params }.
 */
const ECOMMERCE_EVENTS = [
    'view_item_list', 'select_item', 'view_item', 'add_to_cart', 'remove_from_cart', 'view_cart', 'add_to_wishlist',
    'begin_checkout', 'add_shipping_info', 'add_payment_info', 'purchase',
];

export function pushAnalyticsEvent({ name, params = {} } = {}) {
    if (! name) {
        return;
    }

    window.dataLayer = window.dataLayer || [];

    if (ECOMMERCE_EVENTS.includes(name)) {
        window.dataLayer.push({ ecommerce: null });
        window.dataLayer.push({ event: name, ecommerce: params });

        return;
    }

    window.dataLayer.push({ event: name, ...params });
}

export function listenForAnalytics() {
    window.addEventListener('analytics', (event) => pushAnalyticsEvent(event.detail ?? {}));
}
