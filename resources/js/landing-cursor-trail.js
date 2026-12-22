/**
 * Elegant Gradient Cursor Trail — HuHu Landing Page (Desktop Only)
 *
 * Palette strictly derived from the HuHu landing page:
 * - Warm Brand Gold:   #FFD900 / #FFE954 / #FFC300 / #DFAA00
 * - Coral Accent:      #FF665F
 * - Luminous Cream:    #FFFDF8
 */

const PALETTE = {
    coral: { r: 255, g: 102, b: 95 },   // #FF665F
    amber: { r: 223, g: 170, b: 0 },    // #DFAA00
    gold: { r: 255, g: 195, b: 0 },     // #FFC300
    yellow: { r: 255, g: 217, b: 0 },   // #FFD900
    cream: { r: 255, g: 253, b: 248 },  // #FFFDF8
};

const PARTICLE_COLORS = [
    PALETTE.coral,
    PALETTE.amber,
    PALETTE.gold,
    PALETTE.yellow,
    PALETTE.cream,
];

function rgba(color, alpha) {
    return `rgba(${color.r}, ${color.g}, ${color.b}, ${Math.max(0, Math.min(1, alpha)).toFixed(3)})`;
}

function lerp(a, b, t) {
    return a + (b - a) * t;
}

function lerpColor(c1, c2, t) {
    return {
        r: Math.round(lerp(c1.r, c2.r, t)),
        g: Math.round(lerp(c1.g, c2.g, t)),
        b: Math.round(lerp(c1.b, c2.b, t)),
    };
}

export function huhuCursorTrail() {
    let canvas = null;
    let ctx = null;
    let rafId = null;
    let active = false;
    let width = 0;
    let height = 0;
    let dpr = 1;

    let hasPointer = false;
    let pointerInside = false;
    let targetX = 0;
    let targetY = 0;
    let headX = 0;
    let headY = 0;
    let smoothSpeed = 0;
    let headAlpha = 0;
    let lastMoveTime = 0;
    let lastFrameTime = 0;
    let particleCooldown = 0;

    /** @type {Array<{x: number, y: number, age: number, life: number, speed: number}>} */
    const points = [];
    /** @type {Array<{x: number, y: number, vx: number, vy: number, size: number, age: number, life: number, color: {r:number,g:number,b:number}}>} */
    const particles = [];

    const MAX_PARTICLES = 22;

    let reducedMotionMql = null;
    let finePointerMql = null;

    const isEligible = () => {
        if (typeof window === 'undefined') return false;
        if (reducedMotionMql?.matches) return false;
        if (!finePointerMql?.matches) return false;
        if (window.innerWidth < 768) return false;
        return true;
    };

    const resize = () => {
        if (!canvas || !ctx) return;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.max(1, Math.floor(width * dpr));
        canvas.height = Math.max(1, Math.floor(height * dpr));
        canvas.style.width = `${width}px`;
        canvas.style.height = `${height}px`;
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    };

    const clearCanvas = () => {
        if (!ctx) return;
        ctx.clearRect(0, 0, width, height);
    };

    const stopLoop = () => {
        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
    };

    const resetState = () => {
        points.length = 0;
        particles.length = 0;
        hasPointer = false;
        pointerInside = false;
        smoothSpeed = 0;
        headAlpha = 0;
        stopLoop();
        clearCanvas();
    };

    const startLoop = () => {
        if (rafId !== null || !active) return;
        lastFrameTime = performance.now();
        rafId = window.requestAnimationFrame(tick);
    };

    const spawnParticle = (x, y, vx, vy, speed) => {
        if (particles.length >= MAX_PARTICLES) return;
        const angle = Math.atan2(vy, vx) + (Math.random() - 0.5) * 1.6;
        const drift = 0.25 + Math.random() * 0.65 + Math.min(speed * 0.015, 0.7);
        const color = PARTICLE_COLORS[Math.floor(Math.random() * PARTICLE_COLORS.length)];
        particles.push({
            x: x + (Math.random() - 0.5) * 6,
            y: y + (Math.random() - 0.5) * 6,
            vx: -Math.cos(angle) * drift * 0.6 + (Math.random() - 0.5) * 0.35,
            vy: -Math.sin(angle) * drift * 0.6 - 0.15 + (Math.random() - 0.5) * 0.35,
            size: 1.5 + Math.random() * 1.9,
            age: 0,
            life: 0.38 + Math.random() * 0.32,
            color,
        });
    };

    const onPointerMove = (event) => {
        if (!active) return;
        // Strictly ignore touch or pen input so mobile/tablet stays untouched.
        if (event.pointerType && event.pointerType !== 'mouse') return;

        const now = performance.now();
        const x = event.clientX;
        const y = event.clientY;

        if (!hasPointer) {
            hasPointer = true;
            headX = x;
            headY = y;
        }

        targetX = x;
        targetY = y;
        pointerInside = true;
        lastMoveTime = now;

        startLoop();
    };

    const onPointerLeave = () => {
        pointerInside = false;
    };

    const onVisibilityChange = () => {
        if (document.hidden) {
            resetState();
        }
    };

    const onMediaChange = () => {
        const nextActive = isEligible();
        if (active && !nextActive) {
            active = false;
            resetState();
        } else if (!active && nextActive) {
            active = true;
            resize();
        }
    };

    const onResize = () => {
        onMediaChange();
        if (active) {
            resize();
        }
    };

    const drawRibbon = () => {
        if (points.length < 2) return;

        ctx.save();
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';

        const count = points.length;

        // Pass 1: Soft ambient gradient aura along the smoothed curve
        for (let i = 1; i < count; i++) {
            const prev = points[i - 1];
            const curr = points[i];
            const progress = i / (count - 1); // 0 = oldest tail, 1 = newest head
            const lifeRatio = Math.max(0, 1 - curr.age / curr.life);
            const alpha = progress * lifeRatio * 0.17;
            if (alpha <= 0.004) continue;

            const segColor = progress < 0.55
                ? lerpColor(PALETTE.coral, PALETTE.amber, progress / 0.55)
                : lerpColor(PALETTE.amber, PALETTE.yellow, (progress - 0.55) / 0.45);

            const mx = (prev.x + curr.x) * 0.5;
            const my = (prev.y + curr.y) * 0.5;
            const widthBoost = Math.min(curr.speed * 0.06, 4.5);

            ctx.beginPath();
            ctx.moveTo(prev.x, prev.y);
            ctx.quadraticCurveTo(prev.x, prev.y, mx, my);
            ctx.strokeStyle = rgba(segColor, alpha);
            ctx.lineWidth = (2.5 + progress * 10.5 + widthBoost) * lifeRatio;
            ctx.stroke();
        }

        // Pass 2: Refined tapered luminous core streak
        for (let i = 1; i < count; i++) {
            const prev = points[i - 1];
            const curr = points[i];
            const progress = i / (count - 1);
            const lifeRatio = Math.max(0, 1 - curr.age / curr.life);
            const alpha = progress * lifeRatio * 0.58;
            if (alpha <= 0.005) continue;

            const coreColor = progress < 0.5
                ? lerpColor(PALETTE.coral, PALETTE.gold, progress * 2)
                : lerpColor(PALETTE.gold, PALETTE.cream, (progress - 0.5) * 1.4);

            ctx.beginPath();
            ctx.moveTo(prev.x, prev.y);
            ctx.lineTo(curr.x, curr.y);
            ctx.strokeStyle = rgba(coreColor, alpha);
            ctx.lineWidth = Math.max(0.6, (0.8 + progress * 3.2) * lifeRatio);
            ctx.stroke();
        }

        ctx.restore();
    };

    const drawHeadGlow = () => {
        if (!hasPointer || headAlpha <= 0.01) return;

        const radius = 16 + Math.min(smoothSpeed * 0.28, 12);
        const grad = ctx.createRadialGradient(headX, headY, 0, headX, headY, radius);
        grad.addColorStop(0, rgba(PALETTE.coral, 0.24 * headAlpha));
        grad.addColorStop(0.42, rgba(PALETTE.gold, 0.16 * headAlpha));
        grad.addColorStop(0.75, rgba(PALETTE.yellow, 0.07 * headAlpha));
        grad.addColorStop(1, rgba(PALETTE.yellow, 0));

        ctx.save();
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(headX, headY, radius, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();
    };

    const drawParticles = () => {
        if (particles.length === 0) return;

        ctx.save();
        for (let i = 0; i < particles.length; i++) {
            const p = particles[i];
            const lifeRatio = Math.max(0, 1 - p.age / p.life);
            const alpha = lifeRatio * lifeRatio * 0.62;
            if (alpha <= 0.01) continue;

            const r = Math.max(0.4, p.size * (0.45 + 0.55 * lifeRatio));
            ctx.fillStyle = rgba(p.color, alpha);
            ctx.beginPath();
            ctx.arc(p.x, p.y, r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.restore();
    };

    const tick = (now) => {
        if (!active || !ctx) {
            rafId = null;
            return;
        }

        const dt = Math.min(0.032, Math.max(0.001, (now - lastFrameTime) / 1000));
        lastFrameTime = now;

        // Smooth easing follower behind the actual cursor
        const followFactor = 1 - Math.exp(-22 * dt);
        const prevX = headX;
        const prevY = headY;
        headX = lerp(headX, targetX, followFactor);
        headY = lerp(headY, targetY, followFactor);

        const dx = headX - prevX;
        const dy = headY - prevY;
        const dist = Math.hypot(dx, dy);
        const instantSpeed = dist / (dt * 60); // normalized px per 60fps frame
        smoothSpeed = lerp(smoothSpeed, instantSpeed, 1 - Math.exp(-10 * dt));

        const idleSeconds = (now - lastMoveTime) / 1000;
        const isMoving = pointerInside && (idleSeconds < 0.09 || dist > 0.45);

        // Gently fade the head halo in while moving and gradually away when stopped
        const targetAlpha = isMoving ? 1 : 0;
        const alphaRate = isMoving ? 12 : 4.2;
        headAlpha = lerp(headAlpha, targetAlpha, 1 - Math.exp(-alphaRate * dt));

        // Velocity-reactive trail length: slightly longer when moving faster
        const speedNorm = Math.min(1, smoothSpeed / 28);
        const dynamicLife = lerp(0.24, 0.44, speedNorm);
        const maxPoints = Math.round(lerp(16, 32, speedNorm));

        if (isMoving && dist > 0.6) {
            points.push({
                x: headX,
                y: headY,
                age: 0,
                life: dynamicLife,
                speed: smoothSpeed,
            });

            if (points.length > maxPoints) {
                points.splice(0, points.length - maxPoints);
            }

            // Emit subtle fading particles only on meaningful movement
            particleCooldown -= dt;
            if (smoothSpeed > 3.2 && particleCooldown <= 0) {
                spawnParticle(headX, headY, dx, dy, smoothSpeed);
                particleCooldown = lerp(0.055, 0.022, speedNorm);
            }
        }

        // Age & prune trail points (decays naturally when cursor stops)
        for (let i = points.length - 1; i >= 0; i--) {
            points[i].age += dt;
            if (points[i].age >= points[i].life) {
                points.splice(i, 1);
            }
        }

        // Update & prune particles
        for (let i = particles.length - 1; i >= 0; i--) {
            const p = particles[i];
            p.age += dt;
            if (p.age >= p.life) {
                particles.splice(i, 1);
                continue;
            }
            p.x += p.vx * dt * 60;
            p.y += p.vy * dt * 60;
            p.vx *= 0.96;
            p.vy *= 0.96;
        }

        clearCanvas();
        drawRibbon();
        drawHeadGlow();
        drawParticles();

        // Pause RAF automatically when fully faded & idle (zero idle CPU)
        if (!isMoving && points.length === 0 && particles.length === 0 && headAlpha < 0.01) {
            headAlpha = 0;
            clearCanvas();
            rafId = null;
            return;
        }

        rafId = window.requestAnimationFrame(tick);
    };

    const cleanup = () => {
        active = false;
        resetState();
        window.removeEventListener('pointermove', onPointerMove);
        document.removeEventListener('pointerleave', onPointerLeave);
        window.removeEventListener('blur', onPointerLeave);
        window.removeEventListener('resize', onResize);
        document.removeEventListener('visibilitychange', onVisibilityChange);
        window.removeEventListener('beforeunload', cleanup);
        reducedMotionMql?.removeEventListener?.('change', onMediaChange);
        finePointerMql?.removeEventListener?.('change', onMediaChange);
    };

    return {
        init() {
            if (typeof window === 'undefined') return;

            canvas = this.$el;
            if (!canvas || typeof canvas.getContext !== 'function') return;

            ctx = canvas.getContext('2d', { alpha: true });
            if (!ctx) return;

            reducedMotionMql = window.matchMedia('(prefers-reduced-motion: reduce)');
            finePointerMql = window.matchMedia('(hover: hover) and (pointer: fine)');

            active = isEligible();
            if (active) {
                resize();
            }

            window.addEventListener('pointermove', onPointerMove, { passive: true });
            document.addEventListener('pointerleave', onPointerLeave, { passive: true });
            window.addEventListener('blur', onPointerLeave, { passive: true });
            window.addEventListener('resize', onResize, { passive: true });
            document.addEventListener('visibilitychange', onVisibilityChange);
            window.addEventListener('beforeunload', cleanup);
            reducedMotionMql.addEventListener?.('change', onMediaChange);
            finePointerMql.addEventListener?.('change', onMediaChange);
        },

        destroy() {
            cleanup();
        },
    };
}

export function mountGlobalCursorTrail() {
    if (typeof window === 'undefined' || typeof document === 'undefined') return;
    if (window.__huhuCursorTrailMounted) return;
    window.__huhuCursorTrailMounted = true;

    const mount = () => {
        if (!document.body || document.querySelector('canvas[data-huhu-cursor-trail]')) return;

        const canvasEl = document.createElement('canvas');
        canvasEl.setAttribute('data-huhu-cursor-trail', '1');
        canvasEl.setAttribute('aria-hidden', 'true');
        canvasEl.style.position = 'fixed';
        canvasEl.style.inset = '0';
        canvasEl.style.zIndex = '9999';
        canvasEl.style.pointerEvents = 'none';
        document.body.appendChild(canvasEl);

        const controller = huhuCursorTrail();
        controller.$el = canvasEl;
        controller.init();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mount, { once: true });
    } else {
        mount();
    }
}

