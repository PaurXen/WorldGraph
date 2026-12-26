(() => {
    'use strict';

    const revealActiveWorldTab = () => {
        document.querySelectorAll('.preview-world-tabs').forEach((tabs) => {
            const active = tabs.querySelector('a:focus') || tabs.querySelector('a[aria-current="page"]');
            if (!active) {
                return;
            }
            const containerBounds = tabs.getBoundingClientRect();
            const activeBounds = active.getBoundingClientRect();
            if (activeBounds.left < containerBounds.left) {
                tabs.scrollLeft += activeBounds.left - containerBounds.left - 4;
            } else if (activeBounds.right > containerBounds.right) {
                tabs.scrollLeft += activeBounds.right - containerBounds.right + 4;
            }
        });
    };

    const queueWorldTabVisibility = () => window.requestAnimationFrame(revealActiveWorldTab);
    queueWorldTabVisibility();
    document.addEventListener('focusin', (event) => {
        if (event.target instanceof Element && event.target.closest('.preview-world-tabs a')) {
            revealActiveWorldTab();
        }
    });
    window.addEventListener('resize', queueWorldTabVisibility, { passive: true });
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(queueWorldTabVisibility);
    }

    const header = document.querySelector('[data-navigation]');
    const toggle = header && header.querySelector('#nav-toggle');
    const navigation = header && header.querySelector('#main-navigation');
    if (!header || !(toggle instanceof HTMLButtonElement) || !(navigation instanceof HTMLElement)
        || toggle.getAttribute('aria-controls') !== navigation.id
        || typeof window.matchMedia !== 'function'
        || header.dataset.navigationReady === 'true') {
        return;
    }

    const mobile = window.matchMedia('(max-width: 1100px)');
    const account = header.querySelector('.account-menu');

    const setExpanded = (expanded, returnFocus = false) => {
        const open = mobile.matches && expanded;
        navigation.hidden = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (returnFocus && mobile.matches) {
            toggle.focus();
        }
    };

    const synchronizeLayout = () => {
        const focusedToggle = document.activeElement === toggle;
        const focusedNavigation = navigation.contains(document.activeElement);
        toggle.hidden = !mobile.matches;
        setExpanded(false, mobile.matches && focusedNavigation);
        if (!mobile.matches && focusedToggle) {
            const firstLink = navigation.querySelector('a[href]');
            if (firstLink) {
                firstLink.focus();
            }
        }
    };

    toggle.addEventListener('click', () => {
        if (mobile.matches) {
            setExpanded(toggle.getAttribute('aria-expanded') !== 'true');
        }
    });

    if (account) {
        const closeOutside = (event) => {
            if (account.open && !account.contains(event.target)) {
                account.open = false;
            }
        };
        document.addEventListener('click', closeOutside);
        document.addEventListener('focusin', closeOutside);
        account.addEventListener('toggle', () => {
            if (account.open && mobile.matches) {
                setExpanded(false);
            }
        });
    }

    navigation.addEventListener('click', (event) => {
        if (mobile.matches && event.target instanceof Element && event.target.closest('a[href]')) {
            setExpanded(false, navigation.contains(document.activeElement));
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        if (account?.open) {
            event.preventDefault();
            account.open = false;
            account.querySelector('summary').focus();
        } else if (mobile.matches && toggle.getAttribute('aria-expanded') === 'true') {
            event.preventDefault();
            setExpanded(false, true);
        }
    });

    if (typeof mobile.addEventListener === 'function') {
        mobile.addEventListener('change', synchronizeLayout);
    } else {
        window.addEventListener('resize', synchronizeLayout, { passive: true });
    }

    synchronizeLayout();
    header.classList.add('navigation-enhanced');
    header.dataset.navigationReady = 'true';
})();
