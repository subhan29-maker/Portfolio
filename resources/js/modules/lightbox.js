/**
 * Accessible screenshot lightbox.
 *
 * Triggers share a `[data-lightbox]` attribute; the dialog collects all of
 * them so previous/next can move through the set. Focus is trapped, Escape
 * closes, and the page is unlocked on close.
 */
export function initLightbox() {
    const root = document.querySelector('[data-lightbox-root]');
    const triggers = Array.from(document.querySelectorAll('[data-lightbox]'));

    if (!root || triggers.length === 0) {
        return () => {};
    }

    const image = root.querySelector('[data-lightbox-image]');
    const caption = root.querySelector('[data-lightbox-caption]');
    const closeButton = root.querySelector('[data-lightbox-close]');
    const prev = root.querySelector('[data-lightbox-prev]');
    const next = root.querySelector('[data-lightbox-next]');

    let index = 0;
    let lastFocused = null;

    const show = (nextIndex) => {
        index = (nextIndex + triggers.length) % triggers.length;
        const trigger = triggers[index];
        const src = trigger.dataset.src ?? trigger.getAttribute('href');
        const alt = trigger.dataset.alt ?? '';

        if (image && src) {
            const fallback = trigger.dataset.fallback;

            if (fallback) {
                image.dataset.fallback = fallback;
            }

            // Each screenshot starts with a clean fallback state, so a failed
            // previous image cannot suppress the placeholder for this one.
            image.dataset.fallbackApplied = 'false';
            image.src = src;
            image.alt = alt;
        }

        if (caption) {
            caption.textContent = `${String(index + 1).padStart(2, '0')} / ${String(triggers.length).padStart(2, '0')} — ${alt}`;
        }

        if (prev) {
            prev.hidden = triggers.length < 2;
        }

        if (next) {
            next.hidden = triggers.length < 2;
        }
    };

    const open = (triggerIndex) => {
        lastFocused = document.activeElement;
        root.hidden = false;
        document.documentElement.classList.add('is-locked');
        show(triggerIndex);
        closeButton?.focus();

        const onKeydown = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                show(index - 1);
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                show(index + 1);
            }

            if (event.key === 'Tab') {
                const items = Array.from(root.querySelectorAll('button:not([hidden])'));

                if (items.length === 0) {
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
            }
        };

        const onBackdrop = (event) => {
            if (event.target === root) {
                close();
            }
        };

        function close() {
            root.hidden = true;
            document.documentElement.classList.remove('is-locked');
            document.removeEventListener('keydown', onKeydown);
            root.removeEventListener('click', onBackdrop);

            if (lastFocused instanceof HTMLElement) {
                lastFocused.focus({ preventScroll: true });
            }
        }

        document.addEventListener('keydown', onKeydown);
        root.addEventListener('click', onBackdrop);
        root._close = close;
    };

    const onTrigger = (event) => {
        event.preventDefault();
        const trigger = event.currentTarget;
        const triggerIndex = triggers.indexOf(trigger);
        open(triggerIndex >= 0 ? triggerIndex : 0);
    };

    const onClose = () => root._close?.();
    const onPrev = () => show(index - 1);
    const onNext = () => show(index + 1);

    triggers.forEach((trigger) => trigger.addEventListener('click', onTrigger));
    closeButton?.addEventListener('click', onClose);
    prev?.addEventListener('click', onPrev);
    next?.addEventListener('click', onNext);

    return () => {
        triggers.forEach((trigger) => trigger.removeEventListener('click', onTrigger));
        closeButton?.removeEventListener('click', onClose);
        prev?.removeEventListener('click', onPrev);
        next?.removeEventListener('click', onNext);
        document.documentElement.classList.remove('is-locked');
        delete root._close;
    };
}
