<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Portalı · {{ $companyName }}</title>
    <style>
        :root {
            --bg: #070b18;
            --bg-soft: #0e162c;
            --card: rgba(17, 25, 48, 0.78);
            --card-border: rgba(148, 163, 184, 0.16);
            --text: #f8fafc;
            --muted: #94a3b8;
            --indigo: #6366f1;
            --cyan: #38bdf8;
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background:
                radial-gradient(circle at 12% 10%, rgba(56, 189, 248, 0.16), transparent 36%),
                radial-gradient(circle at 88% 12%, rgba(99, 102, 241, 0.22), transparent 40%),
                radial-gradient(circle at 50% 90%, rgba(16, 185, 129, 0.10), transparent 45%),
                var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
        }
        .wrap { max-width: 1360px; margin: 0 auto; padding: 24px 20px 64px; }

        /* Topbar */
        .topbar {
            display: flex; align-items: center; justify-content: space-between; gap: 16px;
            flex-wrap: wrap; margin-bottom: 24px;
            padding: 14px 20px; border-radius: 22px;
            background: rgba(15, 23, 42, 0.72); border: 1px solid var(--card-border);
            backdrop-filter: blur(18px);
        }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand-logo {
            width: 42px; height: 42px; border-radius: 14px;
            background: linear-gradient(135deg, #38bdf8, #6366f1);
            display: grid; place-items: center; font-size: 20px;
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.35);
        }
        .brand-title { font-size: 16px; font-weight: 800; letter-spacing: -0.01em; }
        .brand-sub { font-size: 12px; color: var(--muted); }
        .user-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .pill-info {
            padding: 7px 14px; border-radius: 999px; font-size: 12px; font-weight: 700;
            background: rgba(56, 189, 248, 0.12); color: #bae6fd; border: 1px solid rgba(56, 189, 248, 0.25);
        }
        .btn-logout {
            border: 1px solid rgba(244, 63, 94, 0.35); background: rgba(244, 63, 94, 0.12);
            color: #fecdd3; padding: 8px 16px; border-radius: 12px; font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all .2s ease;
        }
        .btn-logout:hover { background: #e11d48; color: #fff; border-color: #e11d48; }

        /* 3D Hero */
        .hero {
            position: relative; overflow: hidden; border-radius: 30px; padding: 34px 32px;
            margin-bottom: 26px;
            background: linear-gradient(135deg, rgba(30, 41, 82, 0.92), rgba(15, 23, 42, 0.96));
            border: 1px solid rgba(125, 211, 252, 0.22);
            box-shadow: 0 28px 60px rgba(2, 6, 23, 0.65);
            display: flex; align-items: center; justify-content: space-between; gap: 24px;
        }
        .hero-text { max-width: 680px; position: relative; z-index: 2; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px; border-radius: 999px; font-size: 11px; font-weight: 800;
            letter-spacing: 0.08em; text-transform: uppercase;
            background: rgba(99, 102, 241, 0.2); color: #c7d2fe; border: 1px solid rgba(129, 140, 248, 0.35);
            margin-bottom: 14px;
        }
        .hero h1 { font-size: clamp(24px, 3vw, 34px); font-weight: 900; letter-spacing: -0.02em; margin-bottom: 8px; }
        .hero p { color: #cbd5e1; font-size: 14px; max-width: 560px; }

        /* 3D Orbit Scene */
        .orbit-scene {
            position: relative; width: 170px; height: 170px; flex-shrink: 0;
            perspective: 900px; display: grid; place-items: center;
        }
        .orbit-ring {
            position: absolute; inset: 8px; border-radius: 42%;
            border: 1.5px solid rgba(56, 189, 248, 0.45);
            transform: rotateX(62deg) rotateZ(-22deg);
            animation: spinRing 12s linear infinite;
        }
        .orbit-ring.ring-2 {
            inset: -6px; border-color: rgba(129, 140, 248, 0.32);
            transform: rotateX(68deg) rotateZ(35deg);
            animation: spinRingReverse 16s linear infinite;
        }
        .shield-3d {
            width: 84px; height: 84px; border-radius: 26px;
            background: linear-gradient(145deg, #38bdf8, #4f46e5 75%);
            border: 1px solid rgba(255, 255, 255, 0.45);
            display: grid; place-items: center; font-size: 38px;
            box-shadow: 0 12px 0 #1e1b4b, 0 26px 40px rgba(7, 11, 24, 0.85);
            animation: heroFloat 4.8s ease-in-out infinite;
        }
        @keyframes heroFloat {
            0%, 100% { transform: translateY(4px) rotateX(14deg) rotateY(-16deg); }
            50% { transform: translateY(-10px) rotateX(4deg) rotateY(12deg); }
        }
        @keyframes spinRing {
            from { transform: rotateX(62deg) rotateZ(0deg); }
            to { transform: rotateX(62deg) rotateZ(360deg); }
        }
        @keyframes spinRingReverse {
            from { transform: rotateX(68deg) rotateZ(360deg); }
            to { transform: rotateX(68deg) rotateZ(0deg); }
        }

        /* 3D KPI Grid */
        .kpi-grid {
            display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px;
            margin-bottom: 24px;
        }
        .kpi-card {
            position: relative; border-radius: 24px; padding: 20px 22px; cursor: pointer;
            background: var(--card); border: 1px solid var(--card-border);
            backdrop-filter: blur(16px); text-align: left; color: var(--text);
            transition: transform .28s cubic-bezier(.22,.61,.36,1), box-shadow .28s ease, border-color .28s ease;
            transform-style: preserve-3d;
        }
        .kpi-card:hover {
            transform: perspective(800px) translateY(-6px) rotateX(4deg);
            box-shadow: 0 22px 40px rgba(2, 6, 23, 0.65);
        }
        .kpi-card.active-filter { border-color: #38bdf8; box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.35), 0 20px 36px rgba(2, 6, 23, 0.6); }
        .kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; }
        .kpi-icon {
            width: 42px; height: 42px; border-radius: 14px; display: grid; place-items: center; font-size: 20px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.2);
        }
        .kpi-num { font-size: 32px; font-weight: 900; letter-spacing: -0.03em; line-height: 1; }
        .kpi-label { font-size: 13px; font-weight: 700; color: #e2e8f0; margin-top: 6px; }
        .kpi-hint { font-size: 11px; color: var(--muted); margin-top: 2px; }
        .tone-rose .kpi-icon { background: rgba(244, 63, 94, 0.18); color: #fda4af; }
        .tone-rose .kpi-num { color: #fb7185; }
        .tone-amber .kpi-icon { background: rgba(245, 158, 11, 0.18); color: #fcd34d; }
        .tone-amber .kpi-num { color: #fbbf24; }
        .tone-sky .kpi-icon { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; }
        .tone-sky .kpi-num { color: #38bdf8; }
        .tone-emerald .kpi-icon { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; }
        .tone-emerald .kpi-num { color: #34d399; }

        /* Alerts Strip */
        .alerts-box {
            border-radius: 24px; padding: 18px 22px; margin-bottom: 24px;
            background: rgba(30, 27, 75, 0.45); border: 1px solid rgba(251, 191, 36, 0.25);
            backdrop-filter: blur(14px);
        }
        .alerts-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; gap: 10px; flex-wrap: wrap; }
        .alerts-title { font-size: 13px; font-weight: 800; color: #fde68a; letter-spacing: 0.02em; }
        .alerts-scroll { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 4px; }
        .alert-chip {
            flex: 0 0 auto; display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border-radius: 16px; cursor: pointer;
            background: rgba(15, 23, 42, 0.85); border: 1px solid rgba(148, 163, 184, 0.2);
            color: var(--text); font-size: 12px; transition: transform .2s ease, border-color .2s ease;
        }
        .alert-chip:hover { transform: translateY(-2px); border-color: #fbbf24; }
        .alert-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
        .dot-expired { background: #f43f5e; box-shadow: 0 0 10px #f43f5e; }
        .dot-week, .dot-today { background: #f59e0b; box-shadow: 0 0 10px #f59e0b; }
        .dot-month { background: #38bdf8; box-shadow: 0 0 10px #38bdf8; }

        /* Filter Bar */
        .toolbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
            margin-bottom: 22px; padding: 16px 20px; border-radius: 22px;
            background: var(--card); border: 1px solid var(--card-border);
        }
        .search-input {
            flex: 1 1 260px; min-width: 220px; padding: 11px 16px; border-radius: 14px;
            border: 1px solid rgba(148, 163, 184, 0.24); background: rgba(7, 11, 24, 0.7);
            color: #fff; font-size: 13px; outline: none;
        }
        .search-input:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.18); }
        .filter-pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .f-pill {
            padding: 8px 14px; border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(15, 23, 42, 0.65); color: #cbd5e1; font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all .2s ease;
        }
        .f-pill:hover { border-color: #7dd3fc; color: #fff; }
        .f-pill.active { background: linear-gradient(135deg, #0284c7, #4f46e5); color: #fff; border-color: transparent; }

        /* Vehicle Cards */
        .vehicle-list { display: grid; gap: 18px; }
        .v-card {
            border-radius: 26px; padding: 22px 24px;
            background: var(--card); border: 1px solid var(--card-border);
            backdrop-filter: blur(16px);
            transition: transform .25s ease, border-color .25s ease, box-shadow .25s ease;
        }
        .v-card:hover { border-color: rgba(125, 211, 252, 0.35); box-shadow: 0 18px 42px rgba(2, 6, 23, 0.55); }
        .v-head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
            padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.12);
        }
        .v-title-wrap { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .plate-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: #f8fafc; color: #0f172a; border-radius: 10px;
            padding: 6px 14px 6px 8px; font-weight: 900; font-size: 16px; letter-spacing: 0.04em;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
        }
        .plate-tr {
            background: #1d4ed8; color: #fff; font-size: 10px; font-weight: 900;
            padding: 3px 5px; border-radius: 5px;
        }
        .v-meta-title { font-size: 15px; font-weight: 800; color: #f1f5f9; }
        .v-meta-sub { font-size: 12px; color: var(--muted); }
        .v-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .copy-chip {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 11px; border-radius: 10px; font-size: 11px; font-weight: 600;
            background: rgba(15, 23, 42, 0.78); border: 1px solid rgba(148, 163, 184, 0.18);
            color: #cbd5e1; cursor: pointer; transition: all .2s ease;
        }
        .copy-chip:hover { border-color: #38bdf8; color: #fff; }

        /* 4 Document Capsules */
        .doc-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .doc-box {
            border-radius: 20px; padding: 15px 16px;
            background: rgba(10, 16, 33, 0.78); border: 1px solid rgba(148, 163, 184, 0.14);
            display: flex; flex-direction: column; justify-content: space-between; gap: 10px;
            transition: transform .22s ease, border-color .22s ease;
        }
        .doc-box:hover { transform: translateY(-3px); border-color: rgba(125, 211, 252, 0.35); }
        .doc-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .doc-name { font-size: 13px; font-weight: 800; color: #f8fafc; }
        .doc-status {
            padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; white-space: nowrap;
        }
        .st-expired { background: rgba(244, 63, 94, 0.18); color: #fda4af; }
        .st-week { background: rgba(245, 158, 11, 0.2); color: #fcd34d; }
        .st-month { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; }
        .st-ok { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; }
        .st-missing { background: rgba(148, 163, 184, 0.15); color: #cbd5e1; }
        .doc-date { font-size: 11px; color: var(--muted); }
        .progress-track { height: 5px; border-radius: 999px; background: rgba(148, 163, 184, 0.15); overflow: hidden; }
        .progress-fill { height: 100%; border-radius: 999px; transition: width .5s ease; }
        .doc-actions { display: flex; gap: 8px; margin-top: 2px; }
        .btn-doc {
            flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            padding: 8px 10px; border-radius: 11px; font-size: 11px; font-weight: 800;
            text-decoration: none; cursor: pointer; border: 1px solid transparent; transition: all .2s ease;
        }
        .btn-view { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.25); }
        .btn-view:hover { background: #0284c7; color: #fff; }
        .btn-dl { background: rgba(99, 102, 241, 0.16); color: #c7d2fe; border-color: rgba(99, 102, 241, 0.28); }
        .btn-dl:hover { background: #4f46e5; color: #fff; }
        .btn-disabled {
            flex: 1; text-align: center; padding: 8px 10px; border-radius: 11px; font-size: 11px; font-weight: 700;
            background: rgba(148, 163, 184, 0.08); color: #64748b;
        }

        /* Modal */
        .modal-backdrop {
            position: fixed; inset: 0; z-index: 999; display: none; align-items: center; justify-content: center;
            padding: 20px; background: rgba(2, 6, 23, 0.82); backdrop-filter: blur(10px);
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            width: 100%; max-width: 1040px; max-height: 92vh; border-radius: 28px; overflow: hidden;
            background: #0f172a; border: 1px solid rgba(125, 211, 252, 0.25);
            box-shadow: 0 32px 80px rgba(0, 0, 0, 0.75);
            display: flex; flex-direction: column;
        }
        .modal-head {
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
            padding: 16px 22px; border-bottom: 1px solid rgba(148, 163, 184, 0.16);
        }
        .modal-body {
            display: grid; grid-template-columns: 300px 1fr; min-height: 520px; overflow: hidden;
        }
        .modal-side {
            padding: 18px; border-right: 1px solid rgba(148, 163, 184, 0.16);
            overflow-y: auto; display: flex; flex-direction: column; gap: 12px;
        }
        .modal-preview { background: #020617; display: grid; place-items: center; overflow: auto; position: relative; }
        .modal-preview iframe { width: 100%; height: 100%; min-height: 520px; border: 0; }
        .modal-preview img { max-width: 100%; max-height: 76vh; object-fit: contain; }
        .info-row {
            padding: 10px 12px; border-radius: 12px; background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(148, 163, 184, 0.14); font-size: 12px;
        }
        .info-row small { display: block; color: var(--muted); font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; }
        .info-row strong { color: #f8fafc; word-break: break-all; }

        @media (max-width: 1080px) {
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .doc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .hero { flex-direction: column; align-items: flex-start; padding: 24px 20px; }
            .orbit-scene { display: none; }
            .kpi-grid { grid-template-columns: 1fr; }
            .doc-grid { grid-template-columns: 1fr; }
            .modal-body { grid-template-columns: 1fr; }
            .modal-side { border-right: 0; border-bottom: 1px solid rgba(148, 163, 184, 0.16); max-height: 220px; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <header class="topbar">
        <div class="brand">
            <div class="brand-logo">🛡️</div>
            <div>
                <div class="brand-title">{{ $companyName }} · Sigortacı Portalı</div>
                <div class="brand-sub">Ruhsat, Trafik Sigortası, Kasko ve İMM Poliçe Merkezi</div>
            </div>
        </div>
        <div class="user-bar">
            <span class="pill-info">👤 {{ $insurer->name }} · 📅 {{ $todayLabel }}</span>
            <form method="POST" action="{{ route('insurer.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Güvenli Çıkış</button>
            </form>
        </div>
    </header>

    <section class="hero">
        <div class="hero-text">
            <div class="hero-badge">✨ Özel Sigorta &amp; Ruhsat Masası</div>
            <h1>Poliçe Takip &amp; Belge Merkezi</h1>
            <p>
                Yetkili olduğunuz <strong>{{ $stats['total'] }} araç</strong> için ruhsat, trafik sigortası, kasko ve İMM poliçelerini
                kalan günleriyle takip edebilir, belgeleri tek tıkla görüntüleyip indirebilirsiniz.
            </p>
        </div>
        <div class="orbit-scene" aria-hidden="true">
            <div class="orbit-ring"></div>
            <div class="orbit-ring ring-2"></div>
            <div class="shield-3d">🛡️</div>
        </div>
    </section>

    <section class="kpi-grid">
        <button type="button" class="kpi-card tone-rose" data-filter="expired" onclick="setFilter('expired', this)">
            <div class="kpi-top"><span class="kpi-icon">🚨</span></div>
            <div class="kpi-num">{{ $stats['expired'] }}</div>
            <div class="kpi-label">Süresi Geçmiş Araç</div>
            <div class="kpi-hint">Acil yenileme bekleyenler</div>
        </button>
        <button type="button" class="kpi-card tone-amber" data-filter="week" onclick="setFilter('week', this)">
            <div class="kpi-top"><span class="kpi-icon">🔥</span></div>
            <div class="kpi-num">{{ $stats['week'] }}</div>
            <div class="kpi-label">7 Gün İçinde Bitecek</div>
            <div class="kpi-hint">Bugün ve bu hafta dolacaklar</div>
        </button>
        <button type="button" class="kpi-card tone-sky" data-filter="month" onclick="setFilter('month', this)">
            <div class="kpi-top"><span class="kpi-icon">📅</span></div>
            <div class="kpi-num">{{ $stats['month'] }}</div>
            <div class="kpi-label">30 Gün İçinde Bitecek</div>
            <div class="kpi-hint">Teklif hazırlanabilecek poliçeler</div>
        </button>
        <button type="button" class="kpi-card tone-emerald" data-filter="healthy" onclick="setFilter('healthy', this)">
            <div class="kpi-top"><span class="kpi-icon">✅</span></div>
            <div class="kpi-num">{{ $stats['healthy'] }}</div>
            <div class="kpi-label">Güncel / Sorunsuz</div>
            <div class="kpi-hint">30 günden fazla süresi olanlar</div>
        </button>
    </section>

    @if(!empty($alerts))
        <section class="alerts-box">
            <div class="alerts-head">
                <div class="alerts-title">⏳ Yaklaşan &amp; Süresi Geçen Hatırlatmalar ({{ count($alerts) }})</div>
                <span style="font-size:11px;color:#cbd5e1;">Araca gitmek için karta tıklayın</span>
            </div>
            <div class="alerts-scroll">
                @foreach(array_slice($alerts, 0, 20) as $alert)
                    <button type="button" class="alert-chip" onclick="focusVehicle('{{ $alert['plate'] }}')">
                        <span class="alert-dot dot-{{ $alert['bucket'] }}"></span>
                        <span><strong>{{ $alert['plate'] }}</strong> · {{ $alert['label'] }}</span>
                        <span style="color:#fde68a;font-weight:800;">{{ $alert['status'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="toolbar">
        <input id="vehicle-search" type="search" class="search-input"
               placeholder="Plaka, marka/model, şase no veya ruhsat sahibi ara..."
               oninput="applyFilters()">
        <div class="filter-pills">
            <button type="button" class="f-pill active" data-pill="all" onclick="setFilter('all')">Tümü ({{ $stats['total'] }})</button>
            <button type="button" class="f-pill" data-pill="expired" onclick="setFilter('expired')">Süresi Geçmiş</button>
            <button type="button" class="f-pill" data-pill="week" onclick="setFilter('week')">0-7 Gün</button>
            <button type="button" class="f-pill" data-pill="month" onclick="setFilter('month')">8-30 Gün</button>
            <button type="button" class="f-pill" data-pill="missing" onclick="setFilter('missing')">Belgesi Eksik ({{ $stats['missing'] }})</button>
        </div>
    </section>

    <section class="vehicle-list" id="vehicle-list">
        @forelse($vehicles as $vehicle)
            @php
                $searchBlob = mb_strtolower(implode(' ', [
                    $vehicle['plate'],
                    $vehicle['brand_model'],
                    $vehicle['chassis_no'] ?? '',
                    $vehicle['license_serial_no'] ?? '',
                    $vehicle['license_owner'] ?? '',
                    $vehicle['owner_tax_or_tc_no'] ?? '',
                ]));
            @endphp
            <article class="v-card"
                     data-plate="{{ $vehicle['plate'] }}"
                     data-bucket="{{ $vehicle['worst_bucket'] }}"
                     data-missing="{{ $vehicle['has_missing'] ? '1' : '0' }}"
                     data-search="{{ $searchBlob }}">
                <div class="v-head">
                    <div class="v-title-wrap">
                        <div class="plate-badge">
                            <span class="plate-tr">TR</span>
                            <span>{{ $vehicle['plate'] }}</span>
                        </div>
                        <div>
                            <div class="v-meta-title">
                                {{ $vehicle['brand_model'] }}
                                @if($vehicle['model_year']) · {{ $vehicle['model_year'] }} @endif
                            </div>
                            <div class="v-meta-sub">
                                {{ $vehicle['active'] ? '🟢 Aktif Araç' : '⚪ Pasif Araç' }}
                                @if($vehicle['license_owner']) · Ruhsat Sahibi: {{ $vehicle['license_owner'] }} @endif
                            </div>
                        </div>
                    </div>

                    <div class="v-chips">
                        @if($vehicle['chassis_no'])
                            <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['chassis_no']) }}', this)">
                                📋 Şase: {{ $vehicle['chassis_no'] }}
                            </button>
                        @endif
                        @if($vehicle['license_serial_no'])
                            <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['license_serial_no']) }}', this)">
                                📄 Seri: {{ $vehicle['license_serial_no'] }}
                            </button>
                        @endif
                        @if($vehicle['owner_tax_or_tc_no'])
                            <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['owner_tax_or_tc_no']) }}', this)">
                                🏢 Vergi/TC: {{ $vehicle['owner_tax_or_tc_no'] }}
                            </button>
                        @endif
                    </div>
                </div>

                <div class="doc-grid">
                    @foreach($vehicle['cards'] as $card)
                        @php
                            $firstFile = collect($card['files'])->firstWhere('has_file', true);
                            $isRuhsat = $card['label'] === 'Ruhsat';
                            $bucket = $card['bucket'];
                            $statusClass = match (true) {
                                $bucket === 'expired' => 'st-expired',
                                in_array($bucket, ['today', 'week'], true) => 'st-week',
                                $bucket === 'month' => 'st-month',
                                $isRuhsat && $firstFile => 'st-ok',
                                $card['days'] !== null && $card['days'] > 30 => 'st-ok',
                                default => 'st-missing',
                            };
                            $barColor = match ($statusClass) {
                                'st-expired' => '#f43f5e',
                                'st-week' => '#f59e0b',
                                'st-month' => '#38bdf8',
                                'st-ok' => '#10b981',
                                default => '#475569',
                            };
                            $barWidth = match (true) {
                                $isRuhsat && $firstFile => 100,
                                $card['days'] === null => 12,
                                $card['days'] <= 0 => 100,
                                $card['days'] >= 365 => 100,
                                default => max(14, min(100, (int) round(($card['days'] / 365) * 100))),
                            };
                        @endphp
                        <div class="doc-box">
                            <div>
                                <div class="doc-top">
                                    <span class="doc-name">{{ $card['label'] }}</span>
                                    <span class="doc-status {{ $statusClass }}">{{ $card['status'] }}</span>
                                </div>
                                <div class="doc-date" style="margin-top:6px;">
                                    @if($card['end'])
                                        Bitiş: <strong>{{ $card['end'] }}</strong>
                                    @elseif($isRuhsat)
                                        {{ $firstFile ? 'Belge hazır' : 'Dosya yüklenmemiş' }}
                                    @else
                                        Bitiş tarihi yok
                                    @endif
                                    @if($card['renewal'])
                                        · <span style="color:#6ee7b7;">{{ $card['renewal'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="progress-track">
                                <div class="progress-fill" style="width:{{ $barWidth }}%;background:{{ $barColor }};"></div>
                            </div>

                            <div class="doc-actions">
                                @if($firstFile)
                                    <button type="button" class="btn-doc btn-view"
                                            onclick='openDocModal(@json($vehicle), @json($card))'>
                                        👁️ Görüntüle
                                    </button>
                                    <a class="btn-doc btn-dl"
                                       href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $firstFile['id'], 'download' => 1]) }}">
                                        ⬇️ İndir
                                    </a>
                                @else
                                    <span class="btn-disabled">Dosya yüklenmemiş</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @empty
            <div class="v-card" style="text-align:center;padding:48px 20px;color:var(--muted);">
                Bu hesap için tanımlı araç bulunamadı.
            </div>
        @endforelse
    </section>
</div>

<!-- Belge Önizleme Modalı -->
<div class="modal-backdrop" id="doc-modal" onclick="if(event.target===this) closeDocModal()">
    <div class="modal-card">
        <div class="modal-head">
            <div>
                <div id="m-title" style="font-size:16px;font-weight:900;">Belge Önizleme</div>
                <div id="m-sub" style="font-size:12px;color:var(--muted);"></div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <a id="m-download" href="#" class="btn-doc btn-dl" style="padding:8px 14px;">⬇️ İndir</a>
                <button type="button" onclick="closeDocModal()" class="btn-logout">Kapat ✕</button>
            </div>
        </div>
        <div class="modal-body">
            <aside class="modal-side">
                <div id="m-files" style="display:flex;flex-direction:column;gap:6px;"></div>
                <div id="m-vehicle-info" style="display:flex;flex-direction:column;gap:8px;"></div>
            </aside>
            <div class="modal-preview" id="m-preview">
                <span style="color:var(--muted);font-size:13px;">Belge yükleniyor...</span>
            </div>
        </div>
    </div>
</div>

<script>
    let activeFilter = 'all';

    function setFilter(filter) {
        activeFilter = filter;
        document.querySelectorAll('.f-pill').forEach(el => {
            el.classList.toggle('active', el.dataset.pill === filter);
        });
        document.querySelectorAll('.kpi-card').forEach(el => {
            el.classList.toggle('active-filter', el.dataset.filter === filter);
        });
        applyFilters();
    }

    function focusVehicle(plate) {
        setFilter('all');
        const input = document.getElementById('vehicle-search');
        input.value = plate;
        applyFilters();
    }

    function applyFilters() {
        const q = (document.getElementById('vehicle-search').value || '').trim().toLowerCase();
        document.querySelectorAll('.v-card[data-plate]').forEach(card => {
            const matchSearch = !q || (card.dataset.search || '').includes(q);
            const bucket = card.dataset.bucket;
            const missing = card.dataset.missing === '1';
            let matchFilter = true;
            if (activeFilter === 'expired') matchFilter = bucket === 'expired';
            else if (activeFilter === 'week') matchFilter = bucket === 'week';
            else if (activeFilter === 'month') matchFilter = bucket === 'month';
            else if (activeFilter === 'healthy') matchFilter = bucket === 'healthy';
            else if (activeFilter === 'missing') matchFilter = missing;
            card.style.display = (matchSearch && matchFilter) ? '' : 'none';
        });
    }

    function copyText(text, btn) {
        navigator.clipboard?.writeText(text);
        const orig = btn.textContent;
        btn.textContent = '✓ Kopyalandı';
        setTimeout(() => { btn.textContent = orig; }, 1400);
    }

    function openDocModal(vehicle, card) {
        const files = (card.files || []).filter(f => f.has_file);
        if (!files.length) return;

        document.getElementById('m-title').textContent = vehicle.plate + ' · ' + card.label;
        document.getElementById('m-sub').textContent = (vehicle.brand_model || '') + (card.end ? ' · Bitiş: ' + card.end : '');

        const infoBox = document.getElementById('m-vehicle-info');
        const rows = [
            ['Plaka', vehicle.plate],
            ['Marka / Model', (vehicle.brand_model || '-') + (vehicle.model_year ? ' (' + vehicle.model_year + ')' : '')],
            ['Ruhsat Sahibi', vehicle.license_owner || '-'],
            ['Vergi / T.C. No', vehicle.owner_tax_or_tc_no || '-'],
            ['Şase No', vehicle.chassis_no || '-'],
            ['Ruhsat Seri No', vehicle.license_serial_no || '-'],
        ];
        infoBox.innerHTML = rows.map(([k, v]) =>
            `<div class="info-row"><small>${k}</small><strong>${escapeHtml(String(v))}</strong></div>`
        ).join('');

        const filesBox = document.getElementById('m-files');
        filesBox.innerHTML = '<div style="font-size:11px;font-weight:800;color:#94a3b8;text-transform:uppercase;">Kayıtlı Dosyalar</div>';
        files.forEach((f, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'f-pill' + (idx === 0 ? ' active' : '');
            btn.style.textAlign = 'left';
            btn.textContent = `${f.period}${f.end ? ' · ' + f.end : ''}`;
            btn.onclick = () => {
                filesBox.querySelectorAll('button').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                loadPreview(vehicle.id, f.id);
            };
            filesBox.appendChild(btn);
        });

        loadPreview(vehicle.id, files[0].id);
        document.getElementById('doc-modal').classList.add('open');
    }

    function loadPreview(vehicleId, docId) {
        const baseUrl = "{{ url('/sigortaci/arac') }}/" + vehicleId + "/belge/" + docId;
        document.getElementById('m-download').href = baseUrl + '?download=1';
        const preview = document.getElementById('m-preview');
        preview.innerHTML = `<iframe src="${baseUrl}" title="Belge Önizleme"></iframe>`;
    }

    function closeDocModal() {
        document.getElementById('doc-modal').classList.remove('open');
        document.getElementById('m-preview').innerHTML = '';
    }

    function escapeHtml(str) {
        return str.replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }
</script>
</body>
</html>
