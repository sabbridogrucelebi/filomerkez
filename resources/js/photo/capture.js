import { guide } from './guide.jsx';
import { shotsFor } from './shots';
import { captureVideo, shrink } from './shrink';
import { askMotion, watchQuality } from './quality';
import { loadDetector, watchVehicle } from './fit';

/**
 * Rehberli fotoğraf çekimi (/foto/<anahtar>). Canlı kamera açılamazsa telefonun kendi kamerasıyla aynı sırada çekilir.
 * Fotoğraflar arka planda sırayla yüklenir; çeken kişi beklemeden sonraki açıya geçer.
 */
const cfg = JSON.parse(document.getElementById('photo-config').textContent);
const root = document.getElementById('photo');
const shots = shotsFor(cfg.shape);
const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const ico = (d) => `<svg class="ph-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="${d}"/></svg>`;
const ICONS = { check: ico('M5 12.5l4.5 4.5L19 7.5'), close: ico('M6 6l12 12M18 6L6 18'), camera: ico('M4 8h4l2-3h4l2 3h4v11H4zM12 16.5a3.2 3.2 0 100-6.4 3.2 3.2 0 000 6.400z'), again: ico('M20 11a8 8 0 00-14-4L4 9M4 4v5h5M4 13a8 8 0 0014 4l2-2M20 20v-5h-5') };
const LABELS = { landscape: 'Yatay', level: 'Düz', steady: 'Sabit', light: 'Işık', sharp: 'Net' };

const ups = Object.fromEntries(cfg.done.map((kind) => [kind, { status: 'done' }]));
let index = 0, started = false, stream = null, camError = '', auto = true, pending = null;
let quality = null, fit = null, stops = [], countdown = 0, lock = null;

// ---- Yükleme sırası ----
const blobs = new Map(), queue = [];
let running = false;
const waiting = () => Object.values(ups).filter((u) => u.status === 'queued' || u.status === 'uploading').length;
const failed = () => Object.keys(ups).filter((kind) => ups[kind].status === 'error');

async function send(kind) {
    const form = new FormData();
    form.append('image_type', kind);
    form.append('image', blobs.get(kind), `${kind}.jpg`);
    const reply = await fetch(cfg.url, { method: 'POST', body: form, headers: { Accept: 'application/json' } }).catch(() => { throw new Error('İnternet bağlantısı yok'); });
    if (!reply.ok) {
        const body = await reply.json().catch(() => ({}));
        throw Object.assign(new Error(body.errors ? Object.values(body.errors)[0][0] : reply.status === 429 ? 'Çok hızlı gönderildi, biraz bekleyin' : body.message || 'Sunucu yanıt vermedi'), { final: reply.status < 500 && reply.status !== 429 });
    }
}
async function pump() {
    if (running) return;
    running = true;
    while (queue.length) {
        const kind = queue.shift(), blob = blobs.get(kind);
        ups[kind].status = 'uploading'; refresh();
        try {
            for (let attempt = 0; ; attempt++) {
                try { await send(kind); break; } catch (e) { if (e.final || attempt === 2) throw e; await new Promise((ok) => setTimeout(ok, 1500 * (attempt + 1))); }
            }
            if (blobs.get(kind) === blob) { blobs.delete(kind); ups[kind].status = 'done'; } // bu arada yeniden çekildiyse yenisi sırada
        } catch (e) { Object.assign(ups[kind], { status: 'error', error: e.message }); }
        refresh();
    }
    running = false;
}
function retry() {
    failed().forEach((kind) => { ups[kind].status = 'queued'; if (!queue.includes(kind)) queue.push(kind); });
    refresh(); pump();
}
addEventListener('online', retry);
addEventListener('beforeunload', (e) => { if (waiting() || failed().length || pending) e.preventDefault(); });

// ---- Giriş ve özet ekranı ----
const doneCount = () => shots.filter((s) => ups[s.kind]?.status === 'done').length;
const state = (u) => (u?.status === 'done' ? ICONS.check : u?.status === 'error' ? '!' : u ? '<span class="ph-spin"></span>' : '');
const stateText = (u) => ({ done: 'yüklendi', error: 'yüklenemedi' })[u?.status] ?? (u ? 'yükleniyor' : 'çekilmedi');

function home() {
    const done = doneCount(), all = done === shots.length, wait = waiting(), errors = failed();
    const emoji = (name) => `<img src="${cfg.icons}/${name}.webp" alt="" width="34" height="34">`;
    root.innerHTML = `<main class="ph-page">
        <header class="ph-head"><span class="ph-brand">Mehmet Çelebi Turizm</span><h1>${esc(cfg.plate)}</h1><p>${esc(cfg.car)}${cfg.type ? ` · ${esc(cfg.type)}` : ''}</p>
            ${cfg.note ? `<p class="ph-note">${esc(cfg.note)}</p>` : ''}
            <div class="ph-progress" role="progressbar" aria-valuemin="0" aria-valuemax="${shots.length}" aria-valuenow="${done}" aria-label="Yüklenen fotoğraf"><span style="width:${(100 * done) / shots.length}%"></span></div>
            <p class="ph-small">${done} / ${shots.length} fotoğraf yüklendi${cfg.until ? `<span>Son gün ${esc(cfg.until)}</span>` : ''}</p></header>
        ${started ? `<section class="ph-card ph-banner" role="status">${emoji(all && !wait ? 'check-mark-button' : 'camera-with-flash')}<div><strong>${wait ? `${wait} fotoğraf yükleniyor…` : errors.length ? 'Bazı fotoğraflar yüklenemedi' : all ? 'Teşekkürler, hepsi yüklendi' : 'Çektikleriniz yüklendi'}</strong><p>${wait ? 'Bitene kadar sayfayı kapatmayın.' : all ? 'Bu sayfayı kapatabilirsiniz.' : 'Eksik açıları aşağıdan tamamlayabilirsiniz.'}</p></div></section>`
        : `<section class="ph-card"><h2>Nasıl çekilir?</h2><ul class="ph-tips"><li>${emoji('bus')}<span>Aracı açık, düz ve aydınlık bir yere park edin.</span></li><li>${emoji('mobile-phone-with-arrow')}<span>Dışarıda telefonu <b>yatay</b> tutun, aracı çizgilere oturtun.</span></li><li>${emoji('check-mark-button')}<span>Çizgiler <b>yeşil</b> olunca fotoğraf kendiliğinden çekilir. Siz onaylayıp devam edin.</span></li></ul></section>`}
        ${errors.length ? `<p class="ph-error" role="alert">${errors.length} fotoğraf yüklenemedi: ${esc(ups[errors[0]].error)}. <button type="button" data-do="retry">Tekrar dene</button></p>` : ''}
        <ol class="ph-shots">${shots.map((s, i) => { const u = ups[s.kind]; return `<li><button type="button" class="ph-shot st-${u?.status ?? 'none'}" data-shot="${i}" aria-label="${s.title}, ${stateText(u)}"><span class="ph-art">${u?.url ? `<img src="${u.url}" alt="">` : guide(cfg.shape, s.view)}</span><span class="ph-name"><small>${i + 1}</small>${s.title}</span><span class="ph-state">${state(u)}</span></button></li>`; }).join('')}</ol>
        <p class="ph-foot">Fotoğraflar yalnız bu aracın galerisine yüklenir.</p>
        ${all ? '' : `<div class="ph-cta"><button type="button" class="ph-primary" data-do="begin">${ICONS.camera}${done || started ? 'Eksikleri çek' : 'Çekime başla'}</button></div>`}
    </main>`;
}

// ---- Kamera ekranı ----
let cam = null; // kamera ekranının öğeleri; çekim boyunca aynı video kullanılır
const current = () => shots[index];
const next = (from) => { for (let i = 1; i <= shots.length; i++) { const at = (from + i) % shots.length, u = ups[shots[at].kind]; if (!u || u.status === 'error') return at; } return -1; };

function openCamera() {
    root.innerHTML = `<main class="ph-cam"><video class="ph-video" playsinline muted autoplay></video>
        <div class="ph-overlay"></div><span class="ph-box" hidden></span><span class="ph-count" hidden></span>
        <div class="ph-rotate" role="status" hidden><span></span>Telefonu yatay çevirin</div>
        <header class="ph-top"><button type="button" class="ph-round" data-do="finish" aria-label="Çekimi bitir">${ICONS.close}</button><div class="ph-step"><small></small><strong></strong></div><button type="button" class="ph-auto" data-do="auto">Otomatik</button></header>
        <footer class="ph-bottom"><p class="ph-hint" aria-live="polite"></p><ul class="ph-checks" aria-label="Çekim denetimleri"></ul>
            <div class="ph-controls"><button type="button" class="ph-ghost" data-do="skip">Atla</button><button type="button" class="ph-shutter" data-do="take" aria-label="Fotoğraf çek"><span></span></button><span class="ph-dots" aria-hidden="true"></span></div></footer>
        <div class="ph-review" hidden><img alt=""><div><button type="button" class="ph-ghost" data-do="retake">${ICONS.again}Tekrar çek</button><button type="button" class="ph-primary" data-do="accept">${ICONS.check}Onayla, devam et</button></div></div>
        <input type="file" accept="image/*" capture="environment" hidden></main>`;
    const $ = (s) => root.querySelector(s);
    cam = { box: $('.ph-cam'), video: $('video'), overlay: $('.ph-overlay'), found: $('.ph-box'), count: $('.ph-count'), rotate: $('.ph-rotate'), step: $('.ph-step small'), title: $('.ph-step strong'), auto: $('.ph-auto'), hint: $('.ph-hint'), checks: $('.ph-checks'), dots: $('.ph-dots'), review: $('.ph-review'), file: $('input'), shutter: $('.ph-shutter') };
    cam.file.addEventListener('change', async () => {
        const file = cam.file.files[0];
        cam.file.value = '';
        if (!file) return;
        try { review(await shrink(file)); } catch { cam.hint.textContent = 'Fotoğraf okunamadı, tekrar deneyin.'; }
    });
}
async function startStream() {
    camError = '';
    if (!navigator.mediaDevices?.getUserMedia) camError = 'Bu tarayıcı canlı kamerayı desteklemiyor. Ortadaki düğmeyle telefonun kamerasından çekin.';
    else try {
        const opened = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'environment' }, width: { ideal: 2560 }, height: { ideal: 1440 } } });
        if (!cam) return opened.getTracks().forEach((t) => t.stop()); // izin beklenirken ekrandan çıkıldı
        stream = opened;
        cam.video.srcObject = stream;
        await cam.video.play().catch(() => {});
    } catch { camError = 'Kameraya izin verilmedi. Ortadaki düğmeyle telefonun kamerasından çekebilirsiniz.'; }
    if (cam) showShot();
}
function unwatch() {
    stops.splice(0).forEach((stop) => stop());
    clearInterval(countdown); countdown = 0;
    quality = fit = null;
}
function showShot() {
    unwatch();
    const s = current();
    cam.review.hidden = true;
    cam.overlay.innerHTML = guide(cfg.shape, s.view);
    // Çizim, boşluğu atılıp ekranı dolduracak kadar büyütülür; araç fotoğrafta büyük çıksın
    const box = cam.overlay.querySelector('.g-shape').getBBox();
    if (box.width) cam.overlay.firstElementChild.setAttribute('viewBox', `${box.x - 15} ${box.y - 15} ${box.width + 30} ${box.height + 30}`);
    cam.title.textContent = s.title;
    cam.step.textContent = `${index + 1} / ${shots.length}`;
    if (stream) {
        stops.push(watchQuality(cam.video, s.exterior, (q) => { quality = q; live(); }));
        if (s.exterior) stops.push(watchVehicle(cam.video, () => cam?.overlay.querySelector('.g-shape'), cfg.model, (f) => { fit = f; live(); }));
    }
    live();
}
/** Denetim sonucunu ekrana yazar; hepsi tamamsa 3-2-1 sayar */
function live() {
    if (!cam || pending) return;
    const s = current(), ready = !!quality?.ready && (!s.exterior || fit?.status === 'error' || fit?.fit === true);
    cam.box.classList.toggle('is-ready', ready);
    cam.box.classList.toggle('is-native', !!camError);
    cam.auto.setAttribute('aria-pressed', auto);
    cam.auto.hidden = !!camError;
    cam.shutter.disabled = !stream && !camError;
    const hint = camError || (fit?.status === 'ready' && fit.advice) || s.hint;
    if (cam.hint.textContent !== hint) cam.hint.textContent = hint;
    cam.rotate.hidden = quality?.checks.landscape !== false;
    const row = (label, ok, wait) => `<li class="${ok ? 'is-ok' : wait ? 'is-wait' : ''}">${ok ? ICONS.check : wait ? '<span class="ph-spin"></span>' : '<i></i>'}${label}</li>`;
    const checks = (fit && fit.status !== 'error' ? row(fit.status === 'loading' ? 'Araç tanıma hazırlanıyor' : 'Araç', fit.fit, fit.status === 'loading') : '')
        + Object.entries(quality?.checks ?? {}).filter(([, ok]) => ok !== null).map(([key, ok]) => row(LABELS[key], ok)).join('');
    if (cam.last !== checks) cam.checks.innerHTML = cam.last = checks;
    cam.found.hidden = !fit?.box;
    if (fit?.box) Object.assign(cam.found.style, { transform: `translate(${fit.box.x}px,${fit.box.y}px)`, width: `${fit.box.w}px`, height: `${fit.box.h}px` });
    cam.found.classList.toggle('is-ok', !!fit?.fit);
    dots();

    if (ready && auto && !countdown) {
        let n = 3;
        cam.count.textContent = n; cam.count.hidden = false;
        countdown = setInterval(() => { if (--n) cam.count.textContent = n; else take(); }, 450);
    } else if (countdown && !(ready && auto)) { clearInterval(countdown); countdown = 0; }
    if (!countdown) cam.count.hidden = true;
}
const dots = () => { const html = shots.map((s, i) => `<i class="${i === index ? 'is-now' : ''} st-${ups[s.kind]?.status ?? 'none'}"></i>`).join(''); if (cam.dotsHtml !== html) cam.dots.innerHTML = cam.dotsHtml = html; };

let taking = false;
async function take() {
    if (taking || pending || !cam) return;
    if (camError) return cam.file.click();
    if (!cam.video.videoWidth) return;
    taking = true;
    clearInterval(countdown); countdown = 0;
    try { review(await captureVideo(cam.video)); } catch { cam.hint.textContent = 'Çekilemedi, tekrar deneyin.'; } finally { taking = false; }
}
function review(blob) {
    if (!cam) return;
    unwatch();
    pending = { blob, url: URL.createObjectURL(blob) };
    navigator.vibrate?.(40);
    cam.review.querySelector('img').src = pending.url;
    cam.review.querySelector('img').alt = `${current().title} önizlemesi`;
    cam.review.hidden = false;
    cam.review.querySelector('.ph-primary').focus();
}
function accept() {
    if (!pending) return;
    const { kind } = current();
    ups[kind] = { status: 'queued', url: pending.url };
    blobs.set(kind, pending.blob);
    pending = null;
    if (!queue.includes(kind)) queue.push(kind);
    pump();
    const at = next(index);
    if (at < 0) finish(); else { index = at; showShot(); }
}
function finish() {
    if (cam) {
        unwatch();
        stream?.getTracks().forEach((t) => t.stop());
        stream = cam = null;
        if (pending) URL.revokeObjectURL(pending.url);
        pending = null;
        lock?.release().catch(() => {}); lock = null;
    }
    home(); scrollTo(0, 0);
}
async function begin(at) {
    loadDetector(cfg.model).catch(() => {}); // ilk kareye kadar inmeye başlasın
    index = Math.max(0, at ?? next(-1));
    started = true;
    openCamera(); showShot();
    navigator.wakeLock?.request('screen').then((l) => { if (cam) lock = l; else l.release(); }).catch(() => {});
    const motion = askMotion();
    await startStream();
    await motion;
}
const refresh = () => (cam ? dots() : home());

const ACTIONS = {
    begin: () => begin(), retry, finish, take, accept,
    auto: () => { auto = !auto; live(); },
    retake: () => { URL.revokeObjectURL(pending?.url); pending = null; showShot(); },
    skip: () => { let at = index; do at = (at + 1) % shots.length; while (at !== index && ups[shots[at].kind] && ups[shots[at].kind].status !== 'error'); if (at <= index) finish(); else { index = at; showShot(); } },
};
root.addEventListener('click', (e) => {
    const action = e.target.closest('[data-do]'), shot = e.target.closest('[data-shot]');
    if (action) ACTIONS[action.dataset.do]();
    else if (shot) begin(Number(shot.dataset.shot));
});
// Uygulama değişince telefon kamerayı durdurabilir; dönünce yeniden açılır
document.addEventListener('visibilitychange', () => { if (!document.hidden && cam && !pending && stream && !stream.active) { stream = null; startStream(); } });
home();
