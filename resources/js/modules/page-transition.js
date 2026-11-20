import gsap from 'gsap';

/**
 * A short, fail-safe curtain hand-off between same-origin pages.
 *
 * The old implementation could leave the black panel over the page when a
 * navigation stalled. This version keeps the cover brief, skips itself for
 * reduced-motion visitors or after any interface fallback, and always removes
 * the panel again on the next page.
 */
export function initPageTransition() {
    const curtain = document.querySelector('[data-curtain]');
    const root = document.documentElement;

    if (!curtain) {
        try { sessionStorage.removeItem('curtain'); } catch { /* storage may be disabled */ }
        return () => {};
    }

    let arrivalTimer = 0;
    let navigationTimer = 0;

    const hideCurtain = () => {
        window.clearTimeout(arrivalTimer);

        try { gsap.killTweensOf(curtain); } catch { /* the CSS hide below is enough */ }

        curtain.classList.add('is-failsafe-hidden');

        try {
            gsap.set(curtain, { yPercent: 100, clearProps: 'transform' });
        } catch {
            curtain.style.transform = 'translateY(100%)';
        }
    };

    const revealCurtain = () => {
        curtain.classList.remove('is-failsafe-hidden');
        curtain.style.display = '';

        try {
            gsap.set(curtain, { yPercent: 0 });
        } catch {
            curtain.style.transform = 'translateY(0)';
        }
    };

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let arriving = false;

    try {
        arriving = sessionStorage.getItem('curtain') === '1';
        sessionStorage.removeItem('curtain');
    } catch { /* storage may be disabled */ }

    if (reduced || !arriving) {
        hideCurtain();
    } else {
        revealCurtain();

        try {
            gsap.to(curtain, {
                yPercent: -100,
                duration: 0.62,
                ease: 'expo.inOut',
                delay: 0.03,
                onComplete: hideCurtain,
            });
        } catch {
            hideCurtain();
        }

        arrivalTimer = window.setTimeout(hideCurtain, 1100);
    }

    const onPageshow = (event) => {
        // A bfcache restore can bring back the exact DOM state from the moment
        // the visitor left, including a half-open curtain.
        if (!event.persisted) {
            return;
        }

        window.clearTimeout(navigationTimer);
        try { sessionStorage.removeItem('curtain'); } catch { /* storage may be disabled */ }
        hideCurtain();
    };

    const onClick = (event) => {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || reduced
            || root.classList.contains('reveal-fallback')
            || root.classList.contains('reveal-none')
        ) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (
            !link
            || link.closest('form')
            || link.target === '_blank'
            || link.hasAttribute('download')
        ) {
            return;
        }

        const url = new URL(link.href, location.href);

        if (!/^https?:$/.test(url.protocol) || url.origin !== location.origin) {
            return;
        }

        if (/^\/(admin(?:\/|$)|login(?:\/|$)|logout(?:\/|$))/.test(url.pathname)) {
            return;
        }

        if (url.pathname === location.pathname && (!url.hash || url.hash === location.hash)) {
            return;
        }

        if (url.pathname === location.pathname && url.hash) {
            return;
        }

        event.preventDefault();

        try { sessionStorage.setItem('curtain', '1'); } catch { /* navigation still works */ }

        let navigated = false;
        const navigate = () => {
            if (navigated) {
                return;
            }

            navigated = true;
            window.clearTimeout(navigationTimer);
            location.assign(url.href);
        };

        revealCurtain();
        navigationTimer = window.setTimeout(navigate, 700);

        try {
            gsap.fromTo(
                curtain,
                { yPercent: 100 },
                { yPercent: 0, duration: 0.4, ease: 'power3.inOut', onComplete: navigate },
            );
        } catch {
            navigate();
        }
    };

    window.addEventListener('pageshow', onPageshow);
    document.addEventListener('click', onClick);

    return () => {
        window.clearTimeout(arrivalTimer);
        window.clearTimeout(navigationTimer);
        window.removeEventListener('pageshow', onPageshow);
        document.removeEventListener('click', onClick);
    };
}
