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
    let rendererReleased = false;
    const releaseRenderer = () => {
        if (rendererReleased) return;
        rendererReleased = true;
        try { renderer.forceContextLoss(); } catch { /* context may already be lost */ }
        renderer.dispose();
        renderer.domElement.remove();
    };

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
        releaseRenderer();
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
            releaseRenderer();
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
        releaseRenderer();
    };
}
