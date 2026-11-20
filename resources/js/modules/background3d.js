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
