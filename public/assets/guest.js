/* Giriş sayfaları: açık/koyu tema, canlı bağlantı göstergesi, cihaz etiketi ve Caps Lock uyarısı. */
(function () {
    const root = document.documentElement;
    const toggle = document.getElementById('theme-toggle');
    const pill = document.getElementById('live-pill');

    function label() {
        const text = root.dataset.theme === 'light' ? 'Koyu temaya geç' : 'Açık temaya geç';
        toggle.setAttribute('aria-label', text);
        toggle.title = text;
    }

    toggle.addEventListener('click', () => {
        root.dataset.theme = root.dataset.theme === 'light' ? 'dark' : 'light';
        try { localStorage.setItem('mct_theme', root.dataset.theme); } catch (e) { /* gizli pencere */ }
        label();
        document.dispatchEvent(new Event('themechange'));
    });
    label();

    const ua = navigator.userAgent;
    document.getElementById('platform-tag').textContent =
        /Android/i.test(ua) ? 'Android'
        : /iPhone|iPad|iPod/i.test(ua) || (/Mac/.test(ua) && navigator.maxTouchPoints > 1) ? 'iOS'
        : 'Web';

    // Yazı sabit değil: sunucuya gerçekten sorulur
    function show(online) {
        pill.dataset.state = online ? 'on' : 'off';
        pill.classList.toggle('is-offline', !online);
        pill.lastElementChild.textContent = online ? 'Sistem çevrimiçi' : 'Sunucuya ulaşılamıyor';
    }

    async function check() {
        if (document.hidden) return;
        const abort = new AbortController();
        const timer = setTimeout(() => abort.abort(), 10000);
        try {
            show((await fetch(pill.dataset.url, { cache: 'no-store', signal: abort.signal })).ok);
        } catch (e) {
            show(false);
        } finally {
            clearTimeout(timer);
        }
    }

    check();
    setInterval(check, 60000);
    window.addEventListener('online', check);
    window.addEventListener('offline', () => show(false));
    document.addEventListener('visibilitychange', check);

    // Giriş türü sekmeleri
    const segment = document.querySelector('.segment');
    if (segment) {
        const tabs = [...segment.querySelectorAll('button')];
        const id = document.getElementById('login');
        const choose = (tab) => {
            const customer = tab.dataset.value === 'customer';
            segment.dataset.active = tab.dataset.value;
            document.getElementById('login_type').value = tab.dataset.value;
            document.querySelector('label[for=login]').textContent = customer ? 'Kullanıcı adı' : 'E-posta adresi';
            id.inputMode = customer ? 'text' : 'email';
            tabs.forEach((t) => {
                t.setAttribute('aria-checked', t === tab);
                t.tabIndex = t === tab ? 0 : -1;
            });
        };
        tabs.forEach((tab, i) => {
            tab.addEventListener('click', () => choose(tab));
            tab.addEventListener('keydown', (e) => {
                if (!e.key.startsWith('Arrow')) return;
                e.preventDefault();
                const next = tabs[(i + 1) % tabs.length];
                choose(next);
                next.focus();
            });
        });
        choose(tabs.find((t) => t.dataset.value === segment.dataset.active) || tabs[0]);
    }

    const reveal = document.getElementById('password-toggle');
    if (reveal) {
        reveal.addEventListener('click', () => {
            const input = document.getElementById('password');
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            reveal.setAttribute('aria-pressed', visible);
            reveal.setAttribute('aria-label', visible ? 'Şifreyi gizle' : 'Şifreyi göster');
            input.focus({ preventScroll: true });
        });
    }

    // Çift tıklamayı önler, bekleme durumunu gösterir; geri tuşuyla dönünce sıfırlanır
    document.querySelectorAll('.guest-panel form').forEach((form) => {
        const button = form.querySelector('.submit');
        if (!button) return;
        const text = button.querySelector('.submit-label');
        const idle = text.textContent;
        form.addEventListener('submit', () => {
            button.classList.add('is-loading');
            button.disabled = true;
            text.textContent = button.dataset.busy;
        });
        window.addEventListener('pageshow', () => {
            button.classList.remove('is-loading');
            button.disabled = false;
            text.textContent = idle;
        });
    });

    const password = document.getElementById('password');
    const caps = document.getElementById('caps-warning');
    if (password && caps) {
        const update = (e) => { caps.hidden = !(e.getModifierState && e.getModifierState('CapsLock')); };
        password.addEventListener('keydown', update);
        password.addEventListener('keyup', update);
        password.addEventListener('blur', () => { caps.hidden = true; });
    }
})();
