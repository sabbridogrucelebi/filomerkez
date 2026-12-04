<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Portalı Girişi · FiloMerkez</title>
    <style>
        :root {
            --bg: #050816;
            --card: rgba(13, 20, 42, 0.78);
            --border: rgba(125, 211, 252, 0.22);
            --text: #f8fafc;
            --muted: #94a3b8;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        /* 3D Hologram Background */
        .holo-bg {
            position: fixed; inset: 0; z-index: 0; overflow: hidden; pointer-events: none;
            background:
                radial-gradient(circle at 18% 22%, rgba(56, 189, 248, 0.20), transparent 38%),
                radial-gradient(circle at 82% 25%, rgba(99, 102, 241, 0.26), transparent 42%),
                radial-gradient(circle at 50% 85%, rgba(16, 185, 129, 0.12), transparent 44%),
                #050816;
        }
        .holo-grid {
            position: absolute; left: -20%; right: -20%; bottom: -15%; height: 62vh;
            background-image:
                linear-gradient(to right, rgba(56, 189, 248, 0.14) 1px, transparent 1px),
                linear-gradient(to top, rgba(99, 102, 241, 0.16) 1px, transparent 1px);
            background-size: 56px 56px;
            transform: perspective(520px) rotateX(66deg);
            transform-origin: bottom center;
            mask-image: linear-gradient(to top, rgba(0,0,0,0.9), transparent 90%);
            animation: gridMove 14s linear infinite;
        }
        @keyframes gridMove {
            from { background-position: 0 0; }
            to { background-position: 0 56px; }
        }
        .orb {
            position: absolute; border-radius: 50%; filter: blur(50px); opacity: 0.55;
            animation: orbFloat 10s ease-in-out infinite;
        }
        .orb-1 { width: 320px; height: 320px; background: #0ea5e9; top: -60px; left: -60px; }
        .orb-2 { width: 380px; height: 380px; background: #6366f1; bottom: -100px; right: -80px; animation-delay: -4s; }
        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(28px, 24px) scale(1.08); }
        }

        /* Main Layout */
        .stage {
            position: relative; z-index: 2; width: 100%; max-width: 1220px; margin: auto;
            padding: 40px 24px 24px;
            display: grid; grid-template-columns: 1.15fr 0.95fr; gap: 48px; align-items: center;
        }

        /* Left Hologram Showcase */
        .showcase { display: flex; flex-direction: column; gap: 22px; }
        .brand-pill {
            display: inline-flex; align-items: center; gap: 10px; width: fit-content;
            padding: 8px 16px; border-radius: 999px;
            background: rgba(56, 189, 248, 0.12); border: 1px solid rgba(56, 189, 248, 0.3);
            font-size: 12px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
            color: #7dd3fc;
        }
        .holo-emblem {
            position: relative; width: 190px; height: 190px; perspective: 900px;
            display: grid; place-items: center; margin: 4px 0;
        }
        .holo-ring {
            position: absolute; inset: 6px; border-radius: 42%;
            border: 1.5px solid rgba(56, 189, 248, 0.55);
            box-shadow: 0 0 24px rgba(56, 189, 248, 0.22);
            animation: spin3d 11s linear infinite;
        }
        .holo-ring.r2 {
            inset: -10px; border-color: rgba(129, 140, 248, 0.42);
            animation: spin3dRev 15s linear infinite;
        }
        .holo-ring.r3 {
            inset: 24px; border-style: dashed; border-color: rgba(52, 211, 153, 0.45);
            animation: spin3d 8s linear infinite;
        }
        .holo-core {
            width: 92px; height: 92px; border-radius: 28px;
            background: linear-gradient(145deg, rgba(56, 189, 248, 0.92), rgba(79, 70, 229, 0.94));
            border: 1px solid rgba(255, 255, 255, 0.5);
            display: grid; place-items: center; font-size: 42px;
            box-shadow: 0 14px 0 #1e1b4b, 0 0 50px rgba(56, 189, 248, 0.45);
            animation: coreFloat 4.6s ease-in-out infinite;
        }
        @keyframes coreFloat {
            0%, 100% { transform: translateY(4px) rotateX(12deg) rotateY(-14deg); }
            50% { transform: translateY(-10px) rotateX(4deg) rotateY(14deg); }
        }
        @keyframes spin3d {
            from { transform: rotateX(64deg) rotateZ(0deg); }
            to { transform: rotateX(64deg) rotateZ(360deg); }
        }
        @keyframes spin3dRev {
            from { transform: rotateX(68deg) rotateZ(360deg); }
            to { transform: rotateX(68deg) rotateZ(0deg); }
        }

        .showcase h1 {
            font-size: clamp(30px, 4vw, 46px); font-weight: 900; line-height: 1.12; letter-spacing: -0.03em;
        }
        .grad-text {
            background: linear-gradient(90deg, #38bdf8, #818cf8, #f472b6);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .showcase p { font-size: 15px; color: #cbd5e1; max-width: 520px; line-height: 1.65; }
        .feature-row { display: flex; flex-wrap: wrap; gap: 10px; }
        .feat-chip {
            padding: 10px 14px; border-radius: 14px; font-size: 12px; font-weight: 700;
            background: rgba(15, 23, 42, 0.72); border: 1px solid rgba(148, 163, 184, 0.2);
            color: #e2e8f0; backdrop-filter: blur(12px);
        }

        /* Right Pro Login Card */
        .login-card {
            position: relative; border-radius: 30px; padding: 38px 34px;
            background: var(--card); border: 1px solid var(--border);
            backdrop-filter: blur(22px);
            box-shadow: 0 32px 70px rgba(2, 6, 23, 0.8), inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .login-card::before {
            content: ""; position: absolute; inset: -1px; border-radius: 30px; padding: 1px;
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.5), rgba(99, 102, 241, 0.2), rgba(244, 114, 182, 0.35));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor; mask-composite: exclude; pointer-events: none;
        }
        .card-title { font-size: 24px; font-weight: 900; letter-spacing: -0.02em; margin-bottom: 6px; }
        .card-sub { font-size: 13px; color: var(--muted); margin-bottom: 26px; }

        .field { margin-bottom: 18px; }
        .field label {
            display: block; font-size: 12px; font-weight: 800; color: #cbd5e1;
            text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 8px;
        }
        .input-wrap { position: relative; display: flex; align-items: center; }
        .input-icon { position: absolute; left: 16px; font-size: 16px; opacity: 0.75; pointer-events: none; }
        .pro-input {
            width: 100%; height: 52px; padding: 12px 46px 12px 46px; border-radius: 15px;
            border: 1px solid rgba(148, 163, 184, 0.26); background: rgba(5, 8, 22, 0.78);
            color: #ffffff; font-size: 15px; font-weight: 600; outline: none;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .pro-input::placeholder { color: #64748b; font-weight: 500; }
        .pro-input:focus { border-color: #38bdf8; box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.18); }
        .toggle-pw {
            position: absolute; right: 12px; background: transparent; border: 0;
            color: #94a3b8; cursor: pointer; font-size: 16px; padding: 6px;
        }
        .toggle-pw:hover { color: #fff; }

        .err-box {
            margin-bottom: 18px; padding: 12px 14px; border-radius: 14px;
            background: rgba(244, 63, 94, 0.15); border: 1px solid rgba(244, 63, 94, 0.35);
            color: #fecdd3; font-size: 13px; font-weight: 700;
        }

        .btn-submit {
            width: 100%; height: 54px; margin-top: 6px; border: 0; border-radius: 16px; cursor: pointer;
            background: linear-gradient(135deg, #0284c7, #4f46e5);
            color: #ffffff; font-size: 15px; font-weight: 900; letter-spacing: 0.01em;
            box-shadow: 0 14px 30px rgba(79, 70, 229, 0.42);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 20px 38px rgba(56, 189, 248, 0.42); }
        .alt-link { display: inline-block; margin-top: 18px; font-size: 13px; font-weight: 600; color: #94a3b8; text-decoration: none; }
        .alt-link:hover { color: #38bdf8; }

        /* Signature Footer */
        .sig-footer { position: relative; z-index: 2; text-align: center; padding: 18px 20px 24px; font-size: 12px; color: #94a3b8; }
        .sig-badge {
            display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px; border-radius: 999px;
            background: rgba(15, 23, 42, 0.72); border: 1px solid rgba(148, 163, 184, 0.18); backdrop-filter: blur(12px);
        }
        .sig-badge strong { color: #38bdf8; font-weight: 800; letter-spacing: 0.03em; }

        @media (max-width: 920px) {
            .stage { grid-template-columns: 1fr; gap: 28px; padding-top: 28px; }
            .holo-emblem { width: 130px; height: 130px; }
            .holo-core { width: 68px; height: 68px; font-size: 30px; }
            .login-card { padding: 28px 22px; }
        }
    </style>
</head>
<body>
    <div class="holo-bg" aria-hidden="true">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="holo-grid"></div>
    </div>

    <main class="stage">
        <section class="showcase">
            <div class="brand-pill">🛡️ FiloMerkez · Sigortacı Portalı</div>

            <div class="holo-emblem" aria-hidden="true">
                <div class="holo-ring"></div>
                <div class="holo-ring r2"></div>
                <div class="holo-ring r3"></div>
                <div class="holo-core">🛡️</div>
            </div>

            <h1>
                Sigorta &amp; Poliçe<br>
                <span class="grad-text">Hologram Masası.</span>
            </h1>
            <p>
                Yetkili olduğunuz araçların ruhsat, zorunlu trafik sigortası, kasko ve İMM poliçelerini
                kalan günleriyle canlı takip edin; belgeleri tek tıkla görüntüleyip indirin.
            </p>
            <div class="feature-row">
                <span class="feat-chip">📄 Ruhsat &amp; Poliçe İndir</span>
                <span class="feat-chip">⏳ Otomatik Gün Hatırlatma</span>
                <span class="feat-chip">🔐 İzole Sigortacı Erişimi</span>
            </div>
        </section>

        <section class="login-card">
            <h2 class="card-title">Sigortacı Girişi</h2>
            <p class="card-sub">Size tanımlanan kullanıcı adı veya e-posta ve şifre ile giriş yapın.</p>

            @if($errors->any())
                <div class="err-box">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('insurer.authenticate') }}">
                @csrf
                <div class="field">
                    <label for="username">Kullanıcı Adı veya E-posta</label>
                    <div class="input-wrap">
                        <span class="input-icon">👤</span>
                        <input id="username" name="username" type="text" class="pro-input"
                               value="{{ old('username') }}" placeholder="info@sigorta.com"
                               autocomplete="username" required autofocus>
                    </div>
                </div>

                <div class="field">
                    <label for="password">Şifre</label>
                    <div class="input-wrap">
                        <span class="input-icon">🔑</span>
                        <input id="password" name="password" type="password" class="pro-input"
                               placeholder="••••••••" autocomplete="current-password" required>
                        <button type="button" class="toggle-pw" onclick="const p=document.getElementById('password'); p.type = p.type==='password' ? 'text' : 'password';" title="Şifreyi göster/gizle">👁️</button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Sigortacı Paneline Giriş Yap →</button>
            </form>

            <a class="alt-link" href="{{ route('login') }}">← Diğer giriş seçenekleri</a>
        </section>
    </main>

    <footer class="sig-footer">
        <div class="sig-badge">
            <span>⚡ Yazılım &amp; Tasarım:</span>
            <strong>Sabri DOĞRU</strong>
            <span>· FiloMerkez</span>
        </div>
    </footer>
</body>
</html>
