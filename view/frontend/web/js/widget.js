(() => {
    const millisecondsPerDay = 86400000;

    document.querySelectorAll('[data-promo-widget]').forEach((widget) => {
        const launcher = widget.querySelector('[data-promo-launcher]');
        const panel = widget.querySelector('[data-promo-panel]');
        const closeButton = panel.querySelector('[data-promo-close]');
        const repeatDays = Math.max(0, Number(widget.dataset.repeatDays) || 0);
        const delay = Math.min(2147483647, Math.max(0, Number(widget.dataset.delay) || 0) * 1000);
        const storageKey = 'promo-widget:last-open:' + widget.dataset.storeId;
        let timer;

        function openPanel(focusPanel) {
            window.clearTimeout(timer);
            panel.hidden = false;
            launcher.setAttribute('aria-expanded', 'true');

            try {
                const storage = repeatDays === 0 ? window.sessionStorage : window.localStorage;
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
        widget.hidden = false;

        if (widget.dataset.autoOpen === '1') {
            try {
                const storage = repeatDays === 0 ? window.sessionStorage : window.localStorage;
                const lastOpened = Number(storage.getItem(storageKey));
                const shouldOpen = !lastOpened || (repeatDays > 0 && Date.now() - lastOpened >= repeatDays * millisecondsPerDay);

                if (shouldOpen) {
                    timer = window.setTimeout(() => openPanel(false), delay);
                }
            } catch {
                // Without storage, honor the frequency setting by leaving automatic opening off.
            }
        }
    });
})();
