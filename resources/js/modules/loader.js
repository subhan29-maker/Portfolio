/**
 * First-visit intro loader.
 *
 * The loader runs once per browser session, never blocks the document for
 * longer than a hard timeout, and always releases the `is-ready` class so the
 * hero and scroll reveals can play. Returning visitors get an instant reveal
 * instead of a full-screen animation on every navigation.
 */
export function initLoader() {
    const loader = document.querySelector('[data-loader]');
    const root = document.documentElement;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let seen = false;

    try {
        seen = window.sessionStorage.getItem('subhan:intro') === '1';
    } catch (error) {
        seen = false;
    }

    const markSeen = () => {
        try {
            window.sessionStorage.setItem('subhan:intro', '1');
        } catch (error) {
            // Private browsing can block storage; the loader simply shows again.
        }
    };

    const release = () => {
        root.classList.add('is-ready');
        root.classList.remove('is-locked');
        markSeen();
        document.dispatchEvent(new CustomEvent('intro:done'));

        if (!loader) {
            return;
        }

        loader.classList.add('is-done');
        window.setTimeout(() => loader.classList.add('is-hidden'), 1150);
    };

    if (!loader || reduceMotion || seen) {
        if (loader) {
            loader.remove();
        }

        release();

        return () => {};
    }

    const count = loader.querySelector('[data-loader-count]');
    const bar = loader.querySelector('[data-loader-bar]');
    const duration = 2000;
    const started = performance.now();
    let done = false;
    let frame = null;

    const now = () => performance.now() - started;
    const ease = (value) => 1 - Math.pow(1 - Math.min(value, 1), 3);

    const paint = (progress) => {
        const rounded = Math.round(progress);

        if (count) {
            count.textContent = String(rounded).padStart(2, '0');
        }

        if (bar) {
            bar.style.transform = `scaleX(${Math.max(progress / 100, 0.02).toFixed(4)})`;
        }
    };

    const finish = () => {
        if (done) {
            return;
        }

        done = true;

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
            frame = null;
        }

        paint(100);
        window.setTimeout(release, 220);
    };

    const tick = () => {
        const elapsed = now();
        const timeProgress = Math.min(elapsed / duration, 1);
        const progress = Math.min(ease(timeProgress) * 96 + (document.readyState === 'complete' ? 4 : 0), 99);

        paint(progress);

        if (timeProgress >= 1) {
            finish();

            return;
        }

        frame = window.requestAnimationFrame(tick);
    };

    root.classList.add('is-locked');
    frame = window.requestAnimationFrame(tick);

    // A missing load event, a blocked image or a thrown error can never leave
    // the visitor staring at the intro.
    const safety = window.setTimeout(finish, 4000);

    return () => {
        window.clearTimeout(safety);
        root.classList.remove('is-locked');

        if (frame !== null) {
            window.cancelAnimationFrame(frame);
        }
    };
}
