const canvas = document.querySelector('#fleet-hologram');
const ctx = canvas?.getContext('2d');

if (ctx) startHologram();

function startHologram() {
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const faces = [];
    const edge = 'rgba(128, 226, 255, .74)';
    const fine = 'rgba(136, 190, 255, .45)';
    const glass = 'rgba(18, 43, 89, .96)';
    const beam = '#b6ebff';

    function face(points, fill, stroke = edge, options = {}) {
        faces.push({ points, fill, stroke, ...options });
    }

    function box(x0, x1, y0, y1, z0, z1, palette) {
        const points = [[x0,y0,z0], [x1,y0,z0], [x1,y1,z0], [x0,y1,z0],
            [x0,y0,z1], [x1,y0,z1], [x1,y1,z1], [x0,y1,z1]];
        const sides = [[0,1,2,3], [4,7,6,5], [0,3,7,4], [1,5,6,2], [3,2,6,7], [0,4,5,1]];
        sides.forEach((indices, index) => face(indices.map(i => points[i]), palette[index] ?? palette[0], edge, { cull: true }));
    }

    const body = ['#254576', '#3166a1', '#498cc5', '#2b5293', '#4f92ca', '#222f60'];
    box(-3.45, 3.4, .56, 1.55, -.92, .92, body);
    const upper = [
        [-3.38,1.55], [3.33,1.55], [3.33,2.29], [3.22,2.46], [-3.11,2.46], [-3.31,2.29],
    ];
    const profile = z => upper.map(([x, y]) => [x, y, z]);
    const near = profile(.88);
    const far = profile(-.88);
    const windows = Array.from({ length: 7 }, (_, index) => {
        const x = -3.15 + index * .92;
        return {
            points: [[x,1.72,.88], [x+.76,1.72,.88], [x+.76,2.29,.88], [x+.07,2.29,.88]],
            fill: glass, stroke: fine,
        };
    });
    face([...near].reverse(), '#2f62a0', edge, { cull: true, overlays: windows });
    face(far, '#244d86', edge, { cull: true });
    const upperColors = ['#1b355f', '#324e83', '#407bb3', '#589dce', '#4d88c5', '#4379b1'];
    for (let i = 0; i < upper.length; i++) {
        const next = (i + 1) % upper.length;
        const overlays = i === 5 ? [{
            points: [[-3.365,1.69,-.76],[-3.365,1.69,.76],[-3.315,2.23,.75],[-3.315,2.23,-.75]],
            fill: glass, stroke: edge,
        }] : [];
        face([near[i], near[next], far[next], far[i]], upperColors[i], edge, { cull: true, overlays });
    }
    box(-3.18, 3.16, 2.46, 2.55, -.78, .78, ['#315888', '#4d89bc', '#5997cb', '#3d6ca5', '#7dbbe7']);
    box(-.75, 1.5, 2.55, 2.65, -.52, .52, ['#325183', '#457fb4', '#5792c7', '#456ba3', '#67a7df']);
    box(-3.49, 3.44, .5, .61, -.91, .91, ['#233d6b', '#3165a1', '#65a9e0', '#3a629b', '#4888be']);

    for (const side of [-1, 1]) {
        const panelZ = side * .926;
        face([[-3.36,1.31,panelZ], [3.32,1.31,panelZ], [3.32,1.37,panelZ], [-3.36,1.37,panelZ]], '#99e6ff', null);
        for (const x of [-1.15, -.05, 1.05]) {
            face([[x,.72,panelZ], [x+.94,.72,panelZ], [x+.94,1.19,panelZ], [x,1.19,panelZ]], '#2c599c', fine);
        }

        for (const x of [-2.18, 2.26]) {
            const tire = side * .94;
            const rim = side * 1.01;
            const ring = (radius, depth) => loop(24, θ => [x + Math.cos(θ) * radius, .53 + Math.sin(θ) * radius, depth]);
            for (const [radius, depth, fill, stroke] of [
                [.55, tire, '#22396d', edge], [.44, rim, '#182a55', fine],
                [.27, rim + side * .012, '#437bb6', beam], [.09, rim + side * .016, '#b3eaff', null],
            ]) {
                face(ring(radius, depth), fill, stroke);
            }
        }
    }

    face([[-3.457,.82,-.36],[-3.457,.82,.36],[-3.457,1.03,.36],[-3.457,1.03,-.36]], '#153b67', fine);
    for (const z of [-.7, .48]) {
        face([[-3.459,1.1,z],[-3.459,1.1,z+.22],[-3.459,1.25,z+.22],[-3.459,1.25,z]], beam, '#e1f8ff');
    }

    const floor = [2.2, 3.35, 4.55, 5.55].map(radius =>
        loop(76, θ => [radius * Math.cos(θ), 0, radius * .69 * Math.sin(θ)])
    );

    let width = 0;
    let height = 0;
    let yawOffset = 0;
    let pitchOffset = 0;
    let frame = 0;
    let visible = true;

    function loop(segments, point) {
        return Array.from({ length: segments }, (_, index) => point(index / segments * 2 * Math.PI));
    }

    function draw(time = 0) {
        if (!width || !height) return;
        ctx.clearRect(0, 0, width, height);
        const t = motion.matches ? 0 : time / 1000;
        const yaw = .55 + Math.sin(t * .51) * .3 + yawOffset;
        const pitch = .29 + pitchOffset;
        const [sy, cy, sp, cp] = [Math.sin(yaw), Math.cos(yaw), Math.sin(pitch), Math.cos(pitch)];
        const size = Math.min(width / 9.5, height / 5.85);
        const hover = .24 + Math.sin(t * 1.45) * .09;

        function project([x, y, z], lift = 0) {
            const across = x * cy + z * sy;
            const depth = -x * sy + z * cy;
            const up = y + lift - 1.22;
            const distance = depth * cp + up * sp;
            const scale = size / (1 - distance / 19);
            return [width * .50 + across * scale, height * .51 + (-up * cp + depth * sp) * scale, distance];
        }

        function paint(points, stroke, fill, closed = true) {
            ctx.beginPath();
            ctx.moveTo(points[0][0], points[0][1]);
            for (const [x, y] of points.slice(1)) ctx.lineTo(x, y);
            if (closed) ctx.closePath();
            if (fill) { ctx.fillStyle = fill; ctx.fill(); }
            if (stroke) { ctx.strokeStyle = stroke; ctx.stroke(); }
        }

        ctx.lineWidth = 1;
        floor.forEach((ring, index) => paint(ring.map(point => project(point)), index === 2 ? edge : fine));
        ctx.setLineDash([3, 4]);
        for (const x of [-3.4, 0, 3.4]) {
            paint([[x,0,-2.4],[x,0,2.4]].map(point => project(point)), fine, null, false);
        }
        ctx.setLineDash([]);
        ctx.shadowBlur = 7;
        ctx.shadowColor = 'rgba(124, 211, 255, .38)';

        const sweep = loop(36, θ => {
            const angle = t * .9 + θ / 7;
            return [4.55 * Math.cos(angle), .01, 3.14 * Math.sin(angle)];
        });
        paint(sweep.map(point => project(point)), '#d2b9ff', null, false);

        const world = faces.map(({ points, ...style }) => {
            const screen = points.map(point => project(point, hover));
            const depth = screen.reduce((sum, point) => sum + point[2], 0) / screen.length;
            return { ...style, screen, depth };
        });
        world.sort((a, b) => a.depth - b.depth);
        for (const { screen, stroke, fill, cull, overlays } of world) {
            const winding = screen.reduce((area, [x, y], index) => {
                const [nx, ny] = screen[(index + 1) % screen.length];
                return area + x * ny - nx * y;
            }, 0);
            if (cull && winding < 0) continue;
            paint(screen, stroke, fill);
            for (const decal of overlays ?? []) {
                paint(decal.points.map(point => project(point, hover)), decal.stroke, decal.fill);
            }
        }
        ctx.shadowBlur = 0;
    }

    function schedule() {
        if (visible && !motion.matches && !frame) frame = requestAnimationFrame(tick);
    }

    function tick(time) {
        frame = 0;
        draw(time);
        schedule();
    }

    new ResizeObserver(() => {
        width = canvas.clientWidth;
        height = canvas.clientHeight;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = width * ratio;
        canvas.height = height * ratio;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        draw(performance.now());
        schedule();
    }).observe(canvas);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        if (!visible) { cancelAnimationFrame(frame); frame = 0; }
        schedule();
    }).observe(canvas);
    motion.addEventListener('change', () => {
        yawOffset = pitchOffset = 0;
        draw();
        schedule();
    });
    canvas.addEventListener('pointermove', event => {
        if (motion.matches || event.pointerType !== 'mouse') return;
        yawOffset = (event.offsetX / width - .5) * .46;
        pitchOffset = (event.offsetY / height - .5) * .16;
    });
    canvas.addEventListener('pointerleave', () => { yawOffset = pitchOffset = 0; });
}
