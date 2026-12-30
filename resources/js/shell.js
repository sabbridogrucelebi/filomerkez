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
    $('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#000000' : '#f2f4f8');
    const chat = chatFrame()?.contentDocument;
    if (chat) chat.documentElement.dataset.theme = theme;
    window.dispatchEvent(new CustomEvent('mct:theme', { detail: theme }));
}

function setNav(open) {
    root.classList.toggle('nav-open', open);
    document.querySelectorAll('[data-nav-toggle]').forEach((b) => b.setAttribute('aria-expanded', open));
}

/** Masaüstünde menüyü ikon şeridine daraltır; tercih cihazda saklanır. */
function setMini(mini) {
    root.classList.toggle('nav-mini', mini);
    store.set(localStorage, 'mct_nav', mini ? 'mini' : 'full');
    labelNav();
    setTimeout(() => window.dispatchEvent(new Event('resize')), 320); // harita ve grafikler yeni genişliğe otursun
}

function labelNav() {
    const mini = root.classList.contains('nav-mini');
    const fold = $('[data-nav-fold]');
    if (fold) { fold.title = mini ? 'Menüyü genişlet' : 'Menüyü daralt'; fold.setAttribute('aria-label', fold.title); }
    document.querySelectorAll('.sb-link').forEach((a) => { mini ? (a.title = $('.sb-label', a).textContent) : a.removeAttribute('title'); });
}

/** 3B menü ikonları sırayla canlanır; açık sayfanınki sürekli, üzerine gelinen hemen oynar. */
function animateIcons() {
    const nav = $('.sb-nav');
    if (!nav || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const wide = matchMedia('(min-width: 1024px)');
    const play = (link) => $('.sb-3d', link)?.classList.add('play');
    const links = [...nav.querySelectorAll('.sb-link:not(.is-active)')];
    nav.querySelectorAll('.sb-link.is-active').forEach(play);
    links.forEach((a) => ['pointerenter', 'focus'].forEach((type) => a.addEventListener(type, () => play(a))));
    nav.addEventListener('animationend', (e) => {
        if (e.target.matches('.sb-3d img') && !e.pseudoElement) e.target.parentElement.classList.remove('play');
    });
    let queue = [];
    setInterval(() => {
        if (document.hidden || !(wide.matches || root.classList.contains('nav-open'))) return;
        const box = nav.getBoundingClientRect();
        const seen = (a) => { const r = a.getBoundingClientRect(); return r.height && r.top >= box.top && r.bottom <= box.bottom; };
        if (!queue.length) queue = [...links].sort(() => Math.random() - .5);
        while (queue.length) { const a = queue.pop(); if (seen(a)) { play(a); break; } }
    }, 800);
}

/** Sağ alttaki mesaj penceresi: ilk açılışta yüklenir, sonra gizlenip gösterilir. */
const chatFrame = () => $('#chatWindow iframe');
const tellChat = (what) => chatFrame()?.contentWindow?.dispatchEvent(new CustomEvent('mct:chat', { detail: what }));

function setChat(open) {
    const win = $('#chatWindow');
    if (!win || win.hidden === !open) return;
    win.hidden = !open;
    root.classList.toggle('chat-open', open);
    const button = $('#chatButton');
    button.setAttribute('aria-expanded', open);
    button.title = open ? 'Mesajları kapat' : 'Mesajlar';
    if (open && !chatFrame()) {
        const frame = document.createElement('iframe');
        frame.title = 'Mesajlar';
        frame.src = win.dataset.src;
        frame.addEventListener('load', () => {
            frame.contentDocument.documentElement.dataset.theme = root.dataset.theme;
            frame.contentDocument.addEventListener('keydown', (e) => { if (e.key === 'Escape') { setChat(false); button.focus(); } });
        });
        win.append(frame);
    } else tellChat(open ? 'open' : 'close');
    if (!open) checkUnread();
}

let unread = null;
async function checkUnread() {
    const button = $('#chatButton');
    if (!button || document.hidden) return;
    try {
        const res = await fetch(button.dataset.unreadUrl, { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const { count } = await res.json();
        const open = root.classList.contains('chat-open');
        const badge = $('.msg-count', button);
        badge.textContent = count > 99 ? '99+' : count;
        badge.hidden = !count;
        button.setAttribute('aria-label', count ? `Mesajlar, ${count} okunmamış` : 'Mesajlar');
        $('.sb-3d', button).classList.toggle('play', count > 0);
        if (unread !== null && count > unread) {
            if (open) tellChat('refresh');
            else button.animate([{ transform: 'none' }, { transform: 'translateY(-14px) scale(1.06)' }, { transform: 'none' }, { transform: 'translateY(-6px)' }, { transform: 'none' }], { duration: matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 900, easing: 'ease-out' });
        }
        unread = count;
    } catch { /* bağlantı yoksa bir sonraki turda denenir */ }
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
    if (t.closest('[data-find-open]')) openFind();
    if (t.closest('[data-theme-toggle]')) setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
    if (t.closest('[data-chat-toggle]')) setChat($('#chatWindow').hidden);
    if (t.closest('[data-nav-fold]')) setMini(!root.classList.contains('nav-mini'));
    if (t.closest('[data-nav-toggle]')) setNav(!root.classList.contains('nav-open'));
    else if (t.closest('.sb-scrim')) setNav(false);
    if (t.closest('[data-sheet-open]')) setSheet(true);
    else if (t.closest('[data-sheet-close]') || t.id === 'alertSheet') setSheet(false);
    if (t.closest('[data-back]')) { e.preventDefault(); history.length > 1 ? history.back() : (location.href = t.closest('[data-back]').href); }
});
const openFind = () => window.dispatchEvent(new CustomEvent('mct:find'));
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'k' && $('.find')) { e.preventDefault(); openFind(); }
    if (e.key === 'Escape') { setNav(false); setChat(false); if ($('#alertSheet') && !$('#alertSheet').hidden) setSheet(false); }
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

    const bar = shell.querySelector('.top');
    // Üst çubuk küçülünce açılan fark boşlukla doldurulur; yoksa sayfa kayar ve titrer
    const onScroll = () => {
        const scrolled = window.scrollY > 6;
        if (scrolled === shell.classList.contains('is-scrolled')) return;
        const before = bar?.offsetHeight ?? 0;
        shell.classList.toggle('is-scrolled', scrolled);
        if (bar) bar.style.marginBottom = scrolled ? `${before - bar.offsetHeight}px` : '';
    };
    addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    $('.sb-link.is-active')?.scrollIntoView({ block: 'nearest' });

    labelNav();
    animateIcons();
    if ($('#chatButton')) { checkUnread(); setInterval(checkUnread, 20000); addEventListener('mct:read', checkUnread); }

    const find = $('#menuSearch');
    const plain = (s) => s.toLocaleLowerCase('tr').replace(/ı/g, 'i').normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    find?.addEventListener('input', () => {
        const q = plain(find.value.trim());
        document.querySelectorAll('.sb-link').forEach((a) => { a.hidden = q !== '' && !plain(a.textContent).includes(q); a.style.display = a.hidden ? 'none' : ''; });
        document.querySelectorAll('.sb-sec').forEach((g) => { g.hidden = !g.querySelector('.sb-link:not([hidden])'); });
        const none = $('.sb-none');
        if (none) none.hidden = !!$('.sb-link:not([hidden])');
    });
    find?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') [...document.querySelectorAll('.sb-link')].find((a) => !a.hidden)?.click();
    });

    if ($('#alertSheet') && !store.get(sessionStorage, 'mct_alerts_seen')) setSheet(true);
}
document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
