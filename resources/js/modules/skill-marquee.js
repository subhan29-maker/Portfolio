/** Two-row, opposing-direction marquee with hover pause and scroll-velocity boost. */
export function initSkillMarquee() {
    const rows = [...document.querySelectorAll('[data-skill-marquee]')];
    if (!rows.length) return () => {};
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) return () => {};
    const lanes = rows.map((row) => {
        const track = row.querySelector('[data-marquee-track]');
        const group = track?.firstElementChild;
        const lane = { row, track, group, width: 0, x: 0, speed: Number(row.dataset.speed) || 48, direction: row.dataset.direction === 'right' ? 1 : -1, factor: 1, target: 1, placed: false };
        const measure = () => {
            lane.width = group?.getBoundingClientRect().width || 1;

            if (!lane.placed) {
                lane.placed = true;
                lane.x = lane.direction === 1 ? -lane.width : 0;
            }
        };
        measure();
        row.addEventListener('pointerenter', () => { lane.target = 0.12; });
        row.addEventListener('pointerleave', () => { lane.target = 1; });
        row.addEventListener('focusin', () => { lane.target = 0.12; });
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

            // Both directions wrap inside [-width, 0), so the three copies
            // always cover the viewport and the seam is never visible.
            if (lane.x <= -lane.width) lane.x += lane.width;
            else if (lane.x >= 0) lane.x -= lane.width;

            lane.track.style.transform = `translate3d(${lane.x}px,0,0)`;
        });
        frame = requestAnimationFrame(tick);
    };
    frame = requestAnimationFrame(tick);
    return () => { cancelAnimationFrame(frame); removeEventListener('resize', resize); lanes.forEach(({ track }) => { track.style.transform = ''; }); };
}
