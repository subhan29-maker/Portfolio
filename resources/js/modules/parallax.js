/**
 * Subtle scroll-driven parallax for project imagery.
 *
 * GSAP + ScrollTrigger are used here because they genuinely simplify the
 * scrub/ticker lifecycle; every trigger is reverted on teardown and the whole
 * effect is skipped for reduced motion.
 */
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

export function initParallax() {
    const frames = Array.from(document.querySelectorAll('[data-parallax]'));

    if (frames.length === 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return () => {};
    }

    gsap.registerPlugin(ScrollTrigger);

    const tweens = frames
        .map((frame) => {
            const image = frame.querySelector('img');

            if (!image) {
                return null;
            }

            return gsap.fromTo(
                image,
                { yPercent: -4 },
                {
                    yPercent: 4,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: frame,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: 0.6,
                    },
                },
            );
        })
        .filter(Boolean);

    return () => {
        tweens.forEach((tween) => {
            tween.scrollTrigger?.kill();
            tween.kill();
        });
        gsap.set(frames.map((frame) => frame.querySelector('img')).filter(Boolean), {
            clearProps: 'transform',
        });
    };
}
