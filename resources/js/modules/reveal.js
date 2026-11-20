/**
 * Scroll reveals and progressive text typography.
 *
 * Headings opt in with `data-split`; supporting paragraphs opt in with
 * `data-text-reveal`. Words are grouped by their rendered line so a heading or
 * paragraph rises/brightens line by line instead of appearing as one block.
 *
 * The module is presentation only. Text is never hidden by JavaScript: if the
 * bundle fails, the inline boot fallback exposes the page. Reduced-motion
 * visitors get the final state immediately.
 */

const prefersReduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const LINE_STEP = {
    heading: 90,
    text: 58,
};

function splitWords(element, mode) {
    if (element.dataset.splitReady === 'true') {
        return;
    }

    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, {
        acceptNode(node) {
            if (!node.nodeValue || !node.nodeValue.trim()) {
                return NodeFilter.FILTER_REJECT;
            }

            const parent = node.parentElement;

            if (!parent || parent.closest('.sr-only, [aria-hidden="true"], script, style')) {
                return NodeFilter.FILTER_REJECT;
            }

            return NodeFilter.FILTER_ACCEPT;
        },
    });

    const nodes = [];
    let node = walker.nextNode();

    while (node) {
        nodes.push(node);
        node = walker.nextNode();
    }

    nodes.forEach((textNode) => {
        const fragment = document.createDocumentFragment();
        const parts = textNode.nodeValue.split(/(\s+)/);

        parts.forEach((part) => {
            if (!part) {
                return;
            }

            if (/^\s+$/.test(part)) {
                fragment.appendChild(document.createTextNode(part));

                return;
            }

            const outer = document.createElement('span');
            outer.className = mode === 'text' ? 'split-word split-word--text' : 'split-word';

            const inner = document.createElement('span');
            inner.textContent = part;
            outer.appendChild(inner);
            fragment.appendChild(outer);
        });

        textNode.parentNode.replaceChild(fragment, textNode);
    });

    element.dataset.splitReady = 'true';
}

/**
 * Assign the same delay to every word on the same visual line. This keeps
 * inline formatting (links, emphasis) intact while still producing a
 * line-by-line rise instead of a word-by-word ripple.
 */
function assignLineDelays(element, mode) {
    const words = Array.from(element.querySelectorAll('.split-word'));

    if (words.length === 0) {
        return;
    }

    const lines = [];
    const step = LINE_STEP[mode] ?? LINE_STEP.heading;
    const tolerance = 4;

    words.forEach((word) => {
        const top = word.getBoundingClientRect().top;
        let line = lines.findIndex((lineTop) => Math.abs(lineTop - top) <= tolerance);

        if (line === -1) {
            lines.push(top);
            line = lines.length - 1;
        }

        word.style.setProperty('--word-delay', `${line * step}ms`);
    });
}

function release(element) {
    element.removeAttribute('data-reveal');

    if (element.dataset.revealDelay) {
        delete element.dataset.revealDelay;
    }
}

export function initReveal() {
    const root = document.documentElement;
    const reduced = prefersReduced();
    const elements = Array.from(
        document.querySelectorAll('[data-reveal], [data-split], [data-text-reveal]'),
    );
    const splitElements = [];

    const finish = () => {
        root.dataset.revealReady = 'true';

        // A slow loader can trip the early fallback before this module runs.
        // Once the observer is live, drop the forced-visible state so the
        // progressive reveals can do their job.
        root.classList.remove('reveal-fallback', 'reveal-none');
    };

    if (elements.length === 0) {
        finish();

        return () => {};
    }

    if (reduced) {
        elements.forEach((element) => element.classList.add('is-visible'));
        finish();

        return () => {};
    }

    elements.forEach((element) => {
        const mode = element.hasAttribute('data-text-reveal')
            ? 'text'
            : (element.hasAttribute('data-split') ? 'heading' : null);

        if (!mode) {
            return;
        }

        // Splitting changes the DOM tree, so keep a single stable label for
        // assistive technology instead of letting it read word fragments.
        if (mode === 'heading' && !element.hasAttribute('aria-label')) {
            const label = element.textContent.replace(/\s+/g, ' ').trim();

            if (label !== '') {
                element.setAttribute('aria-label', label);
            }
        }

        splitWords(element, mode);
        assignLineDelays(element, mode);
        splitElements.push({ element, mode });
    });

    const show = (element) => {
        const delay = Number.parseInt(element.dataset.revealDelay ?? '0', 10);

        if (Number.isFinite(delay) && delay > 0) {
            element.style.setProperty('--reveal-delay', `${delay}ms`);
        }

        element.classList.add('is-visible');

        window.setTimeout(() => {
            element.style.removeProperty('--reveal-delay');
            release(element);
        }, delay + 2400);
    };

    if (typeof IntersectionObserver !== 'function') {
        elements.forEach(show);
        finish();

        return () => {};
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                show(entry.target);
                observer.unobserve(entry.target);
            });
        },
        {
            rootMargin: '0px 0px -8% 0px',
            threshold: 0.08,
        },
    );

    elements.forEach((element) => observer.observe(element));
    finish();

    let resizeTimer = 0;
    let cancelled = false;

    const onIntroDone = () => {
        if (root.dataset.revealReady === 'true') {
            root.classList.remove('reveal-fallback', 'reveal-none');
        }
    };

    document.addEventListener('intro:done', onIntroDone);

    const recalculate = () => {
        if (cancelled) {
            return;
        }

        splitElements.forEach(({ element, mode }) => assignLineDelays(element, mode));
    };

    const onResize = () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(recalculate, 120);
    };

    window.addEventListener('resize', onResize, { passive: true });

    // Web fonts can change where a line breaks. Re-measure once they settle.
    document.fonts?.ready?.then(() => {
        if (!cancelled) {
            recalculate();
        }
    });

    return () => {
        cancelled = true;
        window.clearTimeout(resizeTimer);
        window.removeEventListener('resize', onResize);
        document.removeEventListener('intro:done', onIntroDone);
        observer.disconnect();
    };
}
