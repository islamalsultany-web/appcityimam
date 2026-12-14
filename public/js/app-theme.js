/* One preference and one control for every application workspace. */
(() => {
    'use strict';

    const storageKey = 'cityimam-theme';
    const toggles = document.querySelectorAll('[data-theme-toggle]');

    function applyTheme(theme) {
        const dark = theme === 'dark';
        document.body.classList.toggle('dark', dark);
        toggles.forEach((button) => {
            button.textContent = dark ? 'الوضع الفاتح' : 'الوضع الداكن';
            button.setAttribute('aria-pressed', String(dark));
            button.setAttribute('aria-label', dark ? 'تفعيل الوضع الفاتح' : 'تفعيل الوضع الداكن');
        });
    }

    let initialTheme = 'light';
    try {
        initialTheme = localStorage.getItem(storageKey) || 'light';
    } catch (_) {
        // The switch remains usable when browser storage is unavailable.
    }
    applyTheme(initialTheme);

    toggles.forEach((button) => {
        button.addEventListener('click', () => {
            const theme = document.body.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(theme);
            try {
                localStorage.setItem(storageKey, theme);
            } catch (_) {
                // Persistence is optional; switching appearance is not.
            }
        });
    });

    window.addEventListener('storage', (event) => {
        if (event.key === storageKey || event.key === null) {
            applyTheme(event.newValue || 'light');
        }
    });

    document.querySelectorAll('.sidebar-link.active, .program-sidebar nav a.active').forEach((link) => {
        link.setAttribute('aria-current', 'page');
    });
})();
