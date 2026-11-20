import * as THREE from 'three';

const RECYCLE_Z = 200;
const RESET_Z = -1800;
const FALLBACK_PALETTE = [0x9bff4b, 0x54d6ff, 0x9d8bff, 0xf4f4ed];

const readNumber = (element, key, fallback) => {
    const value = Number(element.dataset[key]);
    return Number.isFinite(value) ? value : fallback;
};

function markFallback(host, phase, error) {
    const detail = error instanceof Error ? `${error.name}: ${error.message}` : String(error ?? 'Unknown error');
    host.dataset.warpFieldPhase = phase;
    host.dataset.warpFieldError = `${phase}: ${detail}`;
    host.dataset.warpFieldStatus = 'fallback';
    host.classList.add('is-fallback');
    host.classList.remove('is-ready');
}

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

/** Mounts the configured Warp Field (streaks) background on its host. */
export function initWarpFieldBackground(host = document.querySelector('[data-warp-field]')) {
    if (!(host instanceof HTMLElement)) return () => {};

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
        host.dataset.warpFieldStatus = 'reduced-motion';
        host.classList.add('is-fallback');
        return () => {};
    }

    host.dataset.warpFieldStatus = 'initializing';
    delete host.dataset.warpFieldError;
    delete host.dataset.warpFieldPhase;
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
    canvas.className = 'warp-field__canvas';
    canvas.setAttribute('aria-hidden', 'true');

    let renderer;
    let scene;
    let camera;
    const layers = [];
    try {
        renderer = new THREE.WebGLRenderer({
            canvas,
            alpha: true,
            antialias: false,
            powerPreference: 'low-power',
        });
        const palette = [
            tokenColor('--acid', FALLBACK_PALETTE[0]),
            tokenColor('--cyan', FALLBACK_PALETTE[1]),
            tokenColor('--iris', FALLBACK_PALETTE[2]),
            tokenColor('--paper', FALLBACK_PALETTE[3]),
        ];
        const tilePalette = [palette[0], palette[1], palette[3]];
        scene = new THREE.Scene();
        camera = new THREE.PerspectiveCamera(options.fov, 1, 0.1, 2000);
        camera.position.z = 0;
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, compact ? 1.1 : 1.5));
        renderer.setClearColor(0x000000, 0);
        renderer.outputColorSpace = THREE.SRGBColorSpace;
        canvas.style.filter = `hue-rotate(${options.hue}deg) saturate(${options.saturation}) brightness(${options.brightness})`;

        const group = new THREE.Group();
        scene.add(group);
        layers.push(createStreakLayer(group, palette, compact ? 180 : 400, options.streakOpacity));
        layers.push(createTileLayer(group, tilePalette, compact ? 14 : 40, options.tileOpacity));
    } catch (error) {
        markFallback(host, renderer ? 'scene-init' : 'renderer-init', error);
        layers.forEach((layer) => layer.dispose());
        try { scene?.traverse((object) => object.geometry?.dispose()); } catch { /* partial scene cleanup */ }
        try { renderer?.forceContextLoss(); } catch { /* context may not have been created */ }
        try { renderer?.dispose(); } catch { /* renderer may be partially initialized */ }
        canvas.remove();
        return () => {};
    }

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
        try { renderer.forceContextLoss(); } catch { /* context may already be lost */ }
        renderer.dispose();
    };
    const fallback = (error, phase = 'context-lost') => {
        markFallback(host, phase, error);
        if (frame) window.cancelAnimationFrame(frame);
        frame = 0;
        canvas.remove();
        releaseRenderer();
    };
    const markReady = () => {
        host.dataset.warpFieldStatus = 'ready';
        delete host.dataset.warpFieldError;
        delete host.dataset.warpFieldPhase;
        host.classList.add('is-ready');
        host.classList.remove('is-fallback');
    };
    const resize = () => {
        const { width, height } = host.getBoundingClientRect();
        if (!width || !height || disposed) return;
        try {
            renderer.setSize(width, height, false);
            camera.aspect = width / height;
            camera.updateProjectionMatrix();
        } catch (error) {
            fallback(error, 'resize');
        }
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
            markReady();
            schedule();
        } catch (error) {
            fallback(error, 'render');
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
        fallback(new Error('WebGL context lost'));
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
    try {
        layers.forEach((layer) => layer.update(0));
        renderer.render(scene, camera);
        markReady();
    } catch (error) {
        fallback(error, 'initial-render');
        return () => {};
    }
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
        host.dataset.warpFieldStatus = 'disposed';
        host.classList.remove('is-ready');
    };
}
