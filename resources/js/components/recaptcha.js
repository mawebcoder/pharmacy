/**
 * $recaptcha('login'): a fresh reCAPTCHA v3 token for that form action (owner, 2026-11-30), or '' when reCAPTCHA is
 * off (no <meta name="recaptcha-site-key">) or Google's script cannot load or answer within 5 seconds, which happens
 * in Iran; the server then lets a few forms an hour through without a token (App\Modules\Shared\Support\Recaptcha).
 * $recaptcha.load() fetches the script early, so Google sees the visit before the form is sent.
 * <form x-init="$recaptcha.load()" x-on:submit.prevent="$wire.recaptchaToken = await $recaptcha('login'); $wire.sendCode()">
 */
const TIMEOUT_MS = 5000;

let loading = null;

function meta(name) {
    return document.querySelector(`meta[name="${name}"]`)?.content ?? '';
}

function load() {
    const siteKey = meta('recaptcha-site-key');

    if (! siteKey) {
        return Promise.resolve(false);
    }

    if (window.grecaptcha?.execute) {
        return Promise.resolve(true);
    }

    loading ??= new Promise((resolve) => {
        const script = document.createElement('script');
        script.src = `${meta('recaptcha-script')}?render=${encodeURIComponent(siteKey)}`;
        script.async = true;
        script.onload = () => resolve(true);
        script.onerror = () => {
            // Try again on the next form.
            loading = null;
            script.remove();
            resolve(false);
        };
        document.head.appendChild(script);
    });

    return loading;
}

function execute(siteKey, action) {
    return new Promise((resolve) => {
        window.grecaptcha.ready(() => window.grecaptcha.execute(siteKey, { action }).then(resolve, () => resolve('')));
    });
}

export default function recaptchaToken(action) {
    const siteKey = meta('recaptcha-site-key');

    if (! siteKey) {
        return Promise.resolve('');
    }

    const token = load().then((loaded) => (loaded ? execute(siteKey, action) : ''));
    const timeout = new Promise((resolve) => setTimeout(() => resolve(''), TIMEOUT_MS));

    return Promise.race([token, timeout]).catch(() => '');
}

recaptchaToken.load = load;
