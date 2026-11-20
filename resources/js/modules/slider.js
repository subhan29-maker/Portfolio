/**
 * Accessible project slider.
 *
 * Supports previous/next buttons, dots, arrow keys, pointer dragging and
 * touch swipes. Inactive slides are made inert so keyboard and screen-reader
 * users only meet the visible one. Positions are measured from the DOM, so
 * any number of slides works without hard-coded widths.
 */
export function initSliders() {
    const sliders = Array.from(document.querySelectorAll('[data-slider]'));
    const cleanups = sliders.map(initSlider);

    return () => cleanups.forEach((cleanup) => cleanup());
}

function initSlider(slider) {
    const viewport = slider.querySelector('[data-slider-viewport]');
    const track = slider.querySelector('[data-slider-track]');
    const slides = Array.from(slider.querySelectorAll('[data-slide]'));
    const prev = slider.querySelector('[data-slider-prev]');
    const next = slider.querySelector('[data-slider-next]');
    const dotsWrap = slider.querySelector('[data-slider-dots]');
    const count = slider.querySelector('[data-slider-count]');
    const progress = slider.querySelector('[data-slider-progress]');

    if (!viewport || !track || slides.length === 0) {
        return () => {};
    }

    let index = 0;
    let offset = 0;
    let frame = null;
    let dragStart = null;
    let dragOffset = 0;
    let dragged = false;

    const max = slides.length - 1;

    const measure = () => slides[index]?.offsetLeft ?? 0;

    const dots = slides.map((slide, slideIndex) => {
        if (!dotsWrap) {
            return null;
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'showcase__dot';
        button.setAttribute('aria-label', `Go to project ${slideIndex + 1}`);
        button.addEventListener('click', () => go(slideIndex));
        dotsWrap.appendChild(button);

        return button;
    });

    const updateUi = () => {
        slides.forEach((slide, slideIndex) => {
            const active = slideIndex === index;
            slide.classList.toggle('is-active', active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');

            if ('inert' in slide) {
                slide.inert = !active;
            }

            if (dots[slideIndex]) {
                dots[slideIndex].classList.toggle('is-active', active);
                dots[slideIndex].setAttribute('aria-current', active ? 'true' : 'false');
            }
        });

        if (count) {
            count.textContent = `${String(index + 1).padStart(2, '0')} / ${String(slides.length).padStart(2, '0')}`;
        }

        if (progress) {
            const ratio = slides.length > 1 ? index / (slides.length - 1) : 0;
            progress.style.setProperty('--progress', (0.08 + ratio * 0.92).toFixed(4));
        }

        if (prev) {
            prev.disabled = index === 0;
        }

        if (next) {
            next.disabled = index === max;
        }

        viewport.setAttribute('aria-label', `Project ${index + 1} of ${slides.length}`);
    };

    const move = (animate = true) => {
        offset = measure();
        track.style.transition = animate ? '' : 'none';
        track.style.transform = `translate3d(-${offset}px, 0, 0)`;

        if (!animate) {
            // Force the browser to commit the un-animated position before the
            // transition is restored on the next frame.
            void track.offsetWidth;
            track.style.transition = '';
        }
    };

    const go = (nextIndex) => {
        index = Math.min(max, Math.max(0, nextIndex));
        move(true);
        updateUi();
    };

    const onPrev = () => go(index - 1);
    const onNext = () => go(index + 1);

    prev?.addEventListener('click', onPrev);
    next?.addEventListener('click', onNext);

    const onKeydown = (event) => {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            onPrev();
        }

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            onNext();
        }

        if (event.key === 'Home') {
            event.preventDefault();
            go(0);
        }

        if (event.key === 'End') {
            event.preventDefault();
            go(max);
        }
    };

    viewport.addEventListener('keydown', onKeydown);
    viewport.setAttribute('tabindex', '0');
    viewport.setAttribute('role', 'group');
    viewport.setAttribute('aria-roledescription', 'carousel');

    const onPointerDown = (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) {
            return;
        }

        dragStart = event.clientX;
        dragOffset = measure();
        dragged = false;
        viewport.classList.add('is-dragging');
        viewport.setPointerCapture?.(event.pointerId);

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
            frame = null;
        }
    };

    const onPointerMove = (event) => {
        if (dragStart === null) {
            return;
        }

        const delta = event.clientX - dragStart;

        if (Math.abs(delta) > 5) {
            dragged = true;
        }

        const position = dragOffset - delta;
        track.style.transition = 'none';
        track.style.transform = `translate3d(-${position}px, 0, 0)`;

        if (frame === null) {
            frame = window.requestAnimationFrame(() => {
                frame = null;
            });
        }
    };

    const finishDrag = (event) => {
        if (dragStart === null) {
            return;
        }

        const delta = event.clientX - dragStart;
        dragStart = null;
        viewport.classList.remove('is-dragging');
        viewport.releasePointerCapture?.(event.pointerId);

        if (Math.abs(delta) > 46) {
            go(delta < 0 ? index + 1 : index - 1);
        } else {
            move(true);
        }
    };

    const onClickCapture = (event) => {
        if (dragged) {
            event.preventDefault();
            event.stopPropagation();
            dragged = false;
        }
    };

    viewport.addEventListener('pointerdown', onPointerDown);
    viewport.addEventListener('pointermove', onPointerMove, { passive: true });
    viewport.addEventListener('pointerup', finishDrag);
    viewport.addEventListener('pointercancel', finishDrag);
    viewport.addEventListener('click', onClickCapture, true);

    const onResize = () => {
        if (dragStart === null) {
            move(false);
        }
    };

    window.addEventListener('resize', onResize, { passive: true });

    let observer = null;

    if (typeof ResizeObserver === 'function') {
        observer = new ResizeObserver(onResize);
        observer.observe(viewport);
    }

    if (document.fonts?.ready) {
        document.fonts.ready.then(() => move(false)).catch(() => {});
    }

    move(false);
    updateUi();

    return () => {
        prev?.removeEventListener('click', onPrev);
        next?.removeEventListener('click', onNext);
        viewport.removeEventListener('keydown', onKeydown);
        viewport.removeEventListener('pointerdown', onPointerDown);
        viewport.removeEventListener('pointermove', onPointerMove);
        viewport.removeEventListener('pointerup', finishDrag);
        viewport.removeEventListener('pointercancel', finishDrag);
        viewport.removeEventListener('click', onClickCapture, true);
        window.removeEventListener('resize', onResize);
        observer?.disconnect();
        dots.forEach((dot) => dot?.remove());

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
        }
    };
}
