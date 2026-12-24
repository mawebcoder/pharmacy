// «پرداخت» buttons: one press only. The button stays disabled from the click until the browser leaves for the
// gateway, since Livewire's own loading state ends with the response, before the redirect lands. The component's
// `pay` returns true when it redirects; anything else (a refusal, a validation error, a failed request) frees the
// button again. A page restored from the back/forward cache (back from the gateway) frees it too.
export default () => ({
    paying: false,
    restore: null,
    init() {
        this.restore = (event) => {
            if (event.persisted) {
                this.paying = false;
            }
        };
        window.addEventListener('pageshow', this.restore);
    },
    destroy() {
        window.removeEventListener('pageshow', this.restore);
    },
    async pay(...args) {
        if (this.paying) {
            return;
        }

        this.paying = true;

        try {
            this.paying = (await this.$wire.pay(...args)) === true;
        } catch {
            this.paying = false;
        }
    },
});
