/**
 * Decorative pointer enhancement.
 *
 * The dot follows the pointer almost immediately, the ring settles a little
 * behind it, and a short trail eases in afterwards. Positions are written
 * directly to `transform` from one shared rAF loop that stops as soon as
 * everything has settled, so a fast pointer never queues a backlog of work.
 *
 * Disabled for touch, reduced-motion visitors and any environment without a
 * fine pointer. Native text cursors are preserved for form controls by CSS.
 */

const INTERACTIVE = [
    'a',
    'button',
    '[role="button"]',
    '[data-magnetic]',
    '[data-card-fx]',
    'summary',
    'label[for]',
    '[data-cursor]',
].join(',');

export function initCursor() {
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!fine || reduced) {
        return () => {};
    }

    const make = (className) => {
        const node = document.createElement('span');
        node.className = className;
        node.setAttribute('aria-hidden', 'true');
        document.body.appendChild(node);

        return node;
    };

    const dot = make('cursor');
    const ring = make('cursor-ring');
    const label = document.createElement('span');
    label.className = 'cursor-label';
    ring.appendChild(label);

    const trail = Array.from({ length: 5 }, (_, index) => {
        const node = make('cursor-trail');
        node.style.setProperty('--trail-index', index);

        return node;
    });

    const state = {
        targetX: -100,
        targetY: -100,
        dotX: -100,
        dotY: -100,
        ringX: -100,
        ringY: -100,
        trailX: trail.map(() => -100),
        trailY: trail.map(() => -100),
        positioned: false,
        frame: 0,
    };

    const paint = () => {
        dot.style.transform = `translate3d(${state.dotX}px, ${state.dotY}px, 0) translate(-50%, -50%)`;
        ring.style.transform = `translate3d(${state.ringX}px, ${state.ringY}px, 0) translate(-50%, -50%)`;

        trail.forEach((node, index) => {
            node.style.transform = `translate3d(${state.trailX[index]}px, ${state.trailY[index]}px, 0) translate(-50%, -50%)`;
        });
    };

    const settled = () => {
        const near = (value, target) => Math.abs(value - target) < 0.12;

        if (!near(state.dotX, state.targetX) || !near(state.dotY, state.targetY)) {
            return false;
        }

        if (!near(state.ringX, state.targetX) || !near(state.ringY, state.targetY)) {
            return false;
        }

        return state.trailX.every((x, index) => near(x, state.targetX)
            && near(state.trailY[index], state.targetY));
    };

    const tick = () => {
        state.frame = 0;

        state.dotX += (state.targetX - state.dotX) * 0.62;
        state.dotY += (state.targetY - state.dotY) * 0.62;
        state.ringX += (state.targetX - state.ringX) * 0.2;
        state.ringY += (state.targetY - state.ringY) * 0.2;

        state.trailX = state.trailX.map((x, index) => {
            const ease = 0.34 - index * 0.045;

            return x + (state.targetX - x) * ease;
        });
        state.trailY = state.trailY.map((y, index) => {
            const ease = 0.34 - index * 0.045;

            return y + (state.targetY - y) * ease;
        });

        paint();

        if (!settled()) {
            state.frame = window.requestAnimationFrame(tick);
        }
    };

    const kick = () => {
        if (!state.frame) {
            state.frame = window.requestAnimationFrame(tick);
        }
    };

    const placeAtPointer = () => {
        state.dotX = state.targetX;
        state.dotY = state.targetY;
        state.ringX = state.targetX;
        state.ringY = state.targetY;
        state.trailX = state.trailX.map(() => state.targetX);
        state.trailY = state.trailY.map(() => state.targetY);
        paint();
    };

    const onMove = (event) => {
        if (event.pointerType === 'touch') {
            return;
        }

        state.targetX = event.clientX;
        state.targetY = event.clientY;

        if (!state.positioned) {
            state.positioned = true;
            placeAtPointer();
        }

        document.documentElement.classList.add('has-cursor');
        kick();
    };

    const onOver = (event) => {
        const target = event.target.closest?.(INTERACTIVE);

        if (!target) {
            return;
        }

        const text = target.closest('[data-cursor]')?.dataset.cursor || '';
        ring.classList.add('is-active');
        ring.classList.toggle('has-label', Boolean(text));
        label.textContent = text;
    };

    const onOut = (event) => {
        const target = event.target.closest?.(INTERACTIVE);

        if (!target || target.contains(event.relatedTarget)) {
            return;
        }

        ring.classList.remove('is-active', 'has-label');
        label.textContent = '';
    };

    const onDown = () => {
        ring.classList.add('is-pressed');

        const ripple = make('cursor-ripple');
        ripple.style.left = `${state.dotX}px`;
        ripple.style.top = `${state.dotY}px`;

        const remove = () => ripple.remove();
        ripple.addEventListener('animationend', remove, { once: true });
        window.setTimeout(remove, 900);
    };

    const onUp = () => {
        ring.classList.remove('is-pressed');
    };

    const onLeave = () => {
        document.documentElement.classList.remove('has-cursor');
        ring.classList.remove('is-active', 'has-label', 'is-pressed');
        label.textContent = '';
        state.positioned = false;
    };

    window.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('pointerover', onOver, { passive: true });
    document.addEventListener('pointerout', onOut, { passive: true });
    window.addEventListener('pointerdown', onDown, { passive: true });
    window.addEventListener('pointerup', onUp, { passive: true });
    window.addEventListener('pointercancel', onUp, { passive: true });
    document.documentElement.addEventListener('mouseleave', onLeave);

    return () => {
        window.removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerover', onOver);
        document.removeEventListener('pointerout', onOut);
        window.removeEventListener('pointerdown', onDown);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', onUp);
        document.documentElement.removeEventListener('mouseleave', onLeave);

        if (state.frame) {
            window.cancelAnimationFrame(state.frame);
        }

        document.documentElement.classList.remove('has-cursor');
        [dot, ring, ...trail].forEach((node) => node.remove());
    };
}
