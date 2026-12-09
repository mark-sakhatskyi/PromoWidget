(() => {
    const millisecondsPerMinute = 60000;

    function getButtonTextColor(color) {
        const [red, green, blue] = [1, 3, 5].map((offset) => {
            const component = parseInt(color.slice(offset, offset + 2), 16) / 255;
            return component <= 0.04045 ? component / 12.92 : ((component + 0.055) / 1.055) ** 2.4;
        });
        const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
        return luminance > 0.179 ? '#000' : '#fff';
    }

    async function resolveAudience(url) {
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 5000);

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal
            });
            return response.ok ? ((await response.json()) ?? {}) : {};
        } catch {
            return {};
        } finally {
            window.clearTimeout(timeout);
        }
    }

    document.querySelectorAll('[data-promo-widget]').forEach(async (widget) => {
        const launcher = widget.querySelector('[data-promo-launcher]');
        const panel = widget.querySelector('[data-promo-panel]');
        const closeButton = panel.querySelector('[data-promo-close]');
        const repeatMinutes = Math.max(0, Number(widget.dataset.repeatMinutes) || 0);
        const delaySeconds = widget.dataset.delay === '' ? 5 : Number(widget.dataset.delay);
        const delay = Math.min(2147483647, Math.max(0, Number.isFinite(delaySeconds) ? delaySeconds : 5) * 1000);
        const storageKey = 'promo-widget:last-open:' + widget.dataset.storeId;
        let timer;

        function openPanel(focusPanel) {
            window.clearTimeout(timer);
            panel.hidden = false;
            launcher.setAttribute('aria-expanded', 'true');

            try {
                const storage = repeatMinutes === 0 ? window.sessionStorage : window.localStorage;
                storage.setItem(storageKey, String(Date.now()));
            } catch {
                // The launcher still works when the browser blocks storage.
            }

            if (focusPanel) {
                panel.focus({preventScroll: true});
            }
        }

        function closePanel() {
            const restoreFocus = panel.contains(document.activeElement);
            panel.hidden = true;
            launcher.setAttribute('aria-expanded', 'false');

            if (restoreFocus) {
                launcher.focus({preventScroll: true});
            }
        }

        launcher.addEventListener('click', () => {
            if (panel.hidden) {
                openPanel(true);
            } else {
                closePanel();
            }
        });
        closeButton.addEventListener('click', closePanel);
        widget.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !event.defaultPrevented && !panel.hidden) {
                event.preventDefault();
                closePanel();
            }
        });
        const color = widget.dataset.buttonColor;
        if (/^#[0-9a-f]{6}$/i.test(color)) {
            widget.style.setProperty('--promo-widget-button-color', color);
            widget.style.setProperty('--promo-widget-button-text', getButtonTextColor(color));
        }

        if (widget.dataset.audienceUrl) {
            const audience = await resolveAudience(widget.dataset.audienceUrl);
            const variant = widget.querySelector('[data-promo-variant-offer]');
            const offer = widget.querySelector('[data-promo-offer]');
            const newsletter = widget.querySelector('[data-promo-newsletter]');
            const useVariant = audience.useVariant === true && variant;

            if (useVariant) {
                offer.replaceChildren(variant.content.cloneNode(true));
                offer.hidden = false;

                if (variant.dataset.heading) {
                    panel.querySelector('#promo-widget-title').textContent = variant.dataset.heading;
                }
            }
            if (newsletter && (audience.hideNewsletter === true || (useVariant && variant.dataset.showNewsletter === '0'))) {
                newsletter.hidden = true;
            }
            if (offer.hidden && (!newsletter || newsletter.hidden)) {
                return;
            }
        }

        widget.hidden = false;

        if (widget.dataset.openOnInit === '1') {
            delete widget.dataset.openOnInit;
            openPanel(true);
        } else if (widget.dataset.autoOpen === '1') {
            const startedAt = Number(widget.dataset.autoOpenStartedAt ?? performance.now());
            timer = window.setTimeout(() => {
                let lastOpened = 0;
                try {
                    const storage = repeatMinutes === 0 ? window.sessionStorage : window.localStorage;
                    lastOpened = Number(storage.getItem(storageKey));
                } catch {
                    // The timer still works on this page if the browser blocks storage.
                }

                const interval = repeatMinutes * millisecondsPerMinute;
                if (!lastOpened || (interval > 0 && Date.now() - lastOpened >= interval)) {
                    openPanel(false);
                }
            }, Math.max(0, delay - (performance.now() - startedAt)));
        }
    });
})();
