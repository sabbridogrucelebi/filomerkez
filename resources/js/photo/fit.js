/**
 * Yapay zekâ ile araç tanıma; telefonda çalışır, görüntü sunucuya gitmez.
 * Model: COCO-SSD (Apache 2.0), kendi sunucumuzdan, yaklaşık 4,5 MB; yalnız dış çekim açılınca iner ve önbellekte kalır.
 * Bulunan araç çizgilerle karşılaştırılır, uymuyorsa "yaklaşın, uzaklaşın, çevirin" önerisi verilir.
 */
const VEHICLES = ['bus', 'car', 'truck'];
let loading = null;

export function loadDetector(modelUrl) {
    loading ??= (async () => {
        const tf = await import('@tensorflow/tfjs-core');
        await Promise.all([import('@tensorflow/tfjs-backend-webgl'), import('@tensorflow/tfjs-backend-cpu')]);
        if (!(await tf.setBackend('webgl').catch(() => false))) await tf.setBackend('cpu');
        await tf.ready();
        const model = await (await import('@tensorflow-models/coco-ssd')).load({ base: 'lite_mobilenet_v2', modelUrl });
        return async (video) => (await model.detect(video, 6, 0.35)).filter((d) => VEHICLES.includes(d.class)).map(({ bbox: [x, y, w, h] }) => ({ x, y, w, h }));
    })();
    loading.catch(() => { loading = null; });
    return loading;
}

const area = (r) => Math.max(0, r.w) * Math.max(0, r.h);

function overlap(a, b) {
    const w = Math.min(a.x + a.w, b.x + b.w) - Math.max(a.x, b.x), h = Math.min(a.y + a.h, b.y + b.h) - Math.max(a.y, b.y);
    const both = w > 0 && h > 0 ? w * h : 0;
    return both / Math.max(1, area(a) + area(b) - both);
}

/** Video pikselinden ekran koordinatına (object-fit: cover) */
function toScreen(video, r) {
    const el = video.getBoundingClientRect(), k = Math.max(el.width / video.videoWidth, el.height / video.videoHeight);
    return { x: el.left + (el.width - video.videoWidth * k) / 2 + r.x * k, y: el.top + (el.height - video.videoHeight * k) / 2 + r.y * k, w: r.w * k, h: r.h * k };
}

/** onChange({status: loading|ready|error, fit, advice, box}); durduran işlevi döndürür */
export function watchVehicle(video, shape, modelUrl, onChange) {
    let stop = false, timer = 0, streak = 0;
    onChange({ status: 'loading', fit: false });
    loadDetector(modelUrl).then((detect) => {
        const loop = async () => {
            if (stop) return;
            try {
                const g = shape();
                if (g && video.readyState >= 2 && video.videoWidth) {
                    const t = g.getBoundingClientRect(), target = { x: t.left, y: t.top, w: t.width, h: t.height };
                    const found = (await detect(video)).map((r) => toScreen(video, r));
                    const best = found.sort((a, b) => overlap(b, target) - overlap(a, target) || area(b) - area(a))[0];
                    if (stop) return;
                    if (!best) {
                        streak = 0;
                        onChange({ status: 'ready', fit: false, advice: 'Araç görünmüyor. Aracın tamamı ekranda olsun.', box: null });
                    } else {
                        const ratio = area(best) / Math.max(1, area(target));
                        const dx = (best.x + best.w / 2 - target.x - target.w / 2) / target.w, dy = (best.y + best.h / 2 - target.y - target.h / 2) / target.h;
                        const ok = overlap(best, target) >= 0.55;
                        streak = ok ? streak + 1 : 0;
                        onChange({ status: 'ready', fit: streak >= 2, box: best, advice: ok ? 'Harika, araç çizgilerde. Sabit tutun.'
                            : ratio < 0.6 ? 'Biraz yaklaşın.' : ratio > 1.5 ? 'Biraz uzaklaşın.'
                            : dx > 0.15 ? 'Telefonu biraz sağa çevirin.' : dx < -0.15 ? 'Telefonu biraz sola çevirin.'
                            : dy > 0.15 ? 'Telefonu biraz aşağı eğin.' : dy < -0.15 ? 'Telefonu biraz yukarı kaldırın.' : 'Aracı çizgilere tam oturtun.' });
                    }
                }
            } catch { /* tek karelik hata: sonraki karede yine denenir */ }
            timer = setTimeout(loop, 300);
        };
        loop();
    }).catch(() => { if (!stop) onChange({ status: 'error', fit: null }); });
    return () => { stop = true; clearTimeout(timer); };
}
