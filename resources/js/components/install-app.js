/**
 * «نصب اپلیکیشن» (installable app, owner, 2026-12-02): registers the service worker and offers to install the shop.
 * Chrome, Edge and Android fire beforeinstallprompt, which this keeps to show the browser's own install dialog from
 * the banner; iPhones and iPads have no such event, so they get a short «Add to Home Screen» hint instead. Closing the
 * banner hides it for 30 days (localStorage, guarded), and it never shows inside the installed app.
 * `available` drives the «نصب اپلیکیشن» buttons in the menu and the footer (owner, 2026-12-03): they ask at any time,
 * even after the banner was closed, through ask().
 */
const KEY = 'install-app-dismissed-at';
const QUIET_DAYS = 30;
const IOS_HINT_DELAY = 4000;

let deferredPrompt = null;

const store = () => window.Alpine?.store('installApp');

const isInstalled = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

const isAppleMobile = () => /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

const wasDismissed = () => {
    try {
        return Date.now() - Number(localStorage.getItem(KEY) ?? 0) < QUIET_DAYS * 864e5;
    } catch {
        return false;
    }
};

const rememberDismissal = () => {
    try {
        localStorage.setItem(KEY, String(Date.now()));
    } catch {
        // Storage blocked: the banner comes back on the next page.
    }
};

/** Listens before Alpine starts, as Chrome can fire beforeinstallprompt early. */
export const listenForInstall = () => {
    const serviceWorker = document.querySelector('meta[name="service-worker"]')?.content;

    if (serviceWorker && 'serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register(serviceWorker, { scope: '/' }).catch(() => {}));
    }

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        store()?.offer();
        store() && (store().available = true);
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        store()?.hide();
        store() && (store().available = false);
    });
};

export default {
    visible: false,
    ios: false,
    available: false,

    init() {
        this.available = deferredPrompt !== null || (isAppleMobile() && ! isInstalled());

        if (deferredPrompt) {
            this.offer();
        } else if (isAppleMobile() && ! isInstalled() && ! wasDismissed()) {
            setTimeout(() => {
                this.ios = true;
                this.visible = true;
            }, IOS_HINT_DELAY);
        }
    },

    offer() {
        if (isInstalled() || wasDismissed()) {
            return;
        }

        this.ios = false;
        this.visible = true;
    },

    /** From the menu and footer buttons: the browser's install dialog, or the iPhone hint, whatever was closed before. */
    ask() {
        if (deferredPrompt) {
            this.install();
        } else if (isAppleMobile() && ! isInstalled()) {
            this.ios = true;
            this.visible = true;
        }
    },

    async install() {
        if (! deferredPrompt) {
            return;
        }

        this.visible = false;
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        // A prompt can be shown once; Chrome fires beforeinstallprompt again when it may ask again.
        deferredPrompt = null;
        this.available = false;

        if (outcome !== 'accepted') {
            rememberDismissal();
        }
    },

    dismiss() {
        this.visible = false;
        rememberDismissal();
    },

    hide() {
        this.visible = false;
    },
};
