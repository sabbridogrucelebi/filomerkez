<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Komuta Merkezi · {{ $companyName }}</title>
    <style>
        :root {
            --bg: #040714;
            --surface: rgba(13, 19, 39, 0.72);
            --surface-strong: rgba(17, 25, 51, 0.90);
            --border: rgba(148, 163, 184, 0.16);
            --border-glow: rgba(56, 189, 248, 0.35);
            --text: #f8fafc;
            --muted: #94a3b8;
            --cyan: #38bdf8;
            --indigo: #6366f1;
            --emerald: #10b981;
            --amber: #f59e0b;
            --rose: #f43f5e;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            line-height: 1.5;
            overflow-x: hidden;
        }

        /* 3D Holographic Background */
        .holo-stage {
            position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden;
            background:
                radial-gradient(circle at 14% 12%, rgba(56, 189, 248, 0.16), transparent 36%),
                radial-gradient(circle at 86% 14%, rgba(99, 102, 241, 0.22), transparent 40%),
                radial-gradient(circle at 50% 92%, rgba(16, 185, 129, 0.10), transparent 42%),
                #040714;
        }
        .holo-floor {
            position: absolute; left: -20%; right: -20%; bottom: -18%; height: 55vh;
            background-image:
                linear-gradient(to right, rgba(56, 189, 248, 0.09) 1px, transparent 1px),
                linear-gradient(to top, rgba(99, 102, 241, 0.11) 1px, transparent 1px);
            background-size: 64px 64px;
            transform: perspective(560px) rotateX(68deg);
            transform-origin: bottom center;
            mask-image: linear-gradient(to top, rgba(0,0,0,0.85), transparent 92%);
            animation: floorGlide 18s linear infinite;
        }
        @keyframes floorGlide {
            from { background-position: 0 0; }
            to { background-position: 0 64px; }
        }

        .container { position: relative; z-index: 2; max-width: 1400px; margin: 0 auto; padding: 20px 24px 56px; }

        /* Floating Glass Topbar */
        .topbar {
            position: sticky; top: 14px; z-index: 50;
            display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;
            padding: 12px 20px; margin-bottom: 24px; border-radius: 20px;
            background: rgba(9, 14, 30, 0.80); border: 1px solid rgba(125, 211, 252, 0.20);
            backdrop-filter: blur(20px);
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
        }
        .brand { display: flex; align-items: center; gap: 14px; }
        .brand-emblem {
            width: 44px; height: 44px; border-radius: 14px;
            background: linear-gradient(135deg, #38bdf8, #4f46e5);
            display: grid; place-items: center; font-size: 21px;
            box-shadow: 0 8px 22px rgba(56, 189, 248, 0.35), inset 0 1px 0 rgba(255,255,255,0.4);
        }
        .brand-name { font-size: 15px; font-weight: 900; letter-spacing: -0.01em; }
        .brand-sub { font-size: 11px; color: var(--muted); font-weight: 600; }
        .top-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .live-pill {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 7px 14px; border-radius: 999px; font-size: 12px; font-weight: 700;
            background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.30); color: #6ee7b7;
        }
        .pulse-dot { width: 8px; height: 8px; border-radius: 50%; background: #10b981; box-shadow: 0 0 12px #10b981; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.45; transform: scale(1.25); } }
        .user-pill {
            padding: 7px 14px; border-radius: 999px; font-size: 12px; font-weight: 700;
            background: rgba(56, 189, 248, 0.10); border: 1px solid rgba(56, 189, 248, 0.25); color: #bae6fd;
        }
        .btn-logout {
            border: 1px solid rgba(244, 63, 94, 0.35); background: rgba(244, 63, 94, 0.12);
            color: #fecdd3; padding: 8px 16px; border-radius: 12px; font-size: 12px; font-weight: 800;
            cursor: pointer; transition: all .2s ease;
        }
        .btn-logout:hover { background: #e11d48; color: #fff; border-color: #e11d48; transform: translateY(-1px); }

        /* Hero Command Center */
        .hero {
            position: relative; overflow: hidden; border-radius: 30px; padding: 34px 36px; margin-bottom: 24px;
            background: linear-gradient(135deg, rgba(23, 35, 74, 0.92), rgba(10, 16, 36, 0.96));
            border: 1px solid rgba(125, 211, 252, 0.24);
            box-shadow: 0 28px 65px rgba(2, 6, 23, 0.72), inset 0 1px 0 rgba(255, 255, 255, 0.10);
            display: grid; grid-template-columns: 1.35fr 0.85fr; gap: 28px; align-items: center;
        }
        .hero-tag {
            display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 999px;
            background: rgba(99, 102, 241, 0.20); border: 1px solid rgba(129, 140, 248, 0.38);
            font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #c7d2fe;
            margin-bottom: 14px;
        }
        .hero h1 { font-size: clamp(26px, 3.2vw, 38px); font-weight: 900; letter-spacing: -0.03em; line-height: 1.12; margin-bottom: 10px; }
        .grad { background: linear-gradient(90deg, #38bdf8, #818cf8, #f472b6); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
        .hero-desc { font-size: 14px; color: #cbd5e1; max-width: 560px; margin-bottom: 20px; }
        .hero-metrics { display: flex; flex-wrap: wrap; gap: 12px; }
        .h-metric {
            display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 16px;
            background: rgba(6, 10, 24, 0.65); border: 1px solid rgba(148, 163, 184, 0.18);
        }
        .h-metric strong { font-size: 18px; font-weight: 900; display: block; line-height: 1.1; }
        .h-metric span { font-size: 11px; color: var(--muted); font-weight: 600; }

        /* 3D Stacked Holographic Policy Cards */
        .stack-3d {
            position: relative; height: 210px; perspective: 1100px;
            display: grid; place-items: center;
        }
        .holo-card-layer {
            position: absolute; width: 250px; height: 148px; border-radius: 22px; padding: 18px 20px;
            border: 1px solid rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(14px);
            display: flex; flex-direction: column; justify-content: space-between;
            box-shadow: 0 24px 45px rgba(2, 6, 23, 0.65);
            transition: transform .4s ease;
        }
        .layer-back {
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.35), rgba(79, 70, 229, 0.20));
            transform: rotateY(-18deg) rotateX(10deg) translate3d(-26px, -24px, -40px);
            animation: floatBack 6s ease-in-out infinite;
        }
        .layer-mid {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.30), rgba(6, 182, 212, 0.22));
            transform: rotateY(-18deg) rotateX(10deg) translate3d(18px, 16px, -10px);
            animation: floatMid 6s ease-in-out infinite;
        }
        .layer-front {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.88), rgba(79, 70, 229, 0.92));
            transform: rotateY(-16deg) rotateX(8deg) translate3d(0, 0, 28px);
            animation: floatFront 5.4s ease-in-out infinite;
        }
        @keyframes floatBack { 0%, 100% { transform: rotateY(-18deg) rotateX(10deg) translate3d(-26px, -24px, -40px); } 50% { transform: rotateY(-14deg) rotateX(6deg) translate3d(-20px, -32px, -35px); } }
        @keyframes floatMid { 0%, 100% { transform: rotateY(-18deg) rotateX(10deg) translate3d(18px, 16px, -10px); } 50% { transform: rotateY(-14deg) rotateX(6deg) translate3d(24px, 8px, -5px); } }
        @keyframes floatFront { 0%, 100% { transform: rotateY(-16deg) rotateX(8deg) translate3d(0, 0, 28px); } 50% { transform: rotateY(-10deg) rotateX(4deg) translate3d(0, -10px, 34px); } }

        /* 3D Mouse-Tilt KPI Cards */
        .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
        .kpi-card {
            position: relative; overflow: hidden; border-radius: 24px; padding: 22px 24px; cursor: pointer;
            background: var(--surface); border: 1px solid var(--border);
            backdrop-filter: blur(18px); text-align: left; color: var(--text);
            transform-style: preserve-3d;
            transition: transform .18s ease-out, border-color .25s ease, box-shadow .25s ease;
        }
        .kpi-card::before {
            content: ""; position: absolute; top: 0; left: 0; right: 0; height: 3px; opacity: 0.85;
        }
        .kpi-glare {
            position: absolute; inset: 0; pointer-events: none; opacity: 0; transition: opacity .2s ease;
            background: radial-gradient(circle at var(--mx, 50%) var(--my, 50%), rgba(255,255,255,0.14), transparent 58%);
        }
        .kpi-card:hover .kpi-glare { opacity: 1; }
        .kpi-card.active-filter { border-color: #38bdf8; box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.35), 0 22px 44px rgba(2, 6, 23, 0.7); }
        .kpi-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px; transform: translateZ(16px); }
        .kpi-icon { width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center; font-size: 20px; }
        .kpi-badge { font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; padding: 4px 10px; border-radius: 999px; }
        .kpi-num { font-size: 36px; font-weight: 900; letter-spacing: -0.03em; line-height: 1; transform: translateZ(22px); }
        .kpi-label { font-size: 13px; font-weight: 800; color: #f1f5f9; margin-top: 8px; }
        .kpi-hint { font-size: 11px; color: var(--muted); margin-top: 3px; }

        .tone-rose::before { background: linear-gradient(90deg, #f43f5e, #fb7185); }
        .tone-rose .kpi-icon { background: rgba(244, 63, 94, 0.18); color: #fda4af; }
        .tone-rose .kpi-badge { background: rgba(244, 63, 94, 0.16); color: #fda4af; }
        .tone-rose .kpi-num { color: #fb7185; }

        .tone-amber::before { background: linear-gradient(90deg, #f59e0b, #fbbf24); }
        .tone-amber .kpi-icon { background: rgba(245, 158, 11, 0.18); color: #fcd34d; }
        .tone-amber .kpi-badge { background: rgba(245, 158, 11, 0.16); color: #fcd34d; }
        .tone-amber .kpi-num { color: #fbbf24; }

        .tone-sky::before { background: linear-gradient(90deg, #0ea5e9, #38bdf8); }
        .tone-sky .kpi-icon { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; }
        .tone-sky .kpi-badge { background: rgba(56, 189, 248, 0.16); color: #7dd3fc; }
        .tone-sky .kpi-num { color: #38bdf8; }

        .tone-emerald::before { background: linear-gradient(90deg, #10b981, #34d399); }
        .tone-emerald .kpi-icon { background: rgba(16, 185, 129, 0.18); color: #6ee7b7; }
        .tone-emerald .kpi-badge { background: rgba(16, 185, 129, 0.16); color: #6ee7b7; }
        .tone-emerald .kpi-num { color: #34d399; }

        /* Clean Grid Alerts Section (No ugly scrollbar) */
        .alerts-panel {
            border-radius: 26px; padding: 20px 24px; margin-bottom: 24px;
            background: rgba(24, 21, 58, 0.62); border: 1px solid rgba(251, 191, 36, 0.25);
            backdrop-filter: blur(16px);
        }
        .alerts-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .alerts-title { font-size: 14px; font-weight: 900; color: #fde68a; display: flex; align-items: center; gap: 8px; }
        .alerts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(255px, 1fr)); gap: 10px; }
        .alert-item {
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
            padding: 11px 14px; border-radius: 15px; cursor: pointer; text-align: left;
            background: rgba(8, 13, 28, 0.84); border: 1px solid rgba(148, 163, 184, 0.18);
            color: var(--text); transition: all .2s ease;
        }
        .alert-item:hover { transform: translateY(-2px); border-color: #fbbf24; box-shadow: 0 10px 24px rgba(0,0,0,0.35); }
        .alert-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; }
        .dot-expired { background: #f43f5e; box-shadow: 0 0 10px #f43f5e; }
        .dot-week, .dot-today { background: #f59e0b; box-shadow: 0 0 10px #f59e0b; }
        .dot-month { background: #38bdf8; box-shadow: 0 0 10px #38bdf8; }

        /* Toolbar */
        .toolbar {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
            margin-bottom: 22px; padding: 16px 20px; border-radius: 22px;
            background: var(--surface); border: 1px solid var(--border); backdrop-filter: blur(16px);
        }
        .search-wrap { position: relative; flex: 1 1 280px; min-width: 240px; }
        .search-wrap span { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); opacity: 0.65; }
        .search-input {
            width: 100%; height: 44px; padding: 10px 14px 10px 40px; border-radius: 13px;
            border: 1px solid rgba(148, 163, 184, 0.22); background: rgba(5, 8, 22, 0.78);
            color: #fff; font-size: 13px; font-weight: 600; outline: none;
        }
        .search-input:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.18); }
        .pills { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .pill {
            padding: 9px 14px; border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.2);
            background: rgba(15, 23, 42, 0.7); color: #cbd5e1; font-size: 12px; font-weight: 700;
            cursor: pointer; transition: all .2s ease;
        }
        .pill:hover { border-color: #7dd3fc; color: #fff; }
        .pill.active { background: linear-gradient(135deg, #0284c7, #4f46e5); color: #fff; border-color: transparent; box-shadow: 0 8px 20px rgba(79, 70, 229, 0.35); }

        /* Vehicle Cards */
        .vehicle-list { display: grid; gap: 18px; }
        .v-card {
            border-radius: 26px; padding: 22px 24px;
            background: var(--surface); border: 1px solid var(--border);
            backdrop-filter: blur(18px);
            transition: transform .22s ease, border-color .22s ease, box-shadow .22s ease;
        }
        .v-card:hover { transform: translateY(-2px); border-color: var(--border-glow); box-shadow: 0 22px 46px rgba(2, 6, 23, 0.6); }
        .v-head {
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
            padding-bottom: 16px; margin-bottom: 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.12);
        }
        .v-left { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .plate {
            display: inline-flex; align-items: center; gap: 8px; background: #ffffff; color: #0f172a;
            border-radius: 10px; padding: 6px 14px 6px 7px; font-weight: 900; font-size: 16px; letter-spacing: 0.04em;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.38);
        }
        .plate-tr { background: #1d4ed8; color: #fff; font-size: 10px; font-weight: 900; padding: 3px 6px; border-radius: 5px; }
        .v-model { font-size: 15px; font-weight: 800; color: #f8fafc; }
        .v-owner { font-size: 12px; color: var(--muted); margin-top: 2px; }
        .v-chips { display: flex; flex-wrap: wrap; gap: 8px; }
        .copy-chip {
            padding: 7px 12px; border-radius: 11px; font-size: 11px; font-weight: 700;
            background: rgba(8, 13, 28, 0.85); border: 1px solid rgba(148, 163, 184, 0.2);
            color: #cbd5e1; cursor: pointer; transition: all .2s ease;
        }
        .copy-chip:hover { border-color: #38bdf8; color: #fff; }

        /* 4 Document Capsules with SVG Circular Ring */
        .doc-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
        .doc-card {
            border-radius: 20px; padding: 16px;
            background: rgba(7, 11, 25, 0.82); border: 1px solid rgba(148, 163, 184, 0.14);
            display: flex; flex-direction: column; justify-content: space-between; gap: 12px;
            transition: transform .22s ease, border-color .22s ease;
        }
        .doc-card:hover { transform: translateY(-3px); border-color: rgba(125, 211, 252, 0.35); }
        .doc-main { display: flex; align-items: center; gap: 12px; }
        .ring-wrap { position: relative; width: 46px; height: 46px; flex-shrink: 0; display: grid; place-items: center; }
        .ring-wrap svg { transform: rotate(-90deg); width: 46px; height: 46px; }
        .ring-val { position: absolute; font-size: 11px; font-weight: 900; }
        .doc-title { font-size: 13px; font-weight: 800; color: #f8fafc; }
        .doc-status-txt { font-size: 11px; font-weight: 700; margin-top: 2px; }
        .doc-end-txt { font-size: 11px; color: var(--muted); }
        .doc-actions { display: flex; gap: 8px; }
        .btn-doc {
            flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 5px;
            padding: 9px 10px; border-radius: 11px; font-size: 11px; font-weight: 800;
            text-decoration: none; cursor: pointer; border: 1px solid transparent; transition: all .2s ease;
        }
        .btn-view { background: rgba(56, 189, 248, 0.15); color: #7dd3fc; border-color: rgba(56, 189, 248, 0.28); }
        .btn-view:hover { background: #0284c7; color: #fff; }
        .btn-dl { background: rgba(99, 102, 241, 0.16); color: #c7d2fe; border-color: rgba(99, 102, 241, 0.30); }
        .btn-dl:hover { background: #4f46e5; color: #fff; }
        .btn-empty {
            width: 100%; text-align: center; padding: 9px 10px; border-radius: 11px; font-size: 11px; font-weight: 700;
            background: rgba(148, 163, 184, 0.08); color: #64748b;
        }

        /* Compact Table View */
        .table-wrap {
            display: none; overflow-x: auto; border-radius: 24px;
            background: var(--surface); border: 1px solid var(--border); backdrop-filter: blur(18px);
        }
        .table-wrap.active { display: block; }
        .vehicle-list.hidden { display: none; }
        table.pro-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; }
        table.pro-table th { padding: 14px 16px; color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; border-bottom: 1px solid var(--border); }
        table.pro-table td { padding: 14px 16px; border-bottom: 1px solid rgba(148, 163, 184, 0.08); vertical-align: middle; }
        table.pro-table tr:hover td { background: rgba(56, 189, 248, 0.04); }

        /* Modal */
        .modal-backdrop {
            position: fixed; inset: 0; z-index: 999; display: none; align-items: center; justify-content: center;
            padding: 20px; background: rgba(2, 6, 23, 0.85); backdrop-filter: blur(12px);
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            width: 100%; max-width: 1080px; max-height: 92vh; border-radius: 28px; overflow: hidden;
            background: #0b1124; border: 1px solid rgba(125, 211, 252, 0.28);
            box-shadow: 0 34px 85px rgba(0, 0, 0, 0.82); display: flex; flex-direction: column;
        }
        .modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 22px; border-bottom: 1px solid var(--border); }
        .modal-body { display: grid; grid-template-columns: 310px 1fr; min-height: 540px; overflow: hidden; }
        .modal-side { padding: 18px; border-right: 1px solid var(--border); overflow-y: auto; display: flex; flex-direction: column; gap: 12px; }
        .modal-preview { background: #020617; display: grid; place-items: center; overflow: auto; }
        .modal-preview iframe { width: 100%; height: 100%; min-height: 540px; border: 0; }
        .info-row { padding: 10px 12px; border-radius: 12px; background: rgba(15, 23, 42, 0.85); border: 1px solid rgba(148, 163, 184, 0.14); font-size: 12px; }
        .info-row small { display: block; color: var(--muted); font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; }
        .info-row strong { color: #f8fafc; word-break: break-all; }

        /* Signature Footer */
        .sig-footer { text-align: center; margin-top: 38px; font-size: 12px; color: var(--muted); }
        .sig-badge {
            display: inline-flex; align-items: center; gap: 8px; padding: 9px 20px; border-radius: 999px;
            background: rgba(13, 19, 39, 0.80); border: 1px solid rgba(148, 163, 184, 0.2);
        }
        .sig-badge strong { color: #38bdf8; font-weight: 800; }

        @media (max-width: 1100px) {
            .hero { grid-template-columns: 1fr; }
            .stack-3d { display: none; }
            .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .doc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 720px) {
            .kpi-grid, .doc-grid { grid-template-columns: 1fr; }
            .modal-body { grid-template-columns: 1fr; }
            .modal-side { border-right: 0; border-bottom: 1px solid var(--border); max-height: 220px; }
        }
    </style>
</head>
<body>
<div class="holo-stage" aria-hidden="true">
    <div class="holo-floor"></div>
</div>

@php
    $sortedVehicles = collect($vehicles)->sortBy(function ($v) {
        $rank = match ($v['worst_bucket']) { 'expired' => 1, 'week' => 2, 'month' => 3, default => 4 };
        $activeRank = $v['active'] ? 0 : 10;
        return [$activeRank + $rank, $v['plate']];
    })->values()->all();
    $healthPct = $stats['total'] > 0 ? (int) round((($stats['total'] - $stats['expired'] - $stats['week']) / $stats['total']) * 100) : 100;
@endphp

<div class="container">
    <header class="topbar">
        <div class="brand">
            <div class="brand-emblem">🛡️</div>
            <div>
                <div class="brand-name">{{ $companyName }} · Sigortacı Komuta Merkezi</div>
                <div class="brand-sub">Ruhsat, Trafik Sigortası, Kasko &amp; İMM Poliçe Takip Sistemi</div>
            </div>
        </div>
        <div class="top-right">
            <span class="live-pill"><span class="pulse-dot"></span> Canlı Takip</span>
            <span class="user-pill">👤 {{ $insurer->name }} · {{ $todayLabel }}</span>
            <form method="POST" action="{{ route('insurer.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Güvenli Çıkış</button>
            </form>
        </div>
    </header>

    <section class="hero">
        <div>
            <div class="hero-tag">✨ 3D Poliçe &amp; Ruhsat Masası</div>
            <h1>Filo Sigorta <span class="grad">Komuta Merkezi.</span></h1>
            <p class="hero-desc">
                Yetkili olduğunuz <strong>{{ $stats['total'] }} araç</strong> için ruhsat, zorunlu trafik sigortası, kasko ve İMM poliçeleri
                öncelik sırasına göre listelenir. Süresi yaklaşanlar en üstte görünür; belgeleri tek tıkla inceleyip indirebilirsiniz.
            </p>
            <div class="hero-metrics">
                <div class="h-metric">
                    <span style="font-size:22px;">🛡️</span>
                    <div><strong>%{{ $healthPct }}</strong><span>Poliçe Güncellik Skoru</span></div>
                </div>
                <div class="h-metric">
                    <span style="font-size:22px;">🚘</span>
                    <div><strong>{{ $stats['total'] }} Araç</strong><span>Yetkili Filo Kapsamı</span></div>
                </div>
                <div class="h-metric">
                    <span style="font-size:22px;">📄</span>
                    <div><strong>{{ $stats['missing'] }} Araç</strong><span>Eksik Dosya Uyarısı</span></div>
                </div>
            </div>
        </div>

        <div class="stack-3d" aria-hidden="true">
            <div class="holo-card-layer layer-back">
                <div style="font-size:11px;font-weight:800;opacity:0.8;">İMM POLİÇESİ</div>
                <div style="font-size:18px;font-weight:900;">Güvence Altında</div>
            </div>
            <div class="holo-card-layer layer-mid">
                <div style="font-size:11px;font-weight:800;opacity:0.85;">KASKO &amp; TRAFİK</div>
                <div style="font-size:18px;font-weight:900;">Anlık Gün Sayacı</div>
            </div>
            <div class="holo-card-layer layer-front">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:11px;font-weight:900;letter-spacing:0.08em;">RUHSAT &amp; POLİÇE</span>
                    <span style="font-size:22px;">🛡️</span>
                </div>
                <div>
                    <div style="font-size:20px;font-weight:900;">{{ $companyName }}</div>
                    <div style="font-size:11px;opacity:0.85;">Tek Tıkla Önizle &amp; İndir</div>
                </div>
            </div>
        </div>
    </section>

    <section class="kpi-grid">
        <button type="button" class="kpi-card tone-rose tilt-card" data-filter="expired" onclick="setFilter('expired')">
            <div class="kpi-glare"></div>
            <div class="kpi-row"><span class="kpi-icon">🚨</span><span class="kpi-badge">Acil</span></div>
            <div class="kpi-num" data-count="{{ $stats['expired'] }}">{{ $stats['expired'] }}</div>
            <div class="kpi-label">Süresi Geçmiş Araç</div>
            <div class="kpi-hint">Hemen yenileme gerekenler</div>
        </button>
        <button type="button" class="kpi-card tone-amber tilt-card" data-filter="week" onclick="setFilter('week')">
            <div class="kpi-glare"></div>
            <div class="kpi-row"><span class="kpi-icon">🔥</span><span class="kpi-badge">0-7 Gün</span></div>
            <div class="kpi-num" data-count="{{ $stats['week'] }}">{{ $stats['week'] }}</div>
            <div class="kpi-label">Bu Hafta Bitecek</div>
            <div class="kpi-hint">Bugün ve 7 gün içindekiler</div>
        </button>
        <button type="button" class="kpi-card tone-sky tilt-card" data-filter="month" onclick="setFilter('month')">
            <div class="kpi-glare"></div>
            <div class="kpi-row"><span class="kpi-icon">📅</span><span class="kpi-badge">8-30 Gün</span></div>
            <div class="kpi-num" data-count="{{ $stats['month'] }}">{{ $stats['month'] }}</div>
            <div class="kpi-label">30 Gün İçinde Bitecek</div>
            <div class="kpi-hint">Teklif hazırlanabilecekler</div>
        </button>
        <button type="button" class="kpi-card tone-emerald tilt-card" data-filter="healthy" onclick="setFilter('healthy')">
            <div class="kpi-glare"></div>
            <div class="kpi-row"><span class="kpi-icon">✅</span><span class="kpi-badge">Güncel</span></div>
            <div class="kpi-num" data-count="{{ $stats['healthy'] }}">{{ $stats['healthy'] }}</div>
            <div class="kpi-label">Güncel / Sorunsuz</div>
            <div class="kpi-hint">30 günden fazla süresi var</div>
        </button>
    </section>

    @if(!empty($alerts))
        <section class="alerts-panel">
            <div class="alerts-head">
                <div class="alerts-title">⏳ Yaklaşan &amp; Süresi Geçen Hatırlatmalar ({{ count($alerts) }})</div>
                <span style="font-size:11px;color:var(--muted);">Araca gitmek için karta tıklayın</span>
            </div>
            <div class="alerts-grid">
                @foreach(array_slice($alerts, 0, 8) as $alert)
                    <button type="button" class="alert-item" onclick="focusVehicle('{{ $alert['plate'] }}')">
                        <div class="alert-left">
                            <span class="dot dot-{{ $alert['bucket'] }}"></span>
                            <div style="min-width:0;">
                                <div style="font-weight:900;font-size:13px;">{{ $alert['plate'] }}</div>
                                <div style="font-size:11px;color:var(--muted);">{{ $alert['label'] }}@if(!empty($alert['end'])) · {{ $alert['end'] }}@endif</div>
                            </div>
                        </div>
                        <span style="font-size:11px;font-weight:900;color:#fde68a;white-space:nowrap;">{{ $alert['status'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="toolbar">
        <div class="search-wrap">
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
                                $bucket === 'expired' => '#f43f5e',
                                in_array($bucket, ['today', 'week'], true) => '#f59e0b',
                                $bucket === 'month' => '#38bdf8',
                                $isRuhsat && $firstFile => '#10b981',
                                $card['days'] !== null && $card['days'] > 30 => '#10b981',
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
                        <div class="doc-card">
                            <div class="doc-main">
                                <div class="ring-wrap">
                                    <svg viewBox="0 0 42 42">
                                        <circle cx="21" cy="21" r="18" fill="none" stroke="rgba(148,163,184,0.16)" stroke-width="4"/>
                                        <circle cx="21" cy="21" r="18" fill="none" stroke="{{ $tone }}" stroke-width="4"
                                                stroke-dasharray="113" stroke-dashoffset="{{ $dashOffset }}" stroke-linecap="round"/>
                                    </svg>
                                    <span class="ring-val" style="color:{{ $tone }};">{{ $ringLabel }}</span>
                                </div>
                                <div style="min-width:0;">
                                    <div class="doc-title">{{ $card['label'] }}</div>
                                    <div class="doc-status-txt" style="color:{{ $tone }};">{{ $card['status'] }}</div>
                                    <div class="doc-end-txt">
                                        @if($card['end']) Bitiş: {{ $card['end'] }} @elseif($isRuhsat) {{ $firstFile ? 'Belge hazır' : 'Dosya yok' }} @else Tarih yok @endif
                                    </div>
                                </div>
                            </div>
                            <div class="doc-actions">
                                @if($firstFile)
                                    <button type="button" class="btn-doc btn-view" onclick='openDocModal(@json($vehicle), @json($card))'>👁️ Görüntüle</button>
                                    <a class="btn-doc btn-dl" href="{{ route('insurer.file', ['vehicle' => $vehicle['id'], 'document' => $firstFile['id'], 'download' => 1]) }}">⬇️ İndir</a>
                                @else
                                    <span class="btn-empty">Dosya yüklenmemiş</span>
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

    <footer class="sig-footer">
        <div class="sig-badge">
            <span>⚡ Yazılım &amp; Tasarım:</span>
            <strong>Sabri DOĞRU</strong>
            <span>· FiloMerkez Sigortacı Portalı</span>
        </div>
    </footer>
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
    let isTable = false;

    // Real 3D mouse-tilt + specular glare on KPI cards
    document.querySelectorAll('.tilt-card').forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const rx = ((y / rect.height) - 0.5) * -10;
            const ry = ((x / rect.width) - 0.5) * 10;
            card.style.setProperty('--mx', (x / rect.width * 100) + '%');
            card.style.setProperty('--my', (y / rect.height * 100) + '%');
            card.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-5px)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    function toggleView() {
        isTable = !isTable;
        document.getElementById('vehicle-list').classList.toggle('hidden', isTable);
        document.getElementById('table-wrap').classList.toggle('active', isTable);
        document.getElementById('view-toggle').textContent = isTable ? '🃏 Kart Görünümü' : '📋 Tablo Görünümü';
    }

    function setFilter(filter) {
        activeFilter = filter;
        document.querySelectorAll('[data-pill]').forEach(el => el.classList.toggle('active', el.dataset.pill === filter));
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
        filesBox.innerHTML = '<div style="font-size:11px;font-weight:800;color:#94a3b8;text-transform:uppercase;">Kayıtlı Dosyalar</div>';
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
