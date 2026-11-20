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
    // requestAnimationFrame is paused in background tabs and can be throttled
    // on low-power devices. Release the page on a wall-clock timer as well so
    // the intro can never become the only thing the visitor sees.
    const softStop = window.setTimeout(() => {
        if (!finished) {
            loaded = true;
            forceRelease();
        }
    }, 3200);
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
        try { renderer?.forceContextLoss(); } catch { /* renderer may not have acquired a context */ }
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
        window.clearTimeout(softStop);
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
        window.clearTimeout(softStop);
        window.clearTimeout(hardStop);
        timeline?.kill();
        window.removeEventListener('load', onLoad);
        cleanupRenderer();
        releasePage();
        try { sessionStorage.setItem('subhan:intro', '1'); } catch { /* storage may be disabled */ }
        loader.remove();
    }

    function onExternalReady() {
        if (!finished) forceRelease();
    }

    document.addEventListener('portfolio:ready', onExternalReady);

    function cleanupRenderer() {
        if (renderFrame) cancelAnimationFrame(renderFrame);
        if (progressFrame) cancelAnimationFrame(progressFrame);
        window.removeEventListener('load', onLoad);
        document.removeEventListener('portfolio:ready', onExternalReady);
        if (resize) window.removeEventListener('resize', resize);
        scene?.traverse((object) => {
            object.geometry?.dispose();
            if (Array.isArray(object.material)) object.material.forEach((material) => material.dispose());
            else object.material?.dispose();
        });
        try { renderer?.forceContextLoss(); } catch { /* context may already be lost */ }
        renderer?.dispose();
        renderer = null;
        canvas.removeEventListener('webglcontextlost', onContextLost, false);
    }

    return () => {
        window.clearTimeout(softStop);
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
