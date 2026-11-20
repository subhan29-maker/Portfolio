import { initSmoothScroll } from './modules/smooth-scroll.js';
import { initNavigation } from './modules/navigation.js';
import { initReveal } from './modules/reveal.js';
import { initImageFallbacks } from './modules/images.js';
import { initContactForm } from './modules/contact.js';
import { initMotion } from './modules/motion.js';
import { initCursor } from './modules/cursor.js';
import { initSliders } from './modules/slider.js';
import { initLightbox } from './modules/lightbox.js';
import { initParallax } from './modules/parallax.js';
import { initRouteProgress } from './modules/progress.js';
import { initCardFx } from './modules/card-fx.js';
import { initSkillMarquee } from './modules/skill-marquee.js';
import { initSkillShowcase } from './modules/skill-showcase.js';
import { initProjectShowcase } from './modules/project-showcase.js';
import { initPageTransition } from './modules/page-transition.js';

/**
 * Boot the interactive layer.
 *
 * Every module is optional and returns a teardown function, so a missing
 * element can never stop the rest of the site from working.
 */
const boot = () => {
    const cleanups = [];
    let interfaceReleased = false;

    const safely = (factory, onError = null) => {
        try {
            const cleanup = factory();

            if (typeof cleanup === 'function') {
                cleanups.push(cleanup);
            }
        } catch {
            // A decorative failure must not cancel unrelated motion or content.
            onError?.();
        }
    };

    const releaseInterface = () => {
        if (interfaceReleased) return;
        if (document.documentElement.classList.contains('is-ready')
            && !document.documentElement.classList.contains('is-locked')
            && !document.body?.classList.contains('is-locked')) {
            interfaceReleased = true;

            if (document.documentElement.dataset.revealReady === 'true') {
                document.documentElement.classList.remove('reveal-fallback', 'reveal-none');
            }

            return;
        }
        interfaceReleased = true;

        const revealReady = document.documentElement.dataset.revealReady === 'true';

        document.documentElement.classList.add('is-ready');
        document.documentElement.classList.remove('is-locked', 'is-arriving');

        if (revealReady) {
            document.documentElement.classList.remove('reveal-fallback', 'reveal-none');
        } else {
            document.documentElement.classList.add('reveal-fallback');
        }
        if (document.body) {
            document.body.classList.remove('is-locked');
            document.body.style.overflow = '';
        }
        document.querySelector('[data-loader]')?.remove();
        document.querySelector('[data-curtain]')?.classList.add('is-failsafe-hidden');
        document.dispatchEvent(new CustomEvent('intro:done'));
        document.dispatchEvent(new CustomEvent('portfolio:ready'));
    };

    // Resolve once the intro loader has released the page. If the module
    // already ran (for example in a later session), mount immediately.
    const whenReady = (callback) => {
        const root = document.documentElement;

        if (root.classList.contains('is-ready') && !root.classList.contains('is-locked')) {
            callback();

            return () => {};
        }

        document.addEventListener('portfolio:ready', callback, { once: true });

        return () => document.removeEventListener('portfolio:ready', callback);
    };

    // One shared Warp Field renderer for every public page, mounted outside the
    // entry chunk and only after the intro renderer has disposed its context.
    const startWarpField = () => {
        const field = document.querySelector('[data-warp-field]');
        if (!field || field.dataset.warpFieldStarted) return;
        field.dataset.warpFieldStarted = 'true';

        let cancelled = false;
        let mounting = false;
        let idleId = 0;
        let timerId = 0;
        const mount = () => {
            idleId = 0;
            timerId = 0;
            if (cancelled || mounting || !field.isConnected) return;
            mounting = true;

            import('./modules/warp-field.js')
                .then(({ initWarpFieldBackground }) => {
                    if (cancelled || !field.isConnected) return;
                    const cleanup = initWarpFieldBackground(field);
                    if (typeof cleanup === 'function') cleanups.push(cleanup);
                })
                .catch((error) => {
                    field.dataset.warpFieldPhase = 'module-or-mount';
                    field.dataset.warpFieldError = `module-import: ${error?.name ?? 'Error'}: ${error?.message ?? String(error)}`;
                    field.dataset.warpFieldStatus = 'fallback';
                    field.classList.add('is-fallback');
                });
        };

        if ('requestIdleCallback' in window) {
            idleId = window.requestIdleCallback(mount, { timeout: 1200 });
            // Some browsers throttle idle callbacks while a tab is hidden or
            // busy. A normal timer keeps the background from staying missing.
            timerId = window.setTimeout(mount, 1800);
        } else {
            timerId = window.setTimeout(mount, 350);
        }

        cleanups.push(() => {
            cancelled = true;
            if (idleId) window.cancelIdleCallback?.(idleId);
            if (timerId) window.clearTimeout(timerId);
        });
    };

    // The supplied Ribbons WebGL2 component gets one deliberate decorative
    // home (the 404 page) so it never competes with the Warp Field.
    const startRibbons = () => {
        const hosts = Array.from(document.querySelectorAll('[data-ribbons]'));

        if (!hosts.length) {
            return;
        }

        const token = (name, fallback) => {
            const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

            return value || fallback;
        };
        const numeric = (host, key, fallback) => {
            const value = Number(host.dataset[key]);

            return Number.isFinite(value) ? value : fallback;
        };

        import('./modules/ribbons.js')
            .then(({ initRibbons }) => {
                hosts.forEach((host) => {
                    if (!host.isConnected || host.dataset.ribbonsStarted) return;
                    host.dataset.ribbonsStarted = 'true';

                    const cleanup = initRibbons(host, {
                        colors: [
                            token('--acid', '#c8f45a'),
                            token('--iris', '#8a8bff'),
                            token('--cyan', '#7fe3e8'),
                        ],
                        thickness: numeric(host, 'ribbonsThickness', 28),
                        length: 1.35,
                        spread: 16,
                        stiffness: 0.5,
                        bounce: 0.5,
                        shape: host.dataset.ribbonsShape || 'comet',
                        wave: 0,
                        softness: 0.22,
                        fade: true,
                        opacity: numeric(host, 'ribbonsOpacity', 0.55),
                    });

                    if (typeof cleanup === 'function') cleanups.push(cleanup);
                });
            })
            .catch(() => {
                hosts.forEach((host) => host.classList.add('is-fallback'));
            });
    };

    safely(() => whenReady(startWarpField));
    safely(() => whenReady(startRibbons));

    // Do not compete with the intro renderer for a WebGL context. The loader
    // dispatches portfolio:ready only after disposing its scene.
    let heroSceneStarted = false;
    const startHeroScene = () => {
        const mount = () => {
            if (heroSceneStarted) return;
            heroSceneStarted = true;
            const host = document.querySelector('[data-hero-scene]');
            if (!host) return;
            import('./modules/hero-scene.js')
                .then(({ initHeroScene }) => {
                    const cleanup = initHeroScene();
                    if (typeof cleanup === 'function') cleanups.push(cleanup);
                })
                .catch((error) => {
                    host.dataset.heroSceneError = `${error?.name ?? 'Error'}: ${error?.message ?? String(error)}`;
                    host.classList.add('is-fallback');
                });
        };

        whenReady(mount);
    };
    safely(() => {
        import('./modules/loader3d.js')
            .then(({ initLoader }) => {
                let loaderStarted = false;
                safely(() => {
                    const cleanup = initLoader();
                    loaderStarted = true;
                    startHeroScene();
                    return cleanup;
                });
                if (!loaderStarted) releaseInterface();
            })
            .catch(() => {
                releaseInterface();
                startHeroScene();
            });
        return () => {};
    });
    safely(initSmoothScroll);
    safely(initNavigation);
    safely(initReveal);
    safely(initImageFallbacks);
    safely(initContactForm);
    safely(initMotion);
    safely(initCursor);
    safely(initCardFx);
    safely(initProjectShowcase);
    safely(initSkillShowcase);
    safely(initSkillMarquee);
    safely(initSliders);
    safely(initLightbox);
    safely(initParallax);
    safely(initRouteProgress);
    safely(initPageTransition);

    // Final guard if the inline fallback was prevented or a module stalls.
    window.setTimeout(releaseInterface, 6500);

    const teardown = () => {
        cleanups.forEach((cleanup) => {
            try {
                cleanup();
            } catch (error) {
                // Ignore teardown races during navigation.
            }
        });
    };

    window.addEventListener('pagehide', teardown, { once: true });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
