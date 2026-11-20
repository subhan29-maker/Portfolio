import gsap from 'gsap';

/** Gentle 3D card tilt; touch and reduced-motion users keep a static card. */
export function initCardFx() {
    if (!matchMedia('(min-width: 900px) and (hover: hover) and (pointer: fine)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};
    const cards = [...document.querySelectorAll('[data-card-fx]')];
    const cleanups = cards.map((card) => {
        const rx = gsap.quickTo(card, 'rotationX', { duration: 0.45, ease: 'power3.out' });
        const ry = gsap.quickTo(card, 'rotationY', { duration: 0.45, ease: 'power3.out' });
        gsap.set(card, { transformPerspective: 1100, transformStyle: 'preserve-3d' });
        const move = (event) => {
            const rect = card.getBoundingClientRect();
            const x = (event.clientX - rect.left) / rect.width;
            const y = (event.clientY - rect.top) / rect.height;
            card.style.setProperty('--spot-x', `${x * 100}%`);
            card.style.setProperty('--spot-y', `${y * 100}%`);
            ry((x - 0.5) * 7);
            rx((0.5 - y) * 6);
        };
        const leave = () => { rx(0); ry(0); card.style.removeProperty('--spot-x'); card.style.removeProperty('--spot-y'); };
        card.addEventListener('pointermove', move, { passive: true });
        card.addEventListener('pointerleave', leave);
        return () => { card.removeEventListener('pointermove', move); card.removeEventListener('pointerleave', leave); gsap.set(card, { clearProps: 'transform,transformPerspective,transformStyle' }); };
    });
    return () => cleanups.forEach((cleanup) => cleanup());
}
