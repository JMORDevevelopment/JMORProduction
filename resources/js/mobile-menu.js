const DESKTOP_BREAKPOINT = 992;

const initMobileMenu = () => {
    const toggle = document.querySelector('[data-jm-mobile-toggle]');
    const panel = document.querySelector('[data-jm-mobile-panel]');
    const backdrop = document.querySelector('[data-jm-mobile-backdrop]');
    const header = document.querySelector('.jm-header');

    if (!toggle || !panel) {
        return;
    }

    const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

    const setToggleLabel = (open) => {
        toggle.setAttribute('aria-label', open ? 'Close main menu' : 'Open main menu');
    };

    const syncPanelOffset = () => {
        const bottom = header ? Math.round(header.getBoundingClientRect().bottom) : 0;
        panel.style.setProperty('--jm-mobile-nav-offset', `${Math.max(0, bottom)}px`);
    };

    const openMenu = () => {
        syncPanelOffset();
        panel.hidden = false;
        panel.classList.add('is-open');

        if (backdrop) {
            backdrop.hidden = false;
        }

        toggle.setAttribute('aria-expanded', 'true');
        document.body.classList.add('jm-mobile-nav-open');
        setToggleLabel(true);
        panel.focus({ preventScroll: true });
    };

    const closeMenu = ({ restoreFocus = true } = {}) => {
        panel.classList.remove('is-open');
        panel.hidden = true;

        if (backdrop) {
            backdrop.hidden = true;
        }

        toggle.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('jm-mobile-nav-open');
        setToggleLabel(false);

        if (restoreFocus) {
            toggle.focus({ preventScroll: true });
        }
    };

    const setSubmenu = (button, expanded) => {
        const submenu = document.getElementById(button.getAttribute('aria-controls'));

        if (!submenu) {
            return;
        }

        button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        submenu.hidden = !expanded;
    };

    const closeSiblingSubmenus = (button) => {
        const list = button.closest('.jm-mobile-nav__list, .jm-mobile-nav__sublist');

        if (!list) {
            return;
        }

        list.querySelectorAll(':scope > .jm-mobile-nav__item > .jm-mobile-nav__row > [data-jm-submenu-toggle]')
            .forEach((sibling) => {
                if (sibling !== button) {
                    setSubmenu(sibling, false);
                }
            });
    };

    toggle.addEventListener('click', () => {
        if (isOpen()) {
            closeMenu();
        } else {
            openMenu();
        }
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => closeMenu());
    }

    panel.addEventListener('click', (event) => {
        const submenuButton = event.target.closest('[data-jm-submenu-toggle]');

        if (submenuButton) {
            const expanded = submenuButton.getAttribute('aria-expanded') === 'true';

            if (!expanded) {
                closeSiblingSubmenus(submenuButton);
            }

            setSubmenu(submenuButton, !expanded);

            return;
        }

        if (event.target.closest('a')) {
            closeMenu({ restoreFocus: false });
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !isOpen()) {
            return;
        }

        closeMenu();
    });

    window.addEventListener('resize', () => {
        if (!isOpen()) {
            return;
        }

        if (window.innerWidth >= DESKTOP_BREAKPOINT) {
            closeMenu({ restoreFocus: false });

            return;
        }

        syncPanelOffset();
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMobileMenu);
} else {
    initMobileMenu();
}
