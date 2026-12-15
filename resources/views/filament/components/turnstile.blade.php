<div
    wire:ignore
    x-data="{
        widgetId: null,
        renderWidget() {
            if (!window.turnstile || this.widgetId !== null) return;
            this.widgetId = window.turnstile.render(this.$refs.container, {
                sitekey: @js($siteKey),
                action: 'admin_login',
                callback: (token) => { $wire.set('turnstileToken', token); },
                'expired-callback': () => { $wire.set('turnstileToken', ''); },
                'error-callback': () => { $wire.set('turnstileToken', ''); },
            });
        },
        init() {
            if (window.turnstile) {
                this.renderWidget();
            } else {
                const script = document.createElement('script');
                script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                script.async = true;
                script.defer = true;
                script.onload = () => this.renderWidget();
                document.head.appendChild(script);
            }
            window.addEventListener('turnstile-reset', () => {
                if (window.turnstile && this.widgetId !== null) {
                    window.turnstile.reset(this.widgetId);
                }
            });
        }
    }"
>
    <div x-ref="container"></div>
</div>
