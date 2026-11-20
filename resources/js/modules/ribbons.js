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
