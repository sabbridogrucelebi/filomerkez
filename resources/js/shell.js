// Uygulama iskeleti: tema, telefon menüsü, uyarı penceresi, tabloların telefonda karta dönüşmesi
const root = document.documentElement;
const $ = (s, el = document) => el.querySelector(s);
const store = {
    get: (s, k) => { try { return s.getItem(k); } catch { return null; } },
    set: (s, k, v) => { try { s.setItem(k, v); } catch { /* gizli sekme */ } },
};

function setTheme(theme) {
    root.dataset.theme = theme;
    store.set(localStorage, 'mct_theme', theme);
    $('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#071530' : '#f2f4f8');
    window.dispatchEvent(new CustomEvent('mct:theme', { detail: theme }));
}

function setNav(open) {
    root.classList.toggle('nav-open', open);
    document.querySelectorAll('[data-nav-toggle]').forEach((b) => b.setAttribute('aria-expanded', open));
}

function setSheet(open) {
    const sheet = $('#alertSheet');
    if (!sheet) return;
    sheet.hidden = !open;
    if (open) $('[data-sheet-close]', sheet)?.focus({ preventScroll: true });
    else store.set(sessionStorage, 'mct_alerts_seen', '1');
}

/** Basit listeler karta döner; puantaj gibi geniş ya da birleşik hücreli tablolar yana kaydırılır. */
function prepareTable(table) {
    if (table.dataset.ready || table.closest('.leaflet-container, [data-table-raw]')) return;
    table.dataset.ready = '1';
    const heads = [...(table.tHead?.rows ?? [])];
    const labels = heads.length === 1 ? [...heads[0].cells].map((c) => c.textContent.replace(/\s+/g, ' ').trim()) : [];
    const rows = [...table.tBodies].flatMap((b) => [...b.rows]);
    const simple = labels.length > 1 && labels.length <= 13 && !table.querySelector('[rowspan]')
        && rows.every((r) => r.cells.length === labels.length || (r.cells.length === 1 && r.cells[0].colSpan > 1));

    if (!simple) {
        const parent = table.parentElement;
        if (!/auto|scroll/.test(getComputedStyle(parent).overflowX)) {
            const box = document.createElement('div');
            box.className = 'scroll-x';
            parent.insertBefore(box, table);
            box.append(table);
        }
        return;
    }
    table.classList.add('as-cards');
    rows.forEach((row) => {
        if (row.cells.length === 1) { row.cells[0].classList.add('is-wide'); row.cells[0].dataset.label = ''; return; }
        let titled = false;
        [...row.cells].forEach((cell, i) => {
            cell.dataset.label = labels[i];
            if (!titled && labels[i]) { cell.classList.add('card-main'); titled = true; }
        });
    });
}

document.addEventListener('click', (e) => {
    const t = e.target;
    if (t.closest('[data-theme-toggle]')) setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
    if (t.closest('[data-nav-toggle]')) setNav(!root.classList.contains('nav-open'));
    else if (t.closest('.sb-scrim')) setNav(false);
    if (t.closest('[data-sheet-open]')) setSheet(true);
    else if (t.closest('[data-sheet-close]') || t.id === 'alertSheet') setSheet(false);
    if (t.closest('[data-back]')) { e.preventDefault(); history.length > 1 ? history.back() : (location.href = t.closest('[data-back]').href); }
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') { setNav(false); if ($('#alertSheet') && !$('#alertSheet').hidden) setSheet(false); }
});

function start() {
    const shell = $('.app-shell');
    if (!shell) return;
    document.querySelectorAll('.app-main table').forEach(prepareTable);
    // Yana kayan sekmelerde açık olan sekme görünür başlasın
    const tab = new URLSearchParams(location.search).get('tab');
    const openTab = tab && document.querySelector(`.app-main a[href*="tab=${CSS.escape(tab)}"]`);
    const strip = openTab?.closest('.overflow-x-auto');
    if (strip) strip.scrollLeft = openTab.offsetLeft - strip.clientWidth / 2 + openTab.clientWidth / 2;
    new MutationObserver((list) => list.forEach((m) => m.addedNodes.forEach((n) => {
        if (n.nodeType !== 1) return;
        if (n.matches('table')) prepareTable(n);
        n.querySelectorAll('table').forEach(prepareTable);
    }))).observe($('.app-main'), { childList: true, subtree: true });

    const onScroll = () => shell.classList.toggle('is-scrolled', window.scrollY > 6);
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    $('.sb-link.is-active')?.scrollIntoView({ block: 'nearest' });

    const find = $('#menuSearch');
    const plain = (s) => s.toLocaleLowerCase('tr').replace(/ı/g, 'i').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    find?.addEventListener('input', () => {
        const q = plain(find.value.trim());
        document.querySelectorAll('.sb-link').forEach((a) => { a.hidden = q !== '' && !plain(a.textContent).includes(q); a.style.display = a.hidden ? 'none' : ''; });
        document.querySelectorAll('.sb-group').forEach((g) => { g.style.display = q ? 'none' : ''; });
    });
    find?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') [...document.querySelectorAll('.sb-link')].find((a) => !a.hidden)?.click();
    });

    if ($('#alertSheet') && !store.get(sessionStorage, 'mct_alerts_seen')) setSheet(true);
}
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
