/**
 * Navigation: the persistent scrolled state, the single-page section index and
 * the full-screen mobile menu.
 *
 * The header never hides while scrolling. The menu is a focus-trapped,
 * dialog-like panel: Escape closes it, Tab cycles inside, focus returns to the
 * toggle, and the page behind is locked.
 */

const FOCUSABLE = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

export function initNavigation() {
    const header = document.querySelector('[data-header]');
    const toggle = document.querySelector('[data-menu-toggle]');
    const menu = document.querySelector('[data-mobile-menu]');
    const closeButton = document.querySelector('[data-menu-close]');
    const root = document.documentElement;

    if (!header) {
        return () => {};
    }

    let ticking = false;

    const sectionLinks = Array.from(
        document.querySelectorAll('[data-section-link][data-section]'),
    );

    const sections = [];
    const seen = new Set();

    sectionLinks.forEach((link) => {
        const id = link.dataset.section;

        if (!id || seen.has(id)) {
            return;
        }

        const element = document.getElementById(id);

        if (!element) {
            return;
        }

        seen.add(id);
        sections.push({ id, element });
    });

    const setActive = (id) => {
        sectionLinks.forEach((link) => {
            const active = link.dataset.section === id;

            link.classList.toggle('is-active', active);

            if (active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const paint = () => {
        ticking = false;
        header.classList.toggle('is-scrolled', window.scrollY > 24);

        if (sections.length === 0) {
            return;
        }

        const headerHeight = header.offsetHeight;
        const probe = window.scrollY + headerHeight + Math.min(window.innerHeight * 0.28, 240);
        let activeId = sections[0].id;

        sections.forEach(({ id, element }) => {
            const top = element.getBoundingClientRect().top + window.scrollY;

            if (top <= probe) {
                activeId = id;
            }
        });

        const maxScroll = document.documentElement.scrollHeight - window.innerHeight;

        if (maxScroll > 0 && window.scrollY >= maxScroll - 2) {
            activeId = sections[sections.length - 1].id;
        }

        setActive(activeId);
    };

    const onScroll = () => {
        if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(paint);
        }
    };

    const onSectionClick = (event) => {
        const link = event.target.closest('[data-section-link][data-section]');

        if (!link) {
            return;
        }

        setActive(link.dataset.section);
    };

    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    window.addEventListener('load', onScroll, { once: true });
    document.addEventListener('click', onSectionClick);
    paint();

    // Images and webfonts can change the height of the sections after first
    // paint, so recalculate once the document has settled.
    const settleTimer = window.setTimeout(onScroll, 800);

    if (document.fonts?.ready) {
        document.fonts.ready.then(onScroll).catch(() => {});
    }

    if (!toggle || !menu) {
        return () => {
            window.removeEventListener('scroll', onScroll);
            window.removeEventListener('resize', onScroll);
            document.removeEventListener('click', onSectionClick);
            window.clearTimeout(settleTimer);
        };
    }

    let lastFocused = null;
    let closeTimer = null;

    menu.hidden = true;
    menu.setAttribute('aria-hidden', 'true');

    const isOpen = () => toggle.getAttribute('aria-expanded') === 'true';

    const setToggleLabel = (open) => {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };

    const focusFirst = () => {
        const first = menu.querySelector(FOCUSABLE);
        first?.focus({ preventScroll: true });
    };

    const trapFocus = (event) => {
        if (event.key !== 'Tab') {
            return;
        }

        const items = Array.from(menu.querySelectorAll(FOCUSABLE)).filter(
            (item) => item.offsetParent !== null,
        );

        if (items.length === 0) {
            event.preventDefault();

            return;
        }

        const first = items[0];
        const last = items[items.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    };

    const open = () => {
        if (isOpen()) {
            return;
        }

        lastFocused = document.activeElement;
        window.clearTimeout(closeTimer);
        menu.hidden = false;
        menu.setAttribute('aria-hidden', 'false');
        root.classList.add('is-locked');
        setToggleLabel(true);

        window.requestAnimationFrame(() => {
            menu.classList.add('is-open');
            focusFirst();
        });
    };

    const close = ({ restoreFocus = true } = {}) => {
        if (!isOpen()) {
            return;
        }

        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
        setToggleLabel(false);
        root.classList.remove('is-locked');
        closeTimer = window.setTimeout(() => {
            menu.hidden = true;
        }, 460);

        if (restoreFocus) {
            const target = lastFocused instanceof HTMLElement ? lastFocused : toggle;
            target.focus({ preventScroll: true });
        }
    };

    const onToggle = () => (isOpen() ? close() : open());
    const onClose = () => close();
    const onKeydown = (event) => {
        if (!isOpen()) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();

            return;
        }

        trapFocus(event);
    };

    const onMenuClick = (event) => {
        if (event.target.closest('a')) {
            close({ restoreFocus: false });
        }
    };

    const breakpoint = window.matchMedia('(min-width: 1024px)');
    const onBreakpointChange = (event) => {
        if (event.matches) {
            close({ restoreFocus: false });
        }
    };

    toggle.addEventListener('click', onToggle);
    closeButton?.addEventListener('click', onClose);
    menu.addEventListener('click', onMenuClick);
    document.addEventListener('keydown', onKeydown);
    breakpoint.addEventListener('change', onBreakpointChange);

    const onPageHide = () => close({ restoreFocus: false });
    window.addEventListener('pagehide', onPageHide);

    return () => {
        window.removeEventListener('scroll', onScroll);
        window.removeEventListener('resize', onScroll);
        window.removeEventListener('pagehide', onPageHide);
        document.removeEventListener('click', onSectionClick);
        toggle.removeEventListener('click', onToggle);
        closeButton?.removeEventListener('click', onClose);
        menu.removeEventListener('click', onMenuClick);
        document.removeEventListener('keydown', onKeydown);
        breakpoint.removeEventListener('change', onBreakpointChange);
        window.clearTimeout(closeTimer);
        window.clearTimeout(settleTimer);
        root.classList.remove('is-locked');
    };
}
