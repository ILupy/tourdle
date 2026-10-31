/**
 * Short lived WebGL fluid simulation (stable fluids / Navier-Stokes) used to leave
 * a liquid wake behind moving elements, e.g. the gift box drop flowing to its card.
 *
 * Based on the "liquid content reveal" technique: velocity and dye live in float
 * textures, every frame the velocity is made divergence free (pressure solve) and
 * both fields are advected. Resolutions are kept small so it stays smooth on phones,
 * and the whole context is thrown away as soon as the animation is over.
 */

const SIM_RESOLUTION = 64;
const DYE_RESOLUTION = 256;
const PRESSURE_ITERATIONS = 12;
const VELOCITY_DISSIPATION = 0.94;
const DENSITY_DISSIPATION = 0.92;
const MAX_SPEED = 1200;

const vertexSource = `
    precision highp float;
    attribute vec2 aPosition;
    varying vec2 vUv;
    varying vec2 vL;
    varying vec2 vR;
    varying vec2 vT;
    varying vec2 vB;
    uniform vec2 u_texel;

    void main () {
        vUv = aPosition * .5 + .5;
        vL = vUv - vec2(u_texel.x, 0.);
        vR = vUv + vec2(u_texel.x, 0.);
        vT = vUv + vec2(0., u_texel.y);
        vB = vUv - vec2(0., u_texel.y);
        gl_Position = vec4(aPosition, 0., 1.);
    }
`;

const fragmentSources = {
    splat: `
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_input;
        uniform float u_ratio;
        uniform vec3 u_value;
        uniform vec2 u_point;
        uniform float u_radius;

        void main () {
            vec2 p = vUv - u_point;
            p.x *= u_ratio;
            vec3 splat = exp(-dot(p, p) / u_radius) * u_value;
            gl_FragColor = vec4(texture2D(u_input, vUv).xyz + splat, 1.);
        }
    `,
    advection: `
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_velocity;
        uniform sampler2D u_input;
        uniform vec2 u_texel;
        uniform vec2 u_output_texel;
        uniform float u_dt;
        uniform float u_dissipation;

        vec4 bilerp (sampler2D sam, vec2 uv, vec2 tsize) {
            vec2 st = uv / tsize - 0.5;
            vec2 iuv = floor(st);
            vec2 fuv = fract(st);
            vec4 a = texture2D(sam, (iuv + vec2(0.5, 0.5)) * tsize);
            vec4 b = texture2D(sam, (iuv + vec2(1.5, 0.5)) * tsize);
            vec4 c = texture2D(sam, (iuv + vec2(0.5, 1.5)) * tsize);
            vec4 d = texture2D(sam, (iuv + vec2(1.5, 1.5)) * tsize);
            return mix(mix(a, b, fuv.x), mix(c, d, fuv.x), fuv.y);
        }

        void main () {
            vec2 coord = vUv - u_dt * bilerp(u_velocity, vUv, u_texel).xy * u_texel;
            gl_FragColor = vec4(u_dissipation * bilerp(u_input, coord, u_output_texel).xyz, 1.);
        }
    `,
    divergence: `
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_velocity;

        void main () {
            float L = texture2D(u_velocity, vL).x;
            float R = texture2D(u_velocity, vR).x;
            float T = texture2D(u_velocity, vT).y;
            float B = texture2D(u_velocity, vB).y;
            gl_FragColor = vec4(.5 * (R - L + T - B), 0., 0., 1.);
        }
    `,
    pressure: `
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_pressure;
        uniform sampler2D u_divergence;

        void main () {
            float L = texture2D(u_pressure, vL).x;
            float R = texture2D(u_pressure, vR).x;
            float T = texture2D(u_pressure, vT).x;
            float B = texture2D(u_pressure, vB).x;
            float divergence = texture2D(u_divergence, vUv).x;
            gl_FragColor = vec4((L + R + B + T - divergence) * .25, 0., 0., 1.);
        }
    `,
    gradientSubtract: `
        precision highp float;
        varying vec2 vUv;
        varying vec2 vL;
        varying vec2 vR;
        varying vec2 vT;
        varying vec2 vB;
        uniform sampler2D u_pressure;
        uniform sampler2D u_velocity;

        void main () {
            float L = texture2D(u_pressure, vL).x;
            float R = texture2D(u_pressure, vR).x;
            float T = texture2D(u_pressure, vT).x;
            float B = texture2D(u_pressure, vB).x;
            vec2 velocity = texture2D(u_velocity, vUv).xy - vec2(R - L, T - B);
            gl_FragColor = vec4(velocity, 0., 1.);
        }
    `,
    display: `
        precision highp float;
        varying vec2 vUv;
        uniform sampler2D u_dye;
        uniform vec2 u_dye_texel;
        uniform vec3 u_color;

        float smoothDensity (vec2 uv) {
            vec2 st = uv / u_dye_texel - 0.5;
            vec2 iuv = floor(st);
            vec2 fuv = fract(st);
            float a = texture2D(u_dye, (iuv + vec2(0.5, 0.5)) * u_dye_texel).x;
            float b = texture2D(u_dye, (iuv + vec2(1.5, 0.5)) * u_dye_texel).x;
            float c = texture2D(u_dye, (iuv + vec2(0.5, 1.5)) * u_dye_texel).x;
            float d = texture2D(u_dye, (iuv + vec2(1.5, 1.5)) * u_dye_texel).x;
            return mix(mix(a, b, fuv.x), mix(c, d, fuv.x), fuv.y);
        }

        void main () {
            float density = smoothDensity(vUv);
            float alpha = smoothstep(.04, .55, density);
            vec3 color = mix(u_color, vec3(1.), smoothstep(1.4, 3., density) * .2);
            gl_FragColor = vec4(color * alpha, alpha);
        }
    `,
};

function hexToRgb(hex) {
    const value = parseInt(hex.replace('#', ''), 16);

    return [(value >> 16 & 255) / 255, (value >> 8 & 255) / 255, (value & 255) / 255];
}

/**
 * @param {string} color  Hex color of the liquid.
 * @param {{ opacity?: number, amount?: number }} options  Overall strength of the trail.
 * @returns {{ splat: (x: number, y: number, vx: number, vy: number, size: number) => void, stop: () => void } | null}
 */
export function createLiquidTrail(color, { opacity = 1, amount = 0.5 } = {}) {
    const canvas = document.createElement('canvas');
    canvas.style.cssText = `position:fixed;inset:0;width:100vw;height:100vh;pointer-events:none;z-index:79;transition:opacity .45s ease-out;opacity:${opacity}`;
    canvas.width = Math.round(window.innerWidth / 2);
    canvas.height = Math.round(window.innerHeight / 2);

    const gl = canvas.getContext('webgl', { alpha: true, premultipliedAlpha: true, antialias: false, depth: false, stencil: false });

    if (! gl) {
        return null;
    }

    const halfFloat = gl.getExtension('OES_texture_half_float');
    const fullFloat = gl.getExtension('OES_texture_float');
    const textureTypes = [halfFloat?.HALF_FLOAT_OES, fullFloat ? gl.FLOAT : null].filter(Boolean);

    const compile = (type, source) => {
        const shader = gl.createShader(type);
        gl.shaderSource(shader, source);
        gl.compileShader(shader);

        return gl.getShaderParameter(shader, gl.COMPILE_STATUS) ? shader : null;
    };

    const vertexShader = compile(gl.VERTEX_SHADER, vertexSource);
    const programs = {};

    for (const [name, source] of Object.entries(fragmentSources)) {
        const fragmentShader = compile(gl.FRAGMENT_SHADER, source);

        if (! vertexShader || ! fragmentShader) {
            return null;
        }

        const program = gl.createProgram();
        gl.attachShader(program, vertexShader);
        gl.attachShader(program, fragmentShader);
        gl.bindAttribLocation(program, 0, 'aPosition');
        gl.linkProgram(program);

        if (! gl.getProgramParameter(program, gl.LINK_STATUS)) {
            return null;
        }

        const uniforms = {};

        for (let index = 0; index < gl.getProgramParameter(program, gl.ACTIVE_UNIFORMS); index++) {
            const uniformName = gl.getActiveUniform(program, index).name;
            uniforms[uniformName] = gl.getUniformLocation(program, uniformName);
        }

        programs[name] = { program, uniforms };
    }

    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, -1, 1, 1, 1, 1, -1]), gl.STATIC_DRAW);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array([0, 1, 2, 0, 2, 3]), gl.STATIC_DRAW);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);
    gl.enableVertexAttribArray(0);

    let textureType = null;

    const createTarget = (width, height) => {
        gl.activeTexture(gl.TEXTURE0);
        const texture = gl.createTexture();
        gl.bindTexture(gl.TEXTURE_2D, texture);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.NEAREST);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, width, height, 0, gl.RGBA, textureType, null);

        const fbo = gl.createFramebuffer();
        gl.bindFramebuffer(gl.FRAMEBUFFER, fbo);
        gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.COLOR_ATTACHMENT0, gl.TEXTURE_2D, texture, 0);
        gl.viewport(0, 0, width, height);
        gl.clearColor(0, 0, 0, 1);
        gl.clear(gl.COLOR_BUFFER_BIT);

        return {
            fbo,
            width,
            height,
            complete: gl.checkFramebufferStatus(gl.FRAMEBUFFER) === gl.FRAMEBUFFER_COMPLETE,
            attach(unit) {
                gl.activeTexture(gl.TEXTURE0 + unit);
                gl.bindTexture(gl.TEXTURE_2D, texture);

                return unit;
            },
        };
    };

    const createDoubleTarget = (width, height) => {
        let read = createTarget(width, height);
        let write = createTarget(width, height);

        return {
            width,
            height,
            texel: [1 / width, 1 / height],
            complete: read.complete && write.complete,
            read: () => read,
            write: () => write,
            swap() {
                [read, write] = [write, read];
            },
        };
    };

    const resolution = (base) => {
        const aspect = canvas.width / canvas.height;

        return aspect >= 1
            ? { width: Math.round(base * aspect), height: base }
            : { width: base, height: Math.round(base / aspect) };
    };

    let velocity;
    let dye;
    let divergence;
    let pressure;

    for (const type of textureTypes) {
        textureType = type;
        const sim = resolution(SIM_RESOLUTION);
        const dyeSize = resolution(DYE_RESOLUTION);
        velocity = createDoubleTarget(sim.width, sim.height);
        dye = createDoubleTarget(dyeSize.width, dyeSize.height);
        divergence = createTarget(sim.width, sim.height);
        pressure = createDoubleTarget(sim.width, sim.height);

        if (velocity.complete && dye.complete && divergence.complete && pressure.complete) {
            break;
        }

        velocity = null;
    }

    if (! velocity) {
        return null;
    }

    const blit = (target) => {
        if (target) {
            gl.viewport(0, 0, target.width, target.height);
            gl.bindFramebuffer(gl.FRAMEBUFFER, target.fbo);
        } else {
            gl.viewport(0, 0, gl.drawingBufferWidth, gl.drawingBufferHeight);
            gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        }

        gl.drawElements(gl.TRIANGLES, 6, gl.UNSIGNED_SHORT, 0);
    };

    const rgb = hexToRgb(color);
    const pendingSplats = [];
    let running = true;
    let previous = performance.now();

    const step = (now) => {
        if (! running) {
            return;
        }

        const dt = Math.min((now - previous) / 1000, 1 / 30);
        previous = now;

        const { splat, divergence: divergenceProgram, pressure: pressureProgram, gradientSubtract, advection, display } = programs;

        for (const point of pendingSplats.splice(0)) {
            gl.useProgram(splat.program);
            gl.uniform1f(splat.uniforms.u_ratio, canvas.width / canvas.height);
            gl.uniform2f(splat.uniforms.u_point, point.x, point.y);
            gl.uniform1f(splat.uniforms.u_radius, point.radius);

            gl.uniform1i(splat.uniforms.u_input, velocity.read().attach(0));
            gl.uniform3f(splat.uniforms.u_value, point.vx, point.vy, 0);
            blit(velocity.write());
            velocity.swap();

            gl.uniform1i(splat.uniforms.u_input, dye.read().attach(0));
            gl.uniform3f(splat.uniforms.u_value, point.amount, 0, 0);
            blit(dye.write());
            dye.swap();
        }

        gl.useProgram(divergenceProgram.program);
        gl.uniform2fv(divergenceProgram.uniforms.u_texel, velocity.texel);
        gl.uniform1i(divergenceProgram.uniforms.u_velocity, velocity.read().attach(0));
        blit(divergence);

        gl.useProgram(pressureProgram.program);
        gl.uniform2fv(pressureProgram.uniforms.u_texel, velocity.texel);
        gl.uniform1i(pressureProgram.uniforms.u_divergence, divergence.attach(0));

        for (let iteration = 0; iteration < PRESSURE_ITERATIONS; iteration++) {
            gl.uniform1i(pressureProgram.uniforms.u_pressure, pressure.read().attach(1));
            blit(pressure.write());
            pressure.swap();
        }

        gl.useProgram(gradientSubtract.program);
        gl.uniform2fv(gradientSubtract.uniforms.u_texel, velocity.texel);
        gl.uniform1i(gradientSubtract.uniforms.u_pressure, pressure.read().attach(0));
        gl.uniform1i(gradientSubtract.uniforms.u_velocity, velocity.read().attach(1));
        blit(velocity.write());
        velocity.swap();

        gl.useProgram(advection.program);
        gl.uniform2fv(advection.uniforms.u_texel, velocity.texel);
        gl.uniform1f(advection.uniforms.u_dt, dt);

        gl.uniform2fv(advection.uniforms.u_output_texel, velocity.texel);
        gl.uniform1i(advection.uniforms.u_velocity, velocity.read().attach(0));
        gl.uniform1i(advection.uniforms.u_input, velocity.read().attach(0));
        gl.uniform1f(advection.uniforms.u_dissipation, VELOCITY_DISSIPATION);
        blit(velocity.write());
        velocity.swap();

        gl.uniform2fv(advection.uniforms.u_output_texel, dye.texel);
        gl.uniform1i(advection.uniforms.u_velocity, velocity.read().attach(0));
        gl.uniform1i(advection.uniforms.u_input, dye.read().attach(1));
        gl.uniform1f(advection.uniforms.u_dissipation, DENSITY_DISSIPATION);
        blit(dye.write());
        dye.swap();

        gl.useProgram(display.program);
        gl.uniform1i(display.uniforms.u_dye, dye.read().attach(0));
        gl.uniform2fv(display.uniforms.u_dye_texel, dye.texel);
        gl.uniform3f(display.uniforms.u_color, ...rgb);
        blit(null);

        requestAnimationFrame(step);
    };

    document.body.appendChild(canvas);
    requestAnimationFrame(step);

    return {
        /**
         * Push liquid into the simulation at a viewport point (px) moving with a velocity (px/s).
         */
        splat(x, y, vx, vy, size = 40) {
            const radius = (size / window.innerHeight) ** 2 / 2;
            const speed = Math.hypot(vx, vy);

            if (speed > MAX_SPEED) {
                vx *= MAX_SPEED / speed;
                vy *= MAX_SPEED / speed;
            }

            pendingSplats.push({
                x: x / window.innerWidth,
                y: 1 - y / window.innerHeight,
                vx: vx * velocity.width / window.innerWidth,
                vy: -vy * velocity.height / window.innerHeight,
                amount,
                radius,
            });
        },

        /**
         * Fade the liquid out and free the WebGL context.
         */
        stop() {
            canvas.style.opacity = '0';

            setTimeout(() => {
                running = false;
                gl.getExtension('WEBGL_lose_context')?.loseContext();
                canvas.remove();
            }, 450);
        },
    };
}
