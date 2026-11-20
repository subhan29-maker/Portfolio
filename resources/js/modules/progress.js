/**
 * A slim top bar for ordinary page-to-page navigation.
 *
 * The full intro loader only appears once per session; this gives every other
 * navigation a light sense of progress without covering the page.
 */
export function initRouteProgress() {
    const bar = document.querySelector('[data-route-progress]');

    if (!bar) {
        return () => {};
    }

    const inner = bar.querySelector('[data-route-progress-bar]');
    let timer = null;

    const reset = () => {
        window.clearTimeout(timer);
        bar.classList.remove('is-active');

        if (inner) {
            inner.style.transform = 'scaleX(0)';
        }
    };

    const onClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (!link) {
            return;
        }

        const href = link.getAttribute('href');

        if (
            !href
            || href.startsWith('#')
            || link.target === '_blank'
            || link.hasAttribute('download')
            || link.href.startsWith('mailto:')
            || link.href.startsWith('tel:')
            || new URL(link.href, window.location.href).origin !== window.location.origin
        ) {
            return;
        }

        if (inner) {
            inner.style.transform = 'scaleX(0.72)';
        }

        bar.classList.add('is-active');
        timer = window.setTimeout(reset, 9000);
    };

    document.addEventListener('click', onClick);
    window.addEventListener('pageshow', reset);

    return () => {
        document.removeEventListener('click', onClick);
        window.removeEventListener('pageshow', reset);
        reset();
    };
}
