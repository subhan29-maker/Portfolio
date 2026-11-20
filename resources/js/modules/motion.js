/**
 * Small motion helpers: 3D tilt, magnetic buttons and the reading progress bar.
 * Every helper is decorative and skipped for reduced-motion visitors.
 */
export function initMotion() {
    const cleanups = [];
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const desktop = window.matchMedia('(min-width: 1024px) and (hover: hover) and (pointer: fine)').matches;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!reduced && fine) {
        if (desktop) {
            cleanups.push(initTilt());
        }

        cleanups.push(initSpotlight());
        cleanups.push(initMagnetic());
    }

    cleanups.push(initProgress());

    return () => cleanups.forEach((cleanup) => cleanup());
}

function initTilt() {
    const elements = Array.from(document.querySelectorAll('[data-tilt]'));
    const listeners = [];

    elements.forEach((element) => {
        let frame = null;
        let targetX = 0;
        let targetY = 0;

        const paint = () => {
            frame = null;
            element.style.transform = `perspective(1000px) rotateX(${targetY}deg) rotateY(${targetX}deg)`;
        };

        const onMove = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }

            const rect = element.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            const max = Number.parseFloat(element.dataset.tilt) || 6;

            targetX = x * max;
            targetY = -y * max * 0.7;

            if (frame === null) {
                frame = window.requestAnimationFrame(paint);
            }
        };

        const onLeave = () => {
            if (frame !== null) {
                window.cancelAnimationFrame(frame);
                frame = null;
            }

            element.style.transform = '';
        };

        element.addEventListener('pointermove', onMove, { passive: true });
        element.addEventListener('pointerleave', onLeave, { passive: true });
        listeners.push(() => {
            element.removeEventListener('pointermove', onMove);
            element.removeEventListener('pointerleave', onLeave);

            if (frame !== null) {
                window.cancelAnimationFrame(frame);
            }

            element.style.transform = '';
        });
    });

    return () => listeners.forEach((remove) => remove());
}

function initSpotlight() {
    const elements = Array.from(document.querySelectorAll('[data-spotlight]'));
    const listeners = [];

    elements.forEach((element) => {
        let frame = null;
        let x = 50;
        let y = 50;

        const paint = () => {
            frame = null;
            element.style.setProperty('--spot-x', `${x}%`);
            element.style.setProperty('--spot-y', `${y}%`);
        };

        const onMove = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }

            const rect = element.getBoundingClientRect();
            x = ((event.clientX - rect.left) / rect.width) * 100;
            y = ((event.clientY - rect.top) / rect.height) * 100;

            if (frame === null) {
                frame = window.requestAnimationFrame(paint);
            }
        };

        const onLeave = () => {
            if (frame !== null) {
                window.cancelAnimationFrame(frame);
                frame = null;
            }

            element.style.removeProperty('--spot-x');
            element.style.removeProperty('--spot-y');
        };

        element.addEventListener('pointermove', onMove, { passive: true });
        element.addEventListener('pointerleave', onLeave, { passive: true });
        element.addEventListener('pointercancel', onLeave, { passive: true });
        listeners.push(() => {
            element.removeEventListener('pointermove', onMove);
            element.removeEventListener('pointerleave', onLeave);
            element.removeEventListener('pointercancel', onLeave);

            if (frame !== null) {
                window.cancelAnimationFrame(frame);
            }

            element.style.removeProperty('--spot-x');
            element.style.removeProperty('--spot-y');
        });
    });

    return () => listeners.forEach((remove) => remove());
}

function initMagnetic() {
    const elements = Array.from(document.querySelectorAll('[data-magnetic]'));
    const listeners = [];

    elements.forEach((element) => {
        const onMove = (event) => {
            if (event.pointerType === 'touch') {
                return;
            }

            const rect = element.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width - 0.5;
            const y = (event.clientY - rect.top) / rect.height - 0.5;

            element.style.transform = `translate3d(${(x * 10).toFixed(2)}px, ${(y * 7).toFixed(2)}px, 0)`;
        };

        const reset = () => {
            element.style.transform = '';
        };

        element.addEventListener('pointermove', onMove, { passive: true });
        element.addEventListener('pointerleave', reset, { passive: true });
        element.addEventListener('blur', reset);
        listeners.push(() => {
            element.removeEventListener('pointermove', onMove);
            element.removeEventListener('pointerleave', reset);
            element.removeEventListener('blur', reset);
            element.style.transform = '';
        });
    });

    return () => listeners.forEach((remove) => remove());
}

function initProgress() {
    const bar = document.querySelector('[data-scroll-progress]');

    if (!bar) {
        return () => {};
    }

    let frame = null;

    const paint = () => {
        frame = null;
        const scrollable = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollable > 0 ? Math.min(window.scrollY / scrollable, 1) : 0;
        bar.style.setProperty('--progress', progress.toFixed(4));
    };

    const request = () => {
        if (frame === null) {
            frame = window.requestAnimationFrame(paint);
        }
    };

    window.addEventListener('scroll', request, { passive: true });
    window.addEventListener('resize', request, { passive: true });
    paint();

    return () => {
        window.removeEventListener('scroll', request);
        window.removeEventListener('resize', request);

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
        }
    };
}
