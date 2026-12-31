/**
 * Çekim denetimleri: ışık, netlik, sabitlik, eğim ve yön. Görüntü saniyede 8 kez 96 piksele küçültülüp
 * telefonda incelenir; sunucuya hiçbir şey gönderilmez.
 */

/** iPhone eğim izni; dokunuşun içinde istenmeli */
export async function askMotion() {
    try { await window.DeviceOrientationEvent?.requestPermission?.(); } catch { /* izin yoksa eğim denetlenmez */ }
}

let orient = null;
window.addEventListener('deviceorientation', (e) => { if (e.beta !== null && e.gamma !== null) orient = { beta: e.beta, gamma: e.gamma, at: performance.now() }; });

const screenAngle = () => screen.orientation?.angle ?? ((window.orientation ?? 0) + 360) % 360;

/** Denetimi başlatır, durduran işlevi döndürür. onChange({checks, ready}); bilinmeyen denetim null olur. */
export function watchQuality(video, exterior, onChange) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let before = null, okSince = 0;
    const tick = () => {
        if (video.readyState < 2 || !video.videoWidth) return;
        const W = 96, H = Math.max(3, Math.round((W * video.videoHeight) / video.videoWidth));
        canvas.width = W; canvas.height = H;
        ctx.drawImage(video, 0, 0, W, H);
        const px = ctx.getImageData(0, 0, W, H).data, gray = new Float32Array(W * H);
        let sum = 0;
        for (let i = 0, j = 0; i < px.length; i += 4, j++) sum += gray[j] = 0.299 * px[i] + 0.587 * px[i + 1] + 0.114 * px[i + 2];
        const mean = sum / gray.length;

        // Netlik: Laplace varyansı, bulanık görüntüde düşer
        let ls = 0, lq = 0, n = 0;
        for (let y = 1; y < H - 1; y++) for (let x = 1; x < W - 1; x++) {
            const k = y * W + x, l = 4 * gray[k] - gray[k - 1] - gray[k + 1] - gray[k - W] - gray[k + W];
            ls += l; lq += l * l; n++;
        }
        const sharp = lq / n - (ls / n) ** 2;

        let diff = null;
        if (before?.length === gray.length) { diff = 0; for (let k = 0; k < gray.length; k++) diff += Math.abs(gray[k] - before[k]); diff /= gray.length; }
        before = gray;

        const angle = screenAngle(), side = angle === 90 || angle === 270, now = performance.now();
        const o = orient && now - orient.at < 1500 ? orient : null;
        const checks = {
            landscape: exterior ? side || innerWidth > innerHeight : null,
            level: o && exterior ? (side ? Math.abs(o.beta) < 7 && Math.abs(o.gamma) > 50 : Math.abs(o.gamma) < 7 && o.beta > 50 && o.beta < 130) : null,
            steady: diff === null ? null : diff < 6.5,
            light: mean > 45 && mean < 225,
            sharp: sharp > 14,
        };
        const ok = diff !== null && Object.values(checks).every((c) => c !== false);
        okSince = ok ? okSince || now : 0;
        onChange({ checks, ready: ok && now - okSince > 700 });
    };
    const timer = setInterval(tick, 125);
    return () => clearInterval(timer);
}
