import { CARD_MM, detectDocument } from './detect';

/**
 * Belge tarama: bilgisayara bağlı tarayıcı ya da kamera → kesme, eğim düzeltme, döndürme → tek PDF.
 * Tarayıcıya "köprü" programı erişir (resources/scanner). 47116 bizim köprümüz, 47115 aynı işi yapan önceki sürüm.
 */
const BRIDGES = [47116, 47115].map((port) => `http://127.0.0.1:${port}`);
const DPI = 200;
const A4 = { w: 210, h: 297, edge: 12, gap: 8 };
const AREA = { w: A4.w - A4.edge * 2, h: A4.h - A4.edge * 2 };

const loadImage = (blob) => new Promise((resolve, reject) => {
    const url = URL.createObjectURL(blob);
    const img = new Image();
    img.onload = () => { URL.revokeObjectURL(url); resolve(img); };
    img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Görsel okunamadı. JPG veya PNG deneyin.')); };
    img.src = url;
});
const canvasOf = (w, h) => {
    const canvas = Object.assign(document.createElement('canvas'), { width: Math.max(1, Math.round(w)), height: Math.max(1, Math.round(h)) });
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.imageSmoothingQuality = 'high';
    return [canvas, ctx];
};
const toJpeg = (canvas) => new Promise((resolve, reject) => canvas.toBlob((b) => (b ? resolve(b) : reject(new Error('Görsel hazırlanamadı.'))), 'image/jpeg', 0.9));
/** Görüntü, merkezi etrafında eğim kadar döndürülür; önizleme ve kesim aynı dönüşümü kullanır */
const drawTilted = (ctx, img, w, h, angle) => {
    ctx.translate(w / 2, h / 2);
    ctx.rotate((angle * Math.PI) / 180);
    ctx.translate(-w / 2, -h / 2);
    ctx.drawImage(img, 0, 0, w, h);
};

let nextKey = 1;

/** Tarayıcı camının tamamı ya da fotoğraf → kesilmeyi bekleyen sayfa */
async function newPage(blob, scanned) {
    const img = await loadImage(blob);
    const k = scanned ? 1 : Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
    const [canvas, ctx] = canvasOf(img.naturalWidth * k, img.naturalHeight * k);
    const { width: w, height: h } = canvas;
    ctx.drawImage(img, 0, 0, w, h);
    // Fotoğrafın gerçek ölçüsü bilinmez: A4 genişliğinde kabul edilir
    const dpi = scanned ? DPI : Math.max(75, Math.round(w / (AREA.w / 25.4)));
    const crop = { x: 0, y: 0, w, h, angle: 0 };
    if (scanned) {
        const s = Math.min(1, 640 / Math.max(w, h));
        const [small, sctx] = canvasOf(w * s, h * s);
        sctx.drawImage(canvas, 0, 0, small.width, small.height);
        const box = detectDocument(sctx.getImageData(0, 0, small.width, small.height).data, small.width, small.height, (dpi * s) / 25.4);
        if (box) Object.assign(crop, { x: Math.min(w - 1, box.x / s), y: Math.min(h - 1, box.y / s), w: Math.min(w, box.w / s), h: Math.min(h, box.h / s) });
    }
    const source = await toJpeg(canvas);
    return { key: nextKey++, source, sw: w, sh: h, blob: source, url: URL.createObjectURL(source), w, h, dpi, crop, ready: false };
}

const mm = (page) => {
    const [w, h] = [(page.w / page.dpi) * 25.4, (page.h / page.dpi) * 25.4];
    const s = Math.min(1, AREA.w / w, AREA.h / h);
    return { w: w * s, h: h * s };
};
/** Küçülterek de olsa (en fazla %10) tek A4'e alt alta sığıyor mu? */
const fits = (pages) => pages.length > 1 && pages.length < 5 && pages.reduce((sum, p) => sum + mm(p).h, 0) + A4.gap * (pages.length - 1) <= AREA.h * 1.1;

/** Sayfaların A4 üzerindeki yerleri (mm) */
function place(pages, single) {
    return (single ? [pages] : pages.map((p) => [p])).map((group) => {
        const sizes = group.map(mm);
        const s = Math.min(1, (AREA.h - A4.gap * (group.length - 1)) / sizes.reduce((sum, x) => sum + x.h, 0));
        let y = A4.edge;
        return group.map((page, i) => {
            const [w, h] = [sizes[i].w * s, sizes[i].h * s];
            const at = { page, x: (A4.w - w) / 2, y, w, h };
            y += h + A4.gap;
            return at;
        });
    });
}

/** JPEG sayfaları PDF'e yerleştirir (A4, görüntü yeniden sıkıştırılmaz) */
export async function buildPdf(sheets) {
    const pt = (v) => ((v * 72) / 25.4).toFixed(2);
    const parts = [];
    const offsets = [];
    let size = 0;
    const push = (part) => { parts.push(part); size += part.size ?? part.length; };
    const object = (id, head, stream) => {
        offsets[id] = size;
        push(`${id} 0 obj\n${head}\n`);
        if (stream !== undefined) { push('stream\n'); push(stream); push('\nendstream\n'); }
        push('endobj\n');
    };
    push('%PDF-1.4\n');
    let id = 3;
    const kids = [];
    for (const sheet of sheets) {
        const pageId = id++;
        const contentId = id++;
        const images = sheet.map((at) => ({ ...at, id: id++ }));
        kids.push(`${pageId} 0 R`);
        object(pageId, `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${pt(A4.w)} ${pt(A4.h)}] /Contents ${contentId} 0 R /Resources << /XObject << ${images.map((i) => `/I${i.id} ${i.id} 0 R`).join(' ')} >> >> >>`);
        const draw = images.map((i) => `q ${pt(i.w)} 0 0 ${pt(i.h)} ${pt(i.x)} ${pt(A4.h - i.y - i.h)} cm /I${i.id} Do Q`).join('\n');
        object(contentId, `<< /Length ${draw.length} >>`, draw);
        for (const i of images) object(i.id, `<< /Type /XObject /Subtype /Image /Width ${i.page.w} /Height ${i.page.h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${i.page.blob.size} >>`, i.page.blob);
    }
    object(1, '<< /Type /Catalog /Pages 2 0 R >>');
    object(2, `<< /Type /Pages /Kids [${kids.join(' ')}] /Count ${kids.length} >>`);
    const start = size;
    push(`xref\n0 ${id}\n0000000000 65535 f \n${Array.from({ length: id - 1 }, (_, i) => `${String(offsets[i + 1]).padStart(10, '0')} 00000 n \n`).join('')}trailer\n<< /Size ${id} /Root 1 0 R >>\nstartxref\n${start}\n%%EOF`);
    return new File(parts, 'tarama.pdf', { type: 'application/pdf' });
}

/** Alpine bileşenine karışan alanlar ve işlevler; şablonu vehicles/partials/scan.blade.php */
window.docScan = () => {
    let image = null;
    let drag = null;
    return {
        pages: [], single: true, crop: null, bridge: '', scanners: [], device: '', color: true, scanBusy: false, scanError: '',

        async findScanner() {
            if (this.touch || this.bridge === 'wait') return;
            this.bridge = 'wait';
            const found = (await Promise.all(BRIDGES.map(async (url) => {
                try {
                    const r = await fetch(url + '/durum', { signal: AbortSignal.timeout(6000), cache: 'no-store' });
                    const list = r.ok ? (await r.json()).scanners : null;
                    return r.ok && { url, list: [list ?? []].flat() };
                } catch { return null; }
            }))).filter(Boolean);
            const best = found.find((b) => b.list.length) ?? found[0];
            this.bridge = best?.url ?? 'none';
            this.scanners = best?.list ?? [];
            this.device = this.scanners[0]?.id ?? '';
        },
        async scan() {
            if (this.scanBusy) return;
            this.scanBusy = true;
            this.scanError = '';
            try {
                const r = await fetch(`${this.bridge}/tara?${new URLSearchParams({ dpi: DPI, renk: this.color ? 1 : 0, cihaz: this.device })}`, { method: 'POST' })
                    .catch(() => { throw new Error('Tarayıcıya ulaşılamadı. Açık ve bağlı olduğunu kontrol edin.'); });
                if (!r.ok) throw new Error((await r.json().catch(() => ({}))).error || 'Tarama yapılamadı.');
                await this.addPage(await r.blob(), true);
            } catch (e) { this.scanError = e.message; }
            this.scanBusy = false;
        },
        async addImages(input) {
            this.scanError = '';
            this.scanBusy = true;
            for (const file of [...input.files]) {
                try {
                    if (!file.type.startsWith('image/')) throw new Error('Sayfa olarak yalnız fotoğraf eklenebilir. PDF için yukarıdaki alanı kullanın.');
                    await this.addPage(file, false);
                } catch (e) { this.scanError = e.message; }
            }
            input.value = '';
            this.scanBusy = false;
        },
        async addPage(blob, scanned) {
            if (this.pages.length >= 10) throw new Error('En fazla 10 sayfa eklenebilir.');
            const page = await newPage(blob, scanned);
            if (!this.form) return URL.revokeObjectURL(page.url); // pencere bu arada kapandı
            this.take(null);
            this.pages.push(page);
            this.single = fits(this.pages);
            if (!this.crop) await this.openCrop(this.pages.at(-1));
        },

        async openCrop(page) {
            image = await loadImage(page.source);
            this.crop = { ...page.crop, key: page.key, W: page.sw, H: page.sh, dpi: page.dpi };
            this.$nextTick(() => this.drawCrop());
        },
        drawCrop() {
            const canvas = this.$refs.crop, c = this.crop;
            if (!canvas || !c || !image) return;
            const k = Math.min(1, 1100 / Math.max(c.W, c.H));
            canvas.width = Math.round(c.W * k);
            canvas.height = Math.round(c.H * k);
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.scale(k, k);
            drawTilted(ctx, image, c.W, c.H, +c.angle);
        },
        setCrop(r) {
            const c = this.crop, min = Math.max(20, Math.min(c.W, c.H) * 0.03);
            const w = Math.min(c.W, Math.max(min, r.w)), h = Math.min(c.H, Math.max(min, r.h));
            Object.assign(c, { w, h, x: Math.min(c.W - w, Math.max(0, r.x)), y: Math.min(c.H - h, Math.max(0, r.y)) });
        },
        grab(e, side) {
            e.currentTarget.setPointerCapture(e.pointerId);
            drag = { side, px: e.clientX, py: e.clientY, x: this.crop.x, y: this.crop.y, w: this.crop.w, h: this.crop.h };
        },
        pull(e) {
            if (!drag || !this.crop) return;
            const c = this.crop, f = c.W / this.$refs.crop.getBoundingClientRect().width, min = Math.max(20, Math.min(c.W, c.H) * 0.03);
            const dx = (e.clientX - drag.px) * f, dy = (e.clientY - drag.py) * f;
            if (drag.side === 'move') return this.setCrop({ ...drag, x: drag.x + dx, y: drag.y + dy });
            let [l, t, r, b] = [drag.x, drag.y, drag.x + drag.w, drag.y + drag.h];
            if (drag.side.includes('w')) l = Math.min(r - min, Math.max(0, l + dx));
            if (drag.side.includes('e')) r = Math.max(l + min, Math.min(c.W, r + dx));
            if (drag.side.includes('n')) t = Math.min(b - min, Math.max(0, t + dy));
            if (drag.side.includes('s')) b = Math.max(t + min, Math.min(c.H, b + dy));
            this.setCrop({ x: l, y: t, w: r - l, h: b - t });
        },
        drop() { drag = null; },
        cropCard() {
            const c = this.crop, k = c.dpi / 25.4, [a, b] = [(CARD_MM.w + 2) * k, (CARD_MM.h + 2) * k];
            const [w, h] = c.w >= c.h ? [a, b] : [b, a];
            this.setCrop({ x: c.x + (c.w - w) / 2, y: c.y + (c.h - h) / 2, w, h });
        },
        cropAll() { this.setCrop({ x: 0, y: 0, w: this.crop.W, h: this.crop.H }); },
        cropMm() { const c = this.crop; return c ? `${Math.round((c.w / c.dpi) * 25.4)} × ${Math.round((c.h / c.dpi) * 25.4)} mm` : ''; },
        async applyCrop() {
            const c = this.crop, page = this.pages.find((p) => p.key === c.key);
            const [canvas, ctx] = canvasOf(c.w, c.h);
            ctx.translate(-c.x, -c.y);
            drawTilted(ctx, image, c.W, c.H, +c.angle);
            this.swap(page, await toJpeg(canvas), canvas, { crop: { x: c.x, y: c.y, w: c.w, h: c.h, angle: +c.angle }, ready: true });
            await this.nextCrop();
        },
        /** Vazgeç: yeni sayfa listeden çıkar, eski sayfa olduğu gibi kalır */
        async cancelCrop() {
            const page = this.pages.find((p) => p.key === this.crop.key);
            if (page && !page.ready) this.removePage(page); else await this.nextCrop();
        },
        async nextCrop() {
            this.crop = null;
            image = null;
            const waiting = this.pages.find((p) => !p.ready);
            if (waiting) await this.openCrop(waiting);
        },
        swap(page, blob, canvas, more = {}) {
            URL.revokeObjectURL(page.url);
            Object.assign(page, more, { blob, url: URL.createObjectURL(blob), w: canvas.width, h: canvas.height });
            this.single = fits(this.pages);
        },
        async rotatePage(page) {
            // Özgün görüntü de döner; sonradan yeniden kesilebilsin
            const turn = async (blob) => {
                const img = await loadImage(blob);
                const [canvas, ctx] = canvasOf(img.naturalHeight, img.naturalWidth);
                ctx.translate(canvas.width, 0);
                ctx.rotate(Math.PI / 2);
                ctx.drawImage(img, 0, 0);
                return [await toJpeg(canvas), canvas];
            };
            const [source] = await turn(page.source);
            const [blob, canvas] = await turn(page.blob);
            const c = page.crop;
            this.swap(page, blob, canvas, { source, sw: page.sh, sh: page.sw, crop: { x: page.sh - c.y - c.h, y: c.x, w: c.h, h: c.w, angle: c.angle } });
        },
        movePage(i) { const [page] = this.pages.splice(i, 1); this.pages.splice(i - 1, 0, page); },
        removePage(page) {
            URL.revokeObjectURL(page.url);
            this.pages = this.pages.filter((p) => p.key !== page.key);
            this.single = fits(this.pages);
            this.nextCrop();
        },
        clearPages() { this.pages.forEach((p) => URL.revokeObjectURL(p.url)); this.pages = []; this.crop = null; this.scanError = ''; image = null; },
        pagesFit() { return fits(this.pages); },
        sheets() { return place(this.pages.filter((p) => p.ready), this.single); },
        /** Kaydederken: açık kesim çerçevesi de uygulanır */
        async scanFile() {
            while (this.crop) await this.applyCrop();
            return buildPdf(this.sheets());
        },
    };
};
