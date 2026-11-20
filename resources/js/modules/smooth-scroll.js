/**
 * Lenis smooth scrolling and single-page anchor handling.
 *
 * The library is deliberately skipped for reduced-motion visitors, but the
 * anchor handling still runs so in-page links and direct `#section` URLs land
 * under the fixed header. The page is held still while the intro preloader is
 * visible so the first frame cannot be scrolled out from under it.
 */
import Lenis from 'lenis';

const prefersReduced = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function initSmoothScroll() {
    const root = document.documentElement;
    const header = document.querySelector('[data-header]');
    const reduced = prefersReduced();

    let lenis = null;
    let frame = null;

    if (!reduced) {
        lenis = new Lenis({
            duration: 1.1,
            easing: (time) => Math.min(1, 1.001 - Math.pow(2, -10 * time)),
            smoothWheel: true,
            touchMultiplier: 1.35,
            wheelMultiplier: 1,
        });

        const raf = (time) => {
            lenis.raf(time);
            frame = window.requestAnimationFrame(raf);
        };

        frame = window.requestAnimationFrame(raf);
    }

    const headerOffset = () => (header?.offsetHeight ?? 0) + 18;

    const targetTop = (target) =>
        Math.max(0, target.getBoundingClientRect().top + window.scrollY - headerOffset());

    const scrollToTarget = (target, { immediate = false } = {}) => {
        if (!target) {
            return;
        }

        if (lenis) {
            lenis.scrollTo(target, {
                offset: -headerOffset(),
                duration: 1.4,
                immediate,
            });

            return;
        }

        window.scrollTo({
            top: targetTop(target),
            behavior: reduced || immediate ? 'auto' : 'smooth',
        });
    };

    const scrollToHash = (immediate = false) => {
        if (!window.location.hash) {
            return;
        }

        let target = null;

        try {
            target = document.querySelector(window.location.hash);
        } catch {
            target = null;
        }

        if (target) {
            scrollToTarget(target, { immediate });
        }
    };

    const onAnchorClick = (event) => {
        if (
            event.defaultPrevented ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (!link) {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (
            url.origin !== window.location.origin ||
            url.pathname !== window.location.pathname ||
            !url.hash
        ) {
            return;
        }

        let target = null;

        try {
            target = document.querySelector(url.hash);
        } catch {
            target = null;
        }

        if (!target) {
            return;
        }

        event.preventDefault();
        scrollToTarget(target);

        if (window.history?.pushState && window.location.hash !== url.hash) {
            window.history.pushState(null, '', url.hash);
        }
    };

    document.addEventListener('click', onAnchorClick);

    let releaseTimer = 0;

    const release = () => {
        window.clearTimeout(releaseTimer);
        document.removeEventListener('intro:done', release);
        document.removeEventListener('portfolio:ready', release);
        lenis?.start();

        // Align a direct #section URL after the loader has released the page.
        window.requestAnimationFrame(() => scrollToHash(true));
    };

    if (!root.classList.contains('is-ready')) {
        lenis?.stop();
        document.addEventListener('intro:done', release);
        document.addEventListener('portfolio:ready', release);

        // The intro may have finished between module setup and this listener.
        releaseTimer = window.setTimeout(() => {
            if (root.classList.contains('is-ready')) {
                release();
            }
        }, 120);
    } else {
        window.requestAnimationFrame(() => scrollToHash(true));
    }

    return () => {
        document.removeEventListener('click', onAnchorClick);
        document.removeEventListener('intro:done', release);
        document.removeEventListener('portfolio:ready', release);
        window.clearTimeout(releaseTimer);

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
        }

        lenis?.destroy();
        root.classList.remove('lenis', 'lenis-smooth', 'lenis-stopped');
    };
}
