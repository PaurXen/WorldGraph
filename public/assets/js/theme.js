(() => {
    'use strict';

    const root = document.documentElement;
    const storageKey = 'worldgraph.theme';
    const systemTheme = typeof window.matchMedia === 'function'
        ? window.matchMedia('(prefers-color-scheme: dark)')
        : null;
    const themeColors = document.querySelectorAll('meta[name="theme-color"]');
    let preference = null;
    let toggle = null;

    try {
        const savedTheme = window.localStorage.getItem(storageKey);
        if (savedTheme === 'light' || savedTheme === 'dark') {
            preference = savedTheme;
        }
    } catch {
        // The current page still supports switching when browser storage is unavailable.
    }

    const applyTheme = (theme) => {
        root.dataset.theme = theme;
        themeColors.forEach((themeColor) => {
            themeColor.setAttribute('content', theme === 'dark' ? '#141210' : '#faf5ee');
        });
        if (toggle) {
            toggle.setAttribute('aria-pressed', String(theme === 'dark'));
        }
    };

    const applyPreference = () => applyTheme(preference || (systemTheme && systemTheme.matches ? 'dark' : 'light'));
    applyPreference();

    if (systemTheme && typeof systemTheme.addEventListener === 'function') {
        systemTheme.addEventListener('change', () => {
            if (preference === null) {
                applyPreference();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        toggle = document.getElementById('theme-toggle');
        if (!(toggle instanceof HTMLButtonElement)) {
            toggle = null;
            return;
        }

        toggle.addEventListener('click', () => {
            preference = root.dataset.theme === 'dark' ? 'light' : 'dark';
            applyPreference();
            try {
                window.localStorage.setItem(storageKey, preference);
            } catch {
                // Keep the user's choice for this page even if it cannot be saved.
            }
        });
        applyPreference();
        toggle.hidden = false;
    }, { once: true });
})();
