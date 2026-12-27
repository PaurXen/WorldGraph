(() => {
    'use strict';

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
        const focusedLink = navigation.contains(document.activeElement) ? document.activeElement : null;
        // Keep the tab order consistent with the header when the links move to a separate row.
        if (account && mobile.matches && navigation.nextElementSibling === account) {
            account.after(navigation);
        } else if (account && !mobile.matches && account.nextElementSibling === navigation) {
            account.before(navigation);
            focusedLink?.focus();
        }
        toggle.hidden = !mobile.matches;
        setExpanded(false, mobile.matches && focusedLink !== null);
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
