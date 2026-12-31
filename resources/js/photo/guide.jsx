/** @jsx draw */
/** @jsxFrag Parts */
/* Kamera üzerindeki çizgi rehberi: 1000×600 kutu, zemin y=500. Abacı Turizm panelindeki çizimlerin aynısı. */
const Parts = ({ children }) => children;
const text = (v) => (Array.isArray(v) ? v.map(text).join('') : v === null || v === undefined || v === false || v === true ? '' : String(v));
/** JSX'i doğrudan SVG metnine çevirir */
function draw(tag, props, ...children) {
  if (typeof tag === 'function') return text(tag({ ...props, children }));
  const names = { className: 'class', textAnchor: 'text-anchor' };
  const attributes = Object.entries(props ?? {}).filter(([key]) => key !== 'key').map(([key, value]) => ` ${names[key] ?? key}="${value}"`).join('');
  return `<${tag}${attributes}>${text(children)}</${tag}>`;
}
const SPEC = {
  otobus: { len: 900, h: 300, nose: 0, wr: 40, wheels: [0.17, 0.74], fw: 300, fh: 400 },
  midibus: { len: 820, h: 280, nose: 28, wr: 38, wheels: [0.17, 0.75], fw: 300, fh: 380 },
  minibus: { len: 760, h: 260, nose: 70, wr: 36, wheels: [0.17, 0.78], fw: 320, fh: 360 },
  panelvan: { len: 720, h: 240, nose: 110, wr: 35, wheels: [0.19, 0.8], fw: 360, fh: 340 },
  otomobil: { len: 760, h: 175, nose: 0, wr: 40, wheels: [0.2, 0.79], fw: 440, fh: 300 }
};
const G = 500;
function SideBody({ t }) {
  const s = SPEC[t];
  const x0 = (1e3 - s.len) / 2;
  const x1 = x0 + s.len;
  const top = G - s.h - 20;
  const bottom = G - 20;
  let body;
  let glass;
  if (t === "otomobil") {
    const hood = top + s.h * 0.48;
    const trunk = top + s.h * 0.52;
    body = `M${x0} ${bottom} L${x0} ${hood + 20} Q${x0} ${hood} ${x0 + 30} ${hood} L${x0 + s.len * 0.27} ${hood - 6}
      L${x0 + s.len * 0.4} ${top + 4} Q${x0 + s.len * 0.42} ${top} ${x0 + s.len * 0.45} ${top} L${x0 + s.len * 0.66} ${top}
      Q${x0 + s.len * 0.7} ${top} ${x0 + s.len * 0.73} ${top + 10} L${x0 + s.len * 0.84} ${trunk} L${x1 - 14} ${trunk + 4}
      Q${x1} ${trunk + 6} ${x1} ${trunk + 26} L${x1} ${bottom} Z`;
    glass = `M${x0 + s.len * 0.3} ${hood - 10} L${x0 + s.len * 0.41} ${top + 16} L${x0 + s.len * 0.69} ${top + 16} L${x0 + s.len * 0.78} ${hood - 6} Z
      M${x0 + s.len * 0.545} ${top + 16} L${x0 + s.len * 0.545} ${hood - 8}`;
  } else {
    const n = s.nose;
    const hoodY = n > 0 ? top + s.h * (t === "panelvan" ? 0.45 : 0.32) : top + 30;
    body = `M${x0} ${bottom} L${x0} ${hoodY + 14} Q${x0} ${hoodY} ${x0 + 14} ${hoodY}
      L${x0 + n} ${hoodY - (n > 0 ? 6 : 0)} L${x0 + n + (n > 0 ? 70 : 18)} ${top + 6} Q${x0 + n + (n > 0 ? 80 : 26)} ${top} ${x0 + n + 110} ${top}
      L${x1 - 22} ${top} Q${x1} ${top} ${x1} ${top + 24} L${x1} ${bottom} Z`;
    const gy = top + 22;
    const gh = s.h * (t === "otobus" ? 0.38 : 0.34);
    const gs = x0 + n + (n > 0 ? 95 : 70);
    glass = `M${gs} ${gy} L${x1 - 30} ${gy} L${x1 - 30} ${gy + gh} L${gs - (n > 0 ? 30 : 0)} ${gy + gh} Z`;
  }
  return <><path className="g-body" d={body} /><path className="g-detail" d={glass} />{s.wheels.map((f) => <g key={f}><circle className="g-wheel" cx={x0 + s.len * f} cy={bottom} r={s.wr} /><circle className="g-detail" cx={x0 + s.len * f} cy={bottom} r={s.wr * 0.45} /></g>)}</>;
}
function Face({ t, rear, cx = 500, scale = 1 }) {
  const s = SPEC[t];
  const w = s.fw * scale;
  const h = s.fh * scale;
  const x = cx - w / 2;
  const y = G - h;
  const car = t === "otomobil";
  const cabinTop = car ? y : y;
  const bodyTop = car ? y + h * 0.42 : y;
  const glassH = car ? h * 0.3 : h * (rear ? 0.3 : t === "panelvan" ? 0.32 : 0.42);
  const tyreW = w * 0.13;
  return <>{car ? <><path className="g-body" d={`M${x + w * 0.2} ${bodyTop} L${x + w * 0.27} ${cabinTop + 8} Q${x + w * 0.3} ${cabinTop} ${x + w * 0.35} ${cabinTop} L${x + w * 0.65} ${cabinTop} Q${x + w * 0.7} ${cabinTop} ${x + w * 0.73} ${cabinTop + 8} L${x + w * 0.8} ${bodyTop}`} /><rect className="g-body" x={x} y={bodyTop} width={w} height={y + h - bodyTop - 18} rx={22} /><path className="g-detail" d={`M${x + w * 0.27} ${bodyTop - 4} L${x + w * 0.32} ${cabinTop + 14} L${x + w * 0.68} ${cabinTop + 14} L${x + w * 0.73} ${bodyTop - 4} Z`} /></> : <><rect className="g-body" x={x} y={y} width={w} height={h - 18} rx={26 * scale} /><rect className="g-detail" x={x + w * 0.08} y={y + h * 0.06} width={w * 0.84} height={glassH} rx={12 * scale} />{!rear && t === "otobus" ? <path className="g-detail" d={`M${x} ${y + h * 0.12} l${-26 * scale} ${10 * scale} l0 ${46 * scale} M${x + w} ${y + h * 0.12} l${26 * scale} ${10 * scale} l0 ${46 * scale}`} /> : null}</>}{
    /* farlar / stoplar */
  }<rect className="g-detail" x={x + w * 0.07} y={y + h * (car ? 0.55 : 0.68)} width={w * 0.2} height={h * 0.07} rx={8} /><rect className="g-detail" x={x + w * 0.73} y={y + h * (car ? 0.55 : 0.68)} width={w * 0.2} height={h * 0.07} rx={8} />{
    /* plaka */
  }<rect className="g-detail" x={cx - w * 0.17} y={y + h * (car ? 0.72 : 0.8)} width={w * 0.34} height={h * 0.07} rx={4} />{
    /* lastikler */
  }<rect className="g-wheel" x={x + w * 0.06} y={G - 30} width={tyreW} height={34} rx={8} /><rect className="g-wheel" x={x + w * 0.94 - tyreW} y={G - 30} width={tyreW} height={34} rx={8} /></>;
}
function ThreeQuarter({ t, rear }) {
  const s = SPEC[t];
  const scale = 0.78;
  const fw = s.fw * scale;
  const fh = s.fh * scale;
  const cx = 150 + fw / 2 + (t === "otomobil" ? 0 : 20);
  const x = cx + fw / 2;
  const sideLen = Math.min(820 - x, s.len / 900 * 620);
  const topY = G - fh;
  const car = t === "otomobil";
  const near = car ? topY + fh * 0.42 : topY;
  const shrink = 0.16;
  const farTop = near + (G - near) * shrink * 0.6;
  const farBottom = G - 18 - (G - near) * shrink * 0.4;
  return <><Face t={t} rear={rear} cx={cx} scale={scale} /><path className="g-body" d={`M${x} ${near + 18} L${x + sideLen} ${farTop + 12} Q${x + sideLen + 8} ${farTop + 14} ${x + sideLen + 8} ${farTop + 30} L${x + sideLen + 8} ${farBottom} L${x} ${G - 18}`} />{car ? <path className="g-body" d={`M${cx + fw * 0.3} ${topY} L${x + sideLen * 0.6} ${topY + (near - topY) * 0.35 + 6} L${x + sideLen * 0.82} ${farTop + 10}`} /> : <path className="g-detail" d={`M${x + 20} ${near + 34} L${x + sideLen - 16} ${farTop + 26} L${x + sideLen - 16} ${farTop + (farBottom - farTop) * 0.42} L${x + 20} ${near + (G - near) * 0.42}`} />}{s.wheels.map((f) => {
    const wx = x + sideLen * (rear ? 1 - f : f) * 0.95;
    const k = 1 - (wx - x) / sideLen * 0.25;
    return <ellipse key={f} className="g-wheel" cx={wx} cy={G - 18 - (wx - x) / sideLen * (G - farBottom - 18)} rx={s.wr * 0.62 * k} ry={s.wr * k} />;
  })}</>;
}
function Detail({ view, t }) {
  switch (view) {
    case "dash":
      return <><path className="g-body" d="M80 430 Q90 250 300 220 L700 220 Q910 250 920 430 Z" /><circle className="g-body" cx="330" cy="420" r="120" /><circle className="g-detail" cx="330" cy="420" r="36" /><rect className="g-detail" x="440" y="260" width="200" height="90" rx="14" /></>;
    case "odo":
      return <><circle className="g-body" cx="500" cy="300" r="190" /><circle className="g-detail" cx="500" cy="300" r="120" /><rect className="g-detail" x="410" y="360" width="180" height="44" rx="8" /><text className="g-text" x="500" y="391" textAnchor="middle">
            KM
          </text></>;
    case "seats":
      return <>{[300, 700].map((cx) => <g key={cx}><rect className="g-body" x={cx - 110} y="110" width="220" height="250" rx="40" /><rect className="g-body" x={cx - 130} y="350" width="260" height="110" rx="34" /><rect className="g-detail" x={cx - 50} y="70" width="100" height="44" rx="16" /></g>)}</>;
    case "cabin": {
      const rows = t === "otomobil" ? 1 : t === "panelvan" ? 0 : 5;
      return <><path className="g-body" d="M60 560 L400 230 L600 230 L940 560" /><path className="g-detail" d="M400 230 L400 120 L600 120 L600 230" />{Array.from({ length: rows }, (_, i) => {
        const k = (i + 1) / (rows + 1);
        const y = 560 - k * 330;
        const half = 440 - k * 340;
        return <path key={i} className="g-detail" d={`M${500 - half} ${y} l${half * 0.7} 0 M${500 + half} ${y} l${-half * 0.7} 0`} />;
      })}</>;
    }
    case "luggage":
      return <><path className="g-body" d="M160 160 L840 160 L900 500 L100 500 Z" /><path className="g-detail" d="M260 230 L740 230 L780 440 L220 440 Z" /></>;
    case "engine":
      return <><rect className="g-body" x="130" y="110" width="740" height="400" rx="40" /><rect className="g-detail" x="330" y="220" width="340" height="200" rx="24" /></>;
    case "wheel":
      return <><circle className="g-body" cx="500" cy="300" r="230" /><circle className="g-detail" cx="500" cy="300" r="140" /><circle className="g-detail" cx="500" cy="300" r="34" /></>;
    default:
      return null;
  }
}
/** Araç tipine ve açıya göre çizgi rehberi (SVG metni). Araç çizimi .g-shape içindedir. */
export function guide(type, view) {
  const mirrored = { 'side-right': 'side-left', fr: 'fl', rl: 'rr' }[view];
  const base = mirrored ?? view;
  const drawing = { front: <Face t={type} />, rear: <Face t={type} rear />, 'side-left': <SideBody t={type} />, fl: <ThreeQuarter t={type} />, rr: <ThreeQuarter t={type} rear /> }[base];
  return <svg className="guide" viewBox="0 0 1000 600" preserveAspectRatio="xMidYMid meet" aria-hidden="true">
    {drawing ? <line className="g-ground" x1="40" y1={G} x2="960" y2={G} /> : null}
    <g className="g-shape">{mirrored ? <g transform="translate(1000 0) scale(-1 1)">{drawing}</g> : drawing ?? <Detail view={view} t={type} />}</g>
  </svg>;
}
