/**
 * Taranan camdaki belgeyi bulma (tamamen yerel, görüntü dışarı gönderilmez).
 *
 * Tarayıcı camın tamamını tarar: kart köşede küçük kalır, kenarlarda kapak gölgesi / koyu çizgi olabilir.
 *  1. İçerik maskesi: arka plandan belirgin koyu, renkli veya kenar (ani parlaklık değişimi) olan pikseller.
 *     Camın en dış şeridi (kapak gölgesi, cam kenarı çizgisi) yok sayılır.
 *  2. İçerik küçük bir alandaysa belge karttır (kimlik, ehliyet, takograf, eski tip SRC — ISO ID-1: 85,6 × 54 mm):
 *     kart boyutundaki pencere, en çok içerik topladığı yere oturtulur (yatay ve dikey yön denenir).
 *     Böylece beyaz zeminli kartın yalnızca logosu algılansa bile kartın tamamı kesilir.
 *  3. Kart değilse: A4 gibi büyük evrak olduğu gibi kalır, fiş gibi küçük evrakın boş kenarları kırpılır.
 *
 * Kip: 'card' (belge türü kart: kimlik, ehliyet, takograf) her zaman kart ölçüsünde keser;
 * 'auto' içerikten karar verir.
 */

export type DetectMode = 'card' | 'auto';

export const CARD_MM = { w: 85.6, h: 53.98 };

export interface Box {
  x: number;
  y: number;
  w: number;
  h: number;
}

/**
 * @param rgba   Küçültülmüş görüntünün RGBA pikselleri
 * @param w, h   Küçültülmüş görüntü boyutu
 * @param pxPerMm Küçültülmüş görüntüde 1 mm kaç piksel (dpi × ölçek / 25,4)
 * @param mode    'card': belge kesin kart; 'auto': içerikten karar ver
 * @returns Küçültülmüş görüntü koordinatlarında kesim kutusu; kırpılacak bir şey yoksa null
 */
export function detectDocument(rgba: ArrayLike<number>, w: number, h: number, pxPerMm: number, mode: DetectMode = 'auto'): Box | null {
  const n = w * h;
  const lum = new Float32Array(n);
  const sat = new Uint8Array(n);
  for (let i = 0; i < n; i++) {
    const r = rgba[i * 4] ?? 255;
    const g = rgba[i * 4 + 1] ?? 255;
    const b = rgba[i * 4 + 2] ?? 255;
    lum[i] = 0.299 * r + 0.587 * g + 0.114 * b;
    sat[i] = Math.max(r, g, b) - Math.min(r, g, b);
  }

  // Arka plan (kapak / boş cam) parlaklığı: üst çeyrek yüzdelik
  const sorted = Float32Array.from(lum).sort();
  const bg = sorted[Math.floor(n * 0.75)] ?? 245;

  // Cam kenarı şeridi (kapak gölgesi, koyu çizgi) yok sayılır
  const m = Math.max(2, Math.round(Math.max(w, h) * 0.035));
  const mask = new Uint8Array(n);
  let total = 0;
  for (let y = m; y < h - m; y++) {
    for (let x = m; x < w - m; x++) {
      const i = y * w + x;
      const L = lum[i] ?? bg;
      const edge = Math.abs((lum[i + 1] ?? L) - (lum[i - 1] ?? L)) + Math.abs((lum[i + w] ?? L) - (lum[i - w] ?? L));
      if (L < bg - 28 || (sat[i] ?? 0) > 45 || edge > 34) {
        mask[i] = 1;
        total++;
      }
    }
  }
  if (total < 20) return null;

  // Toplamlı tablo (integral image): herhangi bir dikdörtgendeki içerik sayısı O(1)
  const W = w + 1;
  const integ = new Uint32Array(W * (h + 1));
  for (let y = 0; y < h; y++) {
    let row = 0;
    for (let x = 0; x < w; x++) {
      row += mask[y * w + x] ?? 0;
      integ[(y + 1) * W + (x + 1)] = (integ[y * W + (x + 1)] ?? 0) + row;
    }
  }
  const sum = (x: number, y: number, bw: number, bh: number) =>
    (integ[(y + bh) * W + (x + bw)] ?? 0) - (integ[y * W + (x + bw)] ?? 0) - (integ[(y + bh) * W + x] ?? 0) + (integ[y * W + x] ?? 0);

  // İçeriğin sınırı (tek tük toz / çizik yok sayılır: satır / sütunun en az birkaç pikseli dolu olmalı)
  const rowMin = Math.max(2, Math.round(w * 0.006));
  const colMin = Math.max(2, Math.round(h * 0.006));
  let top = -1;
  let bottom = -1;
  let left = -1;
  let right = -1;
  for (let y = 0; y < h; y++) {
    if (sum(0, y, w, 1) >= rowMin) {
      if (top < 0) top = y;
      bottom = y;
    }
  }
  for (let x = 0; x < w; x++) {
    if (sum(x, 0, 1, h) >= colMin) {
      if (left < 0) left = x;
      right = x;
    }
  }
  if (top < 0 || left < 0) return null;

  const cardW = CARD_MM.w * pxPerMm;
  const cardH = CARD_MM.h * pxPerMm;

  // Kart boyutundaki pencere en çok içerik topladığı yere oturtulur (yatay ve dikey yön)
  let best: Box | null = null;
  let bestCount = -1;
  let bestScore = -Infinity;
  for (const [bw, bh] of [
    [cardW, cardH],
    [cardH, cardW],
  ] as const) {
    const ww = Math.min(w, Math.round(bw));
    const hh = Math.min(h, Math.round(bh));
    for (let y = 0; y <= h - hh; y++) {
      for (let x = 0; x <= w - ww; x++) {
        const c = sum(x, y, ww, hh);
        if (c < bestCount) continue;
        // Aynı sayıda içerikte, içeriği ortalayan pencere tercih edilir
        const score = c * 1000 - Math.abs(x + ww / 2 - (left + right) / 2) - Math.abs(y + hh / 2 - (top + bottom) / 2);
        if (score > bestScore) {
          bestScore = score;
          bestCount = c;
          best = { x, y, w: ww, h: hh };
        }
      }
    }
  }

  // Kart penceresi içeriğin büyük kısmını topluyorsa belge karttır (camdaki çizgi / gölge kararı bozmaz).
  // Değilse büyük bir evraktır (A4): yalnızca boş kenarlar kırpılır.
  if (!best || (mode === 'auto' && bestCount < total * 0.7)) {
    const pad = Math.round(4 * pxPerMm);
    const box = clamp({ x: left - pad, y: top - pad, w: right - left + 1 + pad * 2, h: bottom - top + 1 + pad * 2 }, w, h);
    // Camın yarısından büyük evrak (A4 rapor vb.) olduğu gibi bırakılır; küçük evrak (fiş vb.) kenarlarından kırpılır
    return box.w * box.h > w * h * 0.5 ? null : box;
  }

  // Kart kenarı kesilmesin (kart hafif yamuk konmuş olabilir): her yandan ~3 mm pay
  const pad = Math.round(3 * pxPerMm);
  return clamp({ x: best.x - pad, y: best.y - pad, w: best.w + pad * 2, h: best.h + pad * 2 }, w, h);
}

function clamp(b: Box, w: number, h: number): Box {
  const x = Math.max(0, Math.round(b.x));
  const y = Math.max(0, Math.round(b.y));
  return { x, y, w: Math.min(w - x, Math.round(b.w)), h: Math.min(h - y, Math.round(b.h)) };
}
