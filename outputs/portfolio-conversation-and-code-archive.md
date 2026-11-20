# Portfolio Conversation and Code Archive

**Archive date:** 2026-11-08  
**Project:** `D:\Projects\portfolio` — Subhan Laravel portfolio  
**Scope:** Recoverable conversation context, supplied requirements, implemented Warp Field source, related public frontend code, verification results, and local-server troubleshooting.

## Important completeness note

This is a **best-effort archive of material still available in the project and current session context**, not a verbatim export of every chat turn. The task-history API denied access (`permission_denied: file transfer access missing, expired or mismatched`), and the two pasted-code attachments are no longer present at their recorded upload paths. Earlier session context was compacted, so exact wording of some older assistant/tool exchanges is unavailable. I have not fabricated missing text. The available original redesign and repair briefs and the current implementation files are included in full below; the missing pasted attachments are explicitly listed in the limitations section.

## Conversation timeline (recoverable summary)

### 2026-11-05 — Redesign request and project selection

The user supplied a mandatory complete Laravel portfolio redesign brief and repository instructions. The target was clarified from `C:\php\subhan-portfolio` to **`D:\Projects\portfolio`**, the existing Subhan portfolio. Requirements included preserving Laravel routes/data/admin/backend behavior, creating a premium responsive 3D design, honoring accessibility/reduced motion, and running Vite/Laravel verification.

The project was audited and the existing dark portfolio was redesigned around a new “Orbit” direction: an asymmetrical hero, Three.js hero sculpture and CSS fallback, animated content, skill marquees, project-card effects, page transitions, and responsive public styling. The implementation stayed in Blade, vanilla JS/CSS, and the existing Three.js stack.

### 2026-11-05 to 2026-11-07 — Repair and visual revision

The user reported that the local page looked too similar to the previous UI and asked for a complete professional moving 3D redesign. The Orbit hero and its 3D visual layers were made more distinct. A missing explicit Blade component prop was found by tests and fixed. The full Laravel suite later passed, and all 33 Laravel routes were listed; Blade templates compiled successfully.

Repeated local-server checks exposed multiple PHP listeners on port 8000 and local HTTP timeouts. The selected project’s source and Vite manifest were verified to contain the redesign; the old starter project at `C:\php\subhan-portfolio` is separate from the chosen project.

### 2026-11-08 12:23 — User-supplied Warp Field effect

The user requested that the supplied Warp Field be added where appropriate instead of the “simpleton UI,” and provided a Three.js/React component bundle with a `streaks` variant and settings: speed `15`, streak opacity `0.60`, tile opacity `0.90`, FOV `75`, hue `0`, saturation `1`, brightness `1`.

Because this Laravel app is Blade + vanilla JS (not React), the visual effect was adapted to the installed Three.js version as a lazy-loaded vanilla JS module, with existing CSS design tokens, reduced-motion handling, a fallback, resize/visibility handling, and WebGL cleanup. It was mounted behind the homepage hero and the prior Ribbons host was replaced there. No React package or additional npm package was installed.

### 2026-11-08 12:30–12:37 — Build and test results

`npm.cmd run build` succeeded and emitted a separate lazy Warp Field chunk. `node --check` passed for the app entrypoint and Warp Field module. `php artisan test --compact` reported **98 passed, 485 assertions**. `php artisan route:list --except-vendor` listed **33 routes**; `php artisan view:cache` and `view:clear` succeeded. Vite warned that the shared Three.js bundle is larger than 500 kB (545.76 kB, 134.67 kB gzipped).

### 2026-11-08 12:41–12:50 — Local page timeout

The user reported that `http://127.0.0.1:8000/` still showed the same page and later supplied a screenshot showing `ERR_CONNECTION_TIMED_OUT`. Diagnostics confirmed the target source and built manifest contain Warp Field, but local HTTP requests from this execution environment were denied before reaching Laravel. Several PHP listeners had been sharing port 8000; old listeners were stopped and a server was started from `D:\Projects\portfolio`.

Firewall inspection reported enabled Domain/Private profiles with default inbound blocking and local firewall rules managed by Group Policy. No existing matching PHP/8000 rule was found. After first refusing a firewall change, the user later authorized a firewall change if necessary. An attempt to add a narrowly scoped rule for `C:\php\php.exe`, TCP port 8000, remote address `127.0.0.1` failed because Windows required administrator elevation. **No firewall rule was added, and the firewall was not disabled or broadened.**

### 2026-11-08 13:02–13:14 — Server commands and stop request

The user asked how to start Artisan and verify port 8000. The commands shared were `php artisan serve --host=127.0.0.1 --port=8000`, `netstat`/`Get-NetTCPConnection`, and a `curl.exe` HTTP probe. The user reported that curl timed out while `Get-NetTCPConnection` showed PID `16692` listening on `127.0.0.1:8000`.

The user then asked to stop the process. The PHP processes started for the preview were stopped, and verification showed **no listener on port 8000**.

### 2026-11-08 13:23 onward — Archive request

The user asked: “all the talk and code we shared together above to end , made me its a file , don't leave a single thing out.” The history API denied access, and the recorded pasted-code attachment paths were unavailable. This archive therefore preserves all recoverable material and marks the missing pieces rather than claiming a complete verbatim transcript.

## Exact local-server commands discussed

```powershell
cd D:\Projects\portfolio
php artisan serve --host=127.0.0.1 --port=8000
```

In another PowerShell window:

```powershell
netstat -ano | findstr ":8000"
Get-NetTCPConnection -LocalPort 8000 -State Listen |
    Select-Object LocalAddress, LocalPort, OwningProcess
curl.exe --noproxy "*" -i --max-time 5 http://127.0.0.1:8000/
```

A proposed rule (not successfully installed; Windows required elevation) was:

```powershell
netsh advfirewall firewall add rule name="Subhan Portfolio PHP localhost 8000" dir=in action=allow program="C:\php\php.exe" protocol=TCP localport=8000 remoteip=127.0.0.1 profile=any edge=no
```

## Verification and final server state

- Vite production build: passed; Warp Field emitted as a lazy chunk.
- JavaScript syntax: passed for `resources/js/app.js` and `resources/js/modules/warp-field.js`.
- Laravel tests: **98 passed (485 assertions)**.
- Laravel routes: **33** listed.
- Blade cache compilation and clearing: passed.
- Live browser rendering could not be confirmed from the agent environment because local socket connections were denied.
- Firewall: enabled; the attempted allow-rule command required elevation and failed. No rule was installed.
- Preview server: stopped on the user’s request; port 8000 was confirmed to have no listener after stopping.
- Packages: no new package was installed for Warp Field.

## Known unavailable material

1. The original attached `pasted_content.txt` Warp Field bundle was not available at its recorded path when this archive was created. The **actual adapted implementation** used in the project is included below.
2. The later `pasted_content_2.txt` attachment was also unavailable at its recorded path; its contents were not recovered or applied.
3. The raw task transcript could not be fetched because the task-history tool returned a permission error. Therefore this file is an archive of recoverable discussion and code, not a claim of a perfect verbatim transcript.

---

## Current Warp Field JavaScript implementation
Source path: `D:\Projects\portfolio\resources\js\modules\warp-field.js`
````text
import * as THREE from 'three';

const RECYCLE_Z = 200;
const RESET_Z = -1800;
const FALLBACK_PALETTE = [0x9bff4b, 0x54d6ff, 0x9d8bff, 0xf4f4ed];

const readNumber = (element, key, fallback) => {
    const value = Number(element.dataset[key]);
    return Number.isFinite(value) ? value : fallback;
};

function tokenColor(name, fallback) {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();

    try {
        return value ? new THREE.Color(value) : new THREE.Color(fallback);
    } catch {
        return new THREE.Color(fallback);
    }
}

function createStreakLayer(group, colors, count, opacity) {
    const geometry = new THREE.BufferGeometry();
    const positions = new Float32Array(count * 6);
    const vertexColors = new Float32Array(count * 6);

    for (let index = 0; index < count; index += 1) {
        const angle = Math.random() * Math.PI * 2;
        const radius = 20 + Math.random() * 800;
        const x = Math.cos(angle) * radius;
        const y = Math.sin(angle) * radius;
        const z = (Math.random() - 0.5) * 2000;
        const length = 50 + Math.random() * 150;
        const color = colors[Math.floor(Math.random() * colors.length)];
        const offset = index * 6;

        positions[offset] = x;
        positions[offset + 1] = y;
        positions[offset + 2] = z;
        positions[offset + 3] = x;
        positions[offset + 4] = y;
        positions[offset + 5] = z + length;
        vertexColors[offset] = color.r;
        vertexColors[offset + 1] = color.g;
        vertexColors[offset + 2] = color.b;
        vertexColors[offset + 3] = color.r;
        vertexColors[offset + 4] = color.g;
        vertexColors[offset + 5] = color.b;
    }

    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    geometry.setAttribute('color', new THREE.BufferAttribute(vertexColors, 3));

    const material = new THREE.LineBasicMaterial({
        vertexColors: true,
        transparent: true,
        opacity,
        blending: THREE.AdditiveBlending,
        depthWrite: false,
        toneMapped: false,
    });
    const streaks = new THREE.LineSegments(geometry, material);
    group.add(streaks);

    return {
        update(step) {
            for (let index = 0; index < count; index += 1) {
                const offset = index * 6;
                positions[offset + 2] += step;
                positions[offset + 5] += step;

                if (positions[offset + 2] > RECYCLE_Z) {
                    const length = positions[offset + 5] - positions[offset + 2];
                    positions[offset + 2] = RESET_Z;
                    positions[offset + 5] = RESET_Z + length;
                }
            }

            geometry.attributes.position.needsUpdate = true;
        },
        dispose() {
            geometry.dispose();
            material.dispose();
        },
    };
}

function createTileLayer(group, colors, count, opacity) {
    const geometry = new THREE.PlaneGeometry(8, 20);
    const tiles = [];

    for (let index = 0; index < count; index += 1) {
        const material = new THREE.MeshBasicMaterial({
            color: colors[Math.floor(Math.random() * colors.length)],
            transparent: true,
            opacity,
            side: THREE.DoubleSide,
            depthWrite: false,
            toneMapped: false,
        });
        const tile = new THREE.Mesh(geometry, material);
        const angle = Math.random() * Math.PI * 2;
        const radius = 100 + Math.random() * 400;
        const z = (Math.random() - 0.5) * 2000;
        const scale = 0.5 + Math.random() * 1.5;

        tile.position.set(Math.cos(angle) * radius, Math.sin(angle) * radius, z);
        tile.lookAt(0, 0, z + 100);
        tile.scale.setScalar(scale);
        group.add(tile);
        tiles.push(tile);
    }

    return {
        update(step) {
            tiles.forEach((tile) => {
                tile.position.z += step;
                if (tile.position.z > RECYCLE_Z) tile.position.z = RESET_Z;
            });
        },
        dispose() {
            geometry.dispose();
            tiles.forEach((tile) => tile.material.dispose());
        },
    };
}

/** Mounts the configured Warp Field (streaks) background on a hero host. */
export function initWarpFieldBackground(host = document.querySelector('[data-warp-field]')) {
    if (!(host instanceof HTMLElement)) return () => {};

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
        host.classList.add('is-fallback');
        return () => host.classList.remove('is-fallback');
    }

    const compact = window.matchMedia('(max-width: 700px)').matches;
    const options = {
        speed: Math.max(0, readNumber(host, 'speed', 15)),
        streakOpacity: Math.min(1, Math.max(0, readNumber(host, 'streakOpacity', 0.6))),
        tileOpacity: Math.min(1, Math.max(0, readNumber(host, 'tileOpacity', 0.9))),
        fov: Math.min(110, Math.max(25, readNumber(host, 'fov', 75))),
        hue: readNumber(host, 'hue', 0),
        saturation: Math.max(0, readNumber(host, 'saturation', 1)),
        brightness: Math.max(0, readNumber(host, 'brightness', 1)),
    };
    const canvas = document.createElement('canvas');
    canvas.className = 'hero__warp-canvas';
    canvas.setAttribute('aria-hidden', 'true');

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: false,
            powerPreference: 'low-power',
        });
    } catch {
        host.classList.add('is-fallback');
        return () => host.classList.remove('is-fallback');
    }

    const palette = [
        tokenColor('--acid', FALLBACK_PALETTE[0]),
        tokenColor('--cyan', FALLBACK_PALETTE[1]),
        tokenColor('--iris', FALLBACK_PALETTE[2]),
        tokenColor('--paper', FALLBACK_PALETTE[3]),
    ];
    const tilePalette = [palette[0], palette[1], palette[3]];
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(options.fov, 1, 0.1, 2000);
    camera.position.z = 0;
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, compact ? 1.1 : 1.5));
    renderer.setClearColor(0x000000, 0);
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    canvas.style.filter = `hue-rotate(${options.hue}deg) saturate(${options.saturation}) brightness(${options.brightness})`;

    const group = new THREE.Group();
    scene.add(group);
    const streakLayer = createStreakLayer(group, palette, compact ? 180 : 400, options.streakOpacity);
    const tileLayer = createTileLayer(group, tilePalette, compact ? 14 : 40, options.tileOpacity);
    const layers = [streakLayer, tileLayer];

    let frame = 0;
    let lastFrame = 0;
    let visible = !document.hidden;
    let disposed = false;
    let rendererDisposed = false;

    const schedule = () => {
        if (!disposed && visible && !document.hidden && !frame) {
            frame = window.requestAnimationFrame(draw);
        }
    };
    const releaseRenderer = () => {
        if (rendererDisposed) return;
        rendererDisposed = true;
        renderer.dispose();
    };
    const fallback = () => {
        host.classList.add('is-fallback');
        host.classList.remove('is-ready');
        if (frame) window.cancelAnimationFrame(frame);
        frame = 0;
        canvas.remove();
        releaseRenderer();
    };
    const resize = () => {
        const { width, height } = host.getBoundingClientRect();
        if (!width || !height || disposed) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    };
    const draw = (now) => {
        frame = 0;
        if (disposed || !visible || document.hidden) return;
        const delta = lastFrame ? Math.min((now - lastFrame) / 1000, 0.05) : 1 / 60;
        lastFrame = now;
        const step = options.speed * delta * 60;

        try {
            layers.forEach((layer) => layer.update(step));
            renderer.render(scene, camera);
            host.classList.add('is-ready');
            host.classList.remove('is-fallback');
            schedule();
        } catch {
            fallback();
        }
    };
    const onVisibilityChange = () => {
        visible = !document.hidden;
        if (!visible && frame) {
            window.cancelAnimationFrame(frame);
            frame = 0;
        }
        if (visible) {
            lastFrame = 0;
            schedule();
        }
    };
    const onContextLost = (event) => {
        event.preventDefault();
        fallback();
    };

    const resizeObserver = typeof ResizeObserver === 'function' ? new ResizeObserver(resize) : null;
    const intersectionObserver = typeof IntersectionObserver === 'function'
        ? new IntersectionObserver(([entry]) => {
            visible = entry?.isIntersecting ?? true;
            if (visible) schedule();
            else if (frame) {
                window.cancelAnimationFrame(frame);
                frame = 0;
            }
        }, { threshold: 0 })
        : null;

    host.appendChild(canvas);
    host.classList.remove('is-fallback');
    resizeObserver?.observe(host);
    intersectionObserver?.observe(host);
    if (!resizeObserver) window.addEventListener('resize', resize, { passive: true });
    document.addEventListener('visibilitychange', onVisibilityChange);
    canvas.addEventListener('webglcontextlost', onContextLost, false);
    resize();
    schedule();

    return () => {
        if (disposed) return;
        disposed = true;
        if (frame) window.cancelAnimationFrame(frame);
        resizeObserver?.disconnect();
        intersectionObserver?.disconnect();
        if (!resizeObserver) window.removeEventListener('resize', resize);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        canvas.removeEventListener('webglcontextlost', onContextLost, false);
        layers.forEach((layer) => layer.dispose());
        releaseRenderer();
        canvas.remove();
        host.classList.remove('is-ready');
    };
}
````

## Current Warp Field CSS
Source path: `D:\Projects\portfolio\resources\css\warp-field.css`
````text
/* Warp Field background — configured as the streaks variant in the home hero. */
.hero--orbit .hero__warp-field {
    position: absolute;
    inset: 0;
    z-index: 1;
    display: block;
    overflow: hidden;
    pointer-events: none;
    opacity: .68;
    mix-blend-mode: screen;
    mask-image: radial-gradient(ellipse 92% 88% at 70% 46%, var(--paper) 25%, transparent 100%);
    -webkit-mask-image: radial-gradient(ellipse 92% 88% at 70% 46%, var(--paper) 25%, transparent 100%);
}

.hero--orbit .hero__warp-canvas {
    position: absolute;
    inset: 0;
    display: block;
    width: 100%;
    height: 100%;
}

.hero--orbit .hero__warp-field::before,
.hero--orbit .hero__warp-field::after {
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    content: "";
}

.hero--orbit .hero__warp-field.is-fallback::before,
html.no-js .hero--orbit .hero__warp-field::before {
    background:
        radial-gradient(ellipse at 72% 42%, color-mix(in srgb, var(--iris) 23%, transparent), transparent 43%),
        radial-gradient(ellipse at 70% 48%, color-mix(in srgb, var(--acid) 13%, transparent), transparent 59%),
        repeating-linear-gradient(166deg, transparent 0 74px, color-mix(in srgb, var(--cyan) 16%, transparent) 75px 76px, transparent 77px 148px);
    opacity: .82;
}

.hero--orbit .hero__warp-field.is-fallback::after,
html.no-js .hero--orbit .hero__warp-field::after {
    inset: -10% -18%;
    background: radial-gradient(ellipse at 50% 50%, color-mix(in srgb, var(--paper) 7%, transparent), transparent 62%);
    animation: warp-field-breathe 8s ease-in-out infinite alternate;
}

.hero--orbit .hero__warp-field.is-ready::before,
.hero--orbit .hero__warp-field.is-ready::after {
    display: none;
}

@keyframes warp-field-breathe {
    from { opacity: .36; transform: translate3d(-1.5%, 0, 0) scale(.98); }
    to { opacity: .76; transform: translate3d(1.5%, -1%, 0) scale(1.03); }
}

@media (max-width: 700px) {
    .hero--orbit .hero__warp-field {
        opacity: .5;
        mask-image: radial-gradient(ellipse 110% 86% at 68% 43%, var(--paper) 20%, transparent 100%);
        -webkit-mask-image: radial-gradient(ellipse 110% 86% at 68% 43%, var(--paper) 20%, transparent 100%);
    }
}

@media (prefers-reduced-motion: reduce) {
    .hero--orbit .hero__warp-field.is-fallback::after,
    html.no-js .hero--orbit .hero__warp-field::after {
        animation: none;
    }
}
````

## Public JavaScript boot entrypoint
Source path: `D:\Projects\portfolio\resources\js\app.js`
````text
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
            return;
        }
        interfaceReleased = true;
        document.documentElement.classList.add('is-ready', 'reveal-fallback');
        document.documentElement.classList.remove('is-locked', 'is-arriving');
        if (document.body) {
            document.body.classList.remove('is-locked');
            document.body.style.overflow = '';
        }
        document.querySelector('[data-loader]')?.remove();
        document.querySelector('[data-curtain]')?.classList.add('is-failsafe-hidden');
        document.dispatchEvent(new CustomEvent('intro:done'));
        document.dispatchEvent(new CustomEvent('portfolio:ready'));
    };

    // Mount the configured Warp Field only on the home hero and outside the entry chunk.
    const startWarpField = () => {
        const field = document.querySelector('[data-warp-field]');
        if (!field || field.dataset.warpFieldStarted) return;
        field.dataset.warpFieldStarted = 'true';

        let cancelled = false;
        let idleId = 0;
        let timerId = 0;
        const mount = () => {
            idleId = 0;
            timerId = 0;
            if (cancelled || !field.isConnected) return;

            import('./modules/warp-field.js')
                .then(({ initWarpFieldBackground }) => {
                    if (cancelled || !field.isConnected) return;
                    const cleanup = initWarpFieldBackground(field);
                    if (typeof cleanup === 'function') cleanups.push(cleanup);
                })
                .catch(() => field.classList.add('is-fallback'));
        };

        if ('requestIdleCallback' in window) {
            idleId = window.requestIdleCallback(mount, { timeout: 1200 });
        } else {
            timerId = window.setTimeout(mount, 350);
        }

        cleanups.push(() => {
            cancelled = true;
            if (idleId) window.cancelIdleCallback?.(idleId);
            if (timerId) window.clearTimeout(timerId);
        });
    };

    // The animated portrait sculpture is also home-only and remains outside the entry chunk.
    const startHeroScene = () => {
        startWarpField();
        const host = document.querySelector('[data-hero-scene]');
        if (!host) return;
        import('./modules/hero-scene.js')
            .then(({ initHeroScene }) => {
                const cleanup = initHeroScene();
                if (typeof cleanup === 'function') cleanups.push(cleanup);
            })
            .catch(() => host.classList.add('is-fallback'));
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
````

## Homepage hero Blade component
Source path: `D:\Projects\portfolio\resources\views\components\hero-orbit.blade.php`
````text
@props(['featuredCount'])

@php
    $heroChips = array_slice($technologies, 0, 3);
    $technologyCount = count($technologies);
@endphp

<section class="hero hero--orbit" id="home" aria-labelledby="hero-title">
    <div class="hero__warp-field" data-warp-field data-variant="streaks" data-speed="15" data-streak-opacity="0.60" data-tile-opacity="0.90" data-fov="75" data-hue="0" data-saturation="1" data-brightness="1" aria-hidden="true"></div>
    <span class="hero__ambient hero__ambient--one" aria-hidden="true"></span>
    <span class="hero__ambient hero__ambient--two" aria-hidden="true"></span>

    <div class="container hero__inner">
        <div class="hero__copy">
            <p class="hero__eyebrow">
                <span class="hero__eyebrow-mark" aria-hidden="true"></span>
                <span>{{ $profile['hero_label'] ?? 'Portfolio' }}</span>
                @if (filled($profile['availability'] ?? null))
                    <span class="hero__eyebrow-divider" aria-hidden="true"></span>
                    <span class="hero__availability">
                        <span class="status-dot" aria-hidden="true"></span>
                        {{ $profile['availability'] }}
                    </span>
                @endif
            </p>

            <h1 class="hero__title" id="hero-title">
                <span class="hero__name" data-split>{{ $profile['name'] }}</span>
                <span class="hero__role">{{ $profile['role'] }}</span>
            </h1>

            @if (filled($profile['hero_headline'] ?? null) && ($profile['hero_headline'] ?? null) !== ($profile['role'] ?? null))
                <p class="hero__headline">{{ $profile['hero_headline'] }}</p>
            @endif

            <p class="hero__lead">{{ $profile['hero_lead'] }}</p>

            <div class="hero__actions">
                <a class="btn btn--accent btn--lg hero__primary" href="{{ route('projects.index') }}" data-magnetic>
                    <span class="btn__label">View projects</span>
                    <x-icon name="arrow-right" />
                </a>
                <a class="hero__secondary" href="{{ route('contact') }}">
                    <span>Get in touch</span>
                    <x-icon name="arrow-up-right" class="icon--sm" />
                </a>
            </div>

            <ul class="hero__micro" aria-label="Core technologies">
                @foreach (array_slice($technologies, 0, 4) as $technology)
                    <li class="tag">{{ $technology }}</li>
                @endforeach
            </ul>

            @if (filled($profile['socials'] ?? []))
                <ul class="hero__socials" aria-label="Elsewhere">
                    @foreach ($profile['socials'] as $social)
                        <li>
                            <a class="hero__social" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                                <x-icon :name="$social['icon']" class="icon--sm" />
                                <span>{{ $social['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <aside class="hero__visual" aria-label="{{ $profile['photo_alt'] }} and animated 3D artwork">
            <div class="hero__scene" data-hero-scene aria-hidden="true">
                <span class="hero__scene-fallback-core"></span>
                <span class="hero__scene-fallback-ring hero__scene-fallback-ring--one"></span>
                <span class="hero__scene-fallback-ring hero__scene-fallback-ring--two"></span>
            </div>

            <span class="hero__orbit hero__orbit--one" aria-hidden="true"><i></i></span>
            <span class="hero__orbit hero__orbit--two" aria-hidden="true"><i></i></span>
            <span class="hero__orbit hero__orbit--three" aria-hidden="true"><i></i></span>

            <figure class="hero__portrait" data-tilt="4">
                <span class="hero__portrait-shine" aria-hidden="true"></span>
                <x-image
                    :src="$profile['photo']"
                    :alt="$profile['photo_alt']"
                    fallback="images/profile/profile-placeholder.svg"
                    :priority="true"
                />
                <figcaption class="hero__portrait-caption">
                    <span class="hero__portrait-status"><span class="status-dot" aria-hidden="true"></span>{{ $profile['name'] }}</span>
                    <span>{{ $profile['role'] }}</span>
                </figcaption>
            </figure>

            @foreach ($heroChips as $chipIndex => $chip)
                <span class="hero__chip hero__chip--{{ ['a', 'b', 'c'][$chipIndex] ?? 'c' }}">
                    <span class="hero__chip-dot" aria-hidden="true"></span>{{ $chip }}
                </span>
            @endforeach

            <span class="hero__visual-coordinate" aria-hidden="true">S / {{ str_pad((string) $technologyCount, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="hero__visual-label" aria-hidden="true">{{ $profile['role'] }}</span>
        </aside>
    </div>

    <div class="container hero__foot">
        <a class="hero__scroll" href="#skills">
            <span class="hero__scroll-icon" aria-hidden="true"><x-icon name="arrow-down" class="icon--sm" /></span>
            <span>Scroll to explore</span>
        </a>
        <div class="hero__foot-meta" aria-label="Portfolio overview">
            <span><b>{{ str_pad((string) $featuredCount, 2, '0', STR_PAD_LEFT) }}</b> selected projects</span>
            <span class="hero__foot-separator" aria-hidden="true"></span>
            <span><b>{{ str_pad((string) $technologyCount, 2, '0', STR_PAD_LEFT) }}</b> tools in use</span>
        </div>
        <span class="hero__foot-index" aria-hidden="true">01 — 05</span>
    </div>
</section>
````

## Public CSS entrypoint
Source path: `D:\Projects\portfolio\resources\css\app.css`
````text
@import "tokens.css";
@import "base.css";
@import "ui.css";
@import "effects.css";
@import "nav.css";
@import "footer.css";
@import "page-hero.css";
@import "cta.css";
@import "hero.css";
@import "home-about.css";
@import "work.css";
@import "about.css";
@import "skills.css";
@import "contact.css";
@import "detail.css";
@import "error.css";
@import "redesign.css";
@import "orbit.css";
@import "warp-field.css";

html.no-js .hero--orbit .hero__headline,
html.no-js .hero--orbit .hero__lead,
html.no-js .hero--orbit .hero__actions,
html.no-js .hero--orbit .hero__micro,
html.no-js .hero--orbit .hero__socials,
html.reveal-fallback .hero--orbit .hero__headline,
html.reveal-fallback .hero--orbit .hero__lead,
html.reveal-fallback .hero--orbit .hero__actions,
html.reveal-fallback .hero--orbit .hero__micro,
html.reveal-fallback .hero--orbit .hero__socials {
    opacity: 1;
    transform: none;
    animation: none;
}

html.no-js .hero--orbit .hero__scene-fallback-core,
html.no-js .hero--orbit .hero__scene-fallback-ring {
    opacity: .78;
}
````

## Homepage Blade view
Source path: `D:\Projects\portfolio\resources\views\home.blade.php`
````text
@extends('layouts.app')

@section('meta_description', $profile['name'].' is a full-stack developer building responsive, database-driven web applications with HTML, CSS, JavaScript, PHP and Laravel.')

@section('content')
    @php
        $skillWords = collect($skillGroups)
            ->flatMap(fn ($group) => collect($group['items'] ?? [])->pluck('name'))
            ->unique()
            ->values()
            ->all();
    @endphp

    <x-hero-orbit :featured-count="$featuredProjects->count()" />

    {{-- The two marquee rows sit immediately after the hero. --}}
    <section class="skills-band" id="skills" aria-labelledby="skills-band-title">
        <div class="container">
            <div class="skills-band__head">
                <div>
                    <p class="section-tag" data-reveal="up">The toolkit</p>
                    <x-reveal-text as="h2" id="skills-band-title" class="skills-band__title">
                        Tools I reach for, <em>every day</em>
                    </x-reveal-text>
                </div>

                <a class="link-arrow" href="{{ route('skills') }}">
                    All skills
                    <x-icon name="arrow-up-right" class="icon--sm" />
                </a>
            </div>
        </div>

        <x-skill-marquee :items="$technologies" direction="left" :speed="66" />
        <x-skill-marquee :items="$skillWords" direction="right" :speed="52" :outline="true" />

        <p class="sr-only">
            Technologies I work with: {{ implode(', ', $technologies) }}.
            Capabilities: {{ implode(', ', $skillWords) }}.
        </p>

        <div class="container">
            <div class="skills-band__foot">
                <p>
                    Grouped by area, not ranked by percentage. The skills page explains how the pieces fit together
                    in a real Laravel project.
                </p>
                <span class="mono muted">{{ str_pad(count($skillWords), 2, '0', STR_PAD_LEFT) }} capabilities</span>
            </div>
        </div>
    </section>

    <section class="section what-i-do" id="what-i-do" aria-labelledby="what-i-do-title">
        <div class="container">
            <div class="what-i-do__head">
                <div class="what-i-do__intro">
                    <p class="section-tag" data-reveal="up">What I do</p>
                    <x-reveal-text
                        as="h2"
                        id="what-i-do-title"
                        class="what-i-do__title"
                        text="I build the interface and the application behind it."
                    />
                </div>

                <div class="what-i-do__copy">
                    <p data-reveal="up">
                        I work with HTML, CSS, JavaScript, PHP and Laravel. What I enjoy most is the point where a
                        careful interface meets a well-structured backend: a form that validates properly, a query
                        that returns exactly what the page needs, and a layout that still reads well on a small phone.
                    </p>
                    <p data-reveal="up" data-reveal-delay="90">
                        I am still early in my career and I would rather say that plainly than inflate it. What I bring
                        is a solid hold on the fundamentals, a habit of reading documentation properly, and a real
                        willingness to keep learning.
                    </p>

                    <div class="what-i-do__actions">
                        <a class="btn btn--ghost" href="{{ route('about') }}">
                            <span class="btn__label">About my process</span>
                            <x-icon name="arrow-right" />
                        </a>
                        <a class="link-arrow" href="{{ route('skills') }}">
                            Explore the stack
                            <x-icon name="arrow-up-right" class="icon--sm" />
                        </a>
                    </div>
                </div>
            </div>

            <div class="what-i-do__grid">
                @foreach ($skillGroups as $index => $group)
                    <article class="what-i-do__card" data-reveal="up" data-reveal-delay="{{ $index * 70 }}">
                        <div class="what-i-do__card-head">
                            <span class="what-i-do__icon" aria-hidden="true">
                                <x-icon :name="$group['icon'] ?? 'sparkle'" />
                            </span>
                            <span class="what-i-do__num" aria-hidden="true">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        </div>

                        <h3 class="what-i-do__card-title">{{ $group['title'] ?? '' }}</h3>
                        <p class="what-i-do__card-summary">{{ $group['summary'] ?? '' }}</p>

                        <ul class="what-i-do__pills" aria-label="{{ $group['title'] ?? 'Skills' }}">
                            @foreach ($group['items'] ?? [] as $item)
                                <li>
                                    <x-skill-pill :name="$item['name']" />
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section work-showcase" id="work" aria-labelledby="work-title">
        <div class="container">
            <div class="section-head">
                <div class="section-head__copy">
                    <p class="section-tag" data-reveal="up">Selected work</p>
                    <x-reveal-text
                        as="h2"
                        id="work-title"
                        class="section-head__title"
                        text="Applications, not just screenshots."
                    />
                    <p class="section-head__lead">
                        A closer look at what I have been building — the problem, the decisions and the technologies
                        behind each one.
                    </p>
                </div>
                <div class="section-head__side">
                    <a class="link-arrow" href="{{ route('projects.index') }}">
                        All projects
                        <x-icon name="arrow-up-right" class="icon--sm" />
                    </a>
                </div>
            </div>

            @if ($featuredProjects->isEmpty())
                <div class="empty-state" data-reveal="up">
                    <x-icon name="layers" />
                    <h3 class="empty-state__title">Projects are being finished</h3>
                    <p>I am writing up the applications I have been building. In the meantime, the skills page shows what I work with.</p>
                    <a class="btn btn--accent btn--sm" href="{{ route('skills') }}">View skills</a>
                </div>
            @else
                <div class="project-grid">
                    @foreach ($featuredProjects as $project)
                        <x-project-card
                            :project="$project"
                            :index="str_pad($loop->index + 1, 2, '0', STR_PAD_LEFT)"
                            :delay="$loop->index * 90"
                            :wide="$loop->first"
                        />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-cta
        eyebrow="Let's talk"
        title="Have something worth building?"
        lead="Share a little about the project and I will reply with an honest answer about whether I am the right fit."
    />
@endsection
````

## Orbit public design layer
Source path: `D:\Projects\portfolio\resources\css\orbit.css`
````text
/* Subhan portfolio — Orbit: a new 3D visual direction for the public website. */
:root{--orbit-line:color-mix(in srgb,var(--paper) 13%,transparent);--orbit-glass:color-mix(in srgb,var(--ink-raise) 84%,transparent);--orbit-glow:0 32px 100px -46px color-mix(in srgb,var(--iris) 58%,transparent);--orbit-ease:cubic-bezier(.2,.8,.2,1)}
body.site{background:radial-gradient(ellipse at 78% 12%,color-mix(in srgb,var(--iris) 10%,transparent),transparent 36%),var(--ink)}.bg3d{display:none}.site-bg{opacity:.35}.site-bg__grid{opacity:.18;background-size:88px 88px;mask-image:radial-gradient(ellipse at 64% 24%,#000,transparent 72%)}.site-header__inner{border-color:var(--orbit-line);background:color-mix(in srgb,var(--ink-raise) 84%,transparent);backdrop-filter:blur(22px) saturate(1.25);-webkit-backdrop-filter:blur(22px) saturate(1.25)}
/* Asymmetric hero stage */
.hero.hero--orbit{position:relative;display:flex;flex-direction:column;min-height:min(960px,max(760px,100svh));padding-top:calc(var(--header-h) + 14px);overflow:clip;isolation:isolate;background:radial-gradient(ellipse at 75% 42%,color-mix(in srgb,var(--iris) 11%,transparent),transparent 38%),linear-gradient(180deg,color-mix(in srgb,var(--ink-soft) 35%,transparent),var(--ink))}.hero--orbit:before{content:"";position:absolute;inset:0;z-index:0;pointer-events:none;opacity:.34;background-image:linear-gradient(var(--orbit-line) 1px,transparent 1px),linear-gradient(90deg,var(--orbit-line) 1px,transparent 1px);background-size:72px 72px;mask-image:radial-gradient(ellipse at 68% 44%,#000,transparent 68%)}.hero--orbit:after{content:"";position:absolute;inset-inline:0;bottom:0;z-index:0;height:18%;background:linear-gradient(180deg,transparent,var(--ink));pointer-events:none}.hero--orbit .hero__ribbons{inset:0;z-index:1;opacity:.78;mask-image:radial-gradient(ellipse at 70% 45%,#000 4%,transparent 78%);-webkit-mask-image:radial-gradient(ellipse at 70% 45%,#000 4%,transparent 78%)}.hero--orbit .hero__ribbons canvas{display:block;width:100%!important;height:100%!important}.hero--orbit .hero__ribbons.is-fallback:before{content:"";position:absolute;top:12%;right:-7%;width:min(72vw,850px);aspect-ratio:1;border-radius:50%;background:conic-gradient(from 35deg,color-mix(in srgb,var(--acid) 24%,transparent),color-mix(in srgb,var(--iris) 35%,transparent),color-mix(in srgb,var(--cyan) 17%,transparent),color-mix(in srgb,var(--coral) 20%,transparent),color-mix(in srgb,var(--acid) 24%,transparent));filter:blur(82px);opacity:.68;animation:orbit-glow-drift 15s ease-in-out infinite alternate}.hero--orbit .hero__ambient{position:absolute;z-index:0;display:block;border:1px solid var(--orbit-line);border-radius:50%;pointer-events:none}.hero--orbit .hero__ambient--one{top:14%;right:-11vw;width:min(59vw,800px);aspect-ratio:1;opacity:.22}.hero--orbit .hero__ambient--two{top:22%;right:-4vw;width:min(46vw,620px);aspect-ratio:1;opacity:.14}.hero--orbit .hero__inner{position:relative;z-index:2;display:grid;flex:1;grid-template-columns:minmax(0,1.04fr) minmax(360px,.96fr);align-items:center;gap:clamp(10px,2vw,36px);width:100%;padding-block:clamp(40px,6.4vh,76px) clamp(30px,4vh,48px)}.hero--orbit .hero__copy{position:relative;z-index:3;max-width:700px}.hero--orbit .hero__eyebrow{display:flex;flex-wrap:wrap;align-items:center;gap:10px 13px;color:var(--muted);font:500 var(--step--2)/1.3 var(--font-mono);letter-spacing:.13em;text-transform:uppercase;animation:orbit-rise .75s var(--orbit-ease) .1s both}.hero--orbit .hero__eyebrow-mark{width:25px;height:1px;background:var(--acid);box-shadow:0 0 16px var(--acid)}.hero--orbit .hero__eyebrow-divider{width:26px;height:1px;background:var(--orbit-line)}.hero--orbit .hero__availability{display:inline-flex;align-items:center;gap:9px;color:var(--paper-dim);letter-spacing:.035em}.hero--orbit .hero__title{display:grid;justify-items:start;margin-top:clamp(26px,4vw,48px);text-transform:none}.hero--orbit .hero__name{display:block;max-width:100%;color:var(--paper);font-size:clamp(5rem,10.2vw,9.3rem);font-weight:800;line-height:.78;letter-spacing:-.095em;text-wrap:nowrap;text-shadow:0 14px 80px color-mix(in srgb,var(--iris) 20%,transparent)}.hero--orbit .hero__name .split-word>span{background:linear-gradient(120deg,var(--paper) 15%,var(--paper-dim) 58%,var(--cyan));background-clip:text;-webkit-background-clip:text;-webkit-text-fill-color:transparent}.hero--orbit .hero__role{display:block;max-width:14ch;margin-top:clamp(18px,2.7vw,31px);color:var(--acid);font:500 clamp(1.8rem,3.4vw,3.35rem)/1.03 var(--font-display);letter-spacing:-.062em;text-wrap:balance}.hero--orbit .hero__headline{max-width:34ch;margin-top:19px;color:var(--paper);font:500 clamp(1rem,1.35vw,1.2rem)/1.5 var(--font-display)}.hero--orbit .hero__lead{max-width:53ch;margin-top:16px;color:var(--muted);font-size:clamp(.98rem,1.13vw,1.08rem);line-height:1.78}.hero--orbit .hero__headline,.hero--orbit .hero__lead,.hero--orbit .hero__actions,.hero--orbit .hero__micro,.hero--orbit .hero__socials{opacity:0;transform:translateY(18px)}html.is-ready .hero--orbit .hero__headline,html.is-ready .hero--orbit .hero__lead,html.is-ready .hero--orbit .hero__actions,html.is-ready .hero--orbit .hero__micro,html.is-ready .hero--orbit .hero__socials{animation:orbit-rise .82s var(--orbit-ease) both}html.is-ready .hero--orbit .hero__headline{animation-delay:.38s}html.is-ready .hero--orbit .hero__lead{animation-delay:.48s}html.is-ready .hero--orbit .hero__actions{animation-delay:.58s}html.is-ready .hero--orbit .hero__micro{animation-delay:.68s}html.is-ready .hero--orbit .hero__socials{animation-delay:.78s}.hero--orbit .hero__actions{display:flex;flex-wrap:wrap;align-items:center;gap:20px;margin-top:clamp(26px,3vw,38px)}.hero--orbit .hero__primary{min-height:56px;padding-inline:24px;border-radius:var(--r-pill);box-shadow:0 18px 50px -27px color-mix(in srgb,var(--acid) 80%,transparent)}.hero--orbit .hero__secondary{display:inline-flex;align-items:center;gap:11px;padding:12px 3px;color:var(--paper-dim);font-size:.92rem;transition:color .25s,gap .35s var(--orbit-ease)}.hero--orbit .hero__secondary:hover{gap:16px;color:var(--acid)}.hero--orbit .hero__micro{display:flex;flex-wrap:wrap;gap:8px;margin-top:27px}.hero--orbit .hero__micro .tag{padding:7px 12px;border-color:var(--orbit-line);background:color-mix(in srgb,var(--ink-raise) 78%,transparent);color:var(--paper-dim);font-size:.65rem}.hero--orbit .hero__socials{display:flex;flex-wrap:wrap;gap:18px;margin-top:22px}.hero--orbit .hero__social{display:inline-flex;align-items:center;gap:7px;color:var(--muted);font-size:.78rem;transition:color .25s,transform .3s var(--orbit-ease)}.hero--orbit .hero__social:hover{color:var(--cyan);transform:translateY(-2px)}
/* Self-animating Three.js sculpture; CSS orbital substitute on compact devices. */
.hero--orbit .hero__visual{position:relative;display:grid;place-items:center;align-self:stretch;min-width:0;min-height:clamp(430px,42vw,640px);perspective:1200px;transform-style:preserve-3d}.hero--orbit .hero__scene{position:absolute;inset:-4%;z-index:0;display:grid;place-items:center;overflow:visible;pointer-events:none;background:radial-gradient(circle,color-mix(in srgb,var(--iris) 18%,transparent),transparent 58%)}.hero--orbit .hero__scene-canvas{width:100%!important;height:100%!important}.hero--orbit .hero__scene-fallback-core{position:absolute;width:38%;aspect-ratio:1;border:1px solid color-mix(in srgb,var(--cyan) 50%,transparent);border-radius:42% 58% 46% 54%;background:radial-gradient(circle at 33% 27%,color-mix(in srgb,var(--paper) 78%,transparent),color-mix(in srgb,var(--iris) 45%,transparent) 13%,color-mix(in srgb,var(--ink) 95%,transparent) 70%);box-shadow:inset -20px -30px 60px color-mix(in srgb,var(--iris) 34%,transparent),0 0 100px color-mix(in srgb,var(--iris) 26%,transparent);opacity:0;transform:rotateX(64deg) rotateY(-23deg)}.hero--orbit .hero__scene-fallback-ring{position:absolute;width:73%;aspect-ratio:1;border:1px solid color-mix(in srgb,var(--acid) 39%,transparent);border-radius:50%;opacity:0;transform:rotateX(68deg) rotateY(-20deg)}.hero--orbit .hero__scene-fallback-ring--two{width:88%;border-color:color-mix(in srgb,var(--coral) 34%,transparent);transform:rotateX(70deg) rotateY(23deg) rotateZ(38deg)}.hero--orbit .hero__scene.is-fallback .hero__scene-fallback-core,.hero--orbit .hero__scene.is-fallback .hero__scene-fallback-ring{opacity:.86}.hero--orbit .hero__scene.is-fallback .hero__scene-fallback-core{animation:orbit-core 9s ease-in-out infinite alternate}.hero--orbit .hero__scene.is-fallback .hero__scene-fallback-ring--one{animation:orbit-spin 26s linear infinite}.hero--orbit .hero__scene.is-fallback .hero__scene-fallback-ring--two{animation:orbit-spin-reverse 33s linear infinite}.hero--orbit .hero__orbit{position:absolute;z-index:1;display:block;width:93%;aspect-ratio:1;border:1px solid color-mix(in srgb,var(--paper) 10%,transparent);border-radius:50%;pointer-events:none;transform-style:preserve-3d;animation:orbit-spin 38s linear infinite}.hero--orbit .hero__orbit:before{content:"";position:absolute;inset:10%;border:1px dashed color-mix(in srgb,var(--paper) 9%,transparent);border-radius:inherit}.hero--orbit .hero__orbit i{position:absolute;top:10%;left:23%;width:8px;height:8px;border-radius:50%;background:var(--acid);box-shadow:0 0 22px color-mix(in srgb,var(--acid) 85%,transparent)}.hero--orbit .hero__orbit--two{width:78%;border-color:color-mix(in srgb,var(--iris) 25%,transparent);animation:orbit-spin-reverse 31s linear infinite}.hero--orbit .hero__orbit--two i{top:auto;bottom:16%;left:79%;width:6px;height:6px;background:var(--coral)}.hero--orbit .hero__orbit--three{width:107%;border-color:color-mix(in srgb,var(--cyan) 17%,transparent);animation-duration:52s}.hero--orbit .hero__portrait{position:relative;z-index:2;width:min(61%,342px);aspect-ratio:4/5.15;overflow:hidden;border:1px solid color-mix(in srgb,var(--paper) 32%,transparent);border-radius:48% 48% 22px 22px;background:var(--surface-solid);box-shadow:0 44px 120px -42px color-mix(in srgb,var(--iris) 44%,transparent);transform-style:preserve-3d;animation:portrait-float 7s ease-in-out infinite;will-change:transform}.hero--orbit .hero__portrait:before{content:"";position:absolute;inset:0;z-index:1;border-radius:inherit;background:linear-gradient(180deg,color-mix(in srgb,var(--iris) 7%,transparent),transparent 42%,color-mix(in srgb,var(--ink) 72%,transparent));pointer-events:none}.hero--orbit .hero__portrait .media__image,.hero--orbit .hero__portrait>img{width:100%;height:100%;aspect-ratio:4/5.15;object-fit:cover;object-position:center 18%;transform:scale(1.02);filter:saturate(.92) contrast(1.04);transition:transform 1s var(--orbit-ease),filter .6s}.hero--orbit .hero__portrait:hover .media__image,.hero--orbit .hero__portrait:hover>img{transform:scale(1.07);filter:saturate(1.08)}.hero--orbit .hero__portrait-shine{position:absolute;inset:-45%;z-index:2;pointer-events:none;opacity:.2;background:linear-gradient(110deg,transparent 40%,color-mix(in srgb,var(--paper) 34%,transparent) 48%,transparent 56%);transform:translateX(-42%) rotate(8deg);animation:portrait-sheen 9s ease-in-out 2s infinite}.hero--orbit .hero__portrait-caption{position:absolute;right:11px;bottom:11px;left:11px;z-index:3;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:11px 13px;border:1px solid color-mix(in srgb,var(--paper) 20%,transparent);border-radius:var(--r-pill);background:color-mix(in srgb,var(--ink) 75%,transparent);backdrop-filter:blur(15px);color:var(--paper-dim);font:500 .56rem/1.3 var(--font-mono);letter-spacing:.04em;text-transform:uppercase}.hero--orbit .hero__portrait-status{display:inline-flex;align-items:center;gap:8px;color:var(--paper);white-space:nowrap}.hero--orbit .hero__portrait-caption>span:last-child{max-width:45%;overflow:hidden;text-align:right;text-overflow:ellipsis;white-space:nowrap}.hero--orbit .hero__chip{position:absolute;z-index:4;display:inline-flex;align-items:center;gap:9px;padding:11px 15px;border:1px solid var(--orbit-line);border-radius:var(--r-pill);background:color-mix(in srgb,var(--ink-raise) 84%,transparent);box-shadow:0 16px 40px -28px var(--ink);backdrop-filter:blur(16px);color:var(--paper-dim);font:500 .64rem/1 var(--font-mono);letter-spacing:.04em;text-transform:uppercase;animation:chip-float 6.5s ease-in-out infinite}.hero--orbit .hero__chip-dot{width:6px;height:6px;flex:none;border-radius:50%;background:var(--acid);box-shadow:0 0 12px var(--acid)}.hero--orbit .hero__chip--a{top:18%;left:4%;animation-delay:-1.3s}.hero--orbit .hero__chip--b{top:51%;right:0;animation-delay:-3.4s}.hero--orbit .hero__chip--c{bottom:13%;left:10%;animation-delay:-4.5s}.hero--orbit .hero__visual-coordinate,.hero--orbit .hero__visual-label{position:absolute;z-index:3;color:var(--muted-2);font:500 .57rem/1.3 var(--font-mono);letter-spacing:.15em;text-transform:uppercase;writing-mode:vertical-rl}.hero--orbit .hero__visual-coordinate{top:13%;right:8%}.hero--orbit .hero__visual-label{bottom:18%;left:1%;transform:rotate(180deg)}.hero--orbit .hero__foot{position:relative;z-index:3;display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:18px;padding-block:17px 22px;border-top:1px solid var(--orbit-line);color:var(--muted);font:500 .61rem/1.4 var(--font-mono);letter-spacing:.1em;text-transform:uppercase}.hero--orbit .hero__scroll{display:inline-flex;align-items:center;gap:11px;width:max-content;transition:color .25s}.hero--orbit .hero__scroll:hover{color:var(--acid)}.hero--orbit .hero__scroll-icon{display:grid;place-items:center;width:32px;height:32px;border:1px solid var(--orbit-line);border-radius:50%;animation:scroll-bob 2.6s ease-in-out infinite}.hero--orbit .hero__foot-meta{display:flex;align-items:center;justify-content:center;gap:16px}.hero--orbit .hero__foot-meta span{display:inline-flex;align-items:center;gap:8px;white-space:nowrap}.hero--orbit .hero__foot-meta b{color:var(--paper);font:600 .84rem/1 var(--font-display)}.hero--orbit .hero__foot-separator{width:1px;height:17px;background:var(--orbit-line)}.hero--orbit .hero__foot-index{justify-self:end;color:var(--muted-2)}
/* Two real-data infinite lanes and rebuilt section rhythm */
.skills-band{position:relative;padding-block:clamp(72px,9vw,128px);overflow:hidden;border-block:1px solid var(--orbit-line);background:linear-gradient(120deg,color-mix(in srgb,var(--ink-raise) 86%,transparent),color-mix(in srgb,var(--ink-soft) 55%,transparent))}.skills-band__title{max-width:15ch;margin-top:15px;font-size:clamp(2.1rem,5.1vw,4.55rem);line-height:.98;letter-spacing:-.07em}.skills-band__title em{color:var(--acid);font-family:var(--font-serif);font-weight:400}.skills-band__head{align-items:end;margin-bottom:clamp(28px,4vw,50px)}.skill-marquee{padding-block:10px;mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent);-webkit-mask-image:linear-gradient(90deg,transparent,#000 8%,#000 92%,transparent)}.skill-chip{min-height:54px;padding-inline:clamp(17px,2.2vw,28px);border-color:var(--orbit-line);background:color-mix(in srgb,var(--ink-raise) 82%,transparent);color:var(--paper-dim);font:600 clamp(.95rem,1.45vw,1.2rem)/1 var(--font-display)}.skill-chip:before{width:6px;height:6px;background:var(--acid);box-shadow:0 0 14px color-mix(in srgb,var(--acid) 75%,transparent)}.section{padding-block:clamp(84px,10vw,144px)}.section-head__title{max-width:12ch;margin-top:15px;font-size:clamp(2.4rem,6vw,5.4rem);line-height:.94;letter-spacing:-.075em}.section-head__lead{max-width:53ch;line-height:1.75}.what-i-do__head{grid-template-columns:minmax(0,1.05fr) minmax(300px,.75fr);gap:clamp(36px,8vw,112px);align-items:end}.what-i-do__title{max-width:12ch;margin-top:16px;font-size:clamp(2.4rem,5.7vw,5.4rem);line-height:.93;letter-spacing:-.075em}.what-i-do__copy{gap:15px;color:var(--muted);line-height:1.8}.what-i-do__grid{gap:14px;margin-top:clamp(42px,7vw,84px)}.what-i-do__card{position:relative;min-height:240px;padding:clamp(22px,3vw,34px);overflow:hidden;border:1px solid var(--orbit-line);border-radius:var(--r-md);background:linear-gradient(145deg,color-mix(in srgb,var(--surface-solid) 86%,transparent),color-mix(in srgb,var(--ink-raise) 95%,transparent));transition:transform .45s var(--orbit-ease),border-color .3s,box-shadow .4s}.what-i-do__card:before{content:"";position:absolute;top:-110px;right:-110px;width:220px;aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--iris) 18%,transparent),transparent 70%);transition:transform .6s var(--orbit-ease)}.what-i-do__card:hover{transform:translateY(-5px);border-color:color-mix(in srgb,var(--cyan) 34%,var(--orbit-line));box-shadow:var(--orbit-glow)}.what-i-do__card:hover:before{transform:scale(1.4)}.what-i-do__icon{width:48px;height:48px;border:1px solid var(--orbit-line);border-radius:15px;background:color-mix(in srgb,var(--iris) 12%,transparent);color:var(--cyan)}.what-i-do__card-title{margin-top:27px;font-size:clamp(1.3rem,2.1vw,1.65rem);letter-spacing:-.045em}.what-i-do__card-summary{margin-top:10px;color:var(--muted);line-height:1.7}
/* Project cards: asymmetrical gallery, true covers, spotlight and hover depth. */
.project-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:clamp(15px,2vw,25px);perspective:1400px}.pcard-wrap{grid-column:span 6;min-width:0}.pcard-wrap--wide{grid-column:1/-1}.pcard{border-radius:var(--r-md)}.pcard:after{z-index:5;background:linear-gradient(130deg,var(--acid),var(--iris),var(--cyan))}.pcard__link{border-color:var(--orbit-line);background:linear-gradient(150deg,color-mix(in srgb,var(--surface-solid) 88%,transparent),color-mix(in srgb,var(--ink-raise) 96%,transparent))}.pcard__link:hover{box-shadow:var(--orbit-glow),var(--shadow-deep)}.pcard__spot{z-index:4;background:radial-gradient(320px circle at var(--spot-x,50%) var(--spot-y,50%),color-mix(in srgb,var(--iris) 23%,transparent),transparent 72%)}.pcard__media{aspect-ratio:16/9.5;border-bottom-color:var(--orbit-line)}.pcard__media .media__image{aspect-ratio:16/9.5;object-fit:cover;transition:transform 1s var(--orbit-ease),filter .6s}.pcard__link:hover .pcard__media .media__image{transform:scale(1.07);filter:saturate(1.08)}.pcard__body{gap:12px;padding:clamp(20px,2.4vw,30px)}.pcard__title{font-size:clamp(1.55rem,2.6vw,2.25rem);letter-spacing:-.055em}.pcard__summary{color:var(--muted);line-height:1.7}.pcard-wrap--wide .pcard__link{display:grid;grid-template-columns:1.2fr .8fr;align-items:stretch}.pcard-wrap--wide .pcard__media{min-height:320px;height:100%;aspect-ratio:auto;border-right:1px solid var(--orbit-line);border-bottom:0}.pcard-wrap--wide .pcard__body{align-content:center;padding:clamp(28px,4.5vw,62px)}
/* Editorial secondary-page headers and consistent surfaces */
.page-hero{position:relative;padding-top:calc(var(--header-h) + clamp(66px,8.5vw,120px));padding-bottom:clamp(48px,6.5vw,86px);overflow:clip;isolation:isolate}.page-hero:before{content:"";position:absolute;top:8%;right:-8%;z-index:-1;width:min(58vw,760px);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,color-mix(in srgb,var(--iris) 19%,transparent),transparent 66%);filter:blur(24px);pointer-events:none}.page-hero__top{display:flex;align-items:center;justify-content:space-between;gap:16px;padding-bottom:20px;border-bottom:1px solid var(--orbit-line)}.page-hero__index{color:var(--muted-2);font:500 .65rem/1.2 var(--font-mono);letter-spacing:.15em;text-transform:uppercase}.page-hero__index b{color:var(--acid);font-weight:500}.page-hero__title{max-width:1050px;margin-top:clamp(30px,4.5vw,58px);font-size:clamp(3rem,8.5vw,7.6rem);line-height:.91;letter-spacing:-.078em}.page-hero__title em{color:var(--acid);font-family:var(--font-serif);font-weight:400;font-style:italic}.page-hero__title .outline{color:transparent;-webkit-text-stroke:1px color-mix(in srgb,var(--paper) 42%,transparent)}.page-hero__foot{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:end;gap:24px;margin-top:clamp(30px,4vw,48px)}.page-hero__lead{max-width:65ch;color:var(--muted);font-size:clamp(1rem,1.23vw,1.12rem);line-height:1.75}.page-hero__meta{display:inline-flex;align-items:center;gap:9px;padding:10px 15px;border:1px solid var(--orbit-line);border-radius:var(--r-pill);background:var(--orbit-glass);color:var(--paper-dim);font:500 .61rem/1.2 var(--font-mono);letter-spacing:.08em;text-transform:uppercase;white-space:nowrap}.story-grid{grid-template-columns:minmax(260px,.76fr) minmax(0,1.24fr);gap:clamp(34px,8vw,110px)}.story-portrait{position:sticky;top:calc(var(--header-h) + 36px)}.story-portrait__frame{overflow:hidden;border:1px solid var(--orbit-line);border-radius:46% 46% var(--r-md) var(--r-md);box-shadow:var(--orbit-glow)}.story-portrait__frame .media__image{width:100%;aspect-ratio:4/5;object-fit:cover}.story-copy__title,.journey__title,.process-head__title{font-size:clamp(2.2rem,4.5vw,4.2rem);line-height:.98;letter-spacing:-.065em}.story-copy__text{color:var(--muted);line-height:1.8}.timeline,.fact-grid,.principle-list,.timeline__item,.fact-grid__row,.principle{border-color:var(--orbit-line)}.skill-group,.skill-panel,.detail-block,.detail-card,.contact-panel,.contact-hints,.contact-form-card{border-color:var(--orbit-line);background:linear-gradient(150deg,color-mix(in srgb,var(--surface-solid) 86%,transparent),color-mix(in srgb,var(--ink-raise) 95%,transparent));backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px)}.contact-form-card,.contact-panel,.contact-hints{border-radius:var(--r-md)}.contact-form .input,.contact-form .textarea,.contact-form .select{border-color:var(--orbit-line);border-radius:13px;background:color-mix(in srgb,var(--ink) 68%,transparent)}.contact-form .input:focus,.contact-form .textarea:focus,.contact-form .select:focus{border-color:var(--iris);background:color-mix(in srgb,var(--ink) 86%,transparent);box-shadow:0 0 0 4px color-mix(in srgb,var(--iris) 15%,transparent);outline:none}.detail-cover,.detail-block,.detail-card,.contact-form-card{box-shadow:var(--orbit-glow)}.cta-panel{position:relative;overflow:hidden;border-color:color-mix(in srgb,var(--iris) 35%,var(--orbit-line));background:radial-gradient(ellipse at 88% 18%,color-mix(in srgb,var(--iris) 20%,transparent),transparent 36%),linear-gradient(135deg,color-mix(in srgb,var(--ink-soft) 88%,transparent),color-mix(in srgb,var(--ink-raise) 96%,transparent));box-shadow:var(--orbit-glow)}.cta-panel__orbit{position:absolute;top:-42%;right:-8%;width:min(55vw,620px);aspect-ratio:1;border:1px solid color-mix(in srgb,var(--iris) 25%,transparent);border-radius:50%;animation:orbit-spin 55s linear infinite;pointer-events:none}.cta-panel__orbit:before,.cta-panel__orbit:after{content:"";position:absolute;inset:12%;border:1px dashed color-mix(in srgb,var(--cyan) 24%,transparent);border-radius:50%;transform:rotateX(65deg)}.cta-panel__orbit:after{inset:23%;border-color:color-mix(in srgb,var(--acid) 22%,transparent);transform:rotateY(58deg)}.site-footer{border-top:1px solid var(--orbit-line)}
@keyframes orbit-rise{from{opacity:0;transform:translateY(20px)}to{opacity:1;transform:translateY(0)}}@keyframes orbit-glow-drift{to{transform:translate3d(-5%,4%,0) rotate(25deg) scale(1.08)}}@keyframes orbit-spin{from{transform:rotateX(67deg) rotateY(-16deg) rotateZ(0)}to{transform:rotateX(67deg) rotateY(-16deg) rotateZ(360deg)}}@keyframes orbit-spin-reverse{from{transform:rotateX(72deg) rotateY(23deg) rotateZ(0)}to{transform:rotateX(72deg) rotateY(23deg) rotateZ(-360deg)}}@keyframes orbit-core{from{transform:translateY(-6px) rotateX(62deg) rotateY(-20deg) rotateZ(-18deg)}to{transform:translateY(10px) rotateX(67deg) rotateY(-10deg) rotateZ(18deg)}}@keyframes portrait-float{0%,100%{transform:translateY(0) rotateZ(-1deg)}50%{transform:translateY(-9px) rotateZ(1deg)}}@keyframes portrait-sheen{0%,55%{transform:translateX(-50%) rotate(8deg);opacity:0}68%{opacity:.2}88%,100%{transform:translateX(55%) rotate(8deg);opacity:0}}@keyframes chip-float{0%,100%{transform:translate3d(0,0,0)}50%{transform:translate3d(0,-9px,0)}}@keyframes scroll-bob{0%,100%{transform:translateY(0)}50%{transform:translateY(5px)}}
@media(max-width:1100px){.hero--orbit .hero__inner{grid-template-columns:minmax(0,1fr) minmax(320px,.8fr)}.hero--orbit .hero__name{font-size:clamp(4.7rem,10.7vw,8rem)}.hero--orbit .hero__visual{min-height:480px}.hero--orbit .hero__portrait{width:min(66%,310px)}}@media(max-width:900px){.hero.hero--orbit{min-height:auto}.hero--orbit .hero__inner{grid-template-columns:minmax(0,1fr) minmax(280px,.76fr);gap:5px}.hero--orbit .hero__visual{min-height:430px}.hero--orbit .hero__name{font-size:clamp(4.2rem,10vw,6.7rem)}.hero--orbit .hero__role{font-size:clamp(1.8rem,3.3vw,2.7rem)}.what-i-do__head{grid-template-columns:1fr;gap:25px}}
@media(max-width:700px){.hero.hero--orbit{min-height:auto;padding-top:calc(var(--header-h) + 24px)}.hero--orbit .hero__inner{grid-template-columns:1fr;gap:0;padding-top:38px;padding-bottom:18px}.hero--orbit .hero__copy{max-width:none}.hero--orbit .hero__title{margin-top:29px}.hero--orbit .hero__name{font-size:clamp(4rem,17.5vw,7.3rem)}.hero--orbit .hero__role{max-width:15ch;margin-top:15px;font-size:clamp(1.8rem,7vw,2.8rem)}.hero--orbit .hero__visual{min-height:min(96vw,420px);margin-top:16px}.hero--orbit .hero__scene{inset:-3%}.hero--orbit .hero__portrait{width:min(57%,244px)}.hero--orbit .hero__orbit{width:88%}.hero--orbit .hero__orbit--two{width:76%}.hero--orbit .hero__orbit--three{width:100%}.hero--orbit .hero__chip{padding:9px 11px;font-size:.54rem}.hero--orbit .hero__chip--a{top:15%;left:2%}.hero--orbit .hero__chip--b{top:48%;right:0}.hero--orbit .hero__chip--c{bottom:10%;left:4%}.hero--orbit .hero__foot{grid-template-columns:1fr;justify-items:start;gap:11px;padding-top:15px}.hero--orbit .hero__foot-meta{justify-content:flex-start;gap:12px;font-size:.55rem}.hero--orbit .hero__foot-index{display:none}.hero--orbit .hero__ambient--one{top:18%;right:-35%;width:95vw}.hero--orbit .hero__ambient--two{top:23%;right:-24%;width:75vw}.hero--orbit .hero__ribbons{opacity:.4}.skills-band__head{align-items:flex-start;flex-direction:column}.skills-band__foot{flex-direction:column}.what-i-do__grid{grid-template-columns:1fr}.what-i-do__card{min-height:auto}.project-grid{grid-template-columns:1fr}.pcard-wrap,.pcard-wrap--wide{grid-column:auto}.pcard-wrap--wide .pcard__link{display:flex}.pcard-wrap--wide .pcard__media{min-height:0;aspect-ratio:16/10;border-right:0;border-bottom:1px solid var(--orbit-line)}.pcard-wrap--wide .pcard__body{padding:22px}.page-hero{padding-top:calc(var(--header-h) + 46px)}.page-hero__title{font-size:clamp(2.8rem,12vw,5rem)}.page-hero__foot{grid-template-columns:1fr;align-items:start;gap:16px}.story-grid,.journey__grid,.focus-grid,.process-grid,.contact-layout,.detail-layout{grid-template-columns:1fr}.story-portrait,.detail-aside{position:static}.detail-aside{order:-1}.cta-panel__orbit{top:-12%;right:-32%;width:88vw}}@media(max-width:390px){.hero--orbit .hero__name{font-size:clamp(3.65rem,16.5vw,4.4rem)}.hero--orbit .hero__eyebrow{gap:8px;letter-spacing:.08em}.hero--orbit .hero__eyebrow-divider{display:none}.hero--orbit .hero__actions{gap:10px}.hero--orbit .hero__primary{min-height:51px;padding-inline:17px}.hero--orbit .hero__foot-meta{flex-wrap:wrap}.hero--orbit .hero__foot-separator{display:none}}@media(prefers-reduced-motion:reduce){.hero--orbit .hero__scene-canvas{display:none}.hero--orbit .hero__scene-fallback-core,.hero--orbit .hero__scene-fallback-ring{opacity:.78}.hero--orbit .hero__portrait,.hero--orbit .hero__portrait-shine,.hero--orbit .hero__orbit,.hero--orbit .hero__chip,.hero--orbit .hero__scroll-icon,.cta-panel__orbit{animation:none!important}.hero--orbit .hero__ribbons.is-fallback:before{animation:none}.hero--orbit .hero__headline,.hero--orbit .hero__lead,.hero--orbit .hero__actions,.hero--orbit .hero__micro,.hero--orbit .hero__socials{opacity:1;transform:none}}
````

## Public redesign finishing layer
Source path: `D:\Projects\portfolio\resources\css\redesign.css`
````text
/* Public portfolio finish layer: Midnight Atelier kept intact, with deeper glass and motion. */
:root {
    --atelier-glass: color-mix(in srgb, var(--ink-raise) 76%, transparent);
    --atelier-hairline: color-mix(in srgb, var(--paper) 11%, transparent);
    --atelier-glow: 0 30px 90px -48px color-mix(in srgb, var(--iris) 60%, transparent);
}

html { background: var(--ink); }
body.site { background-color: transparent; }
.site-main { isolation: isolate; }
.bg3d { position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none; opacity: .66; }
.bg3d canvas { display: block; width: 100%; height: 100%; }
.bg3d.is-fallback {
    background: radial-gradient(ellipse at 78% 20%, color-mix(in srgb, var(--iris) 14%, transparent), transparent 52%),
                radial-gradient(ellipse at 14% 74%, color-mix(in srgb, var(--acid) 7%, transparent), transparent 46%);
}
.site-bg { z-index: 0; opacity: .45; }
.site-bg__grid { opacity: .28; }
.site-main { position: relative; z-index: 1; }

/* Intro loader: split curtain, wireframe canvas, paced text and readable fallback. */
.loader { overflow: hidden; isolation: isolate; background: var(--ink); }
.loader::before { z-index: 0; opacity: .8; }
.loader__panel { position: absolute; inset-inline: 0; height: 50.5%; z-index: 1; background: var(--ink); pointer-events: none; }
.loader__panel--top { top: 0; transform-origin: top; }
.loader__panel--bottom { bottom: 0; transform-origin: bottom; }
.loader__canvas { position: absolute; inset: 0; z-index: 2; width: 100%; height: 100%; opacity: .76; }
.loader__inner { z-index: 3; }
.loader__brand { perspective: 650px; color: var(--paper); }
.loader__letter { animation: none; background: var(--gradient-acid); -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }
.loader__bar { background: var(--gradient-acid); }
.loader.is-fallback .loader__canvas { display: none; }
body.is-locked { overflow: hidden; }

/* MPA transition curtain and the existing top route-progress line. */
.page-curtain { position: fixed; inset: 0; z-index: 380; background: var(--ink); transform: translateY(100%); pointer-events: none; will-change: transform; }
.page-curtain::after { content: ""; position: absolute; inset: 0; opacity: .42; background: radial-gradient(ellipse at 50% 50%, color-mix(in srgb, var(--iris) 18%, transparent), transparent 58%); }
html.no-js .loader, html.no-js .page-curtain, html.reveal-fallback .loader, html.reveal-fallback .page-curtain, .page-curtain.is-failsafe-hidden { display: none !important; }
html.is-ready .loader { pointer-events: none; }
html.is-ready:not(.is-arriving) .page-curtain { pointer-events: none; }
.route-progress { z-index: 390; }
.route-progress__bar { background: var(--gradient-acid); }

/* Atmospheric contrast, section rhythm and clear text hierarchy. */
.section-tag { color: var(--cyan); }
.section-tag::before { background: var(--acid); }
.section-head__title, .page-hero__title, .skills-band__title { text-wrap: balance; }
.page-hero { position: relative; }
.page-hero::after { content: ""; display: block; width: min(100% - var(--gutter) * 2, var(--shell)); height: 1px; margin: clamp(36px, 5vw, 68px) auto 0; background: linear-gradient(90deg, var(--acid), var(--iris), transparent); opacity: .5; }
.glass, .contact-panel, .contact-form-card, .detail-card, .skill-group, .what-i-do__card, .cta-panel {
    border-color: var(--atelier-hairline);
    background-color: var(--atelier-glass);
    backdrop-filter: blur(16px) saturate(1.12);
    -webkit-backdrop-filter: blur(16px) saturate(1.12);
}

/* Hero ribbons stay behind content; the decorative 3D core is independent. */
.hero { isolation: isolate; }
.hero__ribbons { z-index: 0; opacity: .48; }
.hero__inner, .hero > .container:last-child { position: relative; z-index: 1; }
.hero__halo { opacity: .72; }
.hero__portrait-frame { border-radius: var(--r-lg); border-color: var(--line-strong); box-shadow: var(--shadow-deep), var(--atelier-glow); }
.hero__portrait-frame img { aspect-ratio: 4 / 5.1; }
.hero__orbit { border-style: solid; border-color: color-mix(in srgb, var(--iris) 22%, transparent); }
.hero__chip { border-color: var(--line-strong); background: var(--atelier-glass); }
.hero__social { transition: color .3s ease, transform .45s var(--ease-out); }
.hero__social:hover { color: var(--acid); transform: translateY(-2px); }

/* Two infinite lanes use real data; motion is driven by skill-marquee.js. */
.skill-marquee {
    position: relative;
    overflow: hidden;
    padding: 13px 0;
    mask-image: linear-gradient(90deg, transparent, var(--paper) 8%, var(--paper) 92%, transparent);
    -webkit-mask-image: linear-gradient(90deg, transparent, var(--paper) 8%, var(--paper) 92%, transparent);
}
.skill-marquee__track { display: flex; width: max-content; will-change: transform; }
.skill-marquee__group { display: flex; flex: none; align-items: center; gap: clamp(12px, 1.5vw, 22px); padding-right: clamp(12px, 1.5vw, 22px); }
.skill-chip {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    min-height: 58px;
    padding: 0 clamp(18px, 2.6vw, 34px);
    border: 1px solid var(--line);
    border-radius: var(--r-pill);
    background: color-mix(in srgb, var(--surface) 85%, transparent);
    color: var(--paper);
    font: 600 clamp(1rem, 1.8vw, 1.48rem)/1 var(--font-display);
    white-space: nowrap;
    transition: transform .42s var(--ease-out), border-color .3s ease, box-shadow .3s ease;
}
.skill-chip::before { content: ""; width: 8px; height: 8px; flex: none; border-radius: 50%; background: var(--gradient-acid); box-shadow: 0 0 16px color-mix(in srgb, var(--cyan) 52%, transparent); }
.skill-marquee:hover .skill-chip { border-color: color-mix(in srgb, var(--iris) 45%, var(--line)); }
.skill-marquee--outline .skill-chip { background: transparent; color: transparent; -webkit-text-stroke: 1px color-mix(in srgb, var(--paper) 68%, transparent); }
.skill-marquee--outline .skill-chip::before { opacity: .38; }

/* Project tiles: contained media, cursor spotlight, crisp gradient edge and depth. */
.project-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: clamp(18px, 2.5vw, 34px); perspective: 1400px; }
.pcard-wrap { min-width: 0; }
.pcard-wrap--wide { grid-column: span 2; }
.pcard { position: relative; height: 100%; min-width: 0; border-radius: var(--r-lg); isolation: isolate; transform-style: preserve-3d; will-change: transform; }
.pcard::after { content: ""; position: absolute; inset: 0; z-index: 4; padding: 1px; border-radius: inherit; background: linear-gradient(135deg, var(--acid), var(--iris), var(--coral)); opacity: 0; pointer-events: none; transition: opacity .4s ease; -webkit-mask: linear-gradient(var(--paper) 0 0) content-box, linear-gradient(var(--paper) 0 0); -webkit-mask-composite: xor; mask: linear-gradient(var(--paper) 0 0) content-box, linear-gradient(var(--paper) 0 0); mask-composite: exclude; }
.pcard:hover::after, .pcard:focus-within::after { opacity: .75; }
.pcard__link { position: relative; display: flex; flex-direction: column; height: 100%; overflow: hidden; border: 1px solid var(--line); border-radius: inherit; background: linear-gradient(155deg, color-mix(in srgb, var(--surface-strong) 82%, transparent), color-mix(in srgb, var(--ink-raise) 92%, transparent)); transition: box-shadow .5s var(--ease-out), border-color .35s ease; }
.pcard__link:hover, .pcard__link:focus-visible { border-color: var(--line-strong); box-shadow: var(--atelier-glow), var(--shadow-deep); }
.pcard__link:focus-visible { outline: 2px solid var(--cyan); outline-offset: 4px; }
.pcard__spot { z-index: 3; background: radial-gradient(360px circle at var(--spot-x, 50%) var(--spot-y, 50%), color-mix(in srgb, var(--iris) 23%, transparent), transparent 68%); }
.pcard__media { aspect-ratio: 16 / 10; border-bottom: 1px solid var(--line); isolation: isolate; }
.pcard__media .media__image { width: 100%; height: 100%; aspect-ratio: 16 / 10; object-fit: cover; object-position: top center; transform: scale(1.01); transition: transform 1s var(--ease-out), filter .6s ease; }
.pcard__link:hover .pcard__media .media__image { transform: scale(1.055); filter: saturate(1.06); }
.pcard__body { position: relative; z-index: 4; display: grid; gap: 12px; padding: clamp(20px, 2.4vw, 30px); }
.pcard__title { font-size: clamp(1.3rem, 2.1vw, 1.85rem); }
.pcard__summary { color: var(--muted); line-height: 1.65; }
.pcard__footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 5px; }
.pcard__arrow { display: grid; place-items: center; width: 42px; height: 42px; flex: none; border: 1px solid var(--line-strong); border-radius: 50%; color: var(--paper); transition: transform .45s var(--ease-out), color .3s ease, background-color .3s ease; }
.pcard__link:hover .pcard__arrow { color: var(--ink); background: var(--acid); transform: rotate(45deg); }
.pcard-wrap--wide .pcard__media { aspect-ratio: 2 / .86; }

/* Persistent brand pill, micro-interaction buttons and focus visibility. */
.site-header__inner { border-color: color-mix(in srgb, var(--paper) 8%, transparent); background: color-mix(in srgb, var(--ink-raise) 72%, transparent); backdrop-filter: blur(20px) saturate(1.2); -webkit-backdrop-filter: blur(20px) saturate(1.2); }
.site-header.is-scrolled .site-header__inner { border-color: var(--line); background: color-mix(in srgb, var(--ink-raise) 84%, transparent); }
.brand__mark { position: relative; background: color-mix(in srgb, var(--iris) 11%, transparent); }
.brand__mark::after { content: ""; position: absolute; inset: -4px; border: 1px solid color-mix(in srgb, var(--iris) 35%, transparent); border-radius: 50%; transform: rotate(0); transition: transform 1s var(--ease-out); }
.brand:hover .brand__mark::after { transform: rotate(120deg); }
.btn { transition: transform .45s var(--ease-out), border-color .3s ease, color .3s ease; }
.btn--accent { box-shadow: 0 14px 44px -24px color-mix(in srgb, var(--acid) 72%, transparent); }
.btn--accent::after { z-index: 0; }
.btn--accent .btn__label, .btn--accent .icon { position: relative; z-index: 1; }
:focus-visible { outline-color: var(--cyan); outline-width: 2px; outline-offset: 4px; }

/* Detail and form surfaces share the glass treatment without touching semantics. */
.detail-cover, .gallery-item, .story-portrait__frame, .hero__portrait-frame { box-shadow: var(--shadow-deep); }
.detail-block { padding: clamp(20px, 2.4vw, 30px); border: 1px solid var(--line); border-radius: var(--r-lg); background: color-mix(in srgb, var(--surface) 76%, transparent); }
.detail-aside { z-index: 2; }
.contact-form-card { box-shadow: var(--shadow-deep); }
.contact-form .input:focus, .contact-form .textarea:focus, .contact-form .select:focus { border-color: var(--iris); box-shadow: 0 0 0 4px color-mix(in srgb, var(--iris) 16%, transparent); }

/* Cursor system; inputs preserve a usable native text cursor. */
html.has-cursor, html.has-cursor body, html.has-cursor a, html.has-cursor button, html.has-cursor [data-card-fx] { cursor: none; }
html.has-cursor input, html.has-cursor textarea, html.has-cursor select { cursor: text; }
.cursor, .cursor-ring, .cursor-trail, .cursor-ripple { position: fixed; top: 0; left: 0; z-index: var(--z-cursor); pointer-events: none; will-change: transform; }
.cursor { width: 7px; height: 7px; border-radius: 50%; background: var(--acid); mix-blend-mode: difference; }
.cursor-ring { display: grid; place-items: center; width: 38px; height: 38px; border: 1px solid color-mix(in srgb, var(--paper) 54%, transparent); border-radius: 50%; backdrop-filter: blur(2px); transition: width .35s var(--ease-out), height .35s var(--ease-out), border-color .3s ease, background-color .3s ease; }
.cursor-ring.is-active { width: 62px; height: 62px; border-color: var(--acid); background: color-mix(in srgb, var(--acid) 12%, transparent); }
.cursor-ring.has-label { width: 92px; height: 92px; border-color: transparent; background: var(--acid); }
.cursor-label { padding: 0 8px; color: var(--ink); font: 600 .58rem/1.2 var(--font-mono); letter-spacing: .07em; text-align: center; text-transform: uppercase; }
.cursor-trail { width: calc(6px - var(--trail-index) * .6px); height: calc(6px - var(--trail-index) * .6px); border-radius: 50%; background: var(--iris); }
.cursor-ripple { width: 54px; height: 54px; border: 1px solid var(--cyan); border-radius: 50%; }

/* Curtain, load fallbacks and responsive refinements. */
html.is-ready .page-curtain { pointer-events: none; }
.loader__panel--bottom { bottom: 0; }
@media (max-width: 900px) {
    .project-grid { grid-template-columns: minmax(0, 1fr); }
    .pcard-wrap--wide { grid-column: auto; }
    .pcard-wrap--wide .pcard__media { aspect-ratio: 16 / 10; }
    .bg3d { opacity: .35; }
}
@media (max-width: 767px) {
    .hero__ribbons { opacity: .24; }
    .hero__portrait { max-width: min(78vw, 340px); }
    .skill-chip { min-height: 50px; }
    .page-curtain { display: none; }
    .pcard__body { gap: 10px; }
    .pcard__footer { align-items: flex-start; }
}
@media (prefers-reduced-motion: reduce) {
    .bg3d { opacity: .18; }
    .page-curtain, .cursor, .cursor-ring, .cursor-trail, .cursor-ripple { display: none !important; }
    .skill-marquee__track { transform: none !important; }
    .pcard, .pcard__media .media__image { transform: none !important; }
    .hero__chip, .hero__orbit::before { animation: none !important; }
}
````

## 3D intro loader module
Source path: `D:\Projects\portfolio\resources\js\modules\loader3d.js`
````text
import * as THREE from 'three';
import gsap from 'gsap';

/** Public wrapper: decorative failures must never trap the visitor behind the intro. */
export function initLoader() {
    try {
        return initLoaderUnsafe();
    } catch {
        releasePage();
        document.querySelector('[data-loader]')?.remove();
        document.querySelector('[data-loader-canvas]')?.remove();
        document.querySelector('[data-curtain]')?.classList.add('is-failsafe-hidden');
        return () => {};
    }
}

function initLoaderUnsafe() {
    const root = document.documentElement;
    const loader = document.querySelector('[data-loader]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let seen = false;
    let internal = false;

    try { seen = sessionStorage.getItem('subhan:intro') === '1'; } catch { /* storage may be disabled */ }
    try { internal = sessionStorage.getItem('curtain') === '1'; } catch { /* storage may be disabled */ }

    if (!loader || reduced || seen || internal) {
        loader?.remove();
        releasePage();
        return () => {};
    }

    const canvas = document.createElement('canvas');
    canvas.className = 'loader__canvas';
    canvas.setAttribute('data-loader-canvas', '');
    canvas.setAttribute('aria-hidden', 'true');
    const top = document.createElement('span');
    const bottom = document.createElement('span');
    top.className = 'loader__panel loader__panel--top';
    bottom.className = 'loader__panel loader__panel--bottom';
    loader.prepend(bottom, top, canvas);

    const count = loader.querySelector('[data-loader-count]');
    const bar = loader.querySelector('[data-loader-bar]');
    const letters = loader.querySelectorAll('.loader__letter');
    const label = loader.querySelector('.loader__label');
    let renderer = null;
    let scene = null;
    let resize = null;
    let renderFrame = 0;
    let progressFrame = 0;
    let contextLost = false;
    let onContextLost = null;
    let finished = false;
    let finishing = false;
    let loaded = document.readyState === 'complete';
    let timeline = null;
    const started = performance.now();
    const minDuration = 1800;
    const onLoad = () => { loaded = true; };
    const hardStop = window.setTimeout(forceRelease, 6000);

    window.addEventListener('load', onLoad, { once: true });
    document.body?.classList.add('is-locked');
    root.classList.add('is-locked');

    try {
        renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true, powerPreference: 'low-power' });
        onContextLost = (event) => {
            event.preventDefault();
            contextLost = true;
            loader.classList.add('is-fallback');
            renderer?.domElement.remove();
            if (renderFrame) cancelAnimationFrame(renderFrame);
        };
        canvas.addEventListener('webglcontextlost', onContextLost, false);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.4));
        scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(42, 1, 0.1, 40);
        camera.position.z = 7;
        const core = new THREE.Mesh(new THREE.IcosahedronGeometry(1.35, 2), new THREE.MeshBasicMaterial({ color: cssColor('--iris'), wireframe: true, transparent: true, opacity: 0.8 }));
        const heart = new THREE.Mesh(new THREE.IcosahedronGeometry(0.55, 1), new THREE.MeshBasicMaterial({ color: cssColor('--acid'), wireframe: true, transparent: true, opacity: 0.8 }));
        core.add(heart);
        scene.add(core);
        const rings = [cssColor('--cyan'), cssColor('--coral'), cssColor('--iris')].map((color, i) => {
            const ring = new THREE.Mesh(new THREE.TorusGeometry(2 + i * 0.28, 0.009, 6, 120), new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0.55 }));
            ring.rotation.set(Math.PI / 2.3 + i * 0.55, i * 0.45, 0);
            scene.add(ring);
            return ring;
        });
        const points = new Float32Array(900);
        for (let i = 0; i < points.length; i += 3) {
            const radius = 2.7 + Math.random() * 2.2;
            const angle = Math.random() * Math.PI * 2;
            const elevation = (Math.random() - 0.5) * Math.PI;
            points[i] = Math.cos(angle) * Math.cos(elevation) * radius;
            points[i + 1] = Math.sin(elevation) * radius;
            points[i + 2] = Math.sin(angle) * Math.cos(elevation) * radius;
        }
        const haloGeometry = new THREE.BufferGeometry();
        haloGeometry.setAttribute('position', new THREE.BufferAttribute(points, 3));
        const halo = new THREE.Points(haloGeometry, new THREE.PointsMaterial({ color: cssColor('--paper'), size: 0.025, transparent: true, opacity: 0.65 }));
        scene.add(halo);
        resize = () => {
            if (!renderer) return;
            const width = loader.clientWidth || innerWidth;
            const height = loader.clientHeight || innerHeight;
            renderer.setSize(width, height, false);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
        };
        resize();
        window.addEventListener('resize', resize, { passive: true });
        const draw = (now) => {
            if (finished || contextLost || !renderer) return;
            const time = now * 0.001;
            const progress = Math.min((now - started) / minDuration, 1);
            core.rotation.x = time * 0.3;
            core.rotation.y = time * 0.45;
            core.scale.setScalar(0.55 + progress * 0.55);
            rings.forEach((ring, i) => { ring.rotation.z += (i % 2 ? -1 : 1) * 0.0025; });
            halo.rotation.y = time * 0.05;
            renderer.render(scene, camera);
            renderFrame = requestAnimationFrame(draw);
        };
        renderFrame = requestAnimationFrame(draw);
    } catch {
        renderer?.dispose();
        renderer = null;
        loader.classList.add('is-fallback');
    }

    const paint = (value) => {
        if (count) count.textContent = String(Math.round(value)).padStart(2, '0');
        if (bar) bar.style.transform = `scaleX(${Math.max(0.02, value / 100)})`;
    };
    try {
        gsap.set(letters, { yPercent: 110, rotateX: -65, opacity: 0 });
        gsap.to(letters, { yPercent: 0, rotateX: 0, opacity: 1, duration: 0.8, stagger: 0.055, ease: 'power4.out', delay: 0.12 });
    } catch {
        letters.forEach((letter) => { letter.style.transform = 'none'; letter.style.opacity = '1'; });
    }

    const tick = () => {
        if (finishing || finished) return;
        const elapsed = performance.now() - started;
        const time = Math.min(elapsed / minDuration, 1);
        const progress = (1 - (1 - time) ** 3) * (loaded ? 100 : 92);
        paint(progress);
        if (elapsed >= minDuration && loaded) finish();
        else progressFrame = requestAnimationFrame(tick);
    };
    progressFrame = requestAnimationFrame(tick);

    function finish() {
        if (finishing || finished) return;
        finishing = true;
        if (count) count.textContent = '100';
        if (bar) bar.style.transform = 'scaleX(1)';
        if (label) label.textContent = 'Welcome';
        try {
            timeline = gsap.timeline({ onComplete: finalize })
                .to(letters, { yPercent: -110, opacity: 0, duration: 0.42, stagger: 0.025, ease: 'power3.in' }, 0)
                .to(loader.querySelectorAll('.loader__panel'), { scaleY: 0, duration: 0.75, stagger: 0.04, ease: 'expo.inOut', transformOrigin: 'top' }, 0.1);
        } catch {
            finalize();
        }
    }

    function finalize() {
        if (finished) return;
        finished = true;
        window.clearTimeout(hardStop);
        window.removeEventListener('load', onLoad);
        cleanupRenderer();
        releasePage();
        try { sessionStorage.setItem('subhan:intro', '1'); } catch { /* storage may be disabled */ }
        loader.remove();
    }

    function forceRelease() {
        if (finished) return;
        finished = true;
        timeline?.kill();
        window.removeEventListener('load', onLoad);
        cleanupRenderer();
        releasePage();
        try { sessionStorage.setItem('subhan:intro', '1'); } catch { /* storage may be disabled */ }
        loader.remove();
    }

    function cleanupRenderer() {
        if (renderFrame) cancelAnimationFrame(renderFrame);
        if (progressFrame) cancelAnimationFrame(progressFrame);
        window.removeEventListener('load', onLoad);
        if (resize) window.removeEventListener('resize', resize);
        scene?.traverse((object) => {
            object.geometry?.dispose();
            if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose());
            else object.material?.dispose();
        });
        renderer?.dispose();
        renderer = null;
        canvas.removeEventListener('webglcontextlost', onContextLost, false);
    }

    return () => {
        window.clearTimeout(hardStop);
        window.removeEventListener('load', onLoad);
        timeline?.kill();
        cleanupRenderer();
        root.classList.remove('is-locked');
        document.body?.classList.remove('is-locked');
        if (document.body) document.body.style.overflow = '';
    };
}

function releasePage() {
    const root = document.documentElement;
    root.classList.add('is-ready');
    root.classList.remove('is-locked', 'is-arriving');
    document.body?.classList.remove('is-locked');
    if (document.body) document.body.style.overflow = '';
    document.dispatchEvent(new CustomEvent('intro:done'));
    document.dispatchEvent(new CustomEvent('portfolio:ready'));
}

function cssColor(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || 'white';
}
````

## 3D hero sculpture module
Source path: `D:\Projects\portfolio\resources\js\modules\hero-scene.js`
````text
import * as THREE from 'three';

/** A lightweight, self-animating Three.js sculpture for the homepage hero. */
export function initHeroScene() {
    const host = document.querySelector('[data-hero-scene]');
    if (!host) return () => {};

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const compact = matchMedia('(max-width: 760px)').matches;
    if (reduced || compact) {
        host.classList.add('is-fallback');
        return () => {};
    }

    const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(name).trim() || 'white';
    const renderer = (() => {
        try {
            return new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
        } catch {
            host.classList.add('is-fallback');
            return null;
        }
    })();
    if (!renderer) return () => {};

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 60);
    camera.position.set(0, 0, 9.4);
    renderer.setClearColor(new THREE.Color(token('--ink')), 0);
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.45));
    renderer.domElement.className = 'hero__scene-canvas';
    renderer.domElement.setAttribute('aria-hidden', 'true');
    host.appendChild(renderer.domElement);

    scene.add(new THREE.AmbientLight(new THREE.Color(token('--paper')), 1.35));
    const key = new THREE.PointLight(new THREE.Color(token('--acid')), 26, 22);
    key.position.set(4, 4, 7);
    scene.add(key);
    const rim = new THREE.PointLight(new THREE.Color(token('--iris')), 30, 20);
    rim.position.set(-4, -2, 2);
    scene.add(rim);

    const sculpture = new THREE.Group();
    scene.add(sculpture);
    const metal = new THREE.MeshPhysicalMaterial({
        color: new THREE.Color(token('--iris')),
        metalness: 0.72,
        roughness: 0.24,
        clearcoat: 0.9,
        clearcoatRoughness: 0.2,
        emissive: new THREE.Color(token('--iris')),
        emissiveIntensity: 0.12,
    });
    const knot = new THREE.Mesh(new THREE.TorusKnotGeometry(1.3, 0.39, 220, 22, 2, 3), metal);
    knot.rotation.set(0.36, 0.2, -0.12);
    sculpture.add(knot);

    const shell = new THREE.Mesh(
        new THREE.IcosahedronGeometry(1.88, 2),
        new THREE.MeshBasicMaterial({ color: new THREE.Color(token('--cyan')), wireframe: true, transparent: true, opacity: 0.2 }),
    );
    sculpture.add(shell);

    const rings = [
        { radius: 2.28, color: '--acid', rotation: [0.95, 0.18, 0.18], speed: 0.11 },
        { radius: 2.55, color: '--coral', rotation: [0.15, 1.12, -0.38], speed: -0.075 },
        { radius: 2.82, color: '--cyan', rotation: [1.35, 0.52, 0.7], speed: 0.045 },
    ].map((spec) => {
        const ring = new THREE.Mesh(
            new THREE.TorusGeometry(spec.radius, 0.012, 8, 220),
            new THREE.MeshStandardMaterial({ color: new THREE.Color(token(spec.color)), metalness: 0.58, roughness: 0.34, transparent: true, opacity: 0.8 }),
        );
        ring.rotation.set(...spec.rotation);
        ring.userData.spin = spec.speed;
        sculpture.add(ring);
        return ring;
    });

    const satellites = [0, 1, 2].map((index) => {
        const satellite = new THREE.Mesh(
            new THREE.SphereGeometry(index === 1 ? 0.105 : 0.075, 24, 18),
            new THREE.MeshStandardMaterial({
                color: new THREE.Color(token(['--acid', '--paper', '--coral'][index])),
                metalness: 0.52,
                roughness: 0.22,
                emissive: new THREE.Color(token(['--acid', '--paper', '--coral'][index])),
                emissiveIntensity: 0.42,
            }),
        );
        sculpture.add(satellite);
        return satellite;
    });

    const particleCount = 950;
    const positions = new Float32Array(particleCount * 3);
    for (let index = 0; index < particleCount; index += 1) {
        const radius = 3.05 + Math.random() * 4.1;
        const theta = Math.random() * Math.PI * 2;
        const z = Math.random() * 2 - 1;
        const planar = Math.sqrt(1 - z * z);
        positions[index * 3] = radius * planar * Math.cos(theta);
        positions[index * 3 + 1] = radius * planar * Math.sin(theta);
        positions[index * 3 + 2] = radius * z;
    }
    const particleGeometry = new THREE.BufferGeometry();
    particleGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const particles = new THREE.Points(
        particleGeometry,
        new THREE.PointsMaterial({ color: new THREE.Color(token('--paper')), size: 0.022, transparent: true, opacity: 0.5, sizeAttenuation: true }),
    );
    scene.add(particles);

    const pointer = { x: 0, y: 0, targetX: 0, targetY: 0 };
    let frame = 0;
    let lastTime = 0;
    let active = !document.hidden;
    let destroyed = false;

    const resize = () => {
        const { width, height } = host.getBoundingClientRect();
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
    };
    const onPointer = (event) => {
        const rect = host.getBoundingClientRect();
        if (event.clientX < rect.left - 80 || event.clientX > rect.right + 80 || event.clientY < rect.top - 80 || event.clientY > rect.bottom + 80) return;
        pointer.targetX = ((event.clientX - rect.left) / rect.width - 0.5) * 0.8;
        pointer.targetY = ((event.clientY - rect.top) / rect.height - 0.5) * 0.62;
    };
    const onVisibility = () => {
        active = !document.hidden;
        if (!active && frame) cancelAnimationFrame(frame);
        if (active && !frame) {
            lastTime = 0;
            frame = requestAnimationFrame(draw);
        }
    };
    const onContextLost = (event) => {
        event.preventDefault();
        active = false;
        host.classList.add('is-fallback');
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
        renderer.domElement.remove();
    };
    const draw = (now) => {
        frame = 0;
        if (destroyed || !active) return;
        const dt = Math.min((now - lastTime) / 1000 || 0, 0.05);
        lastTime = now;
        const seconds = now * 0.001;
        pointer.x += (pointer.targetX - pointer.x) * 0.035;
        pointer.y += (pointer.targetY - pointer.y) * 0.035;
        sculpture.rotation.y += dt * 0.16;
        sculpture.rotation.x = Math.sin(seconds * 0.24) * 0.12 + pointer.y * 0.18;
        sculpture.rotation.z = Math.sin(seconds * 0.17) * 0.08;
        const breath = 1 + Math.sin(seconds * 0.68) * 0.018;
        sculpture.scale.setScalar(breath);
        knot.rotation.x += dt * 0.09;
        knot.rotation.y -= dt * 0.13;
        shell.rotation.y -= dt * 0.035;
        rings.forEach((ring) => { ring.rotation.z += dt * ring.userData.spin; });
        satellites.forEach((satellite, index) => {
            const angle = seconds * (0.34 + index * 0.08) + index * (Math.PI * 2 / 3);
            satellite.position.set(Math.cos(angle) * (2.15 + index * 0.12), Math.sin(angle * 0.88) * (1.72 + index * 0.1), Math.sin(angle) * 1.5);
        });
        camera.position.x += (pointer.x - camera.position.x) * 0.025;
        camera.position.y += (-pointer.y - camera.position.y) * 0.025;
        camera.lookAt(0, 0, 0);
        try {
            renderer.render(scene, camera);
        } catch {
            active = false;
            host.classList.add('is-fallback');
            renderer.domElement.remove();
            return;
        }
        frame = requestAnimationFrame(draw);
    };

    const observer = typeof ResizeObserver === 'function' ? new ResizeObserver(resize) : null;
    observer?.observe(host);
    window.addEventListener('resize', resize, { passive: true });
    window.addEventListener('pointermove', onPointer, { passive: true });
    document.addEventListener('visibilitychange', onVisibility);
    renderer.domElement.addEventListener('webglcontextlost', onContextLost, false);
    resize();
    if (active) frame = requestAnimationFrame(draw);

    return () => {
        destroyed = true;
        active = false;
        if (frame) cancelAnimationFrame(frame);
        observer?.disconnect();
        window.removeEventListener('resize', resize);
        window.removeEventListener('pointermove', onPointer);
        document.removeEventListener('visibilitychange', onVisibility);
        renderer.domElement.removeEventListener('webglcontextlost', onContextLost, false);
        scene.traverse((object) => {
            object.geometry?.dispose();
            if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose());
            else object.material?.dispose();
        });
        renderer.dispose();
        renderer.domElement.remove();
    };
}
````

## Global 3D background module
Source path: `D:\Projects\portfolio\resources\js\modules\background3d.js`
````text
import * as THREE from 'three';
import gsap from 'gsap';

/** Lightweight ambient scene mounted behind all public pages. */
export function initBackground3D() {
    const host = document.querySelector('[data-bg3d]');
    if (!host) return () => {};
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const small = matchMedia('(max-width: 767px)').matches;
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ alpha: true, antialias: !small, powerPreference: 'low-power' });
    } catch {
        host.classList.add('is-fallback');
        return () => {};
    }
    renderer.setClearColor(new THREE.Color(getComputedStyle(document.documentElement).getPropertyValue('--ink').trim()), 0);
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, small ? 1.15 : 1.5));
    renderer.setSize(innerWidth, innerHeight);
    host.appendChild(renderer.domElement);
    let contextLost = false;
    const onContextLost = (event) => {
        event.preventDefault();
        contextLost = true;
        host.classList.add('is-fallback');
        if (frame) cancelAnimationFrame(frame);
        renderer.domElement.remove();
    };
    renderer.domElement.addEventListener('webglcontextlost', onContextLost, false);
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(55, innerWidth / innerHeight, 0.1, 100);
    const targetZoom = small ? 17 : 14;
    const alreadyReady = document.documentElement.classList.contains('is-ready');
    camera.position.z = alreadyReady || reduced ? targetZoom : 26;
    const palette = ['--acid', '--iris', '--coral'].map((token) => new THREE.Color(getComputedStyle(document.documentElement).getPropertyValue(token).trim()));
    const group = new THREE.Group();
    const knot = new THREE.Mesh(new THREE.TorusKnotGeometry(small ? 1.6 : 2.1, 0.36, small ? 90 : 150, 12, 2, 3), new THREE.MeshBasicMaterial({ color: palette[1], wireframe: true, transparent: true, opacity: 0.17 }));
    const shell = new THREE.Mesh(new THREE.IcosahedronGeometry(3.2, 1), new THREE.MeshBasicMaterial({ color: palette[0], wireframe: true, transparent: true, opacity: 0.075 }));
    group.add(knot, shell);
    scene.add(group);
    const count = small ? 280 : 700;
    const positions = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) {
        const radius = 5 + Math.random() * 22;
        const angle = Math.random() * Math.PI * 2;
        positions[i * 3] = Math.cos(angle) * radius;
        positions[i * 3 + 1] = (Math.random() - 0.5) * 22;
        positions[i * 3 + 2] = Math.sin(angle) * radius - 7;
    }
    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    const stars = new THREE.Points(geometry, new THREE.PointsMaterial({ color: palette[0], size: small ? 0.035 : 0.045, transparent: true, opacity: 0.48, sizeAttenuation: true }));
    scene.add(stars);
    const state = { x: 0, y: 0, tx: 0, ty: 0 };
    let frame = 0;
    let active = !document.hidden;
    let last = 0;
    const draw = (time = 0) => {
        if (!active || contextLost) return;
        const dt = Math.min((time - last) / 1000 || 0, 0.05);
        last = time;
        state.x += (state.tx - state.x) * 0.035;
        state.y += (state.ty - state.y) * 0.035;
        camera.position.x = reduced ? 0 : state.x * 0.65;
        camera.position.y = reduced ? 0 : -state.y * 0.4;
        camera.lookAt(0, 0, 0);
        group.rotation.x += reduced ? 0 : dt * 0.08;
        group.rotation.y += reduced ? 0 : dt * 0.12;
        stars.rotation.y += reduced ? 0 : dt * 0.008;
        try {
            renderer.render(scene, camera);
        } catch {
            contextLost = true;
            host.classList.add('is-fallback');
            renderer.domElement.remove();
            return;
        }
        if (!reduced) frame = requestAnimationFrame(draw);
    };
    const onPointer = (event) => { if (!reduced && !small) { state.tx = (event.clientX / innerWidth - 0.5) * 2; state.ty = (event.clientY / innerHeight - 0.5) * 2; } };
    const onResize = () => { camera.aspect = innerWidth / innerHeight; camera.updateProjectionMatrix(); renderer.setSize(innerWidth, innerHeight); };
    const onVisibility = () => {
        active = !document.hidden;
        if (!active && frame) cancelAnimationFrame(frame);
        else if (active) { last = 0; draw(); }
    };
    addEventListener('pointermove', onPointer, { passive: true });
    addEventListener('resize', onResize, { passive: true });
    document.addEventListener('visibilitychange', onVisibility);
    const onIntroDone = () => {
        if (!reduced) {
            gsap.to(camera.position, { z: targetZoom, duration: 2.2, ease: 'power3.out' });
            gsap.fromTo(group.scale, { x: 1.12, y: 1.12, z: 1.12 }, { x: 1, y: 1, z: 1, duration: 1.8, ease: 'power2.out' });
        }
    };
    if (!alreadyReady) document.addEventListener('intro:done', onIntroDone, { once: true });
    draw();
    return () => {
        active = false;
        if (frame) cancelAnimationFrame(frame);
        removeEventListener('pointermove', onPointer);
        removeEventListener('resize', onResize);
        document.removeEventListener('visibilitychange', onVisibility);
        document.removeEventListener('intro:done', onIntroDone);
        renderer.domElement.removeEventListener('webglcontextlost', onContextLost, false);
        scene.traverse((object) => { object.geometry?.dispose(); if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose()); else object.material?.dispose(); });
        renderer.dispose();
        renderer.domElement.remove();
    };
}
````

## Card interaction module
Source path: `D:\Projects\portfolio\resources\js\modules\card-fx.js`
````text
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
````

## Cursor module
Source path: `D:\Projects\portfolio\resources\js\modules\cursor.js`
````text
import gsap from 'gsap';

/** Decorative pointer enhancement; disabled for touch and reduced-motion users. */
export function initCursor() {
    if (!matchMedia('(hover: hover) and (pointer: fine)').matches || matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};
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
    const trail = Array.from({ length: 6 }, (_, i) => {
        const node = make('cursor-trail');
        node.style.setProperty('--trail-index', i);
        return node;
    });
    gsap.set([dot, ring, ...trail], { xPercent: -50, yPercent: -50, x: -100, y: -100, autoAlpha: 0 });
    const dotX = gsap.quickTo(dot, 'x', { duration: 0.07, ease: 'power3.out' });
    const dotY = gsap.quickTo(dot, 'y', { duration: 0.07, ease: 'power3.out' });
    const ringX = gsap.quickTo(ring, 'x', { duration: 0.45, ease: 'elastic.out(1, 0.72)' });
    const ringY = gsap.quickTo(ring, 'y', { duration: 0.45, ease: 'elastic.out(1, 0.72)' });
    const trailSetters = trail.map((node, i) => ({
        x: gsap.quickTo(node, 'x', { duration: 0.13 + i * 0.045, ease: 'power3.out' }),
        y: gsap.quickTo(node, 'y', { duration: 0.13 + i * 0.045, ease: 'power3.out' }),
    }));
    let visible = false;
    let armed = false;
    const show = () => { if (!visible) { visible = true; gsap.to([dot, ring], { autoAlpha: 1, duration: 0.18 }); gsap.to(trail, { autoAlpha: 0.3, duration: 0.18, stagger: 0.012 }); } };
    const hide = () => { visible = false; gsap.to([dot, ring, ...trail], { autoAlpha: 0, duration: 0.18 }); };
    const onMove = (event) => {
        if (event.pointerType === 'touch') return;
        if (!armed) {
            armed = true;
            document.documentElement.classList.add('has-cursor');
        }
        show();
        dotX(event.clientX); dotY(event.clientY); ringX(event.clientX); ringY(event.clientY);
        trailSetters.forEach((setters) => { setters.x(event.clientX); setters.y(event.clientY); });
    };
    const interactive = 'a, button, [role="button"], [data-magnetic], [data-card-fx], summary, label[for]';
    const onOver = (event) => {
        const target = event.target.closest?.('[data-cursor], ' + interactive);
        if (!target) return;
        const text = target.closest('[data-cursor]')?.dataset.cursor || '';
        ring.classList.add('is-active');
        ring.classList.toggle('has-label', Boolean(text));
        label.textContent = text;
    };
    const onOut = (event) => {
        const target = event.target.closest?.('[data-cursor], ' + interactive);
        if (!target || target.contains(event.relatedTarget)) return;
        ring.classList.remove('is-active', 'has-label');
        label.textContent = '';
    };
    const onDown = () => {
        gsap.to(ring, { scale: 0.82, duration: 0.12 });
        const ripple = make('cursor-ripple');
        gsap.set(ripple, { x: gsap.getProperty(dot, 'x'), y: gsap.getProperty(dot, 'y'), xPercent: -50, yPercent: -50 });
        gsap.fromTo(ripple, { scale: 0.2, autoAlpha: 0.65 }, { scale: 2.3, autoAlpha: 0, duration: 0.65, ease: 'power2.out', onComplete: () => ripple.remove() });
    };
    const onUp = () => gsap.to(ring, { scale: 1, duration: 0.4, ease: 'elastic.out(1, 0.55)' });
    const onLeave = () => hide();
    addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('pointerover', onOver, { passive: true });
    document.addEventListener('pointerout', onOut, { passive: true });
    addEventListener('pointerdown', onDown, { passive: true });
    addEventListener('pointerup', onUp, { passive: true });
    document.documentElement.addEventListener('mouseleave', onLeave);
    return () => {
        removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerover', onOver);
        document.removeEventListener('pointerout', onOut);
        removeEventListener('pointerdown', onDown);
        removeEventListener('pointerup', onUp);
        document.documentElement.removeEventListener('mouseleave', onLeave);
        document.documentElement.classList.remove('has-cursor');
        [dot, ring, ...trail].forEach((node) => node.remove());
    };
}
````

## Skill marquee module
Source path: `D:\Projects\portfolio\resources\js\modules\skill-marquee.js`
````text
/** Two-row, opposing-direction marquee with hover pause and scroll-velocity boost. */
export function initSkillMarquee() {
    const rows = [...document.querySelectorAll('[data-skill-marquee]')];
    if (!rows.length) return () => {};
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) return () => {};
    const lanes = rows.map((row) => {
        const track = row.querySelector('[data-marquee-track]');
        const group = track?.firstElementChild;
        const lane = { row, track, group, width: 0, x: 0, speed: Number(row.dataset.speed) || 48, direction: row.dataset.direction === 'right' ? 1 : -1, factor: 1, target: 1 };
        const measure = () => { lane.width = group?.getBoundingClientRect().width || 1; };
        measure();
        row.addEventListener('pointerenter', () => { lane.target = 0.08; });
        row.addEventListener('pointerleave', () => { lane.target = 1; });
        row.addEventListener('focusin', () => { lane.target = 0.08; });
        row.addEventListener('focusout', () => { lane.target = 1; });
        lane.measure = measure;
        return lane;
    }).filter((lane) => lane.track && lane.group);
    const resize = () => lanes.forEach((lane) => lane.measure());
    addEventListener('resize', resize, { passive: true });
    document.fonts?.ready.then(resize).catch(() => {});
    let previousY = scrollY;
    let boost = 1;
    let frame = 0;
    let last = performance.now();
    const tick = (now) => {
        const dt = Math.min((now - last) / 1000, 0.05);
        last = now;
        const currentY = scrollY;
        const velocity = Math.min(Math.abs(currentY - previousY) / Math.max(dt * 1400, 1), 1);
        previousY = currentY;
        boost += ((1 + velocity * 0.9) - boost) * 0.08;
        lanes.forEach((lane) => {
            lane.factor += (lane.target - lane.factor) * 0.08;
            lane.x += lane.direction * lane.speed * boost * lane.factor * dt;
            if (lane.x <= -lane.width) lane.x += lane.width;
            if (lane.x >= lane.width) lane.x -= lane.width;
            lane.track.style.transform = `translate3d(${lane.x}px,0,0)`;
        });
        frame = requestAnimationFrame(tick);
    };
    frame = requestAnimationFrame(tick);
    return () => { cancelAnimationFrame(frame); removeEventListener('resize', resize); lanes.forEach(({ track }) => { track.style.transform = ''; }); };
}
````

## Page transition module
Source path: `D:\Projects\portfolio\resources\js\modules\page-transition.js`
````text
import gsap from 'gsap';

/** Discreet curtain hand-off for ordinary same-origin page navigation. */
export function initPageTransition() {
    const curtain = document.querySelector('[data-curtain]');
    if (!curtain || matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};
    try {
        if (sessionStorage.getItem('curtain') === '1') {
            sessionStorage.removeItem('curtain');
            gsap.set(curtain, { yPercent: 0 });
            gsap.to(curtain, { yPercent: -100, duration: 0.7, ease: 'expo.inOut', delay: 0.04 });
        }
    } catch { /* storage may be unavailable */ }
    const onClick = (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a[href]');
        if (!link || link.closest('form') || link.target === '_blank' || link.hasAttribute('download')) return;
        const url = new URL(link.href, location.href);
        if (/^\/(admin(?:\/|$)|login(?:\/|$)|logout(?:\/|$))/.test(url.pathname)) return;
        if (url.origin !== location.origin || url.pathname === location.pathname && (!url.hash || url.hash === location.hash)) return;
        if (url.pathname === location.pathname && url.hash) return;
        event.preventDefault();
        try { sessionStorage.setItem('curtain', '1'); } catch { /* navigation still works */ }
        let navigated = false;
        const navigate = () => {
            if (navigated) return;
            navigated = true;
            location.assign(url.href);
        };
        window.setTimeout(navigate, 1500);
        try {
            gsap.fromTo(curtain, { yPercent: 100 }, { yPercent: 0, duration: 0.55, ease: 'expo.inOut', onComplete: navigate });
        } catch {
            navigate();
        }
    };
    document.addEventListener('click', onClick);
    return () => document.removeEventListener('click', onClick);
}
````

## Ribbons module
Source path: `D:\Projects\portfolio\resources\js\modules\ribbons.js`
````text
/**
 * Ribbons — a vanilla, dependency-free adaptation of the ReactBits ribbon
 * canvas. The WebGL2 renderer, spring simulation and trail geometry are the
 * original algorithm; mounting, teardown and progressive enhancement are
 * adapted for a multi-page Blade app.
 *
 * Source component: reactbits.dev/r/Ribbons-JS-CSS (ReactBits, MIT).
 */

const POINTS = 50;
const DETAIL = 4;
const SAMPLES = (POINTS - 1) * DETAIL + 1;
const STRIDE = 6;
const STEP = 1 / 120;
const SHAPES = { lens: 0, comet: 1, even: 2 };

const VERTEX = `#version 300 es
in vec2 a_position;
in vec4 a_shape;
uniform vec2 u_resolution;
out vec4 v_shape;
void main() {
  v_shape = a_shape;
  vec2 clip = a_position / u_resolution * 2.0 - 1.0;
  gl_Position = vec4(clip.x, -clip.y, 0.0, 1.0);
}
`;

const FRAGMENT = `#version 300 es
precision highp float;
uniform vec3 u_color;
uniform float u_opacity;
uniform float u_fade;
uniform float u_softness;
in vec4 v_shape;
out vec4 outColor;

void main() {
  float halfWidth = v_shape.y;
  float dist = abs(v_shape.x) * v_shape.z;
  float edge = max(halfWidth, 0.5);
  float soft = u_softness * edge;
  float alpha = 1.0 - smoothstep(edge - soft - 0.6, edge + 0.6, dist);
  alpha *= clamp(halfWidth / 0.5, 0.0, 1.0);
  alpha *= mix(1.0, 1.0 - smoothstep(0.0, 1.0, v_shape.w), u_fade);
  alpha *= u_opacity;
  if (alpha <= 0.002) discard;
  outColor = vec4(u_color * alpha, alpha);
}
`;

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

const smoothstep = (edge0, edge1, value) => {
    const t = clamp((value - edge0) / (edge1 - edge0), 0, 1);

    return t * t * (3 - 2 * t);
};

const hash = (value) => {
    const s = Math.sin(value * 127.1 + 311.7) * 43758.5453;

    return s - Math.floor(s);
};

const parseColor = (() => {
    let context = null;

    return (value, fallback) => {
        if (typeof document === 'undefined') {
            return fallback;
        }

        if (!context) {
            const canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            context = canvas.getContext('2d', { willReadFrequently: true });
        }

        if (!context) {
            return fallback;
        }

        context.clearRect(0, 0, 1, 1);
        context.fillStyle = '#000';
        context.fillStyle = value;
        context.fillRect(0, 0, 1, 1);
        const [r, g, b, a] = context.getImageData(0, 0, 1, 1).data;

        return [r / 255, g / 255, b / 255, a / 255];
    };
})();

const profile = (shape, u) => {
    if (shape === 1) {
        return (1 - u) ** 1.2 * Math.sqrt(smoothstep(0, 0.1, u));
    }

    if (shape === 2) {
        return Math.sqrt(smoothstep(0, 0.06, u) * smoothstep(0, 0.06, 1 - u));
    }

    const d = (u - 0.5) * 2;

    return 1 - 0.9 * d * d;
};

const compile = (gl, type, source) => {
    const shader = gl.createShader(type);

    if (!shader) {
        return null;
    }

    gl.shaderSource(shader, source);
    gl.compileShader(shader);

    if (gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        return shader;
    }

    gl.deleteShader(shader);

    return null;
};

const createRibbon = (index, x, y) => {
    const points = new Float32Array(POINTS * 2);

    for (let i = 0; i < POINTS; i += 1) {
        points[i * 2] = x;
        points[i * 2 + 1] = y;
    }

    return {
        x,
        y,
        vx: 0,
        vy: 0,
        points,
        pull: 0.35 + 1.3 * hash(index + 3),
        drag: 0.9 + 0.2 * hash(index + 5),
        width: 0.95 + 0.1 * hash(index + 7),
        lift: hash(index + 13) - 0.5,
        nudge: hash(index + 17) - 0.5,
        phase: hash(index + 19) * Math.PI * 2,
    };
};

const DEFAULT_COLORS = ['#3847ff', '#7c84ff', '#c7cbff'];

const DEFAULTS = {
    colors: DEFAULT_COLORS,
    thickness: 30,
    length: 1.4,
    spread: 18,
    stiffness: 0.5,
    bounce: 0.5,
    shape: 'lens',
    wave: 0,
    softness: 0,
    fade: false,
    opacity: 1,
    backgroundColor: 'transparent',
    dpr: null,
};

export function initRibbons(container, options = {}) {
    if (!(container instanceof HTMLElement)) {
        return () => {};
    }

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (reduced) {
        container.classList.add('is-fallback');

        return () => container.classList.remove('is-fallback');
    }

    const canvas = document.createElement('canvas');
    canvas.className = 'ribbons-canvas';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);

    const gl = canvas.getContext('webgl2', {
        alpha: true,
        premultipliedAlpha: true,
        antialias: false,
        powerPreference: 'low-power',
    });

    if (!gl) {
        container.classList.add('is-fallback');

        return () => {
            container.classList.remove('is-fallback');
            canvas.remove();
        };
    }

    const merged = { ...DEFAULTS, ...options };
    const settings = {
        colors: (merged.colors?.length ? merged.colors : DEFAULT_COLORS)
            .slice(0, 12)
            .map((color) => parseColor(color, [1, 1, 1, 1])),
        back: parseColor(merged.backgroundColor, [0, 0, 0, 0]),
        thickness: Math.max(1, merged.thickness),
        length: clamp(merged.length, 0.1, 5),
        spread: Math.max(0, merged.spread),
        stiffness: clamp(merged.stiffness, 0, 1),
        bounce: clamp(merged.bounce, 0, 1),
        shape: SHAPES[merged.shape] ?? 0,
        wave: clamp(merged.wave, 0, 1),
        softness: clamp(merged.softness, 0, 1),
        fade: Boolean(merged.fade),
        opacity: clamp(merged.opacity, 0, 1),
        dpr: merged.dpr ?? Math.min(window.devicePixelRatio || 1, 1.6),
    };

    const vertex = compile(gl, gl.VERTEX_SHADER, VERTEX);
    const fragment = compile(gl, gl.FRAGMENT_SHADER, FRAGMENT);
    const program = gl.createProgram();

    if (!vertex || !fragment || !program) {
        container.classList.add('is-fallback');

        return () => {
            container.classList.remove('is-fallback');
            canvas.remove();
        };
    }

    gl.attachShader(program, vertex);
    gl.attachShader(program, fragment);
    gl.linkProgram(program);
    gl.deleteShader(vertex);
    gl.deleteShader(fragment);

    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        container.classList.add('is-fallback');
        canvas.remove();

        return () => container.classList.remove('is-fallback');
    }

    gl.useProgram(program);

    const uniforms = {};
    const uniformCount = gl.getProgramParameter(program, gl.ACTIVE_UNIFORMS);

    for (let i = 0; i < uniformCount; i += 1) {
        const info = gl.getActiveUniform(program, i);

        if (info) {
            uniforms[info.name] = gl.getUniformLocation(program, info.name);
        }
    }

    const vao = gl.createVertexArray();
    const buffer = gl.createBuffer();
    gl.bindVertexArray(vao);
    gl.bindBuffer(gl.ARRAY_BUFFER, buffer);

    const position = gl.getAttribLocation(program, 'a_position');
    const shapeAttribute = gl.getAttribLocation(program, 'a_shape');
    gl.enableVertexAttribArray(position);
    gl.vertexAttribPointer(position, 2, gl.FLOAT, false, STRIDE * 4, 0);
    gl.enableVertexAttribArray(shapeAttribute);
    gl.vertexAttribPointer(shapeAttribute, 4, gl.FLOAT, false, STRIDE * 4, 8);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);

    const pointX = new Float32Array(POINTS);
    const pointY = new Float32Array(POINTS);
    const spacing = new Float32Array(POINTS);
    const sampleX = new Float32Array(SAMPLES);
    const sampleY = new Float32Array(SAMPLES);
    const sampleSpacing = new Float32Array(SAMPLES);
    let vertices = new Float32Array(0);

    const state = {
        alive: true,
        raf: 0,
        last: 0,
        time: 0,
        visible: true,
        width: 1,
        height: 1,
        ribbons: [],
        mouseX: 0,
        mouseY: 0,
        placed: false,
        pointerUntil: 0,
        accumulator: 0,
    };

    const resize = () => {
        const width = Math.max(1, container.clientWidth);
        const height = Math.max(1, container.clientHeight);
        state.width = width;
        state.height = height;

        if (!state.placed) {
            state.mouseX = width / 2;
            state.mouseY = height / 2;
        }

        const pixelWidth = Math.max(1, Math.round(width * settings.dpr));
        const pixelHeight = Math.max(1, Math.round(height * settings.dpr));

        if (canvas.width !== pixelWidth || canvas.height !== pixelHeight) {
            canvas.width = pixelWidth;
            canvas.height = pixelHeight;
        }
    };

    const syncRibbons = () => {
        const count = settings.colors.length;

        while (state.ribbons.length < count) {
            const anchor = state.ribbons[state.ribbons.length - 1];
            state.ribbons.push(
                createRibbon(
                    state.ribbons.length,
                    anchor?.x ?? state.mouseX,
                    anchor?.y ?? state.mouseY,
                ),
            );
        }

        state.ribbons.length = count;
    };

    const simulate = (dt) => {
        const spring = 0.03 * 4 ** (2 * settings.stiffness - 1);
        const zeta = clamp(0.3 ** (2 * settings.bounce), 0.05, 1);
        const follow = 1 - 0.183 ** ((1 / settings.length) * dt * 60);
        const count = state.ribbons.length;
        const center = (count - 1) / 2;

        for (let i = 0; i < count; i += 1) {
            const ribbon = state.ribbons[i];
            const omega = 60 * Math.sqrt(spring * ribbon.pull);
            const damping = 2 * zeta * 60 * Math.sqrt(spring) * ribbon.drag;
            const tx = state.mouseX + (i - center + ribbon.nudge * 0.2) * settings.spread;
            const ty = state.mouseY + ribbon.lift * settings.spread;

            ribbon.vx += (omega * omega * (tx - ribbon.x) - damping * ribbon.vx) * dt;
            ribbon.vy += (omega * omega * (ty - ribbon.y) - damping * ribbon.vy) * dt;
            ribbon.x += ribbon.vx * dt;
            ribbon.y += ribbon.vy * dt;

            const { points } = ribbon;
            points[0] = ribbon.x;
            points[1] = ribbon.y;

            for (let j = 1; j < POINTS; j += 1) {
                const p = j * 2;
                points[p] += (points[p - 2] - points[p]) * follow;
                points[p + 1] += (points[p - 1] - points[p + 1]) * follow;
            }
        }
    };

    const build = (ribbon, out, offset) => {
        const { points } = ribbon;
        let total = 0;

        for (let j = 0; j < POINTS; j += 1) {
            pointX[j] = points[j * 2];
            pointY[j] = points[j * 2 + 1];

            if (j > 0) {
                total += Math.hypot(pointX[j] - pointX[j - 1], pointY[j] - pointY[j - 1]);
            }
        }

        if (total < 0.5) {
            return 0;
        }

        for (let j = 0; j < POINTS; j += 1) {
            const prev = Math.max(j - 1, 0);
            const next = Math.min(j + 1, POINTS - 1);
            spacing[j] = Math.hypot(pointX[next] - pointX[prev], pointY[next] - pointY[prev]);
        }

        if (settings.wave > 0) {
            const amplitude = settings.wave * Math.min(settings.thickness * 0.8, total * 0.07);
            let nx = 0;
            let ny = 0;

            for (let j = 0; j < POINTS; j += 1) {
                const prev = Math.max(j - 1, 0);
                const next = Math.min(j + 1, POINTS - 1);
                const dx = pointX[next] - pointX[prev];
                const dy = pointY[next] - pointY[prev];
                const len = Math.hypot(dx, dy);

                if (len > 1e-3) {
                    nx = -dy / len;
                    ny = dx / len;
                }

                const u = j / (POINTS - 1);
                const swing =
                    Math.sin(u * Math.PI * 3 - state.time * 3.2 + ribbon.phase) *
                    Math.sin(Math.PI * u) *
                    amplitude;
                pointX[j] += nx * swing;
                pointY[j] += ny * swing;
            }
        }

        let k = 0;

        for (let j = 0; j < POINTS - 1; j += 1) {
            const a = Math.max(j - 1, 0);
            const b = j;
            const c = j + 1;
            const d = Math.min(j + 2, POINTS - 1);

            for (let step = 0; step < DETAIL; step += 1) {
                const t = step / DETAIL;
                const t2 = t * t;
                const t3 = t2 * t;
                sampleX[k] =
                    0.5 *
                    (2 * pointX[b] +
                        (pointX[c] - pointX[a]) * t +
                        (2 * pointX[a] - 5 * pointX[b] + 4 * pointX[c] - pointX[d]) * t2 +
                        (3 * pointX[b] - pointX[a] - 3 * pointX[c] + pointX[d]) * t3);
                sampleY[k] =
                    0.5 *
                    (2 * pointY[b] +
                        (pointY[c] - pointY[a]) * t +
                        (2 * pointY[a] - 5 * pointY[b] + 4 * pointY[c] - pointY[d]) * t2 +
                        (3 * pointY[b] - pointY[a] - 3 * pointY[c] + pointY[d]) * t3);
                sampleSpacing[k] = spacing[j] + (spacing[j + 1] - spacing[j]) * t;
                k += 1;
            }
        }

        sampleX[k] = pointX[POINTS - 1];
        sampleY[k] = pointY[POINTS - 1];
        sampleSpacing[k] = spacing[POINTS - 1];

        const half =
            settings.thickness *
            0.5 *
            ribbon.width *
            smoothstep(0, settings.thickness * 1.5, total);
        let normalX = 0;
        let normalY = 1;
        let cursor = offset;

        for (let i = SAMPLES - 1; i >= 0; i -= 1) {
            const prev = Math.max(i - 1, 0);
            const next = Math.min(i + 1, SAMPLES - 1);
            const dx = sampleX[next] - sampleX[prev];
            const dy = sampleY[next] - sampleY[prev];
            const len = Math.hypot(dx, dy);

            if (len > 1e-4) {
                normalX = -dy / len;
                normalY = dx / len;
            }

            const u = i / (SAMPLES - 1);
            const width =
                half * profile(settings.shape, u) * smoothstep(0, 1.5, sampleSpacing[i]);
            const reach = width + 1.5;

            for (let side = -1; side <= 1; side += 2) {
                out[cursor++] = sampleX[i] + normalX * reach * side;
                out[cursor++] = sampleY[i] + normalY * reach * side;
                out[cursor++] = side;
                out[cursor++] = width;
                out[cursor++] = reach;
                out[cursor++] = u;
            }
        }

        return SAMPLES * 2;
    };

    const draw = () => {
        resize();
        gl.viewport(0, 0, canvas.width, canvas.height);

        const [r, g, b, a] = settings.back;
        gl.clearColor(r * a, g * a, b * a, a);
        gl.clear(gl.COLOR_BUFFER_BIT);
        syncRibbons();

        const count = state.ribbons.length;
        const needed = count * SAMPLES * 2 * STRIDE;

        if (vertices.length < needed) {
            vertices = new Float32Array(needed);
        }

        const ranges = [];

        for (let i = 0; i < count; i += 1) {
            const offset = i * SAMPLES * 2 * STRIDE;
            ranges.push([offset / STRIDE, build(state.ribbons[i], vertices, offset)]);
        }

        gl.bindVertexArray(vao);
        gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
        gl.bufferData(gl.ARRAY_BUFFER, vertices.subarray(0, needed), gl.DYNAMIC_DRAW);
        gl.uniform2f(uniforms.u_resolution, state.width, state.height);
        gl.uniform1f(uniforms.u_opacity, settings.opacity);
        gl.uniform1f(uniforms.u_fade, settings.fade ? 1 : 0);
        gl.uniform1f(uniforms.u_softness, settings.softness);

        for (let i = 0; i < count; i += 1) {
            const [first, size] = ranges[i];

            if (!size) {
                continue;
            }

            gl.uniform3fv(uniforms.u_color, settings.colors[i].slice(0, 3));
            gl.drawArrays(gl.TRIANGLE_STRIP, first, size);
        }
    };

    const frame = (now) => {
        state.raf = 0;

        if (!state.alive) {
            return;
        }

        const dt = state.last ? Math.min(0.05, (now - state.last) / 1000) : 1 / 60;
        state.last = now;
        state.time += dt;
        if (now > state.pointerUntil) {
            state.mouseX = state.width * (0.5 + Math.sin(state.time * 0.38) * 0.2);
            state.mouseY = state.height * (0.5 + Math.sin(state.time * 0.29 + 1.35) * 0.2);
            state.placed = true;
        }
        syncRibbons();
        state.accumulator += dt;

        while (state.accumulator >= STEP) {
            simulate(STEP);
            state.accumulator -= STEP;
        }

        draw();

        if (state.visible) {
            state.raf = window.requestAnimationFrame(frame);
        } else {
            state.last = 0;
        }
    };

    const wake = () => {
        if (!state.raf && state.alive && state.visible) {
            state.raf = window.requestAnimationFrame(frame);
        }
    };

    let pointerFrame = null;

    const onMove = (event) => {
        if (pointerFrame !== null) {
            return;
        }

        pointerFrame = window.requestAnimationFrame(() => {
            pointerFrame = null;
            const rect = container.getBoundingClientRect();
            const x = event.clientX - rect.left;
            const y = event.clientY - rect.top;

            if (x < 0 || y < 0 || x > rect.width || y > rect.height) {
                return;
            }

            state.mouseX = x;
            state.mouseY = y;
            state.pointerUntil = performance.now() + 2200;
            state.placed = true;
            wake();
        });
    };

    const observer = new ResizeObserver(() => {
        resize();
        draw();
    });
    observer.observe(container);

    const visibility = new IntersectionObserver((entries) => {
        state.visible = entries.some((entry) => entry.isIntersecting);

        if (state.visible) {
            wake();
        }
    });
    visibility.observe(container);

    const onVisibility = () => {
        if (document.hidden) {
            state.visible = false;
        } else {
            state.visible = true;
            state.last = 0;
            wake();
        }
    };

    const onLost = (event) => {
        event.preventDefault();
        state.alive = false;
        container.classList.add('is-fallback');
        window.cancelAnimationFrame(state.raf);
    };

    canvas.addEventListener('webglcontextlost', onLost);
    window.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('visibilitychange', onVisibility);

    resize();
    syncRibbons();
    wake();

    return () => {
        state.alive = false;
        window.cancelAnimationFrame(state.raf);

        if (pointerFrame !== null) {
            window.cancelAnimationFrame(pointerFrame);
        }

        observer.disconnect();
        visibility.disconnect();
        canvas.removeEventListener('webglcontextlost', onLost);
        window.removeEventListener('pointermove', onMove);
        document.removeEventListener('visibilitychange', onVisibility);

        gl.deleteBuffer(buffer);
        gl.deleteVertexArray(vao);
        gl.deleteProgram(program);
        canvas.remove();
        container.classList.remove('is-fallback');
    };
}
````

## Skills marquee Blade component
Source path: `D:\Projects\portfolio\resources\views\components\skill-marquee.blade.php`
````text
@props(['items' => [], 'direction' => 'left', 'speed' => 58, 'outline' => false])

@php($marqueeItems = array_values(array_filter($items)))
@if (count($marqueeItems))
    <div class="skill-marquee{{ $outline ? ' skill-marquee--outline' : '' }}" data-skill-marquee data-direction="{{ $direction === 'right' ? 'right' : 'left' }}" data-speed="{{ (int) $speed }}" aria-hidden="true">
        <div class="skill-marquee__track" data-marquee-track>
            @for ($copy = 0; $copy < 3; $copy++)
                <div class="skill-marquee__group">
                    @foreach ($marqueeItems as $item)
                        <span class="skill-chip">{{ $item }}</span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
@endif
````

## Shared project card Blade component
Source path: `D:\Projects\portfolio\resources\views\components\project-card.blade.php`
````text
@props([
    'project',
    'delay' => 0,
    'index' => null,
    'wide' => false,
])

<div class="pcard-wrap{{ $wide ? ' pcard-wrap--wide' : '' }}" data-reveal="up" data-reveal-delay="{{ $delay }}">
    <article class="pcard" data-card-fx>
        <a class="pcard__link" href="{{ route('projects.show', $project->slug) }}" data-cursor="View case" aria-label="View {{ $project->title }} case study">
        <span class="pcard__spot" aria-hidden="true"></span>

        <span class="pcard__media">
            <x-image
                :src="$project->cover"
                :alt="$project->title.' — project screenshot'"
                fallback="images/placeholder.svg"
            />

            @if (filled($index))
                <span class="pcard__index" aria-hidden="true">{{ $index }}</span>
            @endif

            <span class="pcard__open" aria-hidden="true">
                View case
                <x-icon name="arrow-up-right" class="icon--sm" />
            </span>
        </span>

        <div class="pcard__body">
            <p class="pcard__eyebrow">
                <span>{{ $project->role ?: 'Web application' }}</span>
                @if (filled($project->year))
                    <span aria-hidden="true">/</span>
                    <span>{{ $project->year }}</span>
                @endif
                @if ($project->isDemo)
                    <span class="tag tag--acid">Demo placeholder</span>
                @endif
            </p>

            <h3 class="pcard__title">{{ $project->title }}</h3>

            @if (filled($project->summary))
                <p class="pcard__summary">{{ $project->summary }}</p>
            @endif

            <div class="pcard__footer">
                @if (filled($project->technologies))
                    <ul class="pcard__tags" aria-label="Technologies">
                        @foreach (array_slice($project->technologies, 0, 4) as $technology)
                            <li class="tag">{{ $technology }}</li>
                        @endforeach
                    </ul>
                @endif

                <span class="pcard__arrow" aria-hidden="true">
                    <x-icon name="arrow-up-right" />
                </span>
            </div>
        </div>
        </a>
    </article>
</div>
````

## Public layout
Source path: `D:\Projects\portfolio\resources\views\layouts\app.blade.php`
````text
@php
    $pageTitle = trim(View::yieldContent('title'));
    $documentTitle = $pageTitle !== ''
        ? $pageTitle.' — '.$profile['name']
        : $profile['name'].' — '.$profile['role'];
    $description = trim(View::yieldContent('meta_description')) ?: $profile['name']
        .' is a full-stack developer building responsive web applications with HTML, CSS, JavaScript, PHP, Laravel, MySQL and Redis.';
    $photo = (string) ($profile['photo'] ?? '');
    $ogImage = str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')
        ? $photo
        : asset($photo !== '' ? $photo : 'images/placeholder.svg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#05060a">
    <meta name="color-scheme" content="dark">

    <title>{{ $documentTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="author" content="{{ $profile['name'] }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $profile['name'] }}">
    <meta property="og:title" content="{{ $documentTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $profile['photo_alt'] ?? 'Portrait of '.$profile['name'] }}">
    <meta property="og:locale" content="en_GB">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $documentTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.seo-json-ld')

    <script>
        (function () {
            var root = document.documentElement;
            root.classList.remove('no-js');
            root.classList.add('js');

            // If a bundle or decorative module stalls, always expose the page.
            window.setTimeout(function () {
                if (root.dataset.revealReady === 'true' && !root.classList.contains('is-locked')) { return; }
                root.classList.add('reveal-fallback', 'is-ready', 'reveal-none');
                root.classList.remove('is-locked', 'is-arriving');
                var body = document.body;
                if (body) { body.classList.remove('is-locked'); body.style.overflow = ''; }
                var loader = document.querySelector('[data-loader]');
                if (loader) { loader.style.display = 'none'; loader.remove(); }
                var curtain = document.querySelector('[data-curtain]');
                if (curtain) { curtain.style.display = 'none'; }
                try { sessionStorage.setItem('subhan:intro', '1'); } catch (e) {}
                document.dispatchEvent(new CustomEvent('intro:done'));
                document.dispatchEvent(new CustomEvent('portfolio:ready'));
            }, 2800);
        })();
    </script>

    <noscript>
        <style>
            .loader,
            .page-curtain,
            .route-progress,
            .site-bg__grid { display: none !important; }
        </style>
    </noscript>
</head>
<body class="site">
    <a class="skip-link" href="#main">Skip to main content</a>

    <x-preloader />

    <div class="page-curtain" data-curtain aria-hidden="true"></div>

    <div class="bg3d" data-bg3d aria-hidden="true"></div>

    <div class="route-progress" data-route-progress aria-hidden="true">
        <span class="route-progress__bar" data-route-progress-bar></span>
    </div>

    <div class="site-bg" aria-hidden="true">
        <span class="site-bg__grid"></span>
        <span class="site-bg__glow site-bg__glow--a"></span>
        <span class="site-bg__glow site-bg__glow--b"></span>
    </div>

    <x-nav />

    <main id="main" class="site-main">
        @yield('content')
    </main>

    <x-footer />
</body>
</html>
````

## Homepage feature tests
Source path: `D:\Projects\portfolio\tests\Feature\PortfolioPagesTest.php`
````text
<?php

namespace Tests\Feature;

use App\Portfolio\ProjectRepository;
use Database\Seeders\ProjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The public pages read published rows, so the starter content has to
        // be in the database exactly as it is on a freshly installed site.
        $this->seed(ProjectsSeeder::class);
    }

    public function test_home_page_renders_the_hero_and_featured_projects(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Subhan');
        $response->assertSeeText('Full-Stack Developer');
        $response->assertSeeText('View projects');
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSee('data-hero-scene', false);
        $response->assertSee('hero__scene-fallback-core', false);
        $response->assertSee('hero__orbit--one', false);
        $response->assertSee('data-warp-field', false);
        $response->assertSee('data-speed="15"', false);
    }

    public function test_about_page_renders_experience_honestly(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSeeText('Two years of learning, six months of building');
        $response->assertSeeText('Around six months of hands-on development');
    }

    public function test_skills_page_lists_skill_groups_and_technologies(): void
    {
        $response = $this->get(route('skills'));

        $response->assertOk();
        $response->assertSeeText('Frontend');
        $response->assertSeeText('Backend');
        $response->assertSeeText('Laravel');
        $response->assertSeeText('MySQL');
        $response->assertSeeText('Redis');
        $response->assertSeeText('Visual Studio Code');
    }

    public function test_projects_index_lists_every_project_and_flags_placeholders(): void
    {
        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSeeText('ThinkCode CRM');
        $response->assertSeeText('Portfolio CRM');
        $response->assertSeeText('Developer Portfolio');
        $response->assertSeeText('Developer Portfolio');

        // The "everything is a placeholder" notice is hidden once a real project is listed.
        $response->assertDontSeeText('These entries are placeholders');

        // The remaining demo entries are still labelled individually.
        $response->assertSeeText('Demo placeholder');
    }

    public function test_project_detail_page_renders_for_a_known_slug(): void
    {
        $response = $this->get(route('projects.show', 'inventory-dashboard'));

        $response->assertOk();
        $response->assertSeeText('Inventory Dashboard');
        $response->assertSeeText('Overview');
        $response->assertSeeText('Key features');
        $response->assertSeeText('Demo placeholder');
    }

    public function test_unknown_project_slug_returns_a_not_found_response(): void
    {
        $this->get(route('projects.show', 'this-project-does-not-exist'))->assertNotFound();
    }

    public function test_unknown_route_renders_the_custom_not_found_page(): void
    {
        $response = $this->get('/a-page-that-was-never-published');

        $response->assertNotFound();
        $response->assertSeeText("That page doesn't exist");
        $response->assertSeeText('Back to home');
    }

    public function test_every_page_has_a_unique_title_and_a_meta_description(): void
    {
        $pages = [
            route('home') => 'Subhan — Full-Stack Developer',
            route('about') => 'About — Subhan',
            route('skills') => 'Skills — Subhan',
            route('projects.index') => 'Projects — Subhan',
            route('contact') => 'Contact — Subhan',
            route('projects.show', 'inventory-dashboard') => 'Inventory Dashboard — Subhan',
        ];

        foreach ($pages as $url => $title) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('<title>'.$title.'</title>', false);
            $response->assertSee('<meta name="description" content="', false);
            $response->assertSee('<link rel="canonical" href="'.$url.'">', false);
        }

        $this->assertSame(count($pages), count(array_unique($pages)), 'Page titles must be unique.');
    }

    public function test_navigation_is_brand_only_and_every_main_page_is_reachable(): void
    {
        $response = $this->get(route('home'));

        // The header intentionally contains only the logo and the name; the
        // pages are reached from the content rather than a menu.
        $response->assertSee('class="brand"', false);
        $response->assertDontSee('data-menu-toggle', false);

        foreach (['about', 'skills', 'projects.index', 'contact'] as $route) {
            $response->assertSee(route($route), false);
        }
    }

    public function test_project_repository_exposes_ordered_projects_and_related_ones(): void
    {
        $projects = app(ProjectRepository::class);

        $this->assertCount(4, $projects->all());
        $this->assertSame('inventory-dashboard', $projects->all()->first()->slug);

        $related = $projects->related($projects->findOrFail('inventory-dashboard'));

        $this->assertTrue($related->every(fn ($project) => $project->slug !== 'inventory-dashboard'));
    }
}
````

## Repository-specific instructions
Source path: `D:\Projects\portfolio\AGENTS.md`
````text
# AGENTS.md

Single **Laravel 13 / PHP 8.4** application that serves the public portfolio *and* the private admin dashboard. Blade + vanilla CSS/JS, bundled by Vite. **No Tailwind, Alpine, React, Livewire or SPA.** `CLAUDE.md` holds the Laravel Boost/PHP conventions; this file holds the repo-specific facts.

## Commands (Windows)

- `npm.ps1` is blocked by this machine's execution policy. Use `npm.cmd ...` or call Vite directly.
  - Build: `node node_modules/vite/bin/vite.js build` (~15s; the Bunny font fetch dominates).
  - Dev: `npm.cmd run dev`.
- Tests: `php artisan test --compact`. One file: `php artisan test --compact tests/Feature/ProjectManagementTest.php`, narrow with `--filter=name`.
- Format PHP after edits: `vendor/bin/pint --dirty --format agent`.
- Routes: `php artisan route:list --except-vendor` (33 today: 11 public/auth + 22 admin).
- Serve: `php artisan serve` → `http://localhost:8000`. Keep `APP_URL` on the same host; media URLs are built from it, so don't mix `127.0.0.1` and `localhost`.
- `.npmrc` sets `ignore-scripts=true`; don't rely on package postinstall steps.
- Full first-time setup lives in `README.md` (migrate, `storage:link`, build, `portfolio:make-admin`).

## Content: database wins over config

- `config/portfolio.php` is **defaults + seed data**, not the live source of truth.
- Profile, contact details and socials live in the `settings` table through `App\Support\PortfolioSettings`. Once the dashboard has saved them, they override config keys **including empty strings** — editing `.env` or config alone will not change the site. Use `/admin/profile`.
- The active profile photo is the `profile_image_path` setting (file under `storage/app/public/profile/`). `config('portfolio.profile.photo')` is only the fallback. Ignore the unreferenced copies in `public/profile/`.
- Projects come from the `projects` table via `App\Portfolio\ProjectRepository` (published rows only, ordered). Edit them at `/admin/projects`; config projects are seed data for `ProjectsSeeder` and tests.
- Skills and technologies are config-only; there is no admin editor for them.
- The old standalone Portfolio CRM is gone, merged into this app. The public site makes **no HTTP calls** for content — do not reintroduce an API client.
- Admin accounts are CLI-only: `php artisan portfolio:make-admin email "Name"` (no public registration).

## Frontend structure

- CSS is one file per area imported by `resources/css/app.css`; the admin entry is `admin.css` (imports `tokens.css` + `base.css` + `ui.css` + `admin-*.css`).
- All colour, type, spacing, radius and easing values come from `resources/css/tokens.css` (`--ink`, `--paper`, `--acid`, `--muted`, `--font-display`, `--ease-out`, ...). Don't hardcode new hex values.
- Fonts are declared in `vite.config.js` with `bunny()` and rendered by `@fonts` in the layouts. Adding a font means editing both places; never add a Google Fonts `<link>`.
- Reuse components in `resources/views/components` (`button`, `icon`, `image`, `project-card`, `section-heading`, `skill-panel`, `tech-ticker`, `cta`, `nav`, `footer`, `page-hero`, `badge`, `preloader`, `reveal-text`, `skill-pill`). Layouts: `layouts/app`, `layouts/admin`, `layouts/guest`.
- The public header is intentionally brand-only (logo + name): no nav links, hamburger or CTA. Every page must stay reachable from home content (hero buttons, What I do links, project cards, CTA).
- Every view receives `$profile`, `$navigation` and `$technologies` from the `View::composer` in `app/Providers/AppServiceProvider.php`.
- JS: `resources/js/app.js` boots optional modules from `resources/js/modules/`; each returns a teardown and is wrapped in `safely()`, so a decorative failure must never break the page. Admin JS is separate (`resources/js/admin.js`, progressive enhancement only).
- Entrance motion is gated on `html.is-ready` (loader, or the 4s inline / 4s JS fallbacks). The preloader runs once per session via `sessionStorage['subhan:intro']`, counts to 100 over ~2s, then lifts its curtain.
- Hero background: `modules/ribbons.js` is a dependency-free WebGL2 port of ReactBits Ribbons — not React, not `ogl`. It self-disables on `prefers-reduced-motion`, missing WebGL2 or small viewports; keep its wrapper `aria-hidden` and `pointer-events: none`.
- Smooth scrolling is `modules/smooth-scroll.js` (Lenis). It is skipped for reduced motion and supports `intro:done` plus in-page anchors.
- `three` is in `package.json` but unused; `gsap`/ScrollTrigger power `parallax.js`. Verify before assuming a library is wired up.
- Animate `transform`/`opacity` only, always honour `prefers-reduced-motion`, and give images `width`/`height` or `aspect-ratio`.

## Tests and verification

- In-memory SQLite with `RefreshDatabase`. Public-page tests seed `ProjectsSeeder`; admin tests use factories (`User::factory()->admin()`).
- Copy is asserted literally (`Subhan`, `Full-Stack Developer`, `View projects`, project titles, `Demo placeholder`). Change copy and tests together.
- Upload tests use `Storage::fake('public')`; they never touch real media files.
- Current state verified: `php artisan test --compact` → **98 passed / 480 assertions**; `vite build` passes. Keep both green.
- `test-output.txt` is a stale failing run from an earlier design — ignore it. No test covers `/sitemap.xml`.

## Product/design guardrails

- The public UI is a bespoke dark "Midnight Atelier" design with a chartreuse accent. Treat it as intentional; don't regress it to a generic template or a component framework.
- Real content only: Subhan, his real skills, and the covers in `public/images/projects/` + `storage/app/public/projects/`. Never invent projects, stats or lorem ipsum.
- Missing media must fall back to the styled placeholders (`public/images/profile/profile-placeholder.svg`, `public/images/placeholder.svg`), never a broken image.
- Public routes, controllers, models, migrations, the validated contact form and all admin flows are load-bearing. UI work belongs in Blade/CSS/JS; touch PHP only when a view needs data.
- The contact form is rate-limited (`throttle:contact`: 3/min + 25/day) and always stores the submission, even when no notification email is configured.
- `DELIVERABLES.md` and `IMPLEMENTATION_PROGRESS.md` describe earlier sessions; when they disagree with the code, the code wins.
````

## Original redesign brief
Source path: `C:\Users\Mega Computers\Downloads\manus-3d-portfolio-prompt.md`
````text
# MASTER BUILD PROMPT — Complete 3D Redesign of "Subhan" Laravel Portfolio

> You are a senior creative developer. Build exactly what is written below. **Do not search the web, do not ask me questions, do not substitute other libraries.** Every component, algorithm and file you need is already written in this prompt or already installed in the repository. Where this prompt gives you code, paste it as-is first, make it work, then refine only if something breaks. When something is ambiguous, choose the most professional option and keep going.

---

## 0. THE JOB IN ONE PARAGRAPH

The attached project is a **Laravel 12 + Blade + Vite + vanilla JS/CSS** portfolio (not React). Redesign the **entire public UI and layout** into a professional, award-style, 3D-animated portfolio: a **3D animated preloader**, a **3D interactive background**, an **infinite skills slider**, an **animated cursor**, smooth inertial scrolling, page transitions, glass/gradient design language, and 3D-tilt project cards. **Do not change any data, copy, routes, controllers, models, migrations, config content, admin panel or backend logic.** This is a visual and layout rewrite only.

---

## 1. NON-NEGOTIABLE RULES

1. **Data is frozen.** Never edit `config/portfolio.php`, `app/**`, `routes/**`, `database/**`, `.env`, `tests/**`, `resources/views/admin/**`, `resources/views/layouts/admin.blade.php`, `resources/views/layouts/guest.blade.php`, `resources/views/auth/**`, `resources/views/mail/**`, `resources/css/admin*.css`, `resources/js/admin.js`. Every string the visitor reads (hero text, about paragraphs, skills, project titles/summaries/features, contact copy) must stay **word-for-word identical** and keep coming from the same Blade variables (`$profile`, `$skillGroups`, `$technologies`, `$featuredProjects`, `$projects`, `$project`, `$relatedProjects`) and `config()` calls.
2. **Stack stays.** Blade + Vite + vanilla JS modules. Do **not** convert to React/Vue/Next. Do **not** add npm packages: `three`, `gsap` (includes `gsap/ScrollTrigger`) and `lenis` are already in `package.json`. Keep `vite.config.js` unchanged (fonts Bricolage Grotesque, Manrope, JetBrains Mono, Instrument Serif are already loaded through `@fonts`).
3. **Tests must still pass.** Run `php artisan test` before and after. The tests assert visible text, `<title>`, canonical link, meta description, JSON-LD, `<form`, `name="_token"`, `name="email"`, headings like "Features", "Highlights", "Gallery", "Why it was built", "The story behind it", etc. Keep all of that markup/text in the public views.
4. **Keep all public URLs and route names.** Home, about, skills, projects index, project show, contact, sitemap, 404.
5. **Keep every `<head>` item** in `layouts/app.blade.php` (SEO, OG, canonical, JSON-LD partial, `@fonts`, `@vite`).
6. **Footer content = only: name, email, WhatsApp number** (as the current `footer.blade.php` renders them, keeping its conditional `filled()` checks). Restyle it, do not add anything.
7. **Navbar = brand (a small gradient logo mark + the name) on the left, the existing nav links from `config('portfolio.navigation')`, and the existing "Let's talk" button.** Keep the mobile menu behaviour (`data-menu-toggle`, `data-mobile-menu`, `data-menu-close`) working because `navigation.js` depends on those hooks.
8. **Do not invent content.** Any extra section you add may only use data that already exists (counts of projects/tools/skills, the existing experience facts, existing text). No fake testimonials, fake numbers, fake clients.
9. **Accessibility and safety nets are mandatory:** `prefers-reduced-motion` disables heavy motion, WebGL failure falls back to a CSS gradient, the loader can never block the page longer than 6 seconds, keyboard focus stays visible, all text keeps AA contrast, `skip-link` stays.
10. **Existing JS hooks must keep working**: `data-reveal`, `data-reveal-delay`, `data-split`, `data-tilt`, `data-magnetic`, `data-parallax`, `data-cursor`, `data-ribbons`, `data-slider*`, `data-scroll-progress`, `data-route-progress`. Read `resources/js/modules/*.js` first and keep every module you do not explicitly replace below.

---

## 2. WHAT ALREADY EXISTS (read before coding)

* Layout: `resources/views/layouts/app.blade.php` (loader markup, `.site-bg`, `<x-nav/>`, `<main>`, `<x-footer/>`).
* Pages: `home`, `about`, `skills`, `projects/index`, `projects/show`, `contact`, `errors/404`.
* Components: `nav`, `footer`, `page-hero`, `section-heading`, `project-card`, `skill-panel`, `tech-ticker`, `cta`, `button`, `badge`, `icon` (inline SVG icon set — reuse, do not add an icon library), `image` (safe image resolver — **always keep using `<x-image>` for screenshots/portrait**).
* CSS: split files imported from `resources/css/app.css`.
* JS modules in `resources/js/modules/`: loader, navigation, reveal, images, contact, motion (tilt+magnetic), cursor, ribbons (a vanilla port of the ReactBits **Ribbons** WebGL component — keep it), slider, lightbox, parallax, progress.

**Replace:** `loader.js` → `loader3d.js` (new), `cursor.js` (overwrite).
**Add:** `background3d.js`, `smooth-scroll.js`, `skill-marquee.js`, `card-fx.js`, `page-transition.js`.
**Keep untouched:** everything else, including `ribbons.js` (mount it in the hero only, behind the content, at the existing low opacity).

---

## 3. DESIGN DIRECTION — "NEON VOID"

* **Mood:** deep-space black, floating wireframe geometry, violet → cyan → pink gradient light, glass panels, cinematic motion. Professional, not toy-like.
* **Palette (already in the CSS block in §6):** ink `#04050a`, violet `#7c5cff`, cyan `#22d3ee`, pink `#ff3d9a`, paper `#f4f4ff`, muted `#9aa0bd`.
* **Type:** Bricolage Grotesque for display (huge, tight tracking), Manrope for body, JetBrains Mono for small labels (uppercase, wide tracking), Instrument Serif italic for single accent words.
* **Shapes:** 28px rounded glass cards, pill buttons and pill navbar, 1px hairline borders, soft violet glow on hover.
* **Motion language:** everything eases with `cubic-bezier(0.16,1,0.3,1)` (out) or `cubic-bezier(0.76,0,0.24,1)` (in-out). Elements enter on scroll (existing `data-reveal`), headings split per word/char (existing `data-split`), buttons are magnetic, cards tilt in 3D, the camera in the background flies and drifts with the mouse and scroll.
* **Layout grid:** max width ~1380px container (existing `.container`), 12-col thinking, generous vertical rhythm (`--section-y`).

---

## 4. DELIVERABLES CHECKLIST

1. 3D animated preloader (§5.1) with real progress, animated letters, curtain split exit.
2. Fixed 3D background on every public page (§5.2): particle galaxy + wireframe torus-knot core + orbiting shapes, mouse parallax, scroll-driven camera, loader hand-off fly-in.
3. Infinite skills slider (§5.4): two rows moving in opposite directions forever, pause on hover, speed-up on scroll.
4. Animated cursor (§5.5): dot + elastic ring + label + comet trail + click ripple.
5. Lenis smooth scroll (§5.3) and page-transition curtain (§5.7).
6. 3D-tilt project cards with spotlight, gradient border and screenshot **clipped inside the card** (§5.6).
7. Full re-layout of every public page (§7).
8. New CSS file `resources/css/redesign.css` (§6) imported last in `app.css`, plus whatever page-specific CSS you need. You may delete or rewrite old CSS files that the new design makes obsolete, but do not leave dead, conflicting rules.
9. `npm run build` succeeds, `php artisan test` passes, every route returns 200 (404 for unknown URL).

Work in this order: JS modules → CSS → layout → components → pages → verify.

---

## 5. THE CODE (paste these files exactly)

### 5.1 `resources/js/modules/loader3d.js` — 3D preloader
Three.js wireframe icosahedron "core" that grows with real progress, three orbiting rings, particle halo, GSAP letter rise, percent counter and bar, then a burst + split-curtain exit. It plays on first visit, direct open and hard reload; internal link navigation skips it (the page curtain handles those). Set `SHOW_EVERY_LOAD = false` inside the file if you want it once per browser session instead.
```js
import * as THREE from 'three';
import gsap from 'gsap';

/**
 * 3D intro preloader. Contract with the rest of the site:
 *  - markup: [data-loader] with [data-loader-canvas], .loader__letter spans,
 *    [data-loader-count], [data-loader-bar], .loader__panel--top/--bottom
 *  - on finish: <html> gets .is-ready and document fires "portfolio:ready"
 *  - never blocks longer than HARD_TIMEOUT, even if WebGL or load fails
 */
const SHOW_EVERY_LOAD = true; // false = once per browser session
const MIN_DURATION = 2600;    // ms the intro plays at least
const HARD_TIMEOUT = 6000;    // ms absolute safety net

export function initLoader() {
    const root = document.documentElement;
    const loader = document.querySelector('[data-loader]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const release = () => {
        root.classList.add('is-ready');
        document.dispatchEvent(new CustomEvent('portfolio:ready'));
    };

    // Internal link navigations skip the intro (the page curtain handles them);
    // first visits, direct opens and hard reloads play the full 3D intro.
    let sameSite = false;
    try { sameSite = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch (e) { sameSite = false; }
    const navType = performance.getEntriesByType?.('navigation')?.[0]?.type;
    const internal = navType === 'navigate' && sameSite;

    let seen = internal;
    try { seen = seen || (!SHOW_EVERY_LOAD && sessionStorage.getItem('intro') === '1'); } catch (e) { /* ignore */ }

    if (!loader || reduced || seen) {
        loader?.remove();
        release();
        return () => {};
    }

    const canvas = loader.querySelector('[data-loader-canvas]');
    const countEl = loader.querySelector('[data-loader-count]');
    const barEl = loader.querySelector('[data-loader-bar]');
    const letters = loader.querySelectorAll('.loader__letter');
    const panels = loader.querySelectorAll('.loader__panel');
    const label = loader.querySelector('.loader__label');

    document.body.style.overflow = 'hidden';

    /* ---------- tiny Three.js scene ---------- */
    let renderer = null;
    let frame = null;
    const world = { progress: 0, burst: 0 };
    let scene, camera, core, rings, halo;

    try {
        renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
        scene = new THREE.Scene();
        camera = new THREE.PerspectiveCamera(50, 1, 0.1, 50);
        camera.position.z = 7;

        core = new THREE.Mesh(
            new THREE.IcosahedronGeometry(1.5, 2),
            new THREE.MeshBasicMaterial({ color: 0x7c5cff, wireframe: true, transparent: true, opacity: 0.85 }),
        );
        const heart = new THREE.Mesh(
            new THREE.IcosahedronGeometry(0.7, 1),
            new THREE.MeshBasicMaterial({ color: 0xff3d9a, wireframe: true, transparent: true, opacity: 0.9 }),
        );
        core.add(heart);
        scene.add(core);

        rings = [0x22d3ee, 0x7c5cff, 0xff3d9a].map((color, i) => {
            const ring = new THREE.Mesh(
                new THREE.TorusGeometry(2.3 + i * 0.45, 0.012, 8, 160),
                new THREE.MeshBasicMaterial({ color, transparent: true, opacity: 0.8 }),
            );
            ring.rotation.set(Math.PI / 2.4 + i, i * 0.9, 0);
            scene.add(ring);
            return ring;
        });

        const n = 500;
        const pos = new Float32Array(n * 3);
        for (let i = 0; i < n; i++) {
            const r = 3 + Math.random() * 5;
            const a = Math.random() * Math.PI * 2;
            const b = (Math.random() - 0.5) * Math.PI;
            pos[i * 3] = Math.cos(a) * Math.cos(b) * r;
            pos[i * 3 + 1] = Math.sin(b) * r;
            pos[i * 3 + 2] = Math.sin(a) * Math.cos(b) * r;
        }
        const g = new THREE.BufferGeometry();
        g.setAttribute('position', new THREE.BufferAttribute(pos, 3));
        halo = new THREE.Points(g, new THREE.PointsMaterial({ color: 0xbfb4ff, size: 0.035, transparent: true, opacity: 0.8 }));
        scene.add(halo);

        const resize = () => {
            const w = canvas.clientWidth || window.innerWidth;
            const h = canvas.clientHeight || window.innerHeight;
            renderer.setSize(w, h, false);
            camera.aspect = w / h;
            camera.updateProjectionMatrix();
        };
        resize();
        window.addEventListener('resize', resize);
        loader._resize = resize;
    } catch (error) {
        renderer = null; // DOM-only loader still works
    }

    const clock = new THREE.Clock();
    const draw = () => {
        frame = requestAnimationFrame(draw);
        if (!renderer) return;
        const t = clock.getElapsedTime();
        const p = world.progress / 100;
        core.rotation.x = t * 0.5;
        core.rotation.y = t * 0.8;
        const scale = 0.55 + p * 0.6 + world.burst * 3;
        core.scale.setScalar(scale);
        core.material.opacity = 0.85 * (1 - world.burst);
        rings.forEach((ring, i) => {
            ring.rotation.z = t * (0.4 + i * 0.25) * (i % 2 ? -1 : 1);
            ring.scale.setScalar(1 + world.burst * (2 + i));
            ring.material.opacity = 0.8 * (1 - world.burst);
        });
        halo.rotation.y = t * 0.1;
        halo.rotation.x = t * 0.04;
        halo.scale.setScalar(1 + world.burst * 2.5);
        halo.material.opacity = 0.8 * (1 - world.burst);
        renderer.render(scene, camera);
    };
    draw();

    /* ---------- intro text ---------- */
    gsap.set(letters, { yPercent: 120, rotateX: -80, opacity: 0 });
    gsap.to(letters, { yPercent: 0, rotateX: 0, opacity: 1, duration: 1, ease: 'power4.out', stagger: 0.07, delay: 0.25 });

    /* ---------- progress: real load state + minimum show time ---------- */
    const started = performance.now();
    let loaded = document.readyState === 'complete';
    let finished = false;
    window.addEventListener('load', () => { loaded = true; }, { once: true });

    const paint = (value) => {
        const v = Math.round(value);
        if (countEl) countEl.textContent = String(v).padStart(2, '0');
        if (barEl) barEl.style.transform = `scaleX(${Math.max(value / 100, 0.02)})`;
    };

    const finish = () => {
        if (finished) return;
        finished = true;
        paint(100);
        if (label) label.textContent = 'Welcome';

        const tl = gsap.timeline({
            onComplete: () => {
                cancelAnimationFrame(frame);
                if (loader._resize) window.removeEventListener('resize', loader._resize);
                if (renderer) {
                    scene.traverse((o) => { o.geometry?.dispose(); o.material?.dispose(); });
                    renderer.dispose();
                }
                document.body.style.overflow = '';
                try { sessionStorage.setItem('intro', '1'); } catch (e) { /* ignore */ }
                loader.remove();
            },
        });
        tl.to(world, { burst: 1, duration: 1, ease: 'power3.in' }, 0)
            .to(letters, { yPercent: -120, opacity: 0, duration: 0.7, ease: 'power3.in', stagger: 0.04 }, 0.1)
            .to('.loader__meta, .loader__track', { opacity: 0, y: -20, duration: 0.4 }, 0.1)
            .add(release, 0.85)
            .to(panels[0], { yPercent: -100, duration: 1.1, ease: 'expo.inOut' }, 0.9)
            .to(panels[1], { yPercent: 100, duration: 1.1, ease: 'expo.inOut' }, 0.9)
            .to(canvas, { opacity: 0, duration: 0.5 }, 0.9);
    };

    const tick = () => {
        if (finished) return;
        const elapsed = performance.now() - started;
        const time = Math.min(elapsed / MIN_DURATION, 1);
        const eased = 1 - Math.pow(1 - time, 3);
        const cap = loaded ? 100 : 92;
        world.progress = Math.min(eased * 100, cap);
        paint(world.progress);
        if (time >= 1 && loaded) { finish(); return; }
        requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);

    const safety = setTimeout(finish, HARD_TIMEOUT);
    return () => clearTimeout(safety);
}
```

### 5.2 `resources/js/modules/background3d.js` — global 3D background
```js
import * as THREE from 'three';
import gsap from 'gsap';

/**
 * Global 3D background: drifting particle galaxy + a wireframe "core" object
 * + orbiting low-poly shapes. Reacts to mouse, scroll and the loader exit.
 * Mount point: <div class="bg3d" data-bg3d aria-hidden="true"></div>
 */
export function initBackground3D() {
    const host = document.querySelector('[data-bg3d]');
    if (!host) return () => {};

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const coarse = window.matchMedia('(pointer: coarse)').matches;
    const small = () => window.innerWidth < 768;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: !coarse, alpha: true, powerPreference: 'high-performance' });
    } catch (error) {
        host.classList.add('is-fallback'); // CSS gradient fallback
        return () => {};
    }

    renderer.setClearColor(0x000000, 0);
    const pixelRatio = () => Math.min(window.devicePixelRatio || 1, small() ? 1.25 : 1.75);
    renderer.setPixelRatio(pixelRatio());
    renderer.setSize(window.innerWidth, window.innerHeight);
    host.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    scene.fog = new THREE.FogExp2(0x05060a, 0.032);

    const camera = new THREE.PerspectiveCamera(60, window.innerWidth / window.innerHeight, 0.1, 120);
    const state = { zoom: 12, mx: 0, my: 0, tx: 0, ty: 0, scroll: 0, scrollTarget: 0, pulse: 0 };
    camera.position.set(0, 0, state.zoom);

    const COLORS = { violet: new THREE.Color('#7c5cff'), cyan: new THREE.Color('#22d3ee'), pink: new THREE.Color('#ff3d9a') };

    /* ---------- Particle galaxy ---------- */
    const count = small() ? 700 : 1800;
    const positions = new Float32Array(count * 3);
    const seeds = new Float32Array(count);
    const mixes = new Float32Array(count);
    for (let i = 0; i < count; i++) {
        const radius = 6 + Math.random() * 30;
        const angle = Math.random() * Math.PI * 2;
        const spread = (Math.random() - 0.5) * 34;
        positions[i * 3] = Math.cos(angle) * radius * 1.1;
        positions[i * 3 + 1] = spread;
        positions[i * 3 + 2] = Math.sin(angle) * radius - 6;
        seeds[i] = Math.random();
        mixes[i] = Math.random();
    }
    const particleGeometry = new THREE.BufferGeometry();
    particleGeometry.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    particleGeometry.setAttribute('aSeed', new THREE.BufferAttribute(seeds, 1));
    particleGeometry.setAttribute('aMix', new THREE.BufferAttribute(mixes, 1));

    const particleMaterial = new THREE.ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        uniforms: {
            uTime: { value: 0 },
            uPixel: { value: pixelRatio() },
            uA: { value: COLORS.violet },
            uB: { value: COLORS.cyan },
        },
        vertexShader: `
            attribute float aSeed; attribute float aMix;
            uniform float uTime; uniform float uPixel;
            varying float vMix; varying float vTwinkle;
            void main() {
                vec3 p = position;
                p.y += sin(uTime * 0.25 + aSeed * 40.0) * 0.6;
                p.x += cos(uTime * 0.2 + aSeed * 25.0) * 0.4;
                vec4 mv = modelViewMatrix * vec4(p, 1.0);
                gl_Position = projectionMatrix * mv;
                gl_PointSize = (2.0 + aSeed * 4.5) * uPixel * (22.0 / -mv.z);
                vMix = aMix;
                vTwinkle = 0.55 + 0.45 * sin(uTime * (0.8 + aSeed * 2.0) + aSeed * 50.0);
            }`,
        fragmentShader: `
            uniform vec3 uA; uniform vec3 uB;
            varying float vMix; varying float vTwinkle;
            void main() {
                float d = length(gl_PointCoord - 0.5);
                float a = smoothstep(0.5, 0.0, d) * vTwinkle;
                if (a < 0.01) discard;
                gl_FragColor = vec4(mix(uA, uB, vMix), a);
            }`,
    });
    const particles = new THREE.Points(particleGeometry, particleMaterial);
    scene.add(particles);

    /* ---------- Hero core: torus knot + icosahedron shell ---------- */
    const core = new THREE.Group();
    const knot = new THREE.Mesh(
        new THREE.TorusKnotGeometry(1.7, 0.42, small() ? 120 : 220, 18, 2, 3),
        new THREE.MeshBasicMaterial({ color: COLORS.violet, wireframe: true, transparent: true, opacity: 0.4 }),
    );
    const shell = new THREE.Mesh(
        new THREE.IcosahedronGeometry(3.3, 1),
        new THREE.MeshBasicMaterial({ color: COLORS.cyan, wireframe: true, transparent: true, opacity: 0.14 }),
    );
    const inner = new THREE.Mesh(
        new THREE.IcosahedronGeometry(0.9, 0),
        new THREE.MeshBasicMaterial({ color: COLORS.pink, wireframe: true, transparent: true, opacity: 0.6 }),
    );
    core.add(knot, shell, inner);
    scene.add(core);

    /* ---------- Orbiting low-poly shapes ---------- */
    const geometries = [
        new THREE.OctahedronGeometry(0.5),
        new THREE.TetrahedronGeometry(0.55),
        new THREE.BoxGeometry(0.6, 0.6, 0.6),
        new THREE.TorusGeometry(0.4, 0.12, 8, 24),
    ];
    const floaters = [];
    const palette = [COLORS.violet, COLORS.cyan, COLORS.pink];
    const floaterCount = small() ? 8 : 16;
    for (let i = 0; i < floaterCount; i++) {
        const edges = new THREE.EdgesGeometry(geometries[i % geometries.length]);
        const line = new THREE.LineSegments(
            edges,
            new THREE.LineBasicMaterial({ color: palette[i % 3], transparent: true, opacity: 0.55 }),
        );
        const orbit = 5 + Math.random() * 11;
        line.userData = {
            orbit,
            angle: Math.random() * Math.PI * 2,
            speed: (0.05 + Math.random() * 0.12) * (Math.random() > 0.5 ? 1 : -1),
            y: (Math.random() - 0.5) * 14,
            spin: new THREE.Vector3(Math.random(), Math.random(), Math.random()).multiplyScalar(0.6),
            bob: Math.random() * 6,
        };
        floaters.push(line);
        scene.add(line);
    }

    /* ---------- Input ---------- */
    const onPointer = (event) => {
        state.tx = (event.clientX / window.innerWidth - 0.5) * 2;
        state.ty = (event.clientY / window.innerHeight - 0.5) * 2;
    };
    const readScroll = () => {
        const max = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
        state.scrollTarget = window.scrollY / max;
    };
    const onResize = () => {
        camera.aspect = window.innerWidth / window.innerHeight;
        camera.updateProjectionMatrix();
        renderer.setPixelRatio(pixelRatio());
        renderer.setSize(window.innerWidth, window.innerHeight);
        particleMaterial.uniforms.uPixel.value = pixelRatio();
        readScroll();
    };
    window.addEventListener('pointermove', onPointer, { passive: true });
    window.addEventListener('scroll', readScroll, { passive: true });
    window.addEventListener('resize', onResize, { passive: true });
    readScroll();

    /* ---------- Loader hand-off: fly the camera in ---------- */
    const flyIn = () => {
        if (reduced) { state.zoom = 12; return; }
        gsap.fromTo(state, { zoom: 26 }, { zoom: 12, duration: 2.6, ease: 'power3.out' });
        gsap.fromTo(state, { pulse: 1 }, { pulse: 0, duration: 1.8, ease: 'power2.out' });
    };
    const alreadyReady = document.documentElement.classList.contains('is-ready');
    if (alreadyReady) state.zoom = 12; else { state.zoom = 26; document.addEventListener('portfolio:ready', flyIn, { once: true }); }

    /* ---------- Loop ---------- */
    const clock = new THREE.Clock();
    let frame = null;
    let running = true;

    const render = () => {
        const dt = Math.min(clock.getDelta(), 0.05);
        const t = clock.elapsedTime;

        state.mx += (state.tx - state.mx) * 0.04;
        state.my += (state.ty - state.my) * 0.04;
        state.scroll += (state.scrollTarget - state.scroll) * 0.06;

        camera.position.x = state.mx * 1.4;
        camera.position.y = -state.my * 0.9 - state.scroll * 9;
        camera.position.z = state.zoom + state.scroll * 4;
        camera.lookAt(0, -state.scroll * 9, 0);

        particleMaterial.uniforms.uTime.value = t;
        particles.rotation.y = t * 0.02 + state.scroll * 1.2;

        const side = small() ? 0 : 1;
        core.position.x = side * (4.6 - state.scroll * 10);
        core.position.y = -state.scroll * 9 + Math.sin(t * 0.6) * 0.25;
        core.rotation.x += dt * 0.12;
        core.rotation.y += dt * 0.2;
        knot.rotation.z -= dt * 0.15;
        shell.rotation.y -= dt * 0.08;
        inner.rotation.x += dt * 0.5;
        const s = 1 + state.pulse * 0.6 + Math.sin(t * 1.2) * 0.02;
        core.scale.setScalar(small() ? 0.7 * s : s);

        floaters.forEach((mesh) => {
            const d = mesh.userData;
            d.angle += d.speed * dt;
            mesh.position.set(Math.cos(d.angle) * d.orbit, d.y + Math.sin(t * 0.5 + d.bob) * 0.6, Math.sin(d.angle) * d.orbit - 4);
            mesh.rotation.x += d.spin.x * dt;
            mesh.rotation.y += d.spin.y * dt;
            mesh.rotation.z += d.spin.z * dt;
        });

        renderer.render(scene, camera);
        if (running && !reduced) frame = window.requestAnimationFrame(render);
    };

    const onVisibility = () => {
        if (document.hidden) {
            running = false;
            if (frame) window.cancelAnimationFrame(frame);
            frame = null;
        } else if (!reduced) {
            running = true;
            clock.getDelta();
            frame = window.requestAnimationFrame(render);
        }
    };
    document.addEventListener('visibilitychange', onVisibility);
    render();

    return () => {
        running = false;
        if (frame) window.cancelAnimationFrame(frame);
        window.removeEventListener('pointermove', onPointer);
        window.removeEventListener('scroll', readScroll);
        window.removeEventListener('resize', onResize);
        document.removeEventListener('visibilitychange', onVisibility);
        scene.traverse((object) => {
            if (object.geometry) object.geometry.dispose();
            if (object.material) object.material.dispose();
        });
        renderer.dispose();
        renderer.domElement.remove();
    };
}
```

### 5.3 `resources/js/modules/smooth-scroll.js` — Lenis + GSAP ScrollTrigger
```js
import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

/** Inertial smooth scrolling (Lenis) wired into GSAP's ticker + ScrollTrigger. */
export function initSmoothScroll() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};

    const lenis = new Lenis({
        duration: 1.15,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
    });
    window.__lenis = lenis;

    lenis.on('scroll', ScrollTrigger.update);
    const raf = (time) => lenis.raf(time * 1000);
    gsap.ticker.add(raf);
    gsap.ticker.lagSmoothing(0);

    const onAnchor = (event) => {
        const link = event.target.closest('a[href^="#"]');
        if (!link || link.getAttribute('href') === '#') return;
        const target = document.querySelector(link.getAttribute('href'));
        if (!target) return;
        event.preventDefault();
        lenis.scrollTo(target, { offset: -80, duration: 1.4 });
    };
    document.addEventListener('click', onAnchor);

    return () => {
        document.removeEventListener('click', onAnchor);
        gsap.ticker.remove(raf);
        lenis.destroy();
        delete window.__lenis;
    };
}
```

### 5.4 `resources/js/modules/skill-marquee.js` — infinite skills slider
```js
import gsap from 'gsap';

/**
 * Infinite skills slider. Each [data-skill-marquee] row holds a
 * [data-marquee-track] that contains several identical groups.
 *   data-direction="left|right"   data-speed="70" (px per second)
 * Behaviour: loops forever, slows to a stop on hover, speeds up with scroll velocity.
 */
export function initSkillMarquee() {
    const rows = Array.from(document.querySelectorAll('[data-skill-marquee]'));
    if (!rows.length) return () => {};

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let boost = 0;

    const lanes = rows.map((row) => {
        const track = row.querySelector('[data-marquee-track]');
        const group = track.firstElementChild;
        const lane = {
            row, track, group,
            dir: row.dataset.direction === 'right' ? 1 : -1,
            speed: Number(row.dataset.speed) || 60,
            factor: 1, target: 1, x: 0, width: 1,
        };
        const measure = () => { lane.width = group.getBoundingClientRect().width || 1; };
        measure();
        lane.measure = measure;
        row.addEventListener('pointerenter', () => { lane.target = 0.12; });
        row.addEventListener('pointerleave', () => { lane.target = 1; });
        return lane;
    });

    const onResize = () => lanes.forEach((l) => l.measure());
    window.addEventListener('resize', onResize, { passive: true });
    document.fonts?.ready.then(onResize);

    let last = window.scrollY;
    const tick = (time, deltaTime) => {
        const dt = Math.min(deltaTime, 50) / 1000;
        const velocity = Math.abs(window.scrollY - last);
        last = window.scrollY;
        boost += (Math.min(velocity * 18, 380) - boost) * 0.1;

        lanes.forEach((l) => {
            l.factor += (l.target - l.factor) * 0.08;
            const move = (reduced ? 0 : (l.speed + boost) * l.factor) * dt * l.dir;
            l.x += move;
            if (l.x <= -l.width) l.x += l.width;
            if (l.x > 0) l.x -= l.width;
            l.track.style.transform = `translate3d(${l.x.toFixed(2)}px,0,0)`;
        });
    };
    gsap.ticker.add(tick);

    return () => {
        gsap.ticker.remove(tick);
        window.removeEventListener('resize', onResize);
    };
}
```

Blade component for it:
```blade
{{-- resources/views/components/skill-marquee.blade.php --}}
@props(['items' => [], 'direction' => 'left', 'speed' => 70, 'outline' => false])

@php $items = array_values(array_filter($items)); @endphp

<div class="skill-marquee" data-skill-marquee data-direction="{{ $direction }}" data-speed="{{ $speed }}" aria-hidden="true">
    <div class="skill-marquee__track" data-marquee-track>
        @for ($copy = 0; $copy < 4; $copy++)
            <div class="skill-marquee__group">
                @foreach ($items as $item)
                    <span class="skill-chip {{ $outline ? 'skill-chip--outline' : '' }}">{{ $item }}</span>
                @endforeach
            </div>
        @endfor
    </div>
</div>
<p class="sr-only">{{ implode(', ', $items) }}</p>
```

### 5.5 `resources/js/modules/cursor.js` — animated cursor (overwrite the old file)
```js
import gsap from 'gsap';

/**
 * Animated cursor: precise dot + elastic ring + contextual label + comet trail.
 * Hooks (add to any element):
 *   data-cursor="View case"   -> ring grows and shows the label
 *   data-cursor-style="drag"  -> optional style hint (adds .is-drag)
 *   a, button, [data-magnetic], [data-tilt] -> ring grows automatically
 * Native cursor stays on inputs/textarea/select. Disabled on touch + reduced motion.
 */
export function initCursor() {
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!fine || reduced) return () => {};

    const make = (cls) => {
        const el = document.createElement('div');
        el.className = cls;
        el.setAttribute('aria-hidden', 'true');
        document.body.appendChild(el);
        return el;
    };

    const dot = make('cursor');
    const ring = make('cursor-ring');
    const label = document.createElement('span');
    label.className = 'cursor-label';
    ring.appendChild(label);

    const TRAIL = 8;
    const trail = Array.from({ length: TRAIL }, (_, i) => {
        const el = make('cursor-trail');
        el.style.setProperty('--i', i);
        gsap.set(el, { xPercent: -50, yPercent: -50, opacity: 0 });
        return el;
    });

    gsap.set([dot, ring], { xPercent: -50, yPercent: -50, x: -100, y: -100 });
    document.documentElement.classList.add('has-cursor');

    const dotX = gsap.quickTo(dot, 'x', { duration: 0.08, ease: 'power3' });
    const dotY = gsap.quickTo(dot, 'y', { duration: 0.08, ease: 'power3' });
    const ringX = gsap.quickTo(ring, 'x', { duration: 0.55, ease: 'elastic.out(1, 0.7)' });
    const ringY = gsap.quickTo(ring, 'y', { duration: 0.55, ease: 'elastic.out(1, 0.7)' });
    const trailSetters = trail.map((el, i) => ({
        x: gsap.quickTo(el, 'x', { duration: 0.18 + i * 0.07, ease: 'power3' }),
        y: gsap.quickTo(el, 'y', { duration: 0.18 + i * 0.07, ease: 'power3' }),
    }));

    let shown = false;
    const show = () => {
        if (shown) return;
        shown = true;
        gsap.to([dot, ring], { opacity: 1, duration: 0.3 });
        trail.forEach((el, i) => gsap.to(el, { opacity: 0.5 - i * 0.055, duration: 0.3 }));
    };
    const hide = () => {
        shown = false;
        gsap.to([dot, ring, ...trail], { opacity: 0, duration: 0.25 });
    };

    const onMove = (e) => {
        show();
        dotX(e.clientX); dotY(e.clientY);
        ringX(e.clientX); ringY(e.clientY);
        trailSetters.forEach((s) => { s.x(e.clientX); s.y(e.clientY); });
    };

    const INTERACTIVE = 'a, button, [role="button"], [data-magnetic], [data-tilt], summary, label[for]';
    const onOver = (e) => {
        const target = e.target.closest?.('[data-cursor], ' + INTERACTIVE);
        if (!target) return;
        const text = target.closest('[data-cursor]')?.dataset.cursor;
        ring.classList.add('is-active');
        dot.classList.add('is-active');
        if (text) { label.textContent = text; ring.classList.add('has-label'); }
    };
    const onOut = (e) => {
        const target = e.target.closest?.('[data-cursor], ' + INTERACTIVE);
        if (!target) return;
        if (target.contains(e.relatedTarget)) return;
        ring.classList.remove('is-active', 'has-label');
        dot.classList.remove('is-active');
        label.textContent = '';
    };
    const onDown = () => {
        gsap.to(ring, { scale: 0.8, duration: 0.15 });
        const ripple = make('cursor-ripple');
        gsap.set(ripple, { x: gsap.getProperty(dot, 'x'), y: gsap.getProperty(dot, 'y'), xPercent: -50, yPercent: -50 });
        gsap.fromTo(ripple, { scale: 0.2, opacity: 0.7 }, { scale: 2.4, opacity: 0, duration: 0.7, ease: 'power2.out', onComplete: () => ripple.remove() });
    };
    const onUp = () => gsap.to(ring, { scale: 1, duration: 0.5, ease: 'elastic.out(1, 0.5)' });

    window.addEventListener('pointermove', onMove, { passive: true });
    document.addEventListener('pointerover', onOver, { passive: true });
    document.addEventListener('pointerout', onOut, { passive: true });
    window.addEventListener('pointerdown', onDown, { passive: true });
    window.addEventListener('pointerup', onUp, { passive: true });
    document.documentElement.addEventListener('mouseleave', hide);
    document.documentElement.addEventListener('mouseenter', show);

    return () => {
        window.removeEventListener('pointermove', onMove);
        document.removeEventListener('pointerover', onOver);
        document.removeEventListener('pointerout', onOut);
        window.removeEventListener('pointerdown', onDown);
        window.removeEventListener('pointerup', onUp);
        document.documentElement.removeEventListener('mouseleave', hide);
        document.documentElement.removeEventListener('mouseenter', show);
        document.documentElement.classList.remove('has-cursor');
        [dot, ring, ...trail].forEach((el) => el.remove());
    };
}
```

### 5.6 `resources/js/modules/card-fx.js` — 3D tilt + spotlight cards
```js
import gsap from 'gsap';

/**
 * 3D tilt + cursor spotlight for [data-card-fx]. The screenshot lives inside
 * .pcard__media (overflow hidden) so it can never leave the card.
 */
export function initCardFx() {
    const fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    if (!fine || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};

    const cards = Array.from(document.querySelectorAll('[data-card-fx]'));
    const cleanups = cards.map((card) => {
        const rx = gsap.quickTo(card, 'rotationX', { duration: 0.5, ease: 'power3' });
        const ry = gsap.quickTo(card, 'rotationY', { duration: 0.5, ease: 'power3' });
        gsap.set(card, { transformPerspective: 1100, transformStyle: 'preserve-3d' });

        const move = (e) => {
            const r = card.getBoundingClientRect();
            const px = (e.clientX - r.left) / r.width;
            const py = (e.clientY - r.top) / r.height;
            ry((px - 0.5) * 10);
            rx(-(py - 0.5) * 8);
            card.style.setProperty('--mx', `${(px * 100).toFixed(1)}%`);
            card.style.setProperty('--my', `${(py * 100).toFixed(1)}%`);
        };
        const enter = () => gsap.to(card, { y: -10, scale: 1.015, duration: 0.5, ease: 'power3.out' });
        const leave = () => {
            rx(0); ry(0);
            gsap.to(card, { y: 0, scale: 1, duration: 0.7, ease: 'elastic.out(1, 0.6)' });
        };

        card.addEventListener('pointermove', move, { passive: true });
        card.addEventListener('pointerenter', enter);
        card.addEventListener('pointerleave', leave);
        return () => {
            card.removeEventListener('pointermove', move);
            card.removeEventListener('pointerenter', enter);
            card.removeEventListener('pointerleave', leave);
            gsap.set(card, { clearProps: 'all' });
        };
    });
    return () => cleanups.forEach((c) => c());
}
```

Card component (replaces the old `project-mini` markup, same component name):
```blade
{{-- resources/views/components/project-card.blade.php  (REPLACE the old project-mini markup; the component
     name stays the same because projects/show.blade.php already uses <x-project-card :project="$related" ...>) --}}
@props(['project', 'delay' => 0, 'index' => null, 'wide' => false])

<div data-reveal="up" data-reveal-delay="{{ $delay }}" class="{{ $wide ? 'pcard-wrap pcard-wrap--wide' : 'pcard-wrap' }}">
    <article class="pcard {{ $wide ? 'pcard--wide' : '' }}" data-card-fx data-cursor="View case">
        <a class="pcard__link" href="{{ route('projects.show', $project->slug) }}" aria-label="View {{ $project->title }}"></a>

        <div class="pcard__media">
            <x-image :src="$project->cover" :alt="$project->title.' — project screenshot'" fallback="images/placeholder.svg" />
            @if (filled($index))
                <span class="pcard__index" aria-hidden="true">{{ $index }}</span>
            @endif
            <span class="pcard__arrow" aria-hidden="true"><x-icon name="arrow-up-right" /></span>
        </div>

        <div class="pcard__body">
            <p class="mono muted">
                {{ $project->role ?: 'Web application' }}
                @if (filled($project->year)) · {{ $project->year }} @endif
            </p>
            <h3 class="pcard__title">{{ $project->title }}</h3>
            <p class="pcard__summary">{{ $project->summary }}</p>
            <ul class="pcard__tags" aria-label="Technologies">
                @foreach (array_slice($project->technologies, 0, 4) as $technology)
                    <li class="tag">{{ $technology }}</li>
                @endforeach
            </ul>
            @if ($project->isDemo)
                <span class="tag tag--acid">Demo placeholder</span>
            @endif
        </div>
    </article>
</div>
```

### 5.7 `resources/js/modules/page-transition.js` — curtain wipe between pages
```js
import gsap from 'gsap';

/** Curtain wipe between Blade pages: covers on link click, reveals on arrival. */
export function initPageTransition() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {};
    const curtain = document.querySelector('[data-curtain]');
    if (!curtain) return () => {};

    // arrival: if we came from an internal navigation, uncover
    if (sessionStorage.getItem('curtain') === '1') {
        sessionStorage.removeItem('curtain');
        gsap.set(curtain, { yPercent: 0 });
        document.documentElement.classList.remove('is-arriving'); // inline GSAP transform takes over
        gsap.to(curtain, { yPercent: -100, duration: 0.9, ease: 'expo.inOut', delay: 0.05 });
    }

    const onClick = (event) => {
        const a = event.target.closest('a[href]');
        if (!a || a.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || url.pathname === location.pathname || a.hasAttribute('download')) return;
        if (url.hash && url.pathname === location.pathname) return;
        event.preventDefault();
        sessionStorage.setItem('curtain', '1');
        gsap.fromTo(curtain, { yPercent: 100 }, {
            yPercent: 0, duration: 0.7, ease: 'expo.inOut',
            onComplete: () => { location.href = a.href; },
        });
    };
    document.addEventListener('click', onClick);
    window.addEventListener('pageshow', (e) => { if (e.persisted) gsap.set(curtain, { yPercent: 100 }); });
    return () => document.removeEventListener('click', onClick);
}
```

### 5.8 Wire everything in `resources/js/app.js`
```js
// resources/js/app.js  (edit; keep the existing safely() helper, teardown, and the ribbons block as they are)
import { initLoader } from './modules/loader3d.js';          // NEW (replaces ./modules/loader.js import)
import { initSmoothScroll } from './modules/smooth-scroll.js'; // NEW
import { initBackground3D } from './modules/background3d.js';  // NEW
import { initCardFx } from './modules/card-fx.js';             // NEW
import { initSkillMarquee } from './modules/skill-marquee.js'; // NEW
import { initPageTransition } from './modules/page-transition.js'; // NEW
import { initCursor } from './modules/cursor.js';              // OVERWRITTEN file, same export name
// ...keep every other existing import (navigation, reveal, images, contact, motion, ribbons, slider, lightbox, parallax, progress)

// Boot ORDER matters (loader first so .is-ready exists before the 3D scene reads it):
safely(initLoader);
safely(initSmoothScroll);
safely(initBackground3D);
safely(initNavigation);
safely(initReveal);
safely(initImageFallbacks);
safely(initContactForm);
safely(initMotion);
safely(initCursor);
safely(initCardFx);
safely(initSkillMarquee);
safely(initSliders);      // keep: harmless when no [data-slider] exists, may still serve detail pages
safely(initLightbox);
safely(initParallax);
safely(initRouteProgress);
safely(initPageTransition);

// CHANGE the safety timer from 3600 to 6500 so it never fires during the 3D intro:
window.setTimeout(() => document.documentElement.classList.add('is-ready'), 6500);
```

### 5.9 Layout body (`resources/views/layouts/app.blade.php`)
```blade
{{-- resources/views/layouts/app.blade.php : replace everything between <body> and </body> with this.
     KEEP the entire <head> (title, meta, canonical, OG tags, JSON-LD, @fonts, @vite) exactly as it is,
     and only add the one line marked ADD inside the existing inline <script> in <head>. --}}

{{-- ADD inside the existing inline <script> IIFE in <head>, right after root.classList.add('js'); --}}
{{--   try { if (sessionStorage.getItem('curtain') === '1') { root.classList.add('is-arriving'); } } catch (e) {} --}}

<body class="site">
    <a class="skip-link" href="#main">Skip to main content</a>

    <div class="loader" data-loader aria-hidden="true">
        <div class="loader__panel loader__panel--top"></div>
        <div class="loader__panel loader__panel--bottom"></div>
        <canvas class="loader__canvas" data-loader-canvas></canvas>
        <div class="loader__inner">
            <div class="loader__brand">
                @foreach (preg_split('//u', mb_strtoupper($profile['name']), -1, PREG_SPLIT_NO_EMPTY) as $letter)
                    <span class="loader__letter">{{ $letter }}</span>
                @endforeach
            </div>
            <div class="loader__meta">
                <span class="loader__label">Loading the portfolio</span>
                <span class="loader__count"><span data-loader-count>00</span><sup>%</sup></span>
            </div>
            <div class="loader__track"><span class="loader__bar" data-loader-bar></span></div>
        </div>
    </div>

    <div class="curtain" data-curtain aria-hidden="true"></div>
    <div class="route-progress" data-route-progress aria-hidden="true"><span class="route-progress__bar" data-route-progress-bar></span></div>

    {{-- 3D background stack (replaces the old .site-bg block) --}}
    <div class="bg3d" data-bg3d aria-hidden="true"></div>
    <div class="bg-vignette" aria-hidden="true"></div>
    <div class="bg-noise" aria-hidden="true"></div>

    <x-nav />
    <main id="main" class="site-main">@yield('content')</main>
    <x-footer />
</body>
```

### 5.10 Using the new components in the pages
```blade
{{-- home.blade.php: replace the two <div class="marquee"> rows inside .skills-band with: --}}
<x-skill-marquee :items="$technologies" direction="left"  :speed="70" />
<x-skill-marquee :items="$skillWords"   direction="right" :speed="55" :outline="true" />

{{-- tech-ticker.blade.php: replace its inner .marquee markup with: --}}
<x-skill-marquee :items="$items" direction="left" :speed="60" />

{{-- home.blade.php "Selected work": delete the whole <div class="showcase" data-slider> block and use: --}}
<div class="project-grid">
    @foreach ($featuredProjects as $project)
        <x-project-card :project="$project" :index="str_pad($loop->iteration, 2, '0', STR_PAD_LEFT)" :wide="$loop->first" :delay="$loop->index * 90" />
    @endforeach
</div>

{{-- projects/index.blade.php: replace <div class="project-list"> ... </div> (the .project-row articles) with the same grid,
     using $projects instead of $featuredProjects. Keep the demo notice and the empty state untouched. --}}
```

---

## 6. `resources/css/redesign.css` — design system + all effect styles
Create this file, add `@import "redesign.css";` as the **last** line of `resources/css/app.css`, and keep it. These styles power the loader, 3D background layer, cursor, marquee, project cards, nav pill, buttons and curtain. Build the remaining page styles in the same language.
```css
/* ===== resources/css/redesign.css  (import LAST in app.css: @import "redesign.css";) ===== */

/* ---- 1. Tokens: "Neon Void" ---- */
:root {
    --ink: #04050a;
    --ink-raise: #080a14;
    --surface: rgba(255, 255, 255, 0.04);
    --surface-hi: rgba(255, 255, 255, 0.075);
    --line: rgba(255, 255, 255, 0.09);
    --line-strong: rgba(255, 255, 255, 0.2);
    --paper: #f4f4ff;
    --muted: #9aa0bd;
    --violet: #7c5cff;
    --cyan: #22d3ee;
    --pink: #ff3d9a;
    --grad: linear-gradient(110deg, #7c5cff 0%, #22d3ee 55%, #ff3d9a 110%);
    --glow: 0 0 80px -18px rgba(124, 92, 255, 0.6);
    --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
    --ease-io: cubic-bezier(0.76, 0, 0.24, 1);
    --r-card: 28px;
}
html { background: var(--ink); color: var(--paper); }
body.site { background: transparent; }

/* ---- 2. Fixed 3D background layer ---- */
.bg3d { position: fixed; inset: 0; z-index: -2; pointer-events: none; }
.bg3d canvas { width: 100%; height: 100%; display: block; }
.bg3d.is-fallback {
    background:
        radial-gradient(60vmax 60vmax at 80% 10%, rgba(124, 92, 255, 0.28), transparent 60%),
        radial-gradient(50vmax 50vmax at 10% 90%, rgba(34, 211, 238, 0.18), transparent 60%);
}
.bg-vignette {
    position: fixed; inset: 0; z-index: -1; pointer-events: none;
    background: radial-gradient(ellipse at 50% 40%, transparent 35%, rgba(4, 5, 10, 0.75) 100%);
}
.bg-noise {
    position: fixed; inset: -50%; z-index: -1; pointer-events: none; opacity: 0.06;
    background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
}

/* ---- 3. 3D preloader ---- */
.loader { position: fixed; inset: 0; z-index: 400; display: grid; place-items: center; overflow: hidden; }
.loader__panel { position: absolute; left: 0; right: 0; height: 50.5%; background: #04050a; z-index: 0; }
.loader__panel--top { top: 0; }
.loader__panel--bottom { bottom: 0; }
.loader__canvas { position: absolute; inset: 0; width: 100%; height: 100%; z-index: 1; }
.loader__inner { position: relative; z-index: 2; width: min(92vw, 760px); text-align: center; display: grid; gap: 28px; }
.loader__brand { display: flex; justify-content: center; overflow: hidden; perspective: 600px;
    font-family: var(--font-display); font-weight: 800; letter-spacing: -0.02em;
    font-size: clamp(2.6rem, 11vw, 7.5rem); line-height: 1; padding-bottom: 0.08em; }
.loader__letter { display: inline-block; background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
.loader__meta { display: flex; justify-content: space-between; align-items: baseline; font-family: var(--font-mono);
    font-size: 0.78rem; letter-spacing: 0.18em; text-transform: uppercase; color: var(--muted); }
.loader__count { font-size: 1.4rem; color: var(--paper); font-variant-numeric: tabular-nums; }
.loader__track { height: 2px; background: var(--line); overflow: hidden; border-radius: 2px; }
.loader__bar { display: block; height: 100%; background: var(--grad); transform-origin: left; transform: scaleX(0.02); }

/* ---- 4. Page curtain ---- */
.curtain { position: fixed; inset: 0; z-index: 390; background: var(--ink); transform: translateY(100%); pointer-events: none;
    display: grid; place-items: center; }
.curtain::after { content: ""; width: 64px; height: 64px; border-radius: 50%; border: 2px solid transparent;
    border-top-color: var(--cyan); animation: spin 0.8s linear infinite; opacity: 0.8; }
html.is-arriving .curtain { transform: translateY(0); }
@keyframes spin { to { transform: rotate(360deg); } }

/* ---- 5. Cursor ---- */
html.has-cursor, html.has-cursor a, html.has-cursor button, html.has-cursor [data-cursor] { cursor: none; }
html.has-cursor input, html.has-cursor textarea, html.has-cursor select { cursor: text; }
.cursor, .cursor-ring, .cursor-trail, .cursor-ripple { position: fixed; top: 0; left: 0; pointer-events: none; z-index: 500; opacity: 0; }
.cursor { width: 8px; height: 8px; border-radius: 50%; background: var(--paper); mix-blend-mode: difference; transition: width .25s, height .25s; }
.cursor.is-active { width: 4px; height: 4px; }
.cursor-ring { width: 42px; height: 42px; border-radius: 50%; border: 1.5px solid rgba(255, 255, 255, 0.5);
    display: grid; place-items: center; transition: width .35s var(--ease-out), height .35s var(--ease-out), background .3s, border-color .3s;
    backdrop-filter: blur(1px); }
.cursor-ring.is-active { width: 72px; height: 72px; background: rgba(124, 92, 255, 0.18); border-color: var(--violet); }
.cursor-ring.has-label { width: 108px; height: 108px; background: var(--violet); border-color: transparent; }
.cursor-label { font: 600 0.72rem/1 var(--font-mono); letter-spacing: 0.12em; text-transform: uppercase; color: #fff; text-align: center; padding: 0 8px; }
.cursor-trail { width: calc(7px - var(--i) * 0.6px); height: calc(7px - var(--i) * 0.6px); border-radius: 50%; background: var(--cyan); filter: blur(0.5px); }
.cursor-ripple { width: 60px; height: 60px; border-radius: 50%; border: 2px solid var(--cyan); opacity: 0.7; }

/* ---- 6. Infinite skills slider ---- */
.skill-marquee { position: relative; overflow: hidden; padding: 14px 0;
    -webkit-mask-image: linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent);
            mask-image: linear-gradient(90deg, transparent, #000 10%, #000 90%, transparent); }
.skill-marquee__track { display: flex; width: max-content; will-change: transform; }
.skill-marquee__group { display: flex; gap: 18px; padding-right: 18px; flex-shrink: 0; }
.skill-chip { display: inline-flex; align-items: center; gap: 14px; padding: 18px 30px; border-radius: 999px; white-space: nowrap;
    background: var(--surface); border: 1px solid var(--line); backdrop-filter: blur(14px);
    font: 700 clamp(1.1rem, 2vw, 1.6rem)/1 var(--font-display); transition: transform .4s var(--ease-out), border-color .3s, box-shadow .3s; }
.skill-chip::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: var(--grad); box-shadow: 0 0 14px var(--cyan); }
.skill-chip:hover { transform: translateY(-6px) scale(1.04); border-color: var(--violet); box-shadow: var(--glow); }
.skill-chip--outline { background: transparent; color: transparent; -webkit-text-stroke: 1px rgba(255, 255, 255, 0.55); }
.skill-chip--outline:hover { color: var(--paper); -webkit-text-stroke-color: transparent; }

/* ---- 7. Project card (screenshot stays INSIDE the card) ---- */
.pcard { position: relative; display: flex; flex-direction: column; border-radius: var(--r-card); overflow: hidden;
    background: linear-gradient(180deg, var(--surface-hi), var(--surface)); border: 1px solid var(--line);
    backdrop-filter: blur(16px); isolation: isolate; will-change: transform; transform-style: preserve-3d; }
.pcard::before { /* cursor spotlight */ content: ""; position: absolute; inset: 0; z-index: 3; pointer-events: none; opacity: 0;
    background: radial-gradient(420px circle at var(--mx, 50%) var(--my, 50%), rgba(124, 92, 255, 0.28), transparent 60%); transition: opacity .4s; }
.pcard::after { /* animated gradient border */ content: ""; position: absolute; inset: 0; border-radius: inherit; padding: 1.5px; z-index: 4; pointer-events: none;
    background: var(--grad); opacity: 0; transition: opacity .4s;
    -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor;
            mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0); }
.pcard:hover::before, .pcard:hover::after { opacity: 1; }
.pcard:hover { box-shadow: var(--glow), 0 40px 80px -40px rgba(0, 0, 0, 0.9); }
.pcard__media { position: relative; aspect-ratio: 16 / 10; overflow: hidden; border-bottom: 1px solid var(--line); background: var(--ink-raise); }
.pcard__media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: top center;
    transition: transform 1.1s var(--ease-out), filter .6s; transform-origin: center; }
.pcard:hover .pcard__media img { transform: scale(1.08); filter: saturate(1.15) brightness(1.05); }
.pcard__index { position: absolute; top: 16px; left: 16px; z-index: 2; font: 500 .75rem var(--font-mono); letter-spacing: .15em;
    padding: 6px 12px; border-radius: 999px; background: rgba(4, 5, 10, 0.65); backdrop-filter: blur(8px); border: 1px solid var(--line); }
.pcard__arrow { position: absolute; right: 16px; bottom: 16px; z-index: 2; width: 52px; height: 52px; display: grid; place-items: center;
    border-radius: 50%; background: var(--paper); color: var(--ink); transform: translateY(14px) scale(.7) rotate(-45deg); opacity: 0;
    transition: transform .6s var(--ease-out), opacity .4s; }
.pcard:hover .pcard__arrow { transform: none; opacity: 1; }
.pcard__body { position: relative; z-index: 2; padding: 26px 28px 30px; display: grid; gap: 12px; transform: translateZ(30px); }
.pcard__title { font: 700 clamp(1.2rem, 2vw, 1.6rem)/1.2 var(--font-display); transition: transform .5s var(--ease-out); }
.pcard:hover .pcard__title { transform: translateX(6px); }
.pcard__tags { display: flex; flex-wrap: wrap; gap: 8px; }
.pcard--wide { grid-column: span 2; }
.pcard--wide .pcard__media { aspect-ratio: 21 / 9; }
@media (max-width: 900px) { .pcard--wide { grid-column: auto; } .pcard--wide .pcard__media { aspect-ratio: 16 / 10; } }
.project-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: clamp(18px, 2.4vw, 34px); perspective: 1400px; }
@media (max-width: 900px) { .project-grid { grid-template-columns: 1fr; } }

/* ---- 8. Nav glass pill ---- */
.site-header { position: fixed; top: 14px; left: 0; right: 0; z-index: 90; display: flex; justify-content: center; padding: 0 var(--gutter); pointer-events: none; }
.site-header__inner { pointer-events: auto; width: min(1180px, 100%); display: flex; align-items: center; justify-content: space-between; gap: 24px;
    padding: 10px 14px 10px 22px; border-radius: 999px; background: rgba(8, 10, 20, 0.55); backdrop-filter: blur(22px) saturate(1.4);
    border: 1px solid var(--line); transition: transform .5s var(--ease-out), background .3s; }
.site-header.is-hidden .site-header__inner { transform: translateY(-140%); }

/* ---- 9. Buttons ---- */
.btn { position: relative; overflow: hidden; border-radius: 999px; }
.btn--accent { background: var(--grad); color: #05060a; font-weight: 700; box-shadow: var(--glow); }
.btn--accent::after { content: ""; position: absolute; inset: 0; background: linear-gradient(110deg, transparent 30%, rgba(255,255,255,.55) 50%, transparent 70%);
    transform: translateX(-120%); transition: transform .9s var(--ease-out); }
.btn--accent:hover::after { transform: translateX(120%); }

/* ---- 10. Section scaffolding ---- */
.section-tag { font: 500 .78rem var(--font-mono); letter-spacing: .22em; text-transform: uppercase; color: var(--cyan); }
.text-grad { background: var(--grad); -webkit-background-clip: text; background-clip: text; color: transparent; }
.glass { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r-card); backdrop-filter: blur(16px); }

/* ---- 10b. Misc hooks ---- */
.loader.is-hidden { display: none; }
.pcard__link { position: absolute; inset: 0; z-index: 5; border-radius: inherit; }
.pcard__link:focus-visible { outline: 2px solid var(--cyan); outline-offset: -4px; }
.skill-marquee + .skill-marquee { margin-top: 6px; }

/* ---- 11. Lenis ---- */
html.lenis, html.lenis body { height: auto; }
.lenis.lenis-smooth { scroll-behavior: auto !important; }
.lenis.lenis-stopped { overflow: hidden; }

@media (prefers-reduced-motion: reduce) {
    .curtain, .cursor, .cursor-ring { display: none; }
    * { animation-duration: .001ms !important; transition-duration: .001ms !important; }
}

.pcard-wrap--wide { grid-column: span 2; }
@media (max-width: 900px) { .pcard-wrap--wide { grid-column: auto; } }
```

---

## 7. PAGE-BY-PAGE LAYOUT SPEC (restyle and re-arrange; text and data stay identical)

### Global
* Navbar: fixed floating glass pill (see CSS). Left: logo mark (a 34px circle with the gradient border and the first letter of `$profile['name']`, slowly rotating ring) + name. Center: nav links with the existing index numbers and hover text-roll. Right: gradient "Let's talk" magnetic button + menu toggle on mobile. Hide the pill on scroll down, show on scroll up (toggle `.is-hidden` on `.site-header`, extend `navigation.js` for this, keep existing behaviour).
* Top scroll-progress line using the existing `data-route-progress` / progress module, coloured with the gradient.
* Every section: `section-tag` label (mono, cyan), huge display heading using `data-split`, content with `data-reveal`.
* Mobile first: below 768px the 3D core moves behind the content centered (already handled in `background3d.js`), cursor is disabled automatically, marquee and cards stay.

### Home (`home.blade.php`) — keep all existing sections' content and variables; re-layout as:
1. **Hero (100svh):** left column — availability pill with pulsing dot, giant name (per-letter 3D rise-in using the existing `.hero__char` loop; letters get the gradient fill, second outlined layer behind it), role line with the serif italic first word, headline, lead, two buttons (primary gradient magnetic + text link with arrow), tech chips, socials. Right column — portrait inside a glass frame with `data-tilt`, orbit ring decoration (CSS), 3 floating chips with the existing three technologies. The 3D torus-knot core from `background3d.js` sits right behind the portrait on desktop — this overlap is intended; keep portrait ≤ 400px wide so the core's rings stay visible around it. Keep the Ribbons mount `<div data-ribbons>` behind the hero content. Bottom row: "Scroll to explore" with an animated mouse/arrow and the existing small counters.
2. **Tech strip:** `<x-tech-ticker>` now uses the skill marquee (single row, slow).
3. **About preview:** glass card grid. Portrait tile with tilt, statement heading, the two existing paragraphs, the two existing fact counters rendered as big gradient numbers with a count-up animation (parse the leading number from the existing text, animate 0→value on reveal using GSAP, final text unchanged), buttons.
4. **Skills band:** "The toolkit" heading, then the two opposite-direction skill marquee rows (technologies → left, skill names outlined → right). Under them the existing foot line and capability count.
5. **Selected work:** `.project-grid` with `<x-project-card>`; the first card is `wide`. Section heading with "All projects" link. Empty state preserved.
6. **CTA (`<x-cta>`):** full-width glass panel, giant gradient heading, magnetic button, two slowly rotating CSS ring decorations behind it.
7. **Footer.**

### About (`about.blade.php`)
Page hero (use `<x-page-hero>` restyled: giant split heading, index "02 / 05" on the right, thin gradient line). Two-column story: sticky tilt portrait on the left, existing text blocks on the right as glass cards revealed one by one. The experience facts become two large count-up stat tiles. Keep every existing paragraph and heading.

### Skills (`skills.blade.php`)
Page hero, then a 2×2 bento of the four skill groups using `<x-skill-panel>` restyled as glass cards with spotlight hover (`--mx/--my`), gradient icon tile, group index, summary and the item list (name + description) — all text unchanged. Below: the two skill marquee rows. Keep the existing closing text.

### Projects index (`projects/index.blade.php`)
Page hero, keep the demo notice and empty state, replace the `.project-row` list with the `.project-grid` of `<x-project-card>` (first wide, index numbers).

### Project detail (`projects/show.blade.php`)
Keep all sections and headings (Features, Highlights, Gallery, Why it was built, The story behind it, Your contribution, etc.) and the lightbox. Layout: hero with title/tagline, meta chips, demo/repo buttons (only if URLs exist), cover screenshot in a glass frame with `data-parallax` (image `object-fit: cover`, clipped, rounded). Two-column body: sticky glass sidebar (role, year, technologies as tags) + main content sections as glass cards with numbered mono headings. Gallery as a responsive grid with hover zoom inside the frame (opens lightbox as before). Related projects via the new `<x-project-card>`.

### Contact (`contact.blade.php`)
Keep the form, CSRF, honeypot/hidden fields, validation messages, success state and `contact.js` hooks exactly. Restyle: two columns (copy + response note + email/WhatsApp left, glass form right), inputs with glowing gradient focus ring and floating labels only if it does not change field names/ids.

### 404 (`errors/404.blade.php`)
Giant gradient "404" with a slow float/glitch animation, short existing text, back-home button. The 3D background is already behind it.

### Footer (`footer.blade.php`)
Glass bar with a huge outlined name watermark behind (CSS text-stroke), then only: name (link home), email link, WhatsApp link. Nothing else.

---

## 8. PERFORMANCE, RESPONSIVENESS, QUALITY BAR

* One WebGL renderer for the background (loader uses its own and disposes it at the end). Pixel ratio capped (1.25 mobile, 1.75 desktop). The render loop pauses when the tab is hidden. Reduced-motion renders one still frame.
* Animate only `transform` and `opacity`. No layout thrash in `requestAnimationFrame`/GSAP callbacks.
* Images keep `loading="lazy"` except the hero portrait. Keep `<x-image>` fallbacks.
* Test widths: 360, 768, 1024, 1440, 1920. No horizontal scroll at any width. Tap targets ≥ 44px.
* Lighthouse targets (desktop): Performance ≥ 85, Accessibility ≥ 95, SEO 100. If the Three.js bundle hurts load, lazy-load `background3d.js` with `import()` after `portfolio:ready`.
* Console must be free of errors and warnings during normal use.
* Style every interactive element with visible `:focus-visible` (2px cyan outline).

---

## 9. VERIFICATION (do all of it, fix what fails)

1. `npm install && npm run build` → must succeed.
2. `php artisan test` → must pass (same result as before your changes).
3. `php artisan serve`, then check `/`, `/about`, `/skills`, `/projects`, a real `/projects/{slug}`, `/contact` → HTTP 200, and an unknown URL → the styled 404.
4. In the browser confirm: 3D loader plays (percent counts up, core grows, burst, curtain splits) → background camera flies in → hero letters rise; cursor ring follows with elastic lag and shows "View case" over project cards; skills rows move forever in opposite directions and slow on hover; project cards tilt and the screenshot stays inside the card on hover; clicking an internal link plays the curtain wipe; the contact form still submits and validates.
5. Confirm nothing in `config/portfolio.php`, `app/`, `routes/`, `database/`, admin views or tests was modified (`git diff --stat` or compare files).

## 10. FINAL REPORT FORMAT
When finished, reply with: (1) list of files created/changed, (2) confirmation of rules 1–10 in §1, (3) the build/test output summary, (4) any compromise you made and why. Do not ask for clarification before finishing; make the best professional decision and report it.
````

## Emergency repair brief
Source path: `C:\Users\Mega Computers\Downloads\manus-fix-portfolio-prompt.md`
````text
# EMERGENCY REPAIR PROMPT — "Failed to load page" in the Subhan Laravel 3D Portfolio

> You are a senior Laravel + Vite + Three.js engineer doing a **repair and hardening pass**. The 3D redesign you built earlier was started with the local server and the browser shows **"failed to load page"**. Find the real cause(s), fix them, then prove the whole site works. **Do not search the web, do not ask me questions, do not rewrite the design from scratch.** Everything you need is in this prompt. Work like a debugger: reproduce → read evidence → fix root cause → verify → harden.

## ERROR REPORT FROM THE OWNER
The exact message or screenshot text may be pasted here by the owner. If this line is empty, assume only: *"I ran the server and the browser said failed to load page."* Treat any pasted text below as the primary clue and match it against §3.

```
(owner's pasted error, if any)
```

---

## 1. RULES (same as the build, still binding)
1. **Data is frozen.** Never edit `config/portfolio.php`, `app/**` business logic, `routes/**`, `database/**`, `.env` values (you may *create* `.env` from `.env.example` and generate `APP_KEY` only if missing), `tests/**`, admin views/CSS/JS. Visible text stays word-for-word.
2. Stack stays Laravel 12 + Blade + Vite + vanilla JS. No React, no new npm packages (`three`, `gsap`, `lenis` already exist).
3. Keep every `<head>` item in `layouts/app.blade.php` (SEO, canonical, OG, JSON-LD, `@fonts`, `@vite`).
4. Keep the redesign (3D loader, 3D background, skills slider, cursor, tilt cards, curtain). **Fix it, do not delete it** — unless a single effect cannot be made safe, in which case degrade it gracefully (see §5) and report it.
5. `php artisan test` must pass at the end.

---

## 2. STEP-BY-STEP TRIAGE (execute in this exact order; stop skipping)

**Step 0 — Clean environment**
```bash
cd <project root>
cp -n .env.example .env            # only if .env is missing
composer install --no-interaction   # vendor/ may be missing in the zip
php artisan key:generate --force    # only if APP_KEY is empty
touch database/database.sqlite      # only if DB_CONNECTION=sqlite and the file is missing
php artisan migrate --force
php artisan storage:link || true
rm -f public/hot                    # stale Vite dev-server marker is a classic cause of a dead page
php artisan optimize:clear          # config, route, view, cache
npm ci || npm install
```
Check `php -v` satisfies `composer.json` (`require.php`). If not, tell me the required version in the report.

**Step 1 — Is the server even up?**
```bash
php artisan serve --host=127.0.0.1 --port=8000 &
sleep 3
curl -s -o /dev/null -w "%{http_code}\n" http://127.0.0.1:8000/
```
* No response / connection refused → port busy or PHP crashed: read the terminal output, change the port, fix the fatal error.
* If the project uses `composer run dev` or `npm run dev`, remember Vite dev mode needs **both** `php artisan serve` and `npm run dev`. For a plain run, use the production assets: `npm run build` (this removes the need for the dev server).

**Step 2 — Read the evidence, not guesses**
```bash
curl -s -i http://127.0.0.1:8000/ | head -40
tail -n 80 storage/logs/laravel.log
```
Set `APP_DEBUG=true` temporarily in `.env` to read the Blade/PHP error page, and **set it back to the original value afterwards**.

**Step 3 — Build the assets and read every warning**
```bash
npm run build 2>&1 | tee /tmp/build.log
```
* Must finish with no errors. Open `public/build/manifest.json` and confirm it contains `resources/css/app.css`, `resources/js/app.js`, `resources/css/admin.css`, `resources/js/admin.js`.
* If the build fails while downloading fonts (the Vite config uses `bunny(...)` fonts), the sandbox network is the cause. Fix order: (1) enable network and rebuild; (2) if impossible, keep the same font family names and expose them through local `@font-face` rules pointing at the `.woff2` files already present in `public/build/assets/`, so `var(--font-display)` etc. keep working. Never remove the fonts.
* If the build fails on CSS (for example the `mask` / `mask-composite` block in `redesign.css`), replace that block with this safe version and rebuild:
```css
.pcard::after { content: ""; position: absolute; inset: 0; border-radius: inherit; z-index: 4; pointer-events: none;
    border: 1.5px solid transparent; opacity: 0; transition: opacity .4s;
    background: var(--grad) border-box;
    -webkit-mask: linear-gradient(#000 0 0) padding-box, linear-gradient(#000 0 0);
    -webkit-mask-composite: xor; mask-composite: exclude; }
```

**Step 4 — Real-browser test with console capture (mandatory)**
Install Playwright if needed (`npm i -D playwright && npx playwright install chromium` — dev-only, remove from `package.json` afterwards or keep as devDependency, your choice). Then run this script against every route and read the output:
```js
// scripts/smoke.mjs
import { chromium } from 'playwright';
const base = 'http://127.0.0.1:8000';
const routes = ['/', '/about', '/skills', '/projects', '/contact', '/this-does-not-exist'];
const browser = await chromium.launch({ args: ['--use-gl=swiftshader', '--enable-webgl', '--ignore-gpu-blocklist'] });
for (const width of [390, 1440]) {
  const page = await browser.newPage({ viewport: { width, height: 900 } });
  const problems = [];
  page.on('console', (m) => ['error', 'warning'].includes(m.type()) && problems.push(`[console.${m.type()}] ${m.text()}`));
  page.on('pageerror', (e) => problems.push(`[pageerror] ${e.message}`));
  page.on('requestfailed', (r) => problems.push(`[requestfailed] ${r.url()} ${r.failure()?.errorText}`));
  page.on('response', (r) => r.status() >= 400 && problems.push(`[http ${r.status()}] ${r.url()}`));
  for (const route of routes) {
    problems.length = 0;
    const res = await page.goto(base + route, { waitUntil: 'load' });
    await page.waitForTimeout(7000); // let the 3D intro finish
    const stuck = await page.evaluate(() => ({
      ready: document.documentElement.classList.contains('is-ready'),
      loader: !!document.querySelector('[data-loader]'),
      curtainCovers: (() => { const c = document.querySelector('[data-curtain]'); if (!c) return false; return c.getBoundingClientRect().top <= 0 && getComputedStyle(c).display !== 'none'; })(),
      bodyLocked: getComputedStyle(document.body).overflow === 'hidden',
      textLength: document.body.innerText.length,
    }));
    console.log(width, route, res.status(), JSON.stringify(stuck), problems.length ? problems : 'clean');
    await page.screenshot({ path: `/tmp/shot-${width}-${route.replace(/\W/g, '_') || 'home'}.png` });
  }
  await page.close();
}
await browser.close();
```
**Pass criteria for every route and both widths:** status 200 (404 only for the unknown URL), `ready: true`, `loader: false`, `curtainCovers: false`, `bodyLocked: false`, `textLength` > 200, and **zero** console errors / page errors / failed requests. Look at the screenshots and confirm the page is visible, not black or blank. Fix, rebuild, rerun until everything is clean.

---

## 3. SYMPTOM → LIKELY CAUSE → FIX TABLE

| What you see | Likely cause | Fix |
|---|---|---|
| Browser: "can't reach this page", `ERR_CONNECTION_REFUSED` | Server not running / wrong port | Step 1 |
| Laravel 500 page / `laravel.log` shows `Class not found`, `vendor/autoload.php` | `composer install` not run | Step 0 |
| `No application encryption key` | Empty `APP_KEY` | `php artisan key:generate --force` |
| `Vite manifest not found` / `Unable to locate file in Vite manifest: resources/css/redesign.css` | Stale or missing build, or `redesign.css` added as a separate `input` | Delete `public/hot`, `npm run build`. `redesign.css` must be only `@import`ed at the end of `resources/css/app.css`, not a Vite input |
| `ParseError`, `Unclosed '['`, `unexpected end of file`, `Unterminated @foreach/@if` | Broken Blade edit | Run `php artisan view:clear`, `php -l` on compiled views in `storage/framework/views`, fix the unbalanced directive |
| `Undefined variable $profile / $technologies / $skillWords / $items` | A variable used outside the scope where it is defined (components do not inherit page `@php` vars) | Pass it as a prop (`:items="$technologies"`) or define it inside the component. `$profile` is shared globally, the rest are not |
| `Unable to locate a class or view for component [skill-marquee]` | Component file missing/misnamed | Must be `resources/views/components/skill-marquee.blade.php` |
| `SQLSTATE ... no such table / unable to open database file` | Missing sqlite file or migrations | Step 0 |
| Blank/black page, DevTools: `Failed to resolve import`, `does not provide an export named` | Wrong module path or export name in `app.js` | Each import in `app.js` must match an existing file and export: `initLoader` (loader3d.js), `initSmoothScroll`, `initBackground3D`, `initCardFx`, `initSkillMarquee`, `initPageTransition`, `initCursor` |
| Loader never disappears / page stays black | Exception inside the loader or WebGL context failure | §5 patches |
| Page loads then a dark panel covers everything | `.curtain` stuck at `translateY(0)` (the `is-arriving` class never removed because JS failed) | §5 patch A |
| Scrolling is dead | `body.style.overflow='hidden'` never reset, or Lenis `lenis-stopped` | §5 patch A, and make sure `html.lenis` CSS exists |
| Cursor invisible and native cursor hidden | `has-cursor` class set but cursor elements not shown | Cursor module must only add `has-cursor` after elements exist; patch B |
| Console `THREE.WebGLRenderer: Error creating WebGL context` | No GPU/WebGL | Already caught; confirm `.bg3d.is-fallback` shows the gradient and the loader still finishes |
| Warning `THREE.Clock: This module has been deprecated` | Newer Three.js | Patch C (warning only, but clean it) |
| Images 404 | Wrong asset path | Keep using `<x-image>`; do not hardcode paths |

---

## 4. CODE REVIEW CHECKLIST (do it even if the page already loads)
1. Open `resources/js/app.js`: no duplicate imports or duplicate `safely(...)` calls, no import of the deleted `loader.js`, every module path exists, the safety timer is 6500 ms.
2. Open each module in `resources/js/modules/` and check: every `querySelector` result is null-checked before use; every `export` named in `app.js` exists; no variable declared twice; teardown functions return correctly.
3. `resources/views/layouts/app.blade.php`: `<head>` complete, loader markup present once, exactly one `data-curtain`, one `data-bg3d`, `<x-nav />`, `@yield('content')`, `<x-footer />`, no leftover old `.site-bg` or old loader markup.
4. Grep for leftovers: `rg "site-bg|data-slider|project-mini|project-row|loader__brand" resources` — either styled and used, or removed together with their CSS.
5. Every Blade file: `php artisan view:cache` must succeed with zero errors, then `php artisan view:clear`.
6. CSS: no unclosed braces, no references to deleted classes, no `@import` after rules in `app.css`.
7. Admin and login pages (`/login`, `/admin`) must still load exactly as before (they use separate layouts/CSS). Open `/login` in the smoke test too.

---

## 5. HARDENING PATCHES (apply all — they make "stuck page" impossible)

**Patch A — fail-safe in `layouts/app.blade.php` head script.** Replace the body of the existing 2800 ms fallback `setTimeout` so it also clears the curtain, the leftover loader and the body lock:
```js
window.setTimeout(function () {
    if (root.dataset.revealReady === 'true') { return; }
    root.classList.add('reveal-fallback', 'is-ready');
    root.classList.remove('is-arriving');
    var loader = document.querySelector('[data-loader]');
    if (loader) { loader.style.display = 'none'; }
    var curtain = document.querySelector('[data-curtain]');
    if (curtain) { curtain.style.display = 'none'; }
    if (document.body) { document.body.style.overflow = ''; }
}, 2800);
```
Add to `redesign.css`:
```css
html.no-js .loader, html.no-js .curtain, html.reveal-fallback .loader, html.reveal-fallback .curtain { display: none !important; }
html.is-ready .loader { pointer-events: none; }
html.is-ready:not(.is-arriving) .curtain { pointer-events: none; }
```

**Patch B — cursor safety.** In `cursor.js`, add the `has-cursor` class only after the first real `pointermove`, so a failed init never hides the native cursor:
```js
let armed = false;
const onMove = (e) => {
    if (!armed) { armed = true; document.documentElement.classList.add('has-cursor'); }
    show();
    /* ...existing movement code... */
};
```
and remove the earlier unconditional `document.documentElement.classList.add('has-cursor')` line.

**Patch C — remove the deprecated `THREE.Clock` in `loader3d.js` and `background3d.js`.** Add this class at the top of each file (after imports) and replace `new THREE.Clock()` with `new SimpleClock()`:
```js
class SimpleClock {
    constructor() { this.t0 = this.last = performance.now(); this.elapsedTime = 0; }
    getDelta() { const n = performance.now(); const d = (n - this.last) / 1000; this.last = n; this.elapsedTime = (n - this.t0) / 1000; return d; }
    getElapsedTime() { this.getDelta(); return this.elapsedTime; }
}
```

**Patch D — wrap the loader in a try/catch so any exception releases the page.** In `loader3d.js`, rename the exported function to `initLoaderUnsafe` and add:
```js
export function initLoader() {
    try {
        return initLoaderUnsafe();
    } catch (error) {
        console.warn('3D loader failed, releasing page:', error);
        document.querySelector('[data-loader]')?.remove();
        document.body.style.overflow = '';
        document.documentElement.classList.add('is-ready');
        document.dispatchEvent(new CustomEvent('portfolio:ready'));
        return () => {};
    }
}
```
Also make the loader's `finish` idempotent and ensure `document.body.style.overflow = ''` runs in the timeline's `onComplete` **and** in the 6000 ms hard-timeout path.

**Patch E — WebGL context loss.** In `background3d.js` add after the renderer is created:
```js
renderer.domElement.addEventListener('webglcontextlost', (e) => { e.preventDefault(); host.classList.add('is-fallback'); }, false);
```

**Patch F — page transition safety.** In `page-transition.js`, if the curtain animation has not navigated within 1500 ms, navigate anyway:
```js
setTimeout(() => { location.href = a.href; }, 1500);
```
(inside the click handler after `gsap.fromTo`), and never intercept links to `/admin`, `/login`, `/logout`, or any `<form>` submit.

---

## 6. FINAL ACCEPTANCE (all must be true before you report)
1. `npm run build` clean; `php artisan view:cache` clean; `php artisan test` passes.
2. Smoke script (§2 Step 4) shows every route and both viewports clean per the pass criteria, and `/login` loads.
3. Visual check from screenshots: loader plays then disappears; 3D background visible behind content; skills slider moving; project cards show screenshots inside their frames; navbar, footer (name, email, WhatsApp only) correct.
4. `git diff --stat` (or file comparison) proves no changes to frozen files in §1.
5. The page works with JavaScript disabled (content readable, no covering layers) and with WebGL disabled (gradient fallback).

## 7. REPORT FORMAT
Reply with: (1) **Root cause(s)** — the exact error text found and where, (2) files changed with one line each, (3) test/build/smoke output summary, (4) the commands the owner must run to start the site (`composer install`, `npm install`, `npm run build`, `php artisan serve` — exact and in order), (5) anything you degraded or could not fix, with the reason. Do not stop at the first fix: keep running §2 Step 4 until it is fully clean.
````

