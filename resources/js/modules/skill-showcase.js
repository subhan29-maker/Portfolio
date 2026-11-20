/**
 * Skills showcase interactions.
 *
 * The desktop layout expands on hover entirely in CSS. This module adds the
 * deliberate paths: click/keyboard toggles for touch and keyboard visitors,
 * a single open panel at a time, and the pointer position used by the card
 * spotlight. It is intentionally small so a failure leaves every skill name
 * and description in the document.
 */

export function initSkillShowcase() {
    const cards = Array.from(document.querySelectorAll('[data-skill-card]'));

    if (!cards.length) {
        return () => {};
    }

    const fine = window.matchMedia('(hover: hover) and (pointer: fine)');
    const cleanups = [];

    const setExpanded = (card, open) => {
        const toggle = card.querySelector('[data-skill-toggle]');
        const name = card.dataset.skillName || 'skill';

        card.classList.toggle('is-expanded', open);
        toggle?.setAttribute('aria-expanded', String(open));
        toggle?.setAttribute('aria-label', `${open ? 'Hide' : 'Show'} ${name} details`);
    };

    const closeOthers = (current) => {
        cards.forEach((card) => {
            if (card !== current && card.classList.contains('is-expanded')) {
                setExpanded(card, false);
            }
        });
    };

    const toggle = (card) => {
        const open = !card.classList.contains('is-expanded');

        if (open) {
            closeOthers(card);
        }

        setExpanded(card, open);
    };

    cards.forEach((card) => {
        const toggleButton = card.querySelector('[data-skill-toggle]');

        const onToggle = (event) => {
            event.preventDefault();
            event.stopPropagation();
            toggle(card);
        };

        const onCardClick = (event) => {
            if (!window.matchMedia('(hover: none), (pointer: coarse)').matches) {
                return;
            }

            if (event.target.closest('button, a, input, textarea, select, label')) {
                return;
            }

            toggle(card);
        };

        const onKeydown = (event) => {
            if (event.key !== 'Escape' || !card.classList.contains('is-expanded')) {
                return;
            }

            setExpanded(card, false);
            toggleButton?.focus();
        };

        const onPointerMove = (event) => {
            if (!fine.matches) {
                return;
            }

            const rect = card.getBoundingClientRect();
            card.style.setProperty('--spot-x', `${((event.clientX - rect.left) / rect.width) * 100}%`);
            card.style.setProperty('--spot-y', `${((event.clientY - rect.top) / rect.height) * 100}%`);
        };

        const onPointerLeave = () => {
            card.style.removeProperty('--spot-x');
            card.style.removeProperty('--spot-y');
        };

        toggleButton?.addEventListener('click', onToggle);
        card.addEventListener('click', onCardClick);
        card.addEventListener('keydown', onKeydown);
        card.addEventListener('pointermove', onPointerMove, { passive: true });
        card.addEventListener('pointerleave', onPointerLeave);

        cleanups.push(() => {
            toggleButton?.removeEventListener('click', onToggle);
            card.removeEventListener('click', onCardClick);
            card.removeEventListener('keydown', onKeydown);
            card.removeEventListener('pointermove', onPointerMove);
            card.removeEventListener('pointerleave', onPointerLeave);
        });
    });

    return () => cleanups.forEach((cleanup) => cleanup());
}
