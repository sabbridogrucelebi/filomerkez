<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Portalı · {{ $companyName }}</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --sidebar: #0b1224;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #0f172a;
            --muted: #64748b;
            --indigo: #4f46e5;
            --sky: #0284c7;
            --emerald: #059669;
            --amber: #d97706;
            --rose: #e11d48;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
        }

        /* Layout: Midnight Sidebar + Crisp White Workspace */
        .app-shell { display: flex; min-height: 100vh; }
        .sidebar {
            width: 270px; flex-shrink: 0;
            background: linear-gradient(180deg, #0b1224 0%, #111b36 100%);
            color: #f8fafc;
            padding: 24px 18px;
            display: flex; flex-direction: column; justify-content: space-between;
            position: sticky; top: 0; height: 100vh;
            border-right: 1px solid rgba(255, 255, 255, 0.06);
        }
        .sb-brand { display: flex; align-items: center; gap: 12px; padding: 4px 8px 22px; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .sb-logo {
            width: 42px; height: 42px; border-radius: 14px;
            background: linear-gradient(135deg, #38bdf8, #6366f1);
            display: grid; place-items: center; font-size: 20px;
            box-shadow: 0 10px 24px rgba(56, 189, 248, 0.30);
        }
        .sb-title { font-size: 16px; font-weight: 900; letter-spacing: -0.02em; }
        .sb-sub { font-size: 11px; color: #94a3b8; font-weight: 600; }

        .sb-nav { margin-top: 22px; display: flex; flex-direction: column; gap: 6px; }
        .sb-label { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: #64748b; padding: 0 12px 6px; }
        .nav-btn {
            display: flex; align-items: center; justify-content: space-between; width: 100%;
            padding: 11px 14px; border-radius: 14px; border: 0; background: transparent;
            color: #cbd5e1; font-size: 13px; font-weight: 700; cursor: pointer; text-align: left;
            transition: all .18s ease;
        }
        .nav-btn:hover { background: rgba(255, 255, 255, 0.06); color: #fff; }
        .nav-btn.active {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.22), rgba(99, 102, 241, 0.28));
            color: #fff; box-shadow: inset 0 0 0 1px rgba(125, 211, 252, 0.28);
        }
        .nav-count {
            font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px;
            background: rgba(255, 255, 255, 0.10); color: #e2e8f0;
        }

        .sb-footer { display: flex; flex-direction: column; gap: 12px; padding-top: 16px; border-top: 1px solid rgba(255,255,255,0.08); }
        .sb-user {
            padding: 12px 14px; border-radius: 16px; background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .sb-user-name { font-size: 13px; font-weight: 800; color: #fff; }
        .sb-user-meta { font-size: 11px; color: #94a3b8; margin-top: 2px; }
        .btn-logout {
            width: 100%; padding: 10px 14px; border-radius: 12px; border: 1px solid rgba(244, 63, 94, 0.35);
            background: rgba(244, 63, 94, 0.14); color: #fecdd3; font-size: 12px; font-weight: 800;
            cursor: pointer; transition: all .2s ease;
        }
        .btn-logout:hover { background: #e11d48; color: #fff; border-color: #e11d48; }
        .sb-sig { text-align: center; font-size: 11px; color: #64748b; }
        .sb-sig strong { color: #38bdf8; }

        /* Main Workspace */
        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .topbar {
            background: rgba(255, 255, 255, 0.88); backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border);
            padding: 16px 32px;
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
            position: sticky; top: 0; z-index: 30;
        }
        .page-title { font-size: 20px; font-weight: 900; color: var(--text); letter-spacing: -0.02em; }
        .page-sub { font-size: 12px; color: var(--muted); font-weight: 600; }
        .top-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .date-chip {
            padding: 8px 14px; border-radius: 12px; background: #f8fafc; border: 1px solid var(--border);
            font-size: 12px; font-weight: 700; color: #334155;
        }

        .content { padding: 26px 32px 48px; max-width: 1380px; width: 100%; margin: 0 auto; }

        /* Premium 3D Gradient Hero */
        .hero {
            position: relative; overflow: hidden; border-radius: 26px; padding: 30px 34px; margin-bottom: 24px;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 55%, #0c4a6e 100%);
            color: #fff; box-shadow: 0 22px 45px rgba(15, 23, 42, 0.18);
            display: grid; grid-template-columns: 1.4fr 0.8fr; gap: 24px; align-items: center;
        }
        .hero-pill {
            display: inline-flex; align-items: center; gap: 8px; padding: 5px 13px; border-radius: 999px;
            background: rgba(56, 189, 248, 0.18); border: 1px solid rgba(125, 211, 252, 0.35);
            font-size: 11px; font-weight: 800; letter-spacing: 0.06em; text-transform: uppercase; color: #bae6fd;
            margin-bottom: 12px;
        }
        .hero h1 { font-size: clamp(22px, 2.6vw, 32px); font-weight: 900; letter-spacing: -0.02em; margin-bottom: 8px; }
        .hero p { font-size: 14px; color: #cbd5e1; max-width: 580px; }

        .hero-visual { perspective: 900px; display: flex; justify-content: flex-end; }
        .hero-3d-card {
            width: 260px; padding: 20px; border-radius: 22px;
            background: rgba(255, 255, 255, 0.10); border: 1px solid rgba(255, 255, 255, 0.24);
            backdrop-filter: blur(16px);
            box-shadow: 0 24px 48px rgba(0, 0, 0, 0.35);
            transform: rotateY(-12deg) rotateX(6deg);
            animation: cardFloat 5s ease-in-out infinite;
        }
        @keyframes cardFloat {
            0%, 100% { transform: rotateY(-12deg) rotateX(6deg) translateY(0); }
            50% { transform: rotateY(-6deg) rotateX(3deg) translateY(-8px); }
        }
        .score-bar { height: 8px; border-radius: 999px; background: rgba(255,255,255,0.16); overflow: hidden; margin-top: 12px; }
        .score-fill { height: 100%; border-radius: 999px; background: linear-gradient(90deg, #34d399, #38bdf8); }

        /* 4 Elevated White 3D KPI Cards */
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
        .kpi-card {
            position: relative; background: var(--card); border: 1px solid var(--border);
            border-radius: 22px; padding: 20px 22px; text-align: left; cursor: pointer;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
            transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
        }
        .kpi-card:hover { transform: perspective(800px) translateY(-5px) rotateX(3deg); box-shadow: 0 18px 34px rgba(15, 23, 42, 0.09); }
        .kpi-card.active-filter { border-color: var(--indigo); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14), 0 14px 28px rgba(79, 70, 229, 0.12); }
        .kpi-top { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; }
        .kpi-icon {
            width: 46px; height: 46px; border-radius: 15px; display: grid; place-items: center; font-size: 21px;
            box-shadow: 0 8px 16px rgba(15, 23, 42, 0.08);
        }
        .kpi-tag { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; padding: 4px 10px; border-radius: 999px; }
        .kpi-num { font-size: 32px; font-weight: 900; letter-spacing: -0.03em; line-height: 1; }
        .kpi-lbl { font-size: 13px; font-weight: 800; color: var(--text); margin-top: 6px; }
        .kpi-sub { font-size: 11px; color: var(--muted); margin-top: 2px; }

        .k-rose .kpi-icon { background: #ffe4e6; color: #e11d48; }
        .k-rose .kpi-tag { background: #fff1f2; color: #e11d48; }
        .k-rose .kpi-num { color: #e11d48; }

        .k-amber .kpi-icon { background: #fef3c7; color: #d97706; }
        .k-amber .kpi-tag { background: #fffbeb; color: #d97706; }
        .k-amber .kpi-num { color: #d97706; }

        .k-sky .kpi-icon { background: #e0f2fe; color: #0284c7; }
        .k-sky .kpi-tag { background: #f0f9ff; color: #0284c7; }
        .k-sky .kpi-num { color: #0284c7; }

        .k-emerald .kpi-icon { background: #d1fae5; color: #059669; }
        .k-emerald .kpi-tag { background: #ecfdf5; color: #059669; }
        .k-emerald .kpi-num { color: #059669; }

        /* Urgent Reminders Panel */
        .alerts-card {
            background: var(--card); border: 1px solid #fde68a; border-radius: 22px;
            padding: 18px 22px; margin-bottom: 24px;
            box-shadow: 0 4px 16px rgba(217, 119, 6, 0.06);
        }
        .alerts-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px; flex-wrap: wrap; gap: 8px; }
        .alerts-title { font-size: 14px; font-weight: 900; color: #92400e; display: flex; align-items: center; gap: 8px; }
        .alerts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(245px, 1fr)); gap: 10px; }
        .alert-btn {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 10px 14px; border-radius: 14px; border: 1px solid #e2e8f0; background: #f8fafc;
            cursor: pointer; text-align: left; transition: all .18s ease;
        }
        .alert-btn:hover { background: #fff; border-color: #f59e0b; transform: translateY(-2px); box-shadow: 0 8px 18px rgba(15,23,42,0.06); }
        .dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
        .dot-expired { background: #e11d48; }
        .dot-week, .dot-today { background: #d97706; }
        .dot-month { background: #0284c7; }

        /* Toolbar */
        .toolbar {
            background: var(--card); border: 1px solid var(--border); border-radius: 20px;
            padding: 14px 18px; margin-bottom: 20px;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
        }
        .search-box { position: relative; flex: 1 1 280px; min-width: 220px; }
        .search-box span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); }
        .search-input {
            width: 100%; height: 42px; padding: 8px 14px 8px 40px; border-radius: 12px;
            border: 1px solid #cbd5e1; background: #f8fafc; color: var(--text);
            font-size: 13px; font-weight: 600; outline: none;
        }
        .search-input:focus { background: #fff; border-color: var(--indigo); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12); }
        .pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .pill {
            padding: 8px 14px; border-radius: 11px; border: 1px solid #e2e8f0; background: #f8fafc;
            color: #475569; font-size: 12px; font-weight: 700; cursor: pointer; transition: all .18s ease;
        }
        .pill:hover { border-color: #94a3b8; color: var(--text); }
        .pill.active { background: #0f172a; color: #fff; border-color: #0f172a; }

        /* Vehicle Cards */
        .vehicle-list { display: grid; gap: 16px; }
        .v-card {
            background: var(--card); border: 1px solid var(--border); border-radius: 24px;
            padding: 20px 24px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        .v-card:hover { transform: translateY(-2px); border-color: #cbd5e1; box-shadow: 0 16px 32px rgba(15, 23, 42, 0.07); }
        .v-head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
            padding-bottom: 14px; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9;
        }
        .v-left { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .plate {
            display: inline-flex; align-items: center; gap: 8px; background: #ffffff; color: #0f172a;
            border: 2px solid #0f172a; border-radius: 10px; padding: 4px 12px 4px 6px;
            font-weight: 900; font-size: 15px; letter-spacing: 0.04em;
        }
        .plate-tr { background: #1d4ed8; color: #fff; font-size: 10px; font-weight: 900; padding: 3px 5px; border-radius: 4px; }
        .v-model { font-size: 15px; font-weight: 800; color: var(--text); }
        .v-owner { font-size: 12px; color: var(--muted); }
        .v-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .copy-chip {
            padding: 6px 11px; border-radius: 10px; font-size: 11px; font-weight: 700;
            background: #f8fafc; border: 1px solid #e2e8f0; color: #334155; cursor: pointer;
            transition: all .18s ease;
        }
        .copy-chip:hover { background: #eef2ff; border-color: #a5b4fc; color: #3730a3; }

        /* 4 Crisp Document Tiles */
        .doc-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .doc-tile {
            border-radius: 18px; padding: 15px; background: #f8fafc; border: 1px solid #e2e8f0;
            display: flex; flex-direction: column; justify-content: space-between; gap: 12px;
            transition: all .18s ease;
        }
        .doc-tile:hover { background: #fff; border-color: #cbd5e1; box-shadow: 0 10px 22px rgba(15, 23, 42, 0.05); }
        .doc-top { display: flex; align-items: center; gap: 12px; }
        .ring-wrap { position: relative; width: 46px; height: 46px; flex-shrink: 0; display: grid; place-items: center; }
        .ring-wrap svg { transform: rotate(-90deg); width: 46px; height: 46px; }
        .ring-val { position: absolute; font-size: 11px; font-weight: 900; }
        .doc-name { font-size: 13px; font-weight: 800; color: var(--text); }
        .doc-status { font-size: 11px; font-weight: 800; margin-top: 1px; }
        .doc-end { font-size: 11px; color: var(--muted); }
        .doc-btns { display: flex; gap: 8px; }
        .btn-doc {
            flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            padding: 8px 10px; border-radius: 10px; font-size: 11px; font-weight: 800;
            text-decoration: none; cursor: pointer; border: 0; transition: all .18s ease;
        }
        .btn-view { background: #e0f2fe; color: #0369a1; }
        .btn-view:hover { background: #0284c7; color: #fff; }
        .btn-dl { background: #eef2ff; color: #4338ca; }
        .btn-dl:hover { background: #4f46e5; color: #fff; }
        .btn-none {
            width: 100%; text-align: center; padding: 8px 10px; border-radius: 10px;
            font-size: 11px; font-weight: 700; background: #e2e8f0; color: #64748b;
        }

        /* Compact Table */
        .table-wrap {
            display: none; overflow-x: auto; border-radius: 22px; background: var(--card);
            border: 1px solid var(--border); box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
        }
        .table-wrap.active { display: block; }
        .vehicle-list.hidden { display: none; }
        table.pro-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; }
        table.pro-table th { padding: 14px 16px; background: #f8fafc; color: #475569; font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; border-bottom: 1px solid var(--border); }
        table.pro-table td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        table.pro-table tr:hover td { background: #f8fafc; }

        /* Modal */
        .modal-backdrop {
            position: fixed; inset: 0; z-index: 999; display: none; align-items: center; justify-content: center;
            padding: 20px; background: rgba(15, 23, 42, 0.72); backdrop-filter: blur(8px);
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            width: 100%; max-width: 1060px; max-height: 92vh; border-radius: 26px; overflow: hidden;
            background: #ffffff; box-shadow: 0 34px 85px rgba(15, 23, 42, 0.45);
            display: flex; flex-direction: column;
        }
        .modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 22px; border-bottom: 1px solid var(--border); }
        .modal-body { display: grid; grid-template-columns: 300px 1fr; min-height: 540px; overflow: hidden; }
        .modal-side { padding: 18px; border-right: 1px solid var(--border); background: #f8fafc; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; }
        .modal-preview { background: #0f172a; display: grid; place-items: center; overflow: auto; }
        .modal-preview iframe { width: 100%; height: 100%; min-height: 540px; border: 0; }
        .info-row { padding: 10px 12px; border-radius: 12px; background: #fff; border: 1px solid var(--border); font-size: 12px; }
        .info-row small { display: block; color: var(--muted); font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; }
        .info-row strong { color: var(--text); word-break: break-all; }

        @media (max-width: 1120px) {
            .sidebar { display: none; }
            .hero { grid-template-columns: 1fr; }
            .hero-visual { display: none; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .doc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .content { padding: 18px 16px 40px; }
            .topbar { padding: 14px 16px; }
            .kpi-grid, .doc-grid { grid-template-columns: 1fr; }
            .modal-body { grid-template-columns: 1fr; }
            .modal-side { border-right: 0; border-bottom: 1px solid var(--border); max-height: 220px; }
        }
    </style>
</head>
<body>
@php
    $sortedVehicles = collect($vehicles)->sortBy(function ($v) {
        $rank = match ($v['worst_bucket']) { 'expired' => 1, 'week' => 2, 'month' => 3, default => 4 };
        $activeRank = $v['active'] ? 0 : 10;
        return [$activeRank + $rank, $v['plate']];
    })->values()->all();
    $healthPct = $stats['total'] > 0 ? (int) round((($stats['total'] - $stats['expired'] - $stats['week']) / $stats['total']) * 100) : 100;
@endphp

<div class="app-shell">
    <aside class="sidebar">
        <div>
            <div class="sb-brand">
                <div class="sb-logo">🛡️</div>
                <div>
                    <div class="sb-title">FiloMERKEZ</div>
                    <div class="sb-sub">Sigortacı Portalı</div>
                </div>
            </div>

            <div class="sb-nav">
                <div class="sb-label">Poliçe Menüsü</div>
                <button type="button" class="nav-btn active" data-nav="all" onclick="setFilter('all', this)">
                    <span>📊 Tüm Araçlar</span>
                    <span class="nav-count">{{ $stats['total'] }}</span>
                </button>
                <button type="button" class="nav-btn" data-nav="expired" onclick="setFilter('expired', this)">
                    <span>🚨 Süresi Geçmiş</span>
                    <span class="nav-count">{{ $stats['expired'] }}</span>
                </button>
                <button type="button" class="nav-btn" data-nav="week" onclick="setFilter('week', this)">
                    <span>🔥 0-7 Gün Kalanlar</span>
                    <span class="nav-count">{{ $stats['week'] }}</span>
                </button>
                <button type="button" class="nav-btn" data-nav="month" onclick="setFilter('month', this)">
                    <span>📅 8-30 Gün Kalanlar</span>
                    <span class="nav-count">{{ $stats['month'] }}</span>
                </button>
                <button type="button" class="nav-btn" data-nav="missing" onclick="setFilter('missing', this)">
                    <span>📂 Belgesi Eksikler</span>
                    <span class="nav-count">{{ $stats['missing'] }}</span>
                </button>
            </div>
        </div>

        <div class="sb-footer">
            <div class="sb-user">
                <div class="sb-user-name">{{ $insurer->name }}</div>
                <div class="sb-user-meta">{{ $companyName }} · {{ $todayLabel }}</div>
            </div>
            <form method="POST" action="{{ route('insurer.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Güvenli Çıkış</button>
            </form>
            <div class="sb-sig">Yazılım &amp; Tasarım: <strong>Sabri DOĞRU</strong></div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <div class="page-title">{{ $companyName }} · Sigorta &amp; Ruhsat Merkezi</div>
                <div class="page-sub">Yalnızca ruhsat, trafik sigortası, kasko ve İMM poliçe bilgileri görüntülenir</div>
            </div>
            <div class="top-actions">
                <span class="date-chip">📅 {{ $todayLabel }}</span>
                <span class="date-chip">👤 {{ $insurer->name }}</span>
            </div>
        </header>

        <div class="content">
            <section class="hero">
                <div>
                    <div class="hero-pill">✨ Özel Sigorta &amp; Poliçe Portalı</div>
                    <h1>Poliçe Yenileme &amp; Ruhsat Masası</h1>
                    <p>
                        Yetkili olduğunuz <strong>{{ $stats['total'] }} araç</strong> aciliyet sırasına göre listelenir.
                        Süresi yaklaşan veya geçen poliçeleri üstten takip edip tek tıkla belge görüntüleyebilir ve indirebilirsiniz.
                    </p>
                </div>
                <div class="hero-visual">
                    <div class="hero-3d-card">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-size:11px;font-weight:800;color:#bae6fd;text-transform:uppercase;">Filo Güncellik Skoru</span>
                            <span style="font-size:20px;">🛡️</span>
                        </div>
                        <div style="font-size:34px;font-weight:900;margin-top:6px;">%{{ $healthPct }}</div>
                        <div style="font-size:12px;color:#cbd5e1;">{{ $stats['total'] - $stats['expired'] }} araç aktif güvence altında</div>
                        <div class="score-bar"><div class="score-fill" style="width:{{ $healthPct }}%;"></div></div>
                    </div>
                </div>
            </section>

            <section class="kpi-grid">
                <button type="button" class="kpi-card k-rose" data-filter="expired" onclick="setFilter('expired')">
                    <div class="kpi-top"><span class="kpi-icon">🚨</span><span class="kpi-tag">Acil</span></div>
                    <div class="kpi-num">{{ $stats['expired'] }}</div>
                    <div class="kpi-lbl">Süresi Geçmiş Araç</div>
                    <div class="kpi-sub">Hemen yenileme gerekenler</div>
                </button>
                <button type="button" class="kpi-card k-amber" data-filter="week" onclick="setFilter('week')">
                    <div class="kpi-top"><span class="kpi-icon">🔥</span><span class="kpi-tag">0-7 Gün</span></div>
                    <div class="kpi-num">{{ $stats['week'] }}</div>
                    <div class="kpi-lbl">Bu Hafta Bitecek</div>
                    <div class="kpi-sub">Bugün ve 7 gün içindekiler</div>
                </button>
                <button type="button" class="kpi-card k-sky" data-filter="month" onclick="setFilter('month')">
                    <div class="kpi-top"><span class="kpi-icon">📅</span><span class="kpi-tag">8-30 Gün</span></div>
                    <div class="kpi-num">{{ $stats['month'] }}</div>
                    <div class="kpi-lbl">30 Gün İçinde Bitecek</div>
                    <div class="kpi-sub">Teklif hazırlanabilecekler</div>
                </button>
                <button type="button" class="kpi-card k-emerald" data-filter="healthy" onclick="setFilter('healthy')">
                    <div class="kpi-top"><span class="kpi-icon">✅</span><span class="kpi-tag">Güncel</span></div>
                    <div class="kpi-num">{{ $stats['healthy'] }}</div>
                    <div class="kpi-lbl">Güncel / Sorunsuz</div>
                    <div class="kpi-sub">30 günden fazla süresi var</div>
                </button>
            </section>

            @if(!empty($alerts))
                <section class="alerts-card">
                    <div class="alerts-head">
                        <div class="alerts-title">⏳ Yaklaşan &amp; Süresi Geçen Hatırlatmalar ({{ count($alerts) }})</div>
                        <span style="font-size:11px;color:#64748b;">Araca gitmek için tıklayın</span>
                    </div>
                    <div class="alerts-grid">
                        @foreach(array_slice($alerts, 0, 8) as $alert)
                            <button type="button" class="alert-btn" onclick="focusVehicle('{{ $alert['plate'] }}')">
                                <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                    <span class="dot dot-{{ $alert['bucket'] }}"></span>
                                    <div>
                                        <div style="font-weight:900;font-size:13px;color:#0f172a;">{{ $alert['plate'] }}</div>
                                        <div style="font-size:11px;color:#64748b;">{{ $alert['label'] }}@if(!empty($alert['end'])) · {{ $alert['end'] }}@endif</div>
                                    </div>
                                </div>
                                <span style="font-size:11px;font-weight:900;color:#b45309;white-space:nowrap;">{{ $alert['status'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="toolbar">
                <div class="search-box">
                    <span>🔍</span>
                    <input id="vehicle-search" type="search" class="search-input"
                           placeholder="Plaka, marka/model, şase no veya ruhsat sahibi ara..."
                           oninput="applyFilters()">
                </div>
                <div class="pills">
                    <button type="button" class="pill active" data-pill="all" onclick="setFilter('all')">Tümü ({{ $stats['total'] }})</button>
                    <button type="button" class="pill" data-pill="expired" onclick="setFilter('expired')">Süresi Geçmiş</button>
                    <button type="button" class="pill" data-pill="week" onclick="setFilter('week')">0-7 Gün</button>
                    <button type="button" class="pill" data-pill="month" onclick="setFilter('month')">8-30 Gün</button>
                    <button type="button" class="pill" data-pill="missing" onclick="setFilter('missing')">Belgesi Eksik</button>
                    <button type="button" class="pill" id="view-toggle" onclick="toggleView()">📋 Tablo Görünümü</button>
                </div>
            </section>

            <section class="vehicle-list" id="vehicle-list">
                @forelse($sortedVehicles as $vehicle)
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
                            <div class="v-left">
                                <div class="plate"><span class="plate-tr">TR</span><span>{{ $vehicle['plate'] }}</span></div>
                                <div>
                                    <div class="v-model">{{ $vehicle['brand_model'] }}@if($vehicle['model_year']) · {{ $vehicle['model_year'] }}@endif</div>
                                    <div class="v-owner">
                                        {{ $vehicle['active'] ? '🟢 Aktif Araç' : '⚪ Pasif Araç' }}
                                        @if($vehicle['license_owner']) · {{ $vehicle['license_owner'] }} @endif
                                    </div>
                                </div>
                            </div>
                            <div class="v-chips">
                                @if($vehicle['chassis_no'])
                                    <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['chassis_no']) }}', this)">📋 Şase: {{ $vehicle['chassis_no'] }}</button>
                                @endif
                                @if($vehicle['license_serial_no'])
                                    <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['license_serial_no']) }}', this)">📄 Seri: {{ $vehicle['license_serial_no'] }}</button>
                                @endif
                                @if($vehicle['owner_tax_or_tc_no'])
                                    <button type="button" class="copy-chip" onclick="copyText('{{ e($vehicle['owner_tax_or_tc_no']) }}', this)">🏢 Vergi/TC: {{ $vehicle['owner_tax_or_tc_no'] }}</button>
                                @endif
                            </div>
                        </div>

                        <div class="doc-grid">
                            @foreach($vehicle['cards'] as $card)
                                @php
                                    $firstFile = collect($card['files'])->firstWhere('has_file', true);
                                    $isRuhsat = $card['label'] === 'Ruhsat';
                                    $bucket = $card['bucket'];
                                    $tone = match (true) {
                                        $bucket === 'expired' => '#e11d48',
                                        in_array($bucket, ['today', 'week'], true) => '#d97706',
                                        $bucket === 'month' => '#0284c7',
                                        $isRuhsat && $firstFile => '#059669',
                                        $card['days'] !== null && $card['days'] > 30 => '#059669',
                                        default => '#64748b',
                                    };
                                    $pct = match (true) {
                                        $isRuhsat && $firstFile => 100,
                                        $card['days'] === null => 15,
                                        $card['days'] <= 0 => 100,
                                        $card['days'] >= 365 => 100,
                                        default => max(12, min(100, (int) round(($card['days'] / 365) * 100))),
                                    };
                                    $dashOffset = round(113 - (113 * $pct / 100), 1);
                                    $ringLabel = $isRuhsat ? ($firstFile ? '✓' : '!') : ($card['days'] === null ? '—' : ($card['days'] < 0 ? '!' : $card['days']));
                                @endphp
                                <div class="doc-tile">
                                    <div class="doc-top">
                                        <div class="ring-wrap">
                                            <svg viewBox="0 0 42 42">
                                                <circle cx="21" cy="21" r="18" fill="none" stroke="#e2e8f0" stroke-width="4"/>
                                                <circle cx="21" cy="21" r="18" fill="none" stroke="{{ $tone }}" stroke-width="4"
                                                        stroke-dasharray="113" stroke-dashoffset="{{ $dashOffset }}" stroke-linecap="round"/>
                                            </svg>
                                            <span class="ring-val" style="color:{{ $tone }};">{{ $ringLabel }}</span>
                                        </div>
                                        <div style="min-width:0;">
                                            <div class="doc-name">{{ $card['label'] }}</div>
                                            <div class="doc-status" style="color:{{ $tone }};">{{ $card['status'] }}</div>
                                            <div class="doc-end">
                                                @if($card['end']) Bitiş: {{ $card['end'] }} @elseif($isRuhsat) {{ $firstFile ? 'Belge hazır' : 'Dosya yok' }} @else Tarih yok @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="doc-btns">
                                        @if($firstFile)
                                            <button type="button" class="btn-doc btn-view" onclick='openDocModal(@json($vehicle), @json($card))'>👁️ Görüntüle</button>
                                            <a class="btn-doc btn-dl" href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $firstFile['id'], 'download' => 1]) }}">⬇️ İndir</a>
                                        @else
                                            <span class="btn-none">Dosya yüklenmemiş</span>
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

            <section class="table-wrap" id="table-wrap">
                <table class="pro-table">
                    <thead>
                        <tr>
                            <th>Plaka</th>
                            <th>Araç / Sahip</th>
                            <th>Ruhsat</th>
                            <th>Trafik Sigortası</th>
                            <th>Kasko</th>
                            <th>İMM Poliçesi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sortedVehicles as $vehicle)
                            @php
                                $searchBlob = mb_strtolower(implode(' ', [
                                    $vehicle['plate'], $vehicle['brand_model'], $vehicle['chassis_no'] ?? '', $vehicle['license_owner'] ?? '',
                                ]));
                            @endphp
                            <tr class="v-row" data-plate="{{ $vehicle['plate'] }}" data-bucket="{{ $vehicle['worst_bucket'] }}"
                                data-missing="{{ $vehicle['has_missing'] ? '1' : '0' }}" data-search="{{ $searchBlob }}">
                                <td><strong>{{ $vehicle['plate'] }}</strong></td>
                                <td>
                                    <div style="font-weight:700;">{{ $vehicle['brand_model'] }}</div>
                                    <div style="color:var(--muted);font-size:11px;">{{ $vehicle['license_owner'] ?: '-' }}</div>
                                </td>
                                @foreach($vehicle['cards'] as $card)
                                    @php $f = collect($card['files'])->firstWhere('has_file', true); @endphp
                                    <td>
                                        <div style="font-weight:700;">{{ $card['status'] }}</div>
                                        @if($card['end'])<div style="color:var(--muted);font-size:11px;">{{ $card['end'] }}</div>@endif
                                        @if($f)
                                            <div style="margin-top:4px;display:flex;gap:6px;">
                                                <button type="button" class="btn-doc btn-view" style="padding:4px 8px;flex:0;" onclick='openDocModal(@json($vehicle), @json($card))'>👁️</button>
                                                <a class="btn-doc btn-dl" style="padding:4px 8px;flex:0;" href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $f['id'], 'download' => 1]) }}">⬇️</a>
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>
    </main>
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
                <button type="button" onclick="closeDocModal()" class="btn-logout" style="width:auto;background:#fee2e2;color:#b91c1c;border-color:#fecaca;">Kapat ✕</button>
            </div>
        </div>
        <div class="modal-body">
            <aside class="modal-side">
                <div id="m-files" style="display:flex;flex-direction:column;gap:6px;"></div>
                <div id="m-vehicle-info" style="display:flex;flex-direction:column;gap:8px;"></div>
            </aside>
            <div class="modal-preview" id="m-preview">
                <span style="color:#94a3b8;font-size:13px;">Belge yükleniyor...</span>
            </div>
        </div>
    </div>
</div>

<script>
    let activeFilter = 'all';
    let isTable = false;

    function toggleView() {
        isTable = !isTable;
        document.getElementById('vehicle-list').classList.toggle('hidden', isTable);
        document.getElementById('table-wrap').classList.toggle('active', isTable);
        document.getElementById('view-toggle').textContent = isTable ? '🃏 Kart Görünümü' : '📋 Tablo Görünümü';
    }

    function setFilter(filter) {
        activeFilter = filter;
        document.querySelectorAll('[data-pill]').forEach(el => el.classList.toggle('active', el.dataset.pill === filter));
        document.querySelectorAll('[data-nav]').forEach(el => el.classList.toggle('active', el.dataset.nav === filter));
        document.querySelectorAll('.kpi-card').forEach(el => el.classList.toggle('active-filter', el.dataset.filter === filter));
        applyFilters();
    }

    function focusVehicle(plate) {
        setFilter('all');
        document.getElementById('vehicle-search').value = plate;
        applyFilters();
    }

    function applyFilters() {
        const q = (document.getElementById('vehicle-search').value || '').trim().toLowerCase();
        document.querySelectorAll('.v-card[data-plate], .v-row[data-plate]').forEach(el => {
            const matchSearch = !q || (el.dataset.search || '').includes(q);
            const bucket = el.dataset.bucket;
            const missing = el.dataset.missing === '1';
            let matchFilter = true;
            if (activeFilter === 'expired') matchFilter = bucket === 'expired';
            else if (activeFilter === 'week') matchFilter = bucket === 'week';
            else if (activeFilter === 'month') matchFilter = bucket === 'month';
            else if (activeFilter === 'healthy') matchFilter = bucket === 'healthy';
            else if (activeFilter === 'missing') matchFilter = missing;
            el.style.display = (matchSearch && matchFilter) ? '' : 'none';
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

        const rows = [
            ['Plaka', vehicle.plate],
            ['Marka / Model', (vehicle.brand_model || '-') + (vehicle.model_year ? ' (' + vehicle.model_year + ')' : '')],
            ['Ruhsat Sahibi', vehicle.license_owner || '-'],
            ['Vergi / T.C. No', vehicle.owner_tax_or_tc_no || '-'],
            ['Şase No', vehicle.chassis_no || '-'],
            ['Ruhsat Seri No', vehicle.license_serial_no || '-'],
        ];
        document.getElementById('m-vehicle-info').innerHTML = rows.map(([k, v]) =>
            `<div class="info-row"><small>${k}</small><strong>${escapeHtml(String(v))}</strong></div>`
        ).join('');

        const filesBox = document.getElementById('m-files');
        filesBox.innerHTML = '<div style="font-size:11px;font-weight:800;color:#64748b;text-transform:uppercase;">Kayıtlı Dosyalar</div>';
        files.forEach((f, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'pill' + (idx === 0 ? ' active' : '');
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
        document.getElementById('m-preview').innerHTML = `<iframe src="${baseUrl}" title="Belge Önizleme"></iframe>`;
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
