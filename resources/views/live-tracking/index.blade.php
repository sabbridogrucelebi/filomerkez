<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mehmet Çelebi Turizm - Canlı Araç Takip Paneli</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin=""/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin=""/>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
    <!-- Flatpickr Premium Date Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/dark.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/tr.js"></script>
    <style>
        .flatpickr-calendar.dark {
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(12px);
            border: 1px solid rgba(99, 102, 241, 0.3) !important;
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.8), 0 0 30px rgba(99, 102, 241, 0.2) !important;
            font-family: inherit !important;
            border-radius: 1.2rem !important;
            animation: popIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.9) translateY(-10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .flatpickr-day.selected {
            background: #6366f1 !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.8) !important;
            font-weight: 900 !important;
            transform: scale(1.1);
            transition: all 0.2s;
        }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.3); border-radius: 10px; }
        
        .pulse-icon {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.3);
        }
        .pulse-moving {
            background-color: #06b6d4;
            animation: pulse-cyan 2s infinite;
        }
        .pulse-idle {
            background-color: #f97316; /* Orange */
            animation: pulse-orange 2s infinite;
        }
        .pulse-stopped {
            background-color: #ef4444; /* Red */
        }
        .pulse-offline {
            background-color: #94a3b8; /* Gray */
        }
        .pulse-black {
            background-color: #1e293b; /* Slate 800 */
        }
        @keyframes pulse-cyan {
            0% { box-shadow: 0 0 0 0 rgba(6, 182, 212, 0.7); }
            70% { box-shadow: 0 0 0 12px rgba(6, 182, 212, 0); }
            100% { box-shadow: 0 0 0 0 rgba(6, 182, 212, 0); }
        }
        @keyframes pulse-orange {
            0% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0.7); }
            70% { box-shadow: 0 0 0 12px rgba(249, 115, 22, 0); }
            100% { box-shadow: 0 0 0 0 rgba(249, 115, 22, 0); }
        }
        .custom-vehicle-tooltip {
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            font-weight: 900 !important;
            color: #0f172a !important;
            font-size: 13px !important;
            text-shadow: -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff, 1px 1px 0 #fff, 0px 0px 8px rgba(255,255,255,0.8);
        }
        .custom-vehicle-tooltip::before { display: none !important; }

        /* Premium 3D Glassmorphism - Sidebar Intro Animation */
        #blueSidebar {
            width: 280px;
            background: linear-gradient(145deg, rgba(30, 58, 138, 0.8), rgba(15, 23, 42, 0.9));
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border-right: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: inset -1px 0 0 rgba(255, 255, 255, 0.05), 10px 0 30px rgba(0, 0, 0, 0.4);
            transition: transform 0.8s cubic-bezier(0.2,0.8,0.2,1);
        }
        #blueSidebar.sidebar-hidden {
            transform: translateX(-100%);
        }
        #blueSidebar.sidebar-visible {
            transform: translateX(0);
        }

        /* Premium 3D Glassmorphism - All Panels */
        .premium-glass-panel {
            background: linear-gradient(145deg, rgba(30, 58, 138, 0.85), rgba(15, 23, 42, 0.95)) !important;
            backdrop-filter: blur(25px) !important;
            -webkit-backdrop-filter: blur(25px) !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.05), 0 20px 50px rgba(0, 0, 0, 0.5) !important;
        }

        /* Premium 3D Glassmorphism - Navbar */
        #topNavbar {
            background: linear-gradient(145deg, rgba(30, 58, 138, 0.8), rgba(15, 23, 42, 0.9));
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: inset 0 -1px 0 rgba(255, 255, 255, 0.05), 0 10px 30px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            transition: transform 0.6s cubic-bezier(0.2,0.8,0.2,1), opacity 0.6s ease;
        }
        #topNavbar.navbar-hidden {
            transform: translateY(-100%);
            opacity: 0;
        }
        #topNavbar.navbar-visible {
            transform: translateY(0);
            opacity: 1;
        }

        /* Premium 3D Button */
        .btn-3d {
            position: relative;
            background: linear-gradient(145deg, rgba(99, 102, 241, 0.9), rgba(67, 56, 202, 0.9));
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 14px;
            color: white;
            font-weight: 900;
            font-size: 13px;
            padding: 10px 18px;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: inset 0 2px 4px rgba(255, 255, 255, 0.3), 0 6px 0 #1e1b4b, 0 12px 20px rgba(0, 0, 0, 0.4);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }
        .btn-3d:hover {
            transform: translateY(-2px);
            box-shadow: inset 0 2px 4px rgba(255, 255, 255, 0.4), 0 8px 0 #1e1b4b, 0 16px 25px rgba(0, 0, 0, 0.5);
            background: linear-gradient(145deg, rgba(129, 140, 248, 0.95), rgba(79, 70, 229, 0.95));
        }
        .btn-3d:active {
            transform: translateY(4px);
            box-shadow: inset 0 2px 4px rgba(255, 255, 255, 0.1), 0 2px 0 #1e1b4b, 0 4px 10px rgba(0, 0, 0, 0.3);
        }

        /* 3D Sidebar Menu Item */


        .sidebar-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 18px;
            border-radius: 16px;
            color: rgba(199,210,254,0.9);
            font-weight: 800;
            font-size: 14px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            border: 1px solid transparent;
            background: transparent;
            width: 100%;
            text-align: left;
        }
        .sidebar-item:hover {
            background: linear-gradient(145deg, rgba(255,255,255,0.1), rgba(255,255,255,0.02));
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            color: white;
            transform: translateX(4px);
        }
        .sidebar-item.active {
            background: linear-gradient(145deg, rgba(99, 102, 241, 0.2), rgba(67, 56, 202, 0.1));
            color: white;
            border: 1px solid rgba(99, 102, 241, 0.4);
            box-shadow: inset 0 2px 4px rgba(255,255,255,0.1), 0 8px 20px rgba(0,0,0,0.3);
            transform: scale(1.02);
        }
        .sidebar-item.active::before {
            content: '';
            position: absolute;
            left: -4px;
            top: 50%;
            transform: translateY(-50%);
            width: 8px;
            height: 32px;
            background: linear-gradient(180deg, #818cf8, #4338ca);
            border-radius: 0 8px 8px 0;
            box-shadow: 0 0 15px rgba(129, 140, 248, 0.8);
        }
        .sidebar-item svg {
            width: 26px;
            height: 26px;
            flex-shrink: 0;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.4));
            transition: all 0.3s ease;
        }
        .sidebar-item:hover svg, .sidebar-item.active svg {
            color: #818cf8;
            transform: scale(1.1) rotate(-5deg);
        }
        .sidebar-item .item-text {
            display: flex;
            flex-direction: column;
        }
        .sidebar-item .item-text span:last-child {
            font-size: 10px;
            font-weight: 700;
            color: rgba(165,180,252,0.7);
            margin-top: 2px;
        }

        /* Araç Marker Konteyneri ve Süzülme Animasyonu */
        .custom-vehicle-marker {
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 1.5s linear; /* Yumuşak kayma animasyonu */
        }
        .history-vehicle-marker {
            display: flex;
            align-items: center;
            justify-content: center;
            /* Transition is applied dynamically in JS to match playback speed */
        }
        
        /* Harita katman seçicinin (topright) üst menünün altında kalmaması için */
        .leaflet-top.leaflet-right {
            margin-top: 80px;
            margin-right: 20px;
        }

        /* =============================================
           PREMIUM 3D NAVBAR İKON SİSTEMİ
           ============================================= */
        
        /* 3D İkon Buton Temel Stili */
        .nav-icon-3d {
            position: relative;
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.2),
                0 4px 0 rgba(0, 0, 0, 0.3),
                0 8px 20px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }
        .nav-icon-3d::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, transparent 50%);
            pointer-events: none;
            z-index: 1;
        }
        .nav-icon-3d:hover {
            transform: translateY(-4px) scale(1.08);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.3),
                0 6px 0 rgba(0, 0, 0, 0.3),
                0 16px 30px rgba(99, 102, 241, 0.4);
        }
        .nav-icon-3d:active {
            transform: translateY(2px) scale(0.98);
            box-shadow:
                inset 0 2px 4px rgba(255, 255, 255, 0.1),
                0 1px 0 rgba(0, 0, 0, 0.3),
                0 4px 10px rgba(0, 0, 0, 0.2);
        }
        .nav-icon-3d svg {
            width: 24px;
            height: 24px;
            position: relative;
            z-index: 2;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
            transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
        }
        .nav-icon-3d:hover svg {
            transform: scale(1.15) rotate(-5deg);
            filter: drop-shadow(0 4px 8px rgba(0,0,0,0.5));
        }

        /* İkon Renk Varyasyonları */
        .nav-icon-map {
            background: linear-gradient(145deg, rgba(16, 185, 129, 0.8), rgba(5, 150, 105, 0.9));
            color: white;
        }
        .nav-icon-map:hover { box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 6px 0 rgba(0,0,0,0.3), 0 16px 30px rgba(16,185,129,0.5); }

        .nav-icon-history {
            background: linear-gradient(145deg, rgba(99, 102, 241, 0.8), rgba(67, 56, 202, 0.9));
            color: white;
        }
        .nav-icon-history:hover { box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 6px 0 rgba(0,0,0,0.3), 0 16px 30px rgba(99,102,241,0.5); }

        .nav-icon-settings {
            background: linear-gradient(145deg, rgba(245, 158, 11, 0.8), rgba(217, 119, 6, 0.9));
            color: white;
        }
        .nav-icon-settings:hover { box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 6px 0 rgba(0,0,0,0.3), 0 16px 30px rgba(245,158,11,0.5); }
        .nav-icon-settings:hover svg {
            transform: scale(1.15) rotate(90deg);
        }

        .nav-icon-home {
            background: linear-gradient(145deg, rgba(168, 85, 247, 0.8), rgba(139, 92, 246, 0.9));
            color: white;
        }
        .nav-icon-home:hover { box-shadow: inset 0 2px 4px rgba(255,255,255,0.3), 0 6px 0 rgba(0,0,0,0.3), 0 16px 30px rgba(168,85,247,0.5); }

        /* Tooltip Stili */
        .nav-tooltip {
            position: absolute;
            bottom: -42px;
            left: 50%;
            transform: translateX(-50%) translateY(8px);
            white-space: nowrap;
            padding: 6px 14px;
            border-radius: 10px;
            background: linear-gradient(145deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.95));
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.5);
            color: white;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
            opacity: 0;
            pointer-events: none;
            transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
            z-index: 100;
        }
        .nav-tooltip::before {
            content: '';
            position: absolute;
            top: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 10px;
            height: 10px;
            background: rgba(15, 23, 42, 0.95);
            border-left: 1px solid rgba(255, 255, 255, 0.15);
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            transform: translateX(-50%) rotate(45deg);
        }
        .nav-icon-3d:hover .nav-tooltip {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }

        /* Premium Arama Kutusu 3D */
        .search-3d {
            position: relative;
            box-shadow:
                inset 0 2px 6px rgba(255, 255, 255, 0.08),
                0 4px 0 rgba(0, 0, 0, 0.15),
                0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
            overflow: hidden;
        }
        .search-3d::before {
            content: '';
            position: absolute;
            top: 0; left: -100%;
            width: 50%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.05), transparent);
            animation: search-shimmer 4s ease-in-out infinite;
            z-index: 0;
        }
        .search-3d:focus-within {
            border-color: rgba(129, 140, 248, 0.6);
            box-shadow:
                inset 0 2px 6px rgba(255, 255, 255, 0.1),
                0 4px 0 rgba(0, 0, 0, 0.15),
                0 10px 30px rgba(99, 102, 241, 0.3),
                0 0 0 4px rgba(99, 102, 241, 0.15);
            transform: translateY(-2px);
        }
        @keyframes search-shimmer {
            0% { left: -100%; }
            50% { left: 200%; }
            100% { left: 200%; }
        }

        /* Aktif İkon Glow */
        @keyframes icon-glow {
            0%, 100% { box-shadow: inset 0 2px 4px rgba(255,255,255,0.2), 0 4px 0 rgba(0,0,0,0.3), 0 8px 20px rgba(0,0,0,0.3), 0 0 15px rgba(16,185,129,0.4); }
            50% { box-shadow: inset 0 2px 4px rgba(255,255,255,0.2), 0 4px 0 rgba(0,0,0,0.3), 0 8px 20px rgba(0,0,0,0.3), 0 0 25px rgba(16,185,129,0.6); }
        }
        .nav-icon-active {
            animation: icon-glow 2s ease-in-out infinite;
            border-color: rgba(255,255,255,0.3) !important;
        }

        /* Ortak Collapse Sınıfı */
        .panel-collapsed {
            transform: translateY(calc(100% - 90px)) !important;
        }

        /* =============================================
           MOBİL UYUMLULUK (RESPONSIVE)
           ============================================= */
        @media (max-width: 768px) {
            /* Üst Bar */
            #topNavbar {
                left: 10px !important; right: 10px !important; top: 10px !important;
                padding: 10px !important;
                border-radius: 1.5rem !important;
                flex-wrap: wrap;
                gap: 10px;
                justify-content: space-between;
            }
            #globalSearchWrapper {
                order: 3;
                width: 100%;
                margin-top: 5px;
            }
            .search-3d { height: 44px !important; }
            #topNavbar h1 { font-size: 1.25rem !important; }
            
            /* Sol Menü (Araç Listesi) - Alttan Çekmece */
            #blueSidebar {
                width: 100% !important;
                left: 0 !important;
                top: auto !important;
                bottom: 0 !important;
                height: 50vh !important;
                border-radius: 2rem 2rem 0 0 !important;
                z-index: 1000 !important;
                transition: transform 0.4s cubic-bezier(0.2,0.8,0.2,1) !important;
            }
            #blueSidebar.sidebar-visible { transform: translateY(0) !important; }
            #blueSidebar.sidebar-hidden { transform: translateY(120%) !important; }
            
            /* Gelişmiş Araç Paneli - Alttan Çekmece */
            #advancedVehiclePanel {
                width: 100% !important;
                left: 0 !important;
                top: auto !important;
                bottom: 0 !important;
                height: 55vh !important;
                border-radius: 2rem 2rem 0 0 !important;
                z-index: 1001 !important;
            }
            
            /* Sağ Panel (Geçmiş İzleme) - Alttan Çekmece */
            #rightHistoryPanel {
                width: 100% !important;
                left: 0 !important;
                right: 0 !important;
                top: auto !important;
                bottom: 0 !important;
                height: 55vh !important;
                border-radius: 2rem 2rem 0 0 !important;
                z-index: 1002 !important;
                transition: transform 0.5s cubic-bezier(0.2,0.8,0.2,1) !important;
            }
            /* JS'den gelen inline translateX(0) komutunu mobil için translateY(0) olarak eziyoruz */
            #rightHistoryPanel[style*="translateX(0)"] {
                transform: translateY(0) !important;
            }
            #rightHistoryPanel[style*="translateX(120%)"] {
                transform: translateY(120%) !important;
            }
            
            /* Leaflet Harita Kontrolleri */
            .leaflet-top.leaflet-right { margin-top: 130px !important; margin-right: 10px !important; }
            .leaflet-top.leaflet-left { margin-top: 130px !important; margin-left: 10px !important; }
            
            /* Misafir Görünümü İçin Harita Kontrolü Düzeltmesi (Üst bar yoksa) */
            body:not(:has(#topNavbar)) .leaflet-top.leaflet-right { margin-top: 20px !important; }
            body:not(:has(#topNavbar)) .leaflet-top.leaflet-left { margin-top: 20px !important; }
        }

    </style>
</head>
<body class="h-screen w-screen overflow-hidden bg-slate-100 font-sans antialiased text-slate-800">

    <!-- Harita Katmanı (Arka Plan) -->
    <div id="map" class="absolute inset-0 w-full h-full z-0"></div>
    
    <!-- Sokak Görünümü Paneli (Floating) -->
    <div id="streetViewPanel" class="hidden absolute bg-white rounded-2xl shadow-2xl z-[1000] overflow-hidden border border-slate-200 transition-all duration-300 transform scale-95 opacity-0" style="bottom: 20px; right: 20px; width: 420px;">
        <div class="h-10 bg-slate-900 px-4 flex items-center justify-between">
            <div class="flex items-center gap-2 text-white">
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v10.764a1 1 0 01-1.447.894L15 18M5 18l-1.447.724A1 1 0 012 17.836V7.072a1 1 0 011.447-.894L8 8m-3 10V8m6 10V8m0 10l4.553 2.276A1 1 0 0015 19.382V8.618a1 1 0 00-.553-.894L10 6m0 12V6"></path></svg>
                <span class="text-xs font-black tracking-wider uppercase">Sokak Görünümü</span>
            </div>
            <button onclick="closeStreetView()" class="text-slate-400 hover:text-white transition-colors">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>
        <div class="p-0 bg-slate-100 relative" style="height: 280px;" id="streetViewContent">
            <!-- iframe will go here -->
        </div>
        <div class="p-3 bg-white border-t border-slate-100">
            <h4 id="svPlate" class="text-sm font-black text-slate-800"></h4>
            <p id="svAddress" class="text-[10px] text-slate-500 font-semibold mt-1 leading-tight truncate"></p>
        </div>
    </div>

    <!-- ============================================= -->
    <!-- PREMIUM 3D ÜST NAVİGASYON BARI -->
    <!-- ============================================= -->
    @if(!isset($isGuest))
    <div id="topNavbar" class="absolute top-4 z-[900] flex items-center gap-6 transition-all duration-500 pointer-events-auto bg-slate-900/80 backdrop-blur-2xl border border-white/10 rounded-[2rem] shadow-[0_20px_50px_rgba(0,0,0,0.5)] px-6 py-3" style="left: 20px; right: 20px;">

        <!-- Logo Bölümü -->
        <div class="flex items-center shrink-0">
            <div class="relative w-14 h-14 rounded-2xl bg-gradient-to-br from-indigo-500/20 to-purple-500/20 flex items-center justify-center shadow-inner border border-indigo-400/30 shrink-0">
                <svg class="w-7 h-7 text-indigo-400 drop-shadow-[0_0_8px_rgba(99,102,241,0.8)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <div class="absolute -right-1 -top-1 w-3.5 h-3.5 bg-emerald-400 rounded-full border-2 border-slate-900 shadow-[0_0_10px_rgba(52,211,153,0.8)] animate-pulse"></div>
            </div>
            <div class="ml-4">
                <h1 class="text-2xl font-black text-white tracking-tight leading-none mb-1 text-shadow-sm drop-shadow-[0_2px_10px_rgba(255,255,255,0.2)]">FiloTakip</h1>
                <p class="text-[10px] font-black text-indigo-300 uppercase tracking-widest leading-none drop-shadow-md">Araç Takip Sistemi</p>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-500/90 backdrop-blur-md text-white px-4 py-2 rounded-xl font-black text-xs flex items-center gap-2 shadow-[0_8px_20px_rgba(16,185,129,0.5)] border border-emerald-400/50 shrink-0" id="successToast">
                ✅ {{ session('success') }}
            </div>
        @endif

        <!-- Premium Arama Kutusu -->
        <div class="flex-1 relative max-w-2xl mx-auto" id="globalSearchWrapper">
            <div class="search-3d flex items-center px-4 h-14 w-full relative z-[1002] rounded-2xl bg-white/5 border border-white/10 backdrop-blur-md shadow-inner transition-all hover:bg-white/10 focus-within:bg-white/10">
                <div class="relative z-10 flex items-center w-full">
                    <div class="w-8 h-8 rounded-xl bg-indigo-500/20 flex items-center justify-center shrink-0 border border-indigo-400/30">
                        <svg class="w-4 h-4 text-indigo-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input id="globalVehicleSearch" type="text" autocomplete="off" placeholder="Plaka veya lokasyon ara..." class="bg-transparent border-none outline-none text-white font-bold text-sm ml-4 w-full placeholder-slate-400 focus:ring-0 relative z-10">
                </div>
            </div>
            <!-- Arama Sonuçları Dropdown -->
            <ul id="globalSearchResults" class="absolute left-0 right-0 mt-3 bg-slate-900/95 backdrop-blur-3xl border border-white/10 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.7)] overflow-hidden hidden z-[1001] custom-scrollbar" style="max-height: 350px; overflow-y: auto;">
                <!-- JS ile Doldurulacak -->
            </ul>
        </div>

        <!-- 3D İkon Butonları -->
        <div class="flex items-center gap-3 shrink-0">

            <!-- 🗺️ Canlı Harita -->
            <button class="nav-icon-3d nav-icon-map nav-icon-active" onclick="window.location.reload();" title="Canlı Harita">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path></svg>
                <span class="nav-tooltip">🗺️ Canlı Harita</span>
            </button>

            <!-- 📊 Raporlar -->
            <a href="{{ route('vehicle-tracking.reports') }}" class="nav-icon-3d nav-icon-reports" style="background-color: rgba(245, 158, 11, 0.1); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);" title="Raporlar">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <span class="nav-tooltip">📊 Raporlar</span>
            </a>

            <!-- ⏱️ Geçmiş İzleme -->
            <button class="nav-icon-3d nav-icon-history" onclick="openNavHistoryMode()" title="Geçmiş İzleme">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span class="nav-tooltip">⏱️ Araç Geçmiş İzleme</span>
            </button>

            <!-- ⚙️ Cihaz Tanımlamaları -->
            <a href="{{ route('vehicle-tracking.definitions') }}" class="nav-icon-3d nav-icon-settings" title="Cihaz Tanımlamaları">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span class="nav-tooltip">⚙️ Cihaz Tanımlamaları</span>
            </a>

            <!-- 🏠 Ana Sayfa (Panele Dön) -->
            <a href="{{ route('dashboard') }}" class="nav-icon-3d nav-icon-home" title="Ana Sayfa">
                <svg fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1"></path></svg>
                <span class="nav-tooltip">🏠 Ana Sayfaya Dön</span>
            </a>
            
            <!-- Notification Bell -->
            <div class="relative group">
                <button onclick="toggleNotificationDropdown(event)" title="Bildirimler"
                   class="w-11 h-11 rounded-2xl flex items-center justify-center bg-rose-500/10 text-rose-400 hover:bg-rose-500/20 hover:scale-105 hover:-translate-y-1 transition-all duration-300 shadow-[0_0_15px_rgba(244,63,94,0.2)] relative">
                   <i class="fa-solid fa-bell text-lg drop-shadow-md"></i>
                   <span id="notificationBadge" class="absolute -top-1 -right-1 bg-rose-500 text-white text-[10px] font-bold w-5 h-5 flex items-center justify-center rounded-full border-2 border-slate-900 hidden shadow-[0_0_10px_rgba(244,63,94,0.8)]">0</span>
                </button>
                
                <!-- Notification Dropdown -->
                <div id="notificationDropdown" style="background-color: rgba(15, 23, 42, 0.95); border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 20px 40px rgba(0,0,0,0.6); backdrop-filter: blur(16px);" class="hidden absolute right-0 mt-3 w-80 rounded-2xl overflow-hidden z-[1000] opacity-0 translate-y-2 transition-all duration-300">
                    <div style="background-color: rgba(15, 23, 42, 1); border-bottom: 1px solid rgba(255,255,255,0.05);" class="p-4 flex justify-between items-center">
                        <h3 class="text-white font-bold tracking-wide">Bildirimler</h3>
                        <button onclick="clearAllNotifications(event)" class="text-xs text-slate-400 hover:text-white transition-colors">Tümünü Sil</button>
                    </div>
                    <div id="notificationList" class="max-h-80 overflow-y-auto custom-scrollbar p-2">
                        <!-- Notifications will be injected here -->
                        <div class="p-4 text-center text-slate-500 text-sm italic">Henüz bildirim yok</div>
                    </div>
                </div>
            </div>

        </div>

    </div>
    
    <!-- Bottom Right Toast Container -->
    <div id="toastContainer" class="fixed bottom-6 right-6 z-[9999] flex flex-col gap-3 pointer-events-none"></div>
    <!-- End of topNavbar -->
    @endif

    <!-- Cihaz Tanımlama Modalı -->
    <div id="imeiModal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-md transition-all duration-300">
        <div class="relative w-full max-w-md rounded-[32px] bg-slate-900/90 shadow-[0_30px_60px_rgba(0,0,0,0.8)] border border-white/10 scale-95 opacity-0 transition-all duration-300 overflow-hidden" id="imeiModalContent">
            <div class="absolute inset-0 bg-gradient-to-br from-indigo-500/20 to-purple-500/20 pointer-events-none"></div>
            <form action="{{ route('vehicle-tracking.assign-imei') }}" method="POST" class="relative z-10">
                @csrf
                <input type="hidden" name="vehicle_id" id="modalVehicleId">
                
                <div class="p-8">
                    <div class="flex items-center justify-between mb-8">
                        <div class="flex items-center gap-4">
                            <div class="h-14 w-14 rounded-2xl bg-indigo-500/20 flex items-center justify-center text-indigo-400 text-2xl border border-indigo-500/30 shadow-inner drop-shadow-md">📱</div>
                            <div>
                                <h3 class="text-xl font-black text-white text-shadow-sm">Cihaz Ekle</h3>
                                <p class="text-[10px] font-bold text-indigo-300 uppercase tracking-widest mt-1" id="modalVehiclePlate">Plaka</p>
                            </div>
                        </div>
                        <button type="button" onclick="closeImeiModal()" class="h-10 w-10 rounded-xl bg-white/5 text-slate-400 hover:bg-rose-500/20 hover:text-rose-400 border border-transparent hover:border-rose-500/30 transition-all flex items-center justify-center group">
                            <svg class="w-5 h-5 group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-[11px] font-black uppercase tracking-widest text-slate-300 mb-2">Cihaz IMEI Numarası</label>
                            <input type="text" name="device_imei" id="modalDeviceImei" 
                                class="w-full rounded-2xl border border-white/10 bg-black/30 px-5 py-4 text-white font-mono text-base focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/20 transition-all outline-none shadow-inner"
                                placeholder="Örn: 353210110128749">
                            <p class="text-[10px] text-slate-400 mt-3 font-bold">GPS cihazının arkasındaki 15 haneli numarayı giriniz.</p>
                        </div>
                    </div>

                    <div class="mt-10">
                        <button type="submit" class="w-full py-4 rounded-2xl bg-indigo-500 hover:bg-indigo-400 text-white font-black text-sm uppercase tracking-widest hover:-translate-y-1 transition-all shadow-[0_10px_20px_rgba(99,102,241,0.4)] hover:shadow-[0_15px_25px_rgba(99,102,241,0.6)] border border-indigo-400">
                            Kaydet ve Bağla
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- SOL ARAÇ DETAY PANELİ (AŞAMA 2 & 3 & 4) -->
    <!-- ========================================== -->
    @if(!isset($isGuest))
    <div id="advancedVehiclePanel" class="hidden absolute flex flex-col premium-glass-panel rounded-3xl overflow-hidden transition-all duration-500" style="left: 20px; top: 90px; bottom: 20px; width: 380px; z-index: 9999;">
        <!-- Başlık Kısmı (Plaka ve Butonlar) -->
        <div class="px-6 py-5 border-b border-white/10 flex justify-between items-center relative overflow-hidden">
            <div class="absolute inset-0 bg-gradient-to-r from-indigo-500/10 to-transparent pointer-events-none"></div>
            <div class="flex items-center gap-4 relative z-10">
                <div class="relative w-4 h-4 flex items-center justify-center">
                    <div class="absolute inset-0 rounded-full animate-ping opacity-50" id="advPanelStatusGlow"></div>
                    <div class="w-3 h-3 rounded-full bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.8)] transition-colors duration-500 relative z-10" id="advPanelStatusDot"></div>
                </div>
                <div>
                    <h2 class="text-lg font-black text-white tracking-wide text-shadow-sm" id="advPanelPlate">42 C 0051</h2>
                    <p class="text-[11px] font-bold text-indigo-300 uppercase tracking-widest mt-0.5" id="advPanelDriver">Şoför Seçilmedi</p>
                </div>
            </div>
            <div class="flex items-center gap-1 relative z-10">
                <button onclick="closeAdvancedVehiclePanel()" class="w-8 h-8 rounded-xl bg-white/5 hover:bg-rose-500/20 hover:text-rose-400 flex justify-center items-center text-slate-400 transition-all border border-transparent hover:border-rose-500/30">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
        </div>

        <!-- Sekme Seçici (Dropdown) -->
        <div class="p-4 border-b border-white/10 bg-black/20">
            <div class="relative">
                <select id="advPanelTabSelect" onchange="switchAdvPanelTab(this.value)" class="w-full appearance-none bg-slate-800/50 border border-white/10 text-white py-3 pl-4 pr-10 rounded-xl text-sm font-bold shadow-inner focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all cursor-pointer">
                    <option value="tab-realtime" class="bg-slate-800">Anlık Araç Kullanımı</option>
                    <option value="tab-history" class="bg-slate-800">Araç Geçmişi</option>
                    <option value="tab-alarms" class="bg-slate-800">Aracın Alarmları</option>
                    <option value="tab-commands" class="bg-slate-800">Araç Komutları</option>
                    <option value="tab-reports" class="bg-slate-800">Raporlar</option>
                    <option value="tab-config" class="bg-slate-800">Araç Konfigürasyonu</option>
                    <option value="tab-routes" class="bg-slate-800">Rota Listesi</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-indigo-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"></path></svg>
                </div>
            </div>
        </div>

        <!-- Sekme İçerikleri Konteyneri -->
        <div class="flex-1 overflow-y-auto custom-scrollbar relative">
            
            <!-- Tab 1: Anlık Araç Kullanımı (KPI KARTLARI) -->
            <div id="tab-realtime" class="p-5 flex flex-col h-full gap-5">
                
                <!-- Temel Bilgi (Hız ve Kontak) -->
                <div class="bg-white/5 backdrop-blur-md p-5 rounded-3xl shadow-[0_8px_32px_rgba(0,0,0,0.3)] border border-white/10 flex items-center justify-between relative overflow-hidden group">
                    <div class="absolute -right-10 -top-10 w-32 h-32 bg-indigo-500/20 rounded-full blur-3xl group-hover:bg-indigo-500/30 transition-all duration-500"></div>
                    <div class="relative z-10">
                        <div class="text-[10px] font-black text-indigo-300 uppercase tracking-[0.2em] mb-1">Şu Anki Hız</div>
                        <div class="text-3xl font-black text-white drop-shadow-[0_0_15px_rgba(255,255,255,0.3)]" id="advTabHiz">0 <span class="text-sm text-indigo-200">km/s</span></div>
                    </div>
                    <div class="text-right relative z-10">
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-1">Kontak</div>
                        <div class="text-sm font-black text-emerald-400 drop-shadow-[0_0_10px_rgba(52,211,153,0.5)]" id="advTabKontak">-</div>
                    </div>
                </div>
                
                <!-- Adres -->
                <div class="bg-white/5 backdrop-blur-md p-4 rounded-2xl shadow-inner border border-white/5 flex gap-3 items-start">
                    <div class="mt-0.5 text-indigo-400"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.243-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg></div>
                    <div>
                        <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Mevcut Konum</div>
                        <div class="text-xs font-bold text-slate-200 leading-relaxed" id="advTabAdres">Adres Yükleniyor...</div>
                    </div>
                </div>

                <!-- 3D Animasyonlu KPI Kartları -->
                <div class="grid grid-cols-2 gap-4 mt-1">
                    <!-- KM KPI -->
                    <div class="relative overflow-hidden premium-glass-panel rounded-3xl p-5 shadow-[0_15px_35px_rgba(37,99,235,0.4)] border border-blue-400/30 transform hover:-translate-y-2 hover:shadow-[0_20px_40px_rgba(37,99,235,0.6)] transition-all duration-300 group cursor-default">
                        <div class="absolute -right-4 -top-4 w-20 h-20 bg-white/20 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700"></div>
                        <div class="relative z-10 flex flex-col h-full justify-between">
                            <svg class="w-7 h-7 mb-4 drop-shadow-md" style="color: #93c5fd;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-widest mb-1 opacity-80" style="color: #bfdbfe;">Bugünkü KM</div>
                                <div class="text-xl font-black text-white tracking-tight drop-shadow-lg" id="advTabMesafe">0.0 km</div>
                            </div>
                        </div>
                    </div>

                    <!-- Hız KPI -->
                    <div class="relative overflow-hidden premium-glass-panel rounded-3xl p-5 shadow-[0_15px_35px_rgba(16,185,129,0.4)] border border-emerald-400/30 transform hover:-translate-y-2 hover:shadow-[0_20px_40px_rgba(16,185,129,0.6)] transition-all duration-300 group cursor-default">
                        <div class="absolute -right-4 -bottom-4 w-20 h-20 bg-white/20 rounded-full blur-2xl group-hover:scale-150 transition-transform duration-700"></div>
                        <div class="relative z-10 flex flex-col h-full justify-between">
                            <svg class="w-7 h-7 mb-4 drop-shadow-md" style="color: #6ee7b7;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-widest mb-1 opacity-80" style="color: #a7f3d0;">Maks. Hız</div>
                                <div class="text-xl font-black text-white tracking-tight drop-shadow-lg" id="advTabMaxHiz">-- km/s</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Elektrik & Kontak KPI (Geniş) -->
                    <div class="col-span-2 relative overflow-hidden bg-gradient-to-r from-slate-800/90 to-slate-900/90 backdrop-blur-xl rounded-3xl p-5 shadow-[0_15px_30px_rgba(0,0,0,0.5)] border border-slate-600/50 transform hover:-translate-y-1 hover:border-slate-500/80 transition-all duration-300 flex justify-between items-center group cursor-default">
                        <div class="absolute -left-10 top-0 w-32 h-32 bg-yellow-500/10 rounded-full blur-3xl group-hover:bg-yellow-500/20 transition-colors duration-700"></div>
                        <div class="relative z-10">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Araç Voltajı</div>
                            <div id="advTabVoltageContainer" class="text-xl font-black text-white flex items-center gap-2 drop-shadow-md">
                                <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                <span id="advTabVoltage" class="text-slate-400 text-base">Veri Yok</span>
                            </div>
                        </div>
                        <div class="text-right relative z-10">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">İlk Kontak (Bugün)</div>
                            <div class="text-lg font-black text-white drop-shadow-md" id="advTabFirstIgnition">08:30</div>
                        </div>
                    </div>
                </div>

                <!-- Sensör Barı (Bottom) -->
                <div class="bg-gradient-to-r from-red-600/90 to-rose-700/90 backdrop-blur-md rounded-2xl text-white flex justify-between items-center px-5 py-3.5 text-[11px] font-bold mt-auto transition-colors duration-500 shadow-[0_10px_20px_rgba(225,29,72,0.4)] border border-red-400/30" id="advTabSensorBar">
                    <div class="flex items-center gap-1.5" title="Yükseklik"><svg class="w-4 h-4 text-red-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"></path></svg> <span id="advTabAltitude" class="drop-shadow-sm">0 m</span></div>
                    <div class="flex items-center gap-1.5" title="Uydu Sayısı"><svg class="w-4 h-4 text-red-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"></path></svg> <span id="advTabSatellites" class="drop-shadow-sm">0</span></div>
                    <div class="flex items-center gap-1.5" title="Kontak Durumu"><svg class="w-4 h-4 text-red-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg> <span id="advTabIgnitionStatus" class="drop-shadow-sm">-</span></div>
                </div>
            </div>

            <!-- Tab 2: Araç Geçmişi -->
            <div id="tab-history" class="hidden p-6 flex flex-col gap-6">
                <div class="flex flex-col gap-2 relative">
                    <div class="absolute -left-6 top-0 bottom-0 w-1 bg-indigo-500 rounded-r-full shadow-[0_0_10px_rgba(99,102,241,0.8)]"></div>
                    <label class="text-[10px] font-black text-indigo-300 uppercase tracking-widest">Hızlı Tarih Filtresi</label>
                    <div class="relative group">
                        <select id="advHistoryFastFilter" onchange="toggleCustomDatesAdv()" class="w-full appearance-none bg-white/5 border border-white/10 text-white py-3.5 px-5 rounded-2xl text-sm font-bold shadow-inner focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition-all cursor-pointer backdrop-blur-md group-hover:bg-white/10">
                            <option value="last_1_hour" class="bg-slate-800 text-white">Son 1 Saat</option>
                            <option value="last_3_hours" class="bg-slate-800 text-white">Son 3 Saat</option>
                            <option value="today" class="bg-slate-800 text-white">Bugün</option>
                            <option value="yesterday" class="bg-slate-800 text-white">Dün</option>
                            <option value="last_3_days" class="bg-slate-800 text-white">Son 3 Gün</option>
                            <option value="custom" class="bg-slate-800 text-white">Detaylı Aralık</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-indigo-400 group-hover:text-indigo-300 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>
                
                <div id="advHistoryCustomDates" class="hidden flex-col gap-4 p-5 bg-black/20 rounded-2xl border border-white/5 shadow-inner">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Başlangıç Tarihi</label>
                        <input type="datetime-local" id="advHistoryStart" class="w-full bg-slate-900/50 border border-white/10 text-white py-3 px-4 rounded-xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                    </div>
                    <div>
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 block">Bitiş Tarihi</label>
                        <input type="datetime-local" id="advHistoryEnd" class="w-full bg-slate-900/50 border border-white/10 text-white py-3 px-4 rounded-xl text-xs font-bold focus:ring-2 focus:ring-indigo-500 outline-none transition-all">
                    </div>
                </div>

                <button onclick="startAdvancedHistoryPlayback()" class="relative w-full mt-2 group overflow-hidden rounded-2xl">
                    <div class="absolute inset-0 bg-gradient-to-r from-emerald-500 to-teal-500 transition-transform duration-500 group-hover:scale-105"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-emerald-400 to-teal-400 opacity-0 group-hover:opacity-100 transition-opacity duration-500 blur-md"></div>
                    <div class="relative px-6 py-4 flex items-center justify-center gap-3">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <span class="font-black text-white text-sm tracking-widest uppercase text-shadow-sm">Geçmişi Getir</span>
                    </div>
                </button>
            </div>

            <!-- Diğer Tablar (Yakında) -->
            <div id="tab-other" class="hidden p-8 text-center text-slate-400 text-sm font-medium flex flex-col items-center justify-center min-h-[300px]">
                <div class="w-16 h-16 bg-white/5 rounded-2xl flex items-center justify-center mb-4 border border-white/10 shadow-inner">
                    <svg class="w-8 h-8 text-indigo-400/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                </div>
                Bu modül arayüzü yakında aktif edilecektir.
            </div>

            <!-- Geçmiş Özeti (History Summary - Sadece Geçmiş Modunda Açılır) -->
            <div id="advHistorySummary" class="hidden flex-1 overflow-y-auto bg-transparent p-6 flex flex-col gap-6 custom-scrollbar" style="min-height: 400px;">
            <div class="relative overflow-hidden bg-gradient-to-br from-indigo-500/20 to-purple-500/20 p-5 rounded-3xl border border-indigo-500/30 shadow-inner">
                <div class="absolute -right-4 -top-4 w-20 h-20 bg-indigo-500/30 rounded-full blur-2xl"></div>
                <p class="text-[10px] font-black text-indigo-300 uppercase tracking-widest mb-1 relative z-10">Toplam Mesafe</p>
                <div class="text-4xl font-black text-white relative z-10 drop-shadow-md" id="advSumTotalKm">0.0<span class="text-sm text-indigo-200 font-bold ml-1">km</span></div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 pb-6 border-b border-white/10">
                <div class="bg-white/5 p-4 rounded-2xl border border-white/5 text-center shadow-inner">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Ortalama Hız</p>
                    <div class="text-2xl font-black text-white drop-shadow-md" id="advSumAvgSpd">0<span class="text-[10px] text-slate-400 font-bold ml-1">km/sa</span></div>
                </div>
                <div class="bg-white/5 p-4 rounded-2xl border border-white/5 text-center shadow-inner">
                    <p class="text-[9px] font-black text-emerald-400/80 uppercase tracking-widest mb-1">Azami Hız</p>
                    <div class="text-2xl font-black text-emerald-400 drop-shadow-md" id="advSumMaxSpd">0<span class="text-[10px] text-emerald-400/60 font-bold ml-1">km/sa</span></div>
                </div>
            </div>
            
            <!-- Trip Özeti Detayları (Başlangıç/Bitiş) -->
            <!-- Trip Özeti Detayları (Başlangıç/Bitiş) -->
            <div class="flex flex-col gap-4 relative pl-4 border-l-2 border-dashed border-white/20 hidden" id="advSumRouteDetails">
                <!-- JS ile Doldurulacak -->
            </div>
            
            <button onclick="document.getElementById('rightHistoryPanel').style.transform = 'translateX(0)';" class="mt-2 py-3 rounded-xl bg-white/5 hover:bg-white/10 text-xs font-black text-indigo-400 hover:text-indigo-300 text-center w-full transition-colors border border-white/5">SEFER LİSTESİNİ GÖR</button>
            
            <!-- Pasta Grafik -->
            <div class="pt-2 border-t border-white/10 flex items-center justify-between pb-6">
                <div class="w-24 h-24 rounded-full shadow-[0_0_20px_rgba(0,0,0,0.5)] border-4 border-slate-800" id="advSumPieChart" style="background: conic-gradient(#ef4444 0% 0%, #3b82f6 0% 0%, #f43f5e 0% 0%);"></div>
                <div class="flex flex-col gap-3 text-[10px] font-bold">
                    <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-blue-500 shadow-[0_0_10px_rgba(59,130,246,0.8)]"></div> <span class="text-white w-14">Hareketli</span> <span id="advSumMovPct" class="text-blue-300 font-black">-%</span></div>
                    <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.8)]"></div> <span class="text-white w-14">Duran</span> <span id="advSumStpPct" class="text-red-300 font-black">-%</span></div>
                    <div class="flex items-center gap-2"><div class="w-3 h-3 rounded-full bg-purple-500 shadow-[0_0_10px_rgba(168,85,247,0.8)]"></div> <span class="text-white w-14">Rölanti</span> <span id="advSumIdlPct" class="text-purple-300 font-black">-%</span></div>
                </div>
            </div>
        </div>
        <!-- End of advHistorySummary -->
        
    </div>
    <!-- End of advPanelTabsContainer -->
</div>
<!-- End of advancedVehiclePanel -->
@endif

    <!-- ========================================== -->
    <!-- ========================================== -->
    <!-- PREMIUM SAĞ GEÇMİŞ İZLEME PANELİ -->
    <!-- ========================================== -->
    <div id="rightHistoryPanel" class="fixed z-[9999] flex flex-col premium-glass-panel rounded-[2rem] overflow-hidden transition-transform duration-500 shadow-[0_30px_60px_rgba(0,0,0,0.7)]" style="top: 20px; bottom: 20px; right: 20px; width: 420px; transform: translateX(120%);">
        
        <!-- Üst Başlık ve Kapat -->
        <div class="px-6 py-5 border-b border-white/10 flex justify-between items-center bg-slate-900/50 backdrop-blur-md shrink-0">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center border border-indigo-500/30 shadow-[0_0_15px_rgba(99,102,241,0.2)]">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                </div>
                <div>
                    <h2 class="text-xl font-black text-white tracking-wide text-shadow-sm">Geçmiş İzleme</h2>
                    <p class="text-[10px] font-bold text-indigo-300 uppercase tracking-widest mt-0.5">Rota ve Playback</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button onclick="toggleMobileHistoryPanel()" class="w-10 h-10 rounded-xl bg-blue-500/10 hover:bg-blue-500/20 flex justify-center items-center text-blue-400 transition-all border border-blue-500/20" title="Paneli Küçült/Büyüt">
                    <svg id="mobileCollapseIcon" class="w-5 h-5 transition-transform duration-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"></path></svg>
                </button>
                @if(!isset($isGuest))
                <button onclick="openShareModal()" class="w-10 h-10 rounded-xl bg-emerald-500/10 hover:bg-emerald-500/20 flex justify-center items-center text-emerald-400 hover:text-emerald-300 transition-all border border-emerald-500/20 hover:border-emerald-500/50" title="Kaydı Paylaş">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path></svg>
                </button>
                @endif
                <button onclick="openIconModal()" class="w-10 h-10 rounded-xl bg-indigo-500/10 hover:bg-indigo-500/20 flex justify-center items-center text-indigo-400 hover:text-indigo-300 transition-all border border-indigo-500/20 hover:border-indigo-500/50" title="Araç İkonunu Değiştir">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                </button>
                @if(!isset($isGuest))
                <button onclick="exitHistoryMode()" class="w-10 h-10 rounded-xl bg-white/5 hover:bg-rose-500/20 flex justify-center items-center text-slate-400 hover:text-rose-400 transition-all border border-transparent hover:border-rose-500/50">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
                @endif
            </div>
        </div>

        <div class="flex-1 overflow-y-auto custom-scrollbar p-6 space-y-6">
            
            <!-- Bölüm 1: Seçimler (Araç ve Tarih) -->
            @if(!isset($isGuest))
            <div class="space-y-4 bg-black/20 p-5 rounded-2xl border border-white/5 shadow-inner">
                <!-- Araç Seçimi -->
                <div class="relative z-50" id="vehicleSearchContainer">
                    <input type="hidden" id="arventoVehicleSelect" value="">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 pl-1">Araç Seç</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <input type="text" id="vehicleSearchInput" onkeyup="filterVehicles()" onclick="toggleVehicleDropdown(event)" placeholder="Plaka Ara..." class="w-full pl-10 pr-4 py-3 text-sm font-bold text-white bg-slate-800/50 border border-white/10 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500 transition-all placeholder:text-slate-500" autocomplete="off">
                    </div>
                    <!-- Araç Listesi (Dropdown) -->
                    <ul id="vehicleDropdownList" class="hidden absolute left-0 right-0 mt-2 bg-slate-900 border border-white/10 rounded-xl shadow-[0_15px_40px_rgba(0,0,0,0.8)] max-h-48 overflow-y-auto custom-scrollbar z-[10005] p-2">
                        @foreach($vehicles as $v)
                            @if($v->device_imei)
                            <li class="vehicle-option px-4 py-2.5 text-xs font-bold text-slate-300 hover:bg-indigo-500 hover:text-white rounded-lg cursor-pointer transition-colors flex items-center gap-3" onclick="selectVehicle('{{ $v->id }}', '{{ $v->plate }}')">
                                <div class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)]"></div>
                                {{ $v->plate }}
                            </li>
                            @endif
                        @endforeach
                        <li id="noVehicleResult" class="hidden px-4 py-3 text-xs font-bold text-slate-500 text-center">Sonuç bulunamadı</li>
                    </ul>
                </div>

                <!-- Tarih Seçimi -->
                <div class="relative">
                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 pl-1">Zaman Aralığı</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                            <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <select id="arventoDateSelect" onchange="checkCustomDateFilter()" class="w-full pl-10 pr-4 py-3 text-sm font-bold text-white bg-slate-800/50 border border-white/10 rounded-xl appearance-none outline-none focus:ring-2 focus:ring-indigo-500 cursor-pointer">
                            <option value="today" class="bg-slate-800 text-white">Bugün</option>
                            <option value="yesterday" class="bg-slate-800 text-white">Dün</option>
                            <option value="last_1_hour" class="bg-slate-800 text-white">Son 1 Saat</option>
                            <option value="last_3_hours" class="bg-slate-800 text-white">Son 3 Saat</option>
                            <option value="last_3_days" class="bg-slate-800 text-white">Son 3 Gün</option>
                            <option value="custom" class="bg-slate-800 text-white">Özel Tarih Seç</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </div>
                    </div>
                </div>

                <button onclick="fetchHistoryData()" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-indigo-500 to-purple-500 hover:from-indigo-400 hover:to-purple-400 text-white font-black text-xs tracking-widest uppercase transition-all shadow-[0_10px_20px_rgba(99,102,241,0.4)] hover:shadow-[0_10px_25px_rgba(99,102,241,0.6)] hover:-translate-y-0.5 mt-2">
                    Kayıtları Getir
                </button>
            </div>
            @else
            <!-- Misafir İçin Seçilen Araç Bilgisi -->
            <div class="bg-indigo-500/10 border border-indigo-500/20 p-4 rounded-2xl flex flex-col items-center justify-center text-center">
                <div class="text-[10px] font-black text-indigo-300 uppercase tracking-widest mb-1">Araç Plakası</div>
                <div class="text-xl font-black text-white">{{ $shared->vehicle->plate ?? 'Bilinmeyen Araç' }}</div>
            </div>
            @endif

            <!-- Bölüm 2: Playback Kontrolleri -->
            <div id="rightPlaybackContainer" class="bg-gradient-to-br from-slate-800 to-slate-900 p-5 rounded-2xl border border-white/10 shadow-[0_10px_30px_rgba(0,0,0,0.5)] opacity-50 pointer-events-none transition-all duration-300">
                
                <div class="flex items-center justify-between mb-4 hidden">
                    <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest">Oynatma Kontrolü</span>
                    <span class="text-xs font-mono font-black text-emerald-400 bg-emerald-500/10 px-2 py-1 rounded border border-emerald-500/20" id="playerCurrentSpeed">0 km/s</span>
                </div>

                <!-- YENİ EKLENEN ARVENTO TARZI KPI ALANI -->
                <div class="mb-5 flex flex-col items-center">
                    <!-- Tarih ve Saat -->
                    <div class="text-sm font-black text-white mb-1 tracking-wider text-shadow-sm" id="playbackCurrentDateTime">--.--.---- --:--:--</div>
                    <!-- Adres / Koordinat -->
                    <div class="text-[10px] font-bold text-slate-400 text-center mb-6 min-h-[30px] line-clamp-2 px-2" id="playbackCurrentAddress">Koordinat bekleniyor...</div>
                    
                    <!-- Speedometer -->
                    <div class="relative w-48 h-24 overflow-hidden mb-3">
                        <svg viewBox="0 0 100 50" class="w-full h-full overflow-visible drop-shadow-[0_0_15px_rgba(59,130,246,0.3)]">
                            <!-- Arka plan yayı (Gri) -->
                            <path d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="12" stroke-linecap="round" />
                            <!-- Dolgu yayı (Renkli) -->
                            <path id="speedGaugePath" d="M 10 50 A 40 40 0 0 1 90 50" fill="none" stroke="url(#speedGradient)" stroke-width="12" stroke-linecap="round" stroke-dasharray="125.6" stroke-dashoffset="125.6" class="transition-all duration-500 ease-out" />
                            <defs>
                                <linearGradient id="speedGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#3b82f6" />
                                    <stop offset="50%" stop-color="#10b981" />
                                    <stop offset="100%" stop-color="#ef4444" />
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute bottom-0 left-0 right-0 text-center flex flex-col items-center">
                            <div class="text-3xl font-black text-white drop-shadow-[0_0_15px_rgba(255,255,255,0.5)] leading-none" id="liveSpeedValue">0</div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mt-1">km/sa</div>
                        </div>
                    </div>

                    <!-- Odometer -->
                    <div class="bg-black/40 border border-white/10 p-2 rounded-xl flex gap-1 shadow-inner relative z-10 mb-2">
                        <div class="bg-slate-800 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded border border-white/5" id="odo_1">0</div>
                        <div class="bg-slate-800 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded border border-white/5" id="odo_2">0</div>
                        <div class="bg-slate-800 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded border border-white/5" id="odo_3">0</div>
                        <div class="bg-slate-800 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded border border-white/5" id="odo_4">0</div>
                        <div class="bg-slate-800 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded border border-white/5" id="odo_5">0</div>
                        <div class="text-white font-black text-lg self-end pb-0.5 mx-0.5">,</div>
                        <div class="bg-indigo-600 text-white font-mono font-bold text-lg w-6 h-8 flex items-center justify-center rounded shadow-[0_0_10px_rgba(79,70,229,0.5)] border border-indigo-400/50" id="odo_6">0</div>
                        <div class="text-[9px] font-bold text-slate-400 self-end pb-1 ml-1">km</div>
                    </div>
                    
                    <div class="text-[10px] font-bold text-slate-300 mt-2 flex items-center gap-2 bg-slate-800/50 px-3 py-1.5 rounded-lg border border-white/5">
                        <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shadow-[0_0_8px_rgba(16,185,129,0.8)]"></div>
                        Hareket Süresi: <span id="liveDurationValue" class="font-mono font-black text-indigo-300 drop-shadow-md">00:00:00</span>
                    </div>
                </div>

                <!-- Range Slider -->
                <div class="mb-4">
                    <div class="flex justify-between text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">
                        <span>İlerleme</span>
                        <span id="playerCurrentTime" class="text-white">--:--</span>
                    </div>
                    <input type="range" id="playerSlider" min="0" max="100" value="0" class="w-full h-2 bg-white/10 rounded-full appearance-none cursor-pointer outline-none" style="background: linear-gradient(to right, #6366f1 0%, #6366f1 0%, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.1) 100%);">
                </div>

                <!-- Butonlar -->
                <div class="flex items-center gap-3">
                    <button onclick="togglePlayback()" id="playPauseBtn" class="w-14 h-14 rounded-2xl bg-indigo-500 hover:bg-indigo-400 flex items-center justify-center text-white shadow-[0_0_20px_rgba(99,102,241,0.5)] border border-indigo-400 transition-all shrink-0">
                        <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"></path></svg>
                    </button>
                    <button onclick="stopPlayback()" class="w-12 h-12 rounded-xl bg-white/5 hover:bg-rose-500/20 flex items-center justify-center text-slate-300 hover:text-rose-400 hover:border-rose-500/50 border border-white/10 transition-all shrink-0">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8 7a1 1 0 00-1 1v4a1 1 0 001 1h4a1 1 0 001-1V8a1 1 0 00-1-1H8z" clip-rule="evenodd"></path></svg>
                    </button>
                    <div class="flex-1 flex flex-wrap gap-1 justify-end" id="speedMultipliers">
                        <button onclick="setPlaybackSpeed(1)" class="w-8 h-6 rounded bg-indigo-500 border border-indigo-400 text-[9px] font-black text-white transition-all speed-btn active-speed">1x</button>
                        <button onclick="setPlaybackSpeed(5)" class="w-8 h-6 rounded bg-white/5 border border-white/10 text-[9px] font-black text-slate-400 hover:bg-indigo-500 hover:text-white transition-all speed-btn">5x</button>
                        <button onclick="setPlaybackSpeed(10)" class="w-8 h-6 rounded bg-white/5 border border-white/10 text-[9px] font-black text-slate-400 hover:bg-indigo-500 hover:text-white transition-all speed-btn">10x</button>
                        <button onclick="setPlaybackSpeed(25)" class="w-8 h-6 rounded bg-white/5 border border-white/10 text-[9px] font-black text-slate-400 hover:bg-indigo-500 hover:text-white transition-all speed-btn">25x</button>
                        <button onclick="setPlaybackSpeed(50)" class="w-8 h-6 rounded bg-white/5 border border-white/10 text-[9px] font-black text-slate-400 hover:bg-indigo-500 hover:text-white transition-all speed-btn">50x</button>
                    </div>
                </div>

            </div>

            <!-- Bölüm 3: KPI Özet -->
            <div id="rightHistorySummary" class="flex flex-col gap-5 opacity-50 pointer-events-none transition-all duration-300 pb-10">
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-gradient-to-br from-indigo-900/40 to-indigo-800/20 border border-indigo-500/30 p-6 rounded-[2rem] flex flex-col items-center justify-center text-center shadow-[0_10px_30px_rgba(79,70,229,0.2)]">
                        <div class="text-[10px] font-black text-indigo-300 uppercase tracking-[0.2em] mb-2 drop-shadow-md">Toplam Mesafe</div>
                        <div class="text-3xl font-black text-white tracking-tight" id="summaryTotalDistance">0<span class="text-sm font-bold text-indigo-300 ml-1">km</span></div>
                    </div>
                    <div class="bg-gradient-to-br from-slate-800/40 to-slate-800/20 border border-slate-600/30 p-6 rounded-[2rem] flex flex-col items-center justify-center text-center shadow-[0_10px_30px_rgba(0,0,0,0.2)]">
                        <div class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em] mb-2 drop-shadow-md">Maksimum Hız</div>
                        <div class="text-3xl font-black text-white tracking-tight" id="summaryMaxSpeed">0<span class="text-sm font-bold text-slate-400 ml-1">km/s</span></div>
                    </div>
                </div>
                <!-- Premium Pasta Grafik -->
                <div class="bg-slate-900/60 p-6 rounded-[2rem] border border-white/10 flex items-center justify-center gap-8 shadow-inner backdrop-blur-sm">
                    <div class="w-24 h-24 rounded-full shadow-[0_0_20px_rgba(0,0,0,0.5)] border-4 border-slate-800 relative flex items-center justify-center" id="summaryPieChart" style="background: conic-gradient(#ef4444 0% 0%, #3b82f6 0% 0%, #f43f5e 0% 0%);">
                        <div class="w-14 h-14 bg-slate-900 rounded-full absolute"></div>
                    </div>
                    <div class="flex flex-col gap-3 text-xs font-bold">
                        <div class="flex items-center gap-3"><div class="w-3 h-3 rounded-full bg-blue-500 shadow-[0_0_10px_rgba(59,130,246,0.8)]"></div> <span class="text-slate-300 w-16 tracking-wide">Hareketli</span> <span id="summaryMovPct" class="text-blue-300 font-black text-sm">-%</span></div>
                        <div class="flex items-center gap-3"><div class="w-3 h-3 rounded-full bg-red-500 shadow-[0_0_10px_rgba(239,68,68,0.8)]"></div> <span class="text-slate-300 w-16 tracking-wide">Duran</span> <span id="summaryStpPct" class="text-red-300 font-black text-sm">-%</span></div>
                        <div class="flex items-center gap-3"><div class="w-3 h-3 rounded-full bg-purple-500 shadow-[0_0_10px_rgba(168,85,247,0.8)]"></div> <span class="text-slate-300 w-16 tracking-wide">Rölanti</span> <span id="summaryIdlPct" class="text-purple-300 font-black text-sm">-%</span></div>
                    </div>
                </div>
            </div>

            <!-- Bölüm 4: Zaman Çizelgesi -->
            <div class="hidden flex-1 flex-col opacity-50 pointer-events-none transition-all duration-300" id="rightTimelineContainer">
                <div class="text-xs font-black text-white mb-3 flex items-center justify-between">
                    <span>Zaman Çizelgesi</span>
                    <span class="bg-indigo-600/80 px-2 py-0.5 rounded text-[10px]" id="advHistoryCount">0 Kayıt</span>
                </div>
                <!-- Liste İçeriği (JS ile Doldurulacak) -->
                <div class="overflow-y-auto custom-scrollbar pr-2 max-h-60" id="advHistoryListContainer">
                    <div class="text-center text-slate-500 text-xs font-bold mt-4">
                        Kayıtlar bekleniyor...
                    </div>
                </div>
            </div>

        </div>
    </div>
    <!-- End of rightHistoryPanel -->
    
    <!-- Detaylı Tarih Seçici Modalı (Gizli) -->
    <div id="customDatePanel" class="hidden absolute w-80 premium-glass-panel rounded-3xl p-6 transition-all" style="top: 150px; right: 450px; z-index: 9999;">
        <h4 class="font-black text-white text-sm mb-4 tracking-wide text-shadow-sm flex items-center gap-2"><div class="w-2 h-2 rounded-full bg-indigo-500 shadow-[0_0_8px_rgba(99,102,241,0.8)]"></div>Özel Tarih Aralığı</h4>
        <div class="space-y-4">
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5">Başlangıç</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-auto" onclick="document.getElementById('historyStartDate')._flatpickr.open()">
                        <div class="cursor-pointer w-7 h-7 rounded-lg bg-indigo-500/20 flex items-center justify-center border border-indigo-500/30 hover:border-indigo-400 transition-colors shadow-[0_0_10px_rgba(99,102,241,0.2)]">
                            <svg class="w-4 h-4 text-indigo-400 drop-shadow-md" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                    </div>
                    <input type="text" id="historyStartDate" placeholder="Tarih Seç" class="w-full bg-black/40 border border-white/10 rounded-xl pl-14 pr-4 py-3.5 text-xs font-black text-white outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all shadow-[inset_0_2px_4px_rgba(0,0,0,0.5)] hover:bg-black/60 hover:border-indigo-500/30">
                </div>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 mt-2">Bitiş</label>
                <div class="relative group">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-auto" onclick="document.getElementById('historyEndDate')._flatpickr.open()">
                        <div class="cursor-pointer w-7 h-7 rounded-lg bg-indigo-500/20 flex items-center justify-center border border-indigo-500/30 hover:border-indigo-400 transition-colors shadow-[0_0_10px_rgba(99,102,241,0.2)]">
                            <svg class="w-4 h-4 text-indigo-400 drop-shadow-md" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <input type="text" id="historyEndDate" placeholder="Tarih Seç" class="w-full bg-black/40 border border-white/10 rounded-xl pl-14 pr-4 py-3.5 text-xs font-black text-white outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 transition-all shadow-[inset_0_2px_4px_rgba(0,0,0,0.5)] hover:bg-black/60 hover:border-indigo-500/30">
                </div>
            </div>
            <button onclick="fetchHistoryData()" class="w-full py-3 mt-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs shadow-[0_0_20px_rgba(79,70,229,0.5)] hover:shadow-[0_0_30px_rgba(79,70,229,0.7)] transition-all flex items-center justify-center gap-2 transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                UYGULA
            </button>
        </div>
    </div>

    <!-- Araç İkonları Modal (Gizli) -->
    <div id="iconSelectionModal" class="hidden fixed inset-0 z-[10005] bg-black/60 backdrop-blur-sm flex items-center justify-center transition-all opacity-0">
        <div class="premium-glass-panel rounded-3xl w-[600px] shadow-[0_30px_60px_rgba(0,0,0,0.8)] border border-white/10 flex flex-col transform scale-95 transition-transform duration-300" id="iconModalBox">
            <!-- Header -->
            <div class="px-6 py-5 border-b border-white/10 flex justify-between items-center bg-slate-900/50 rounded-t-3xl">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/20 text-indigo-400 flex items-center justify-center border border-indigo-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-white">Araç İkonları</h3>
                        <p class="text-[10px] font-bold text-indigo-300 uppercase tracking-widest mt-0.5">Oynatma İçin Premium Görünüm Seçin</p>
                    </div>
                </div>
                <button onclick="closeIconModal()" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-rose-500/20 flex justify-center items-center text-slate-400 hover:text-rose-400 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <!-- Grid -->
            <div class="p-6 grid grid-cols-5 gap-4 overflow-y-auto max-h-[400px] custom-scrollbar" id="iconGridContainer">
                <!-- JavaScript ile Doldurulacak -->
            </div>
            <!-- Footer -->
            <div class="px-6 py-4 border-t border-white/10 bg-black/20 rounded-b-3xl flex justify-end">
                <button onclick="closeIconModal()" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-black tracking-wide shadow-[0_0_15px_rgba(79,70,229,0.4)] transition-all">TAMAM</button>
            </div>
        </div>
    </div>

    <!-- Paylaşım Modalı -->
    <div id="sharePlaybackModal" class="hidden fixed inset-0 z-[10005] bg-black/60 backdrop-blur-sm flex items-center justify-center transition-all opacity-0">
        <div class="premium-glass-panel rounded-3xl w-[500px] shadow-[0_30px_60px_rgba(0,0,0,0.8)] border border-white/10 flex flex-col transform scale-95 transition-transform duration-300" id="shareModalBox">
            <div class="px-6 py-5 border-b border-white/10 flex justify-between items-center bg-slate-900/50 rounded-t-3xl">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center border border-emerald-500/30">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"></path></svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-black text-white">Kaydı Paylaş</h3>
                        <p class="text-[10px] font-bold text-emerald-300 uppercase tracking-widest mt-0.5">Misafir İzleme Linki Üret</p>
                    </div>
                </div>
                <button onclick="closeShareModal()" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-rose-500/20 flex justify-center items-center text-slate-400 hover:text-rose-400 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            
            <div class="p-6">
                <label class="block text-[11px] font-black uppercase tracking-widest text-slate-300 mb-2">Link Geçerlilik Süresi</label>
                <select id="shareDuration" class="w-full bg-slate-800/80 border border-white/10 rounded-xl px-4 py-3 text-sm font-bold text-white outline-none focus:border-emerald-500 transition-all cursor-pointer mb-6">
                    <option value="24h">24 Saat Geçerli</option>
                    <option value="7d">7 Gün Geçerli</option>
                    <option value="unlimited">Süresiz</option>
                </select>
                
                <button onclick="generateShareLink()" class="w-full py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-black text-xs tracking-widest uppercase transition-all shadow-[0_10px_20px_rgba(16,185,129,0.4)] hover:shadow-[0_10px_25px_rgba(16,185,129,0.6)] flex items-center justify-center gap-2 mb-4" id="generateLinkBtn">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>
                    LİNK ÜRET
                </button>

                <div id="shareLinkResultContainer" class="hidden">
                    <label class="block text-[11px] font-black uppercase tracking-widest text-slate-300 mb-2 text-center text-emerald-400">✅ Link Başarıyla Üretildi!</label>
                    <div class="flex gap-2">
                        <input type="text" id="generatedShareLink" readonly class="w-full bg-black/40 border border-white/10 rounded-xl px-4 py-3 text-xs font-mono font-bold text-indigo-300 outline-none text-center selection:bg-indigo-500/30">
                        <button onclick="copyShareLink()" class="px-5 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/40 text-indigo-300 font-bold border border-indigo-500/30 transition-colors" title="Kopyala">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let map;
        let markers = {};
        let markerClusterGroup;
        let isFirstLoad = true;
        const allVehicles = @json($vehicles);

        document.addEventListener("DOMContentLoaded", function() {
            initMap();
            
            @if(!isset($isGuest))
            fetchData();
            setInterval(fetchData, 3000);
            @else
            // Misafir Modu İnisyalizasyon
            isHistoryMode = true;
            historyData = @json($historyData ?? []);
            tripData = @json($tripData ?? []);
            
            setTimeout(() => {
                const rightPanel = document.getElementById('rightHistoryPanel');
                if(rightPanel) {
                    rightPanel.style.transform = 'translateX(0)';
                }
                if(historyData.length > 0) {
                    initArventoPlaybackUI();
                }
            }, 800);
            @endif

            // Başlangıçta navbar gelsin
            setTimeout(function() {
                const navbar = document.getElementById('topNavbar');
                if (navbar) {
                    navbar.classList.remove('navbar-hidden');
                    navbar.classList.add('navbar-visible');
                }
            }, 500);

            // Flatpickr Premium Date Pickers Kurulumu
            const today = new Date();
            const startOfToday = new Date(today.getFullYear(), today.getMonth(), today.getDate(), 0, 1, 0); // 00:01
            const endOfToday = new Date(today.getFullYear(), today.getMonth(), today.getDate(), 23, 59, 0); // 23:59

            flatpickr("#historyStartDate", {
                enableTime: true,
                dateFormat: "Y-m-d\\TH:i",
                altInput: true,
                altFormat: "d.m.Y H:i",
                time_24hr: true,
                locale: "tr",
                defaultDate: startOfToday,
                theme: "dark",
                allowInput: true,
                clickOpens: false
            });

            flatpickr("#historyEndDate", {
                enableTime: true,
                dateFormat: "Y-m-d\\TH:i",
                altInput: true,
                altFormat: "d.m.Y H:i",
                time_24hr: true,
                locale: "tr",
                defaultDate: endOfToday,
                theme: "dark",
                allowInput: true,
                clickOpens: false
            });
        });

        function initMap() {
            // Varsayılan Merkez: Konya
            const defaultCenter = [37.8746, 32.4932];
            map = L.map('map', { zoomControl: false }).setView(defaultCenter, 13);

            // Google Maps Beyaz (Standart) Yol Haritası
            const googleStreets = L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                attribution: '© Google Maps'
            });

            // Google Hybrid (Uydu)
            const googleHybrid = L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                attribution: '© Google Maps'
            });

            // Google Traffic (Trafik)
            const googleTraffic = L.tileLayer('https://mt1.google.com/vt/lyrs=m@221097413,traffic,transit,bike&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                attribution: '© Google Maps'
            });

            googleStreets.addTo(map);

            const baseMaps = {
                "Standart Harita": googleStreets,
                "Uydu Görünümü": googleHybrid,
                "Trafik Yoğunluğu": googleTraffic
            };

            L.control.layers(baseMaps, null, { position: 'topright' }).addTo(map);
            L.control.zoom({ position: 'bottomright' }).addTo(map);

            // Araçların gruplanmasını (cluster) iptal ediyoruz. Her araç ayrı ayrı görünecek.
            markerClusterGroup = L.featureGroup();
            map.addLayer(markerClusterGroup);

            // Arayüz elemanları üzerindeki tıklamaların haritaya geçmesini engelle
            const uiElements = [
                'topNavbar',
                'globalSearchWrapper',
                'advancedVehiclePanel', 
                'rightHistoryPanel', 
                'arventoTripPanel', 
                'arventoPlayerControls',
                'imeiModal'
            ];
            uiElements.forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    L.DomEvent.disableClickPropagation(el);
                    L.DomEvent.disableScrollPropagation(el);
                }
            });
        }

        function createIcon(vehicle) {
            let statusClass = 'pulse-stopped'; // Varsayılan Kırmızı
            let arrowColor = '#ef4444';
            
            const now = Math.floor(Date.now() / 1000);
            const dataTime = vehicle.Timestamp || 0;
            const diffMins = dataTime > 0 ? Math.floor((now - dataTime) / 60) : 999999;
            
            if (diffMins >= 48 * 60) {
                statusClass = 'pulse-black'; // 2 günden eski
                arrowColor = '#1e293b';
            } else if (diffMins >= 15) {
                statusClass = 'pulse-offline'; // 15 dakikadan eski
                arrowColor = '#94a3b8';
            } else if (vehicle.Speed > 0) {
                statusClass = 'pulse-moving'; // Hareketli (Mavi/Turkuaz)
                arrowColor = '#06b6d4';
            } else if (vehicle.ACC) {
                statusClass = 'pulse-idle'; // Hız 0 ama Kontak Açık (Turuncu)
                arrowColor = '#f97316';
            }
            
            let course = vehicle.Course || 0;
            let arrowHtml = '';
            
            // Eğer araç hareket ediyorsa veya kontak açıksa yön okunu göster
            if (statusClass !== 'pulse-stopped' && statusClass !== 'pulse-black' && statusClass !== 'pulse-offline') {
                arrowHtml = `<div style="position: absolute; top: -18px; left: 50%; transform: translateX(-50%); width: 0; height: 0; border-left: 12px solid transparent; border-right: 12px solid transparent; border-bottom: 22px solid ${arrowColor}; drop-shadow(0 3px 4px rgba(0,0,0,0.4)); z-index: -1;"></div>`;
            }

            return L.divIcon({
                className: 'custom-vehicle-marker',
                html: `
                    <div style="position: relative; width: 18px; height: 18px; transform: rotate(${course}deg);">
                        ${arrowHtml}
                        <div class="pulse-icon ${statusClass}" style="position: absolute; inset: 0;"></div>
                    </div>
                `,
                iconSize: [18, 18],
                iconAnchor: [9, 9]
            });
        }

        const premiumVehicleIcons = [
            { id: 'sedan_white', name: 'Beyaz Sedan', color: '#f8fafc' },
            { id: 'sedan_black', name: 'Siyah Executive', color: '#1e293b' },
            { id: 'sports_red', name: 'Kırmızı Spor', color: '#ef4444' },
            { id: 'hatchback_blue', name: 'Mavi Hatchback', color: '#3b82f6' },
            { id: 'suv_gray', name: 'Gri SUV', color: '#94a3b8' },
            { id: 'taxi_yellow', name: 'Sarı Taksi', color: '#eab308' },
            { id: 'pickup_green', name: 'Yeşil Kamyonet', color: '#22c55e' },
            { id: 'van_white', name: 'Beyaz Panelvan', color: '#f1f5f9' },
            { id: 'jeep_orange', name: 'Turuncu Arazi', color: '#f97316' },
            { id: 'vip_purple', name: 'Mor VIP Minibüs', color: '#a855f7' }
        ];

        function getSelectedIconConfig() {
            const savedId = localStorage.getItem('selectedPlaybackIcon') || 'sedan_white';
            return premiumVehicleIcons.find(i => i.id === savedId) || premiumVehicleIcons[0];
        }

        function createHistoryCarIcon(vehicle) {
            let course = vehicle.course || vehicle.Course || 0;
            const iconConfig = getSelectedIconConfig();
            const bodyColor = iconConfig.color;
            
            // Adjust proportions based on type for variety
            let width = 40, height = 70, rx = 8;
            if (iconConfig.id.includes('suv') || iconConfig.id.includes('jeep')) { width = 44; height = 72; rx = 6; }
            if (iconConfig.id.includes('van') || iconConfig.id.includes('vip')) { width = 44; height = 80; rx = 4; }
            if (iconConfig.id.includes('sports')) { width = 42; height = 66; rx = 12; }
            if (iconConfig.id.includes('pickup')) { width = 42; height = 76; rx = 4; }
            
            // For pickup, we draw an open bed
            let extraSvg = '';
            if (iconConfig.id.includes('pickup')) {
                extraSvg = `<rect x="31" y="55" width="38" height="28" fill="#334155" opacity="0.8"/>`;
            }

            // Responsive Boyut (Mobil için küçült)
            const isMobile = window.innerWidth <= 768;
            const size = isMobile ? 36 : 56;
            const anchor = size / 2;

            let svgCar = `<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: ${size}px; height: ${size}px; transform: rotate(${course}deg); filter: drop-shadow(0 5px 8px rgba(0,0,0,0.5)); transition: transform 0.1s linear;">
                <rect x="${50 - width/2}" y="${50 - height/2}" width="${width}" height="${height}" rx="${rx}" fill="${bodyColor}" stroke="#334155" stroke-width="2"/>
                ${extraSvg}
                <!-- Windshield -->
                <path d="M35 35 Q50 30 65 35 L62 45 L38 45 Z" fill="#0f172a"/>
                <!-- Rear Window -->
                <path d="M35 65 Q50 70 65 65 L62 55 L38 55 Z" fill="#0f172a"/>
                <!-- Headlights -->
                <circle cx="36" cy="${50 - height/2 + 3}" r="4" fill="#fef08a"/>
                <circle cx="64" cy="${50 - height/2 + 3}" r="4" fill="#fef08a"/>
                <!-- Taillights -->
                <rect x="34" y="${50 + height/2 - 5}" width="8" height="4" rx="2" fill="#ef4444"/>
                <rect x="58" y="${50 + height/2 - 5}" width="8" height="4" rx="2" fill="#ef4444"/>
            </svg>`;

            return L.divIcon({
                className: 'history-vehicle-marker',
                html: svgCar,
                iconSize: [size, size],
                iconAnchor: [anchor, anchor]
            });
        }

        function getPopupHTML(vehicle, addressHtml = 'Adres yükleniyor...') {
            let speedColor = '#ef4444';
            let speedBg = '#fef2f2';
            let statusText = 'DURUYOR';
            
            // Sinyal Yok kontrolü (Örn: 15 dakikadan eski veri)
            const nowSeconds = Math.floor(Date.now() / 1000);
            const isOffline = vehicle.Timestamp && (nowSeconds - vehicle.Timestamp > 15 * 60);
            
            // Hız filtresi (GPS sürüklenmesini önlemek için 3 km/s altı DURUYOR sayılır)
            const displaySpeed = vehicle.Speed && vehicle.Speed > 2 ? vehicle.Speed : 0;

            if (isOffline) {
                speedColor = '#64748b'; // slate-500
                speedBg = '#f1f5f9';    // slate-100
                statusText = 'SİNYAL YOK';
            } else if (displaySpeed > 0) {
                speedColor = '#0ea5e9';
                speedBg = '#f0f9ff';
                statusText = 'HAREKET HALİNDE';
            } else if (vehicle.ACC) {
                speedColor = '#8b5cf6';
                speedBg = '#f5f3ff';
                statusText = 'RÖLANTİ';
            }
            const timeStr = vehicle.Datetime ? vehicle.Datetime : '-';
            const driverStr = vehicle.Driver || 'Şoför Atanmamış';

            return `
                <div style="font-family: 'Inter', system-ui, -apple-system, sans-serif; min-width: 200px; padding: 4px;">
                    
                    <!-- Başlık ve Plaka -->
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                        <div style="font-weight: 900; font-size: 18px; color: #0f172a; letter-spacing: -0.5px;">${vehicle.LicensePlate}</div>
                        <div style="background-color: ${speedBg}; color: ${speedColor}; padding: 3px 8px; border-radius: 6px; font-size: 9px; font-weight: 800; letter-spacing: 0.5px; border: 1px solid ${speedColor}30;">
                            ${statusText}
                        </div>
                    </div>
                    
                    <!-- Şoför -->
                    <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 12px; background: #f8fafc; padding: 6px 8px; border-radius: 8px; border: 1px solid #f1f5f9;">
                        <div style="width: 20px; height: 20px; border-radius: 50%; background: #4338ca15; display: flex; align-items: center; justify-content: center; color: #4338ca;">
                            <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <div style="font-size: 11px; font-weight: 800; color: #4338ca; text-transform: uppercase; letter-spacing: 0.3px;">${driverStr}</div>
                    </div>
                    
                    <!-- Hız ve Sinyal -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px dashed #e2e8f0;">
                        <div>
                            <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-bottom: 2px;">Anlık Hız</div>
                            <div style="color: ${speedColor}; font-size: 18px; font-weight: 900; line-height: 1;">${displaySpeed} <span style="font-size: 11px; font-weight: 700;">km/h</span></div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-bottom: 2px;">Son Sinyal</div>
                            <div style="font-size: 11px; font-weight: 700; color: ${isOffline ? '#ef4444' : '#334155'}; ${isOffline ? 'text-decoration: underline;' : ''}">${timeStr}</div>
                        </div>
                    </div>
                    
                    <!-- Adres -->
                    <div style="display: flex; align-items: flex-start; gap: 6px;">
                        <div style="color: #94a3b8; margin-top: 2px;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.243-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                        </div>
                        <div class="address-field" style="color: #64748b; font-size: 11px; line-height: 1.4; font-weight: 500;">${addressHtml}</div>
                    </div>
                    
                    <!-- Sokak Görünümü Butonu -->
                    <button onclick="openStreetView('${vehicle.Node}', ${vehicle.Latitude}, ${vehicle.Longitude}, '${vehicle.LicensePlate}')" style="margin-top: 10px; width: 100%; background-color: #0f172a; color: white; padding: 6px 0; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: all 0.2s;">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v10.764a1 1 0 01-1.447.894L15 18M5 18l-1.447.724A1 1 0 012 17.836V7.072a1 1 0 011.447-.894L8 8m-3 10V8m6 10V8m0 10l4.553 2.276A1 1 0 0015 19.382V8.618a1 1 0 00-.553-.894L10 6m0 12V6"></path></svg>
                        <span style="font-size: 10px; font-weight: 800; letter-spacing: 0.5px;">SOKAK GÖRÜNÜMÜ</span>
                    </button>
                    
                </div>
            `;
        }

        function updateMarkerAddressUI(marker, addressStr) {
            if (!marker.isPopupOpen()) return;
            const popupNode = marker.getPopup().getElement();
            if (popupNode) {
                const addrEl = popupNode.querySelector('.address-field');
                if (addrEl) addrEl.innerText = addressStr;
            }
        }

        function fetchAddressForMarker(marker, lat, lng) {
            const coordKey = lat.toFixed(4) + ',' + lng.toFixed(4);
            if (marker.lastAddressCoord === coordKey && marker.lastAddressStr) {
                updateMarkerAddressUI(marker, marker.lastAddressStr);
                return;
            }
            
            const now = Date.now();
            if (marker.lastAddressFetchTime && (now - marker.lastAddressFetchTime < 3000)) return; 
            marker.lastAddressFetchTime = now;

            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1&accept-language=tr`)
                .then(res => res.json())
                .then(data => {
                    let display = data.display_name;
                    if(data.address) {
                        const a = data.address;
                        const parts = [];
                        if(a.road) parts.push(a.road);
                        if(a.suburb) parts.push(a.suburb);
                        if(a.town || a.city) parts.push(a.town || a.city);
                        if(parts.length > 0) display = parts.join(', ');
                    }
                    marker.lastAddressCoord = coordKey;
                    marker.lastAddressStr = display;
                    updateMarkerAddressUI(marker, display);
                }).catch(() => {
                    updateMarkerAddressUI(marker, 'Adres alınamadı');
                });
        }
        
        // ==========================================
        // PRO NOTIFICATION SYSTEM
        // ==========================================
        let notifications = [];
        let warnedVehicles = {}; // Aynı araç için uyarı spamını engellemek için

        function renderVehicles(liveData) {
            let bounds = [];
            liveData.forEach(vehicle => {
                
                // POWER CUT CHECK & NOTIFICATION
                let isPowerCut = false;
                
                if (vehicle.Alarm === 'Batarya Kapatıldı') {
                    // Güç var ama hırsız/şoför cihazın içindeki ON/OFF tuşunu OFF yapmış!
                    if (!localStorage.getItem('warned_battery_off_' + vehicle.Node)) {
                        addNotification(
                            'bat_off_' + vehicle.Node + '_' + Date.now(),
                            'Yedek Batarya Kapatıldı!',
                            `<b>${vehicle.LicensePlate}</b> plakalı aracın cihaz içi YEDEK BATARYASI tuşla kapatıldı! Cihaz aküden güç alıyor ancak ana güç kesilirse cihaz anında tamamen kapanacak.`,
                            'fa-solid fa-battery-slash'
                        );
                        
                        showCriticalAlert(
                            'DİKKAT: YEDEK BATARYA KAPATILDI!',
                            `${vehicle.LicensePlate} plakalı aracın gizli yedek batarya düğmesi OFF (Kapalı) konumuna alındı! Ana güç kesilirse cihaz uyanmamak üzere kapanacaktır.`
                        );
                        
                        localStorage.setItem('warned_battery_off_' + vehicle.Node, 'true');
                    }
                } else if (vehicle.Charging === false || vehicle.Alarm === 'Güç Kesildi' || vehicle.Alarm === 'Düşük Pil') {
                    isPowerCut = true;
                    if (!localStorage.getItem('warned_power_' + vehicle.Node)) {
                        addNotification(
                            'power_' + vehicle.Node + '_' + Date.now(),
                            'Ana Güç Kesildi',
                            `<b>${vehicle.LicensePlate}</b> plakalı aracın elektrik bağlantısı (akü kablosu) kesildi! Cihaz şu anda kendi dahili bataryasıyla çalışıyor.`,
                            'fa-solid fa-plug-circle-xmark'
                        );
                        
                        showCriticalAlert(
                            'DİKKAT: ELEKTRİK KESİNTİSİ!',
                            `${vehicle.LicensePlate} plakalı aracın elektrik bağlantısı (akü kablosu) kesildi veya söküldü! Cihaz kendi dahili piliyle çalışıyor.`
                        );
                        
                        localStorage.setItem('warned_power_' + vehicle.Node, 'true');
                    }
                } else {
                    // Güç kesintisi uyarısı daha önce verildiyse ve şu an her şey normalse (Elektrik Geri Geldi!)
                    if (localStorage.getItem('warned_power_' + vehicle.Node)) {
                        addNotification(
                            'power_restored_' + vehicle.Node + '_' + Date.now(),
                            'Ana Güç Geri Bağlandı',
                            `<b>${vehicle.LicensePlate}</b> plakalı aracın elektrik bağlantısı (akü kablosu) tekrar yerine takıldı. Sistem normal çalışmaya döndü.`,
                            'fa-solid fa-plug-circle-check text-emerald-400'
                        );
                        
                        // Uyarıyı sıfırla
                        localStorage.removeItem('warned_power_' + vehicle.Node);
                    }
                    
                    // Batarya kapalı uyarısı varsa ve artık batarya kapalı değilse sıfırla
                    if (localStorage.getItem('warned_battery_off_' + vehicle.Node)) {
                        localStorage.removeItem('warned_battery_off_' + vehicle.Node);
                    }
                }                // BATTERY VOLTAGE CHECK & NOTIFICATION
                if (!isPowerCut && vehicle.Voltage && vehicle.Voltage < 11.5) {
                    if (!warnedVehicles[vehicle.Node]) {
                        addNotification(
                            'batt_' + vehicle.Node + '_' + Date.now(),
                            'Kritik Akü Voltajı',
                            `<b>${vehicle.LicensePlate}</b> plakalı aracın akü voltajı tehlikeli seviyede düştü (${vehicle.Voltage}V). Yolda kalma riski var!`,
                            'fa-solid fa-battery-empty'
                        );
                        warnedVehicles[vehicle.Node] = true;
                    }
                } else if (!isPowerCut && vehicle.Voltage && vehicle.Voltage >= 12.0) {
                    // Voltaj düzelirse uyarıyı sıfırla (tekrar düşerse yine uyarsın)
                    if (warnedVehicles[vehicle.Node]) {
                        delete warnedVehicles[vehicle.Node];
                    }
                }

                if (vehicle.Latitude && vehicle.Longitude) {
                    const lat = parseFloat(vehicle.Latitude);
                    const lng = parseFloat(vehicle.Longitude);
                    const isMoving = vehicle.Speed > 0;
                    bounds.push([lat, lng]);

                    if (markers[vehicle.Node]) {
                        const marker = markers[vehicle.Node];
                        marker.setLatLng([lat, lng]);
                        marker.setIcon(createIcon(vehicle));
                        
                        if (marker.isPopupOpen()) {
                            const popupNode = marker.getPopup().getElement();
                            const addrEl = popupNode ? popupNode.querySelector('.address-field') : null;
                            const currentAddr = addrEl ? addrEl.innerText : 'Adres yükleniyor...';
                            marker.setPopupContent(getPopupHTML(vehicle, currentAddr));
                            fetchAddressForMarker(marker, lat, lng);
                        } else {
                            marker.setPopupContent(getPopupHTML(vehicle, marker.lastAddressStr || 'Adres yükleniyor...'));
                        }
                        
                        // SOKAK GÖRÜNÜMÜ GÜNCELLEMESİ (HAREKET ETTİKÇE)
                        if (currentSVNode == vehicle.Node) {
                            const newLoc = `${lat},${lng}`;
                            if (lastSVLocation !== newLoc) {
                                lastSVLocation = newLoc;
                                updateStreetViewIframe(lat, lng);
                            }
                        }

                    } else {
                        const marker = L.marker([lat, lng], {
                            icon: createIcon(vehicle)
                        });
                        
                        marker.bindPopup(getPopupHTML(vehicle, 'Adres yükleniyor...'));
                        marker.bindTooltip(vehicle.LicensePlate, {
                            permanent: true, direction: 'bottom', className: 'custom-vehicle-tooltip', offset: [0, 10]
                        });
                        
                        marker.on('popupopen', function() {
                            const currentLatLng = marker.getLatLng();
                            fetchAddressForMarker(marker, currentLatLng.lat, currentLatLng.lng);
                        });

                        markers[vehicle.Node] = marker;
                        markerClusterGroup.addLayer(marker);
                    }
                }
            });

            // İlk yüklemede haritayı otomatik tüm araçları sığdıracak şekilde uzaklaştırmayı (fitBounds) 
            // kapattık. Harita daima sabit (Konya) merkezde açılacak.
            if (isFirstLoad) {
                isFirstLoad = false;
            }
        }

        // ==========================================
        // SİM KART SÖKÜLDÜ / SİNYAL KOPTU KONTROLÜ
        // ==========================================
        setInterval(() => {
            if (!window.vehiclesData) return;
            const nowSeconds = Math.floor(Date.now() / 1000);
            
            window.vehiclesData.forEach(vehicle => {
                if (!vehicle.Timestamp) return;
                
                const diffSeconds = nowSeconds - vehicle.Timestamp;
                
                // 5 Dakika (300 saniye) boyunca sinyal yoksa
                if (diffSeconds > 300) {
                    if (!localStorage.getItem('warned_offline_' + vehicle.Node)) {
                        addNotification(
                            'offline_' + vehicle.Node + '_' + Date.now(),
                            'Sinyal Bağlantısı Koptu!',
                            `<b>${vehicle.LicensePlate}</b> plakalı araçtan 5 dakikadır sinyal alınamıyor! (SİM KART SÖKÜLMÜŞ VEYA ŞEBEKE YOK)`,
                            'fa-solid fa-signal-slash text-slate-400'
                        );
                        
                        showCriticalAlert(
                            'DİKKAT: SİNYAL KESİLDİ (SİM KART / ŞEBEKE)',
                            `${vehicle.LicensePlate} plakalı araçtan 5 dakikadan uzun süredir sinyal alınamıyor! Cihazın SİM kartı sökülmüş, jammer (sinyal kesici) açılmış veya araç şebeke çekmeyen bir bölgede olabilir.`
                        );
                        
                        localStorage.setItem('warned_offline_' + vehicle.Node, 'true');
                    }
                } else {
                    // Cihaz tekrar sinyal göndermeye başladıysa (Offline süresi 5 dakikanın altındaysa)
                    if (localStorage.getItem('warned_offline_' + vehicle.Node)) {
                        addNotification(
                            'online_' + vehicle.Node + '_' + Date.now(),
                            'Sinyal Tekrar Geldi',
                            `<b>${vehicle.LicensePlate}</b> plakalı araç tekrar çevrimiçi oldu (Sim kart takıldı veya şebeke geri geldi).`,
                            'fa-solid fa-signal text-emerald-400'
                        );
                        localStorage.removeItem('warned_offline_' + vehicle.Node);
                    }
                }
            });
        }, 10000); // Her 10 saniyede bir kontrol et

        function updateSidebarList(liveData) {
            // Şimdilik listeyi gizlediğimiz için bu fonksiyon boş bırakıldı.
            // Tanımlamalar sekmesinin içi daha sonra tasarlanacak.
        }

        function focusOnVehicle(nodeId) {
            const marker = markers[nodeId];
            if (marker) {
                map.flyTo(marker.getLatLng(), 17, { duration: 1.5 });
                setTimeout(() => { marker.openPopup(); }, 1500);
            }
        }

        let globalVehicles = []; // Smart search için araç listesi

        function fetchData() {
            if (isHistoryMode) return;
            fetch('{{ route("vehicle-tracking.live") }}?_t=' + Date.now())
                .then(response => response.json())
                .then(data => {
                    if (data.vehicles) {
                        globalVehicles = data.vehicles;
                        renderVehicles(data.vehicles);
                        updateSidebarList(data.vehicles);
                    }
                }).catch(err => console.error("Takip hatası:", err));
        }

        function openImeiModal(vehicleId, plate, currentImei) {
            document.getElementById('modalVehicleId').value = vehicleId;
            document.getElementById('modalVehiclePlate').innerText = plate;
            document.getElementById('modalDeviceImei').value = currentImei;
            document.getElementById('imeiModal').classList.remove('hidden');
            setTimeout(() => {
                document.getElementById('imeiModalContent').classList.remove('scale-95', 'opacity-0');
                document.getElementById('imeiModalContent').classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeImeiModal() {
            document.getElementById('imeiModalContent').classList.remove('scale-100', 'opacity-100');
            document.getElementById('imeiModalContent').classList.add('scale-95', 'opacity-0');
            setTimeout(() => { document.getElementById('imeiModal').classList.add('hidden'); }, 300);
        }

        window.addEventListener('keydown', (e) => { 
            if (e.key === 'Escape') {
                closeImeiModal(); 
                closeStreetView();
            }
        });
        
        // ==========================================
        // SOKAK GÖRÜNÜMÜ LOGIC
        // ==========================================
        let currentSVNode = null;
        let lastSVLocation = null;

        function openStreetView(nodeId, lat, lng, plate) {
            currentSVNode = nodeId;
            lastSVLocation = `${lat},${lng}`;
            const panel = document.getElementById('streetViewPanel');
            
            document.getElementById('svPlate').innerText = plate;
            document.getElementById('svAddress').innerText = "Adres Yükleniyor...";
            
            updateStreetViewIframe(lat, lng);
            
            panel.classList.remove('hidden');
            setTimeout(() => {
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function updateStreetViewIframe(lat, lng) {
            const svContent = document.getElementById('streetViewContent');
            const iframeUrl = `https://maps.google.com/maps?q=&layer=c&cbll=${lat},${lng}&cbp=11,0,0,0,0&output=svembed`;
            svContent.innerHTML = `<iframe src="${iframeUrl}" width="100%" height="100%" frameborder="0" style="border:0;" allowfullscreen></iframe>`;
        }

        function closeStreetView() {
            currentSVNode = null;
            lastSVLocation = null;
            const panel = document.getElementById('streetViewPanel');
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
            setTimeout(() => { 
                panel.classList.add('hidden'); 
                document.getElementById('streetViewContent').innerHTML=''; 
            }, 300);
        }
        // ==========================================
        // ==========================================

        function showToast(title, message, iconClass) {
            const container = document.getElementById('toastContainer');
            if (!container) return; // Null check
            
            const toast = document.createElement('div');
            toast.className = 'bg-slate-900/90 backdrop-blur-xl border-l-4 border-rose-500 rounded-xl p-4 shadow-[0_10px_30px_rgba(244,63,94,0.3)] w-80 transform translate-x-full opacity-0 transition-all duration-500 flex items-start gap-3 pointer-events-auto';
            toast.innerHTML = `
                <div class="mt-0.5 text-rose-500"><i class="${iconClass} text-xl drop-shadow-md"></i></div>
                <div class="flex-1">
                    <h4 class="text-white font-bold text-sm mb-1">${title}</h4>
                    <p class="text-slate-400 text-xs leading-relaxed">${message}</p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-slate-500 hover:text-white transition-colors"><i class="fa-solid fa-xmark"></i></button>
            `;
            container.appendChild(toast);
            
            // Animasyonla içeri kay
            requestAnimationFrame(() => {
                toast.classList.remove('translate-x-full', 'opacity-0');
            });
            
            setTimeout(() => {
                toast.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => toast.remove(), 500);
            }, 15000);
        }

        function showCriticalAlert(title, message) {
            const overlay = document.createElement('div');
            overlay.className = 'fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 backdrop-blur-sm transition-opacity duration-500 opacity-0';
            
            const alertBox = document.createElement('div');
            alertBox.className = 'bg-rose-600 rounded-3xl shadow-[0_0_100px_rgba(225,29,72,0.8)] p-10 max-w-2xl w-full mx-4 text-center transform scale-90 transition-transform duration-500 flex flex-col items-center border-4 border-rose-400';
            
            alertBox.innerHTML = `
                <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mb-6 animate-pulse shadow-[0_0_50px_rgba(255,255,255,0.5)]">
                    <i class="fa-solid fa-plug-circle-xmark text-6xl text-rose-600"></i>
                </div>
                <h2 class="text-4xl font-black text-white mb-4 tracking-tight uppercase">${title}</h2>
                <p class="text-rose-100 text-xl font-medium leading-relaxed mb-8">${message}</p>
                <div class="w-full bg-rose-900/50 rounded-full h-2 mb-2 overflow-hidden">
                    <div class="bg-white h-full" id="criticalProgress" style="width: 100%; transition: width 15s linear;"></div>
                </div>
                <p class="text-rose-200 text-sm font-bold uppercase tracking-wider animate-pulse">15 Saniye içinde kapanacak...</p>
            `;
            
            overlay.appendChild(alertBox);
            document.body.appendChild(overlay);
            
            // Animasyonla gir
            requestAnimationFrame(() => {
                overlay.classList.remove('opacity-0');
                alertBox.classList.remove('scale-90');
                alertBox.classList.add('scale-100');
                
                // ProgressBar
                setTimeout(() => {
                    const pb = alertBox.querySelector('#criticalProgress');
                    if(pb) pb.style.width = '0%';
                }, 100);
            });
            
            // Sesi çal (Eğer eklendiyse opsiyonel)
            try {
                const audio = new Audio('{{ asset('sounds/critical-alarm.wav') }}'); // Sadece deneme, yoksa hata vermez
                audio.play().catch(e => {}); 
            } catch(e) {}
            
            // 15 saniye sonra kapat
            setTimeout(() => {
                overlay.classList.add('opacity-0');
                alertBox.classList.remove('scale-100');
                alertBox.classList.add('scale-90');
                setTimeout(() => overlay.remove(), 500);
            }, 15000);
        }

        function addNotification(id, title, message, iconClass) {
            notifications.unshift({ id, title, message, iconClass, read: false, time: new Date() });
            updateNotificationUI();
            showToast(title, message, iconClass);
        }

        function updateNotificationUI() {
            const unreadCount = notifications.filter(n => !n.read).length;
            const badge = document.getElementById('notificationBadge');
            
            if (badge) {
                if (unreadCount > 0) {
                    badge.innerText = unreadCount;
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }
            
            const list = document.getElementById('notificationList');
            if (!list) return; // Null check
            
            if (notifications.length === 0) {
                list.innerHTML = '<div class="p-6 text-center text-slate-500 text-[13px] italic flex flex-col items-center gap-2"><i class="fa-regular fa-bell-slash text-2xl opacity-50"></i>Henüz bildirim yok</div>';
                return;
            }
            
            list.innerHTML = notifications.map(n => `
                <div onclick="markAsRead('${n.id}')" style="background-color: ${n.read ? 'rgba(30, 41, 59, 0.4)' : 'rgba(225, 29, 72, 0.15)'}; border: 1px solid ${n.read ? 'rgba(51, 65, 85, 0.5)' : 'rgba(244, 63, 94, 0.3)'};" class="p-3.5 rounded-xl mb-2.5 cursor-pointer transition-all duration-300 hover:brightness-110 shadow-[0_4px_15px_rgba(0,0,0,0.2)]">
                    <div class="flex items-start gap-3.5">
                        <div style="background-color: ${n.read ? 'rgba(30, 41, 59, 0.8)' : 'rgba(244, 63, 94, 0.2)'}; color: ${n.read ? '#64748b' : '#fb7185'};" class="mt-0.5 flex-shrink-0 flex items-center justify-center w-8 h-8 rounded-full shadow-[0_0_10px_rgba(244,63,94,0.2)]">
                            <i class="${n.iconClass} text-[13px]"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 style="color: ${n.read ? '#94a3b8' : '#fff1f2'};" class="font-bold text-[13px] leading-tight mb-1">${n.title}</h4>
                            <p style="color: ${n.read ? '#64748b' : '#cbd5e1'};" class="text-[12px] leading-[1.4] break-words">${n.message}</p>
                            <span style="color: ${n.read ? '#475569' : 'rgba(251, 113, 133, 0.8)'};" class="text-[10px] font-semibold mt-2 block flex items-center gap-1">
                                <i class="fa-regular fa-clock"></i> ${n.time.toLocaleTimeString()}
                            </span>
                        </div>
                        ${!n.read ? '<div class="w-2 h-2 rounded-full bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.8)] mt-2 flex-shrink-0"></div>' : ''}
                    </div>
                </div>
            `).join('');
        }

        function markAsRead(id) {
            const notif = notifications.find(n => n.id === id);
            if (notif) {
                notif.read = true;
                updateNotificationUI();
            }
        }

        function clearAllNotifications(e) {
            e.stopPropagation();
            notifications = [];
            updateNotificationUI();
        }

        function toggleNotificationDropdown(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown.classList.contains('hidden')) {
                dropdown.classList.remove('hidden');
                requestAnimationFrame(() => {
                    dropdown.classList.remove('opacity-0', 'translate-y-2');
                });
            } else {
                dropdown.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => dropdown.classList.add('hidden'), 300);
            }
        }

        // Boşluğa tıklayınca bildirimi kapat
        window.addEventListener('click', () => {
            const dropdown = document.getElementById('notificationDropdown');
            if (dropdown && !dropdown.classList.contains('hidden')) {
                dropdown.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => dropdown.classList.add('hidden'), 300);
            }
        });

        // ==========================================
        // GEÇMİŞ İZLEME (HISTORY PLAYBACK) LOGIC
        // ==========================================
        let isHistoryMode = false;
        let historyData = [];
        let tripData = [];
        let historyPolyline = null;
        let historyStopMarkers = L.layerGroup();
        let historyMarker = null;
        let playbackInterval = null;
        let currentPlaybackIndex = 0;
        let playbackSpeed = 1; // 1x, 5x, 10x
        let isPlaying = false;
        let activeTripIndex = null;

        function openHistoryPanel() {
            document.getElementById('arventoTopBar').classList.remove('hidden');
        }

        function checkCustomDateFilter() {
            const val = document.getElementById('arventoDateSelect').value;
            if (val === 'custom') {
                document.getElementById('customDatePanel').classList.remove('hidden');
            } else {
                document.getElementById('customDatePanel').classList.add('hidden');
            }
        }
        // ==========================================
        // ARAÇ ARAMA DROPDOWN LOGIC
        // ==========================================
        function toggleVehicleDropdown(e) {
            e.stopPropagation();
            document.getElementById('vehicleDropdownList').classList.remove('hidden');
            document.getElementById('vehicleSearchInput').focus();
        }

        function filterVehicles() {
            const input = document.getElementById('vehicleSearchInput').value.toLowerCase();
            const options = document.querySelectorAll('.vehicle-option');
            let hasVisible = false;

            options.forEach(opt => {
                const text = opt.innerText.toLowerCase();
                if (text.includes(input)) {
                    opt.classList.remove('hidden');
                    hasVisible = true;
                } else {
                    opt.classList.add('hidden');
                }
            });

            if (!hasVisible) {
                document.getElementById('noVehicleResult').classList.remove('hidden');
            } else {
                document.getElementById('noVehicleResult').classList.add('hidden');
            }
        }

        function selectVehicle(id, plate) {
            document.getElementById('arventoVehicleSelect').value = id;
            document.getElementById('vehicleSearchInput').value = plate;
            document.getElementById('vehicleDropdownList').classList.add('hidden');
        }

        // Dropdown dışına tıklanınca kapatma
        document.addEventListener('click', function(e) {
            const container = document.getElementById('vehicleSearchContainer');
            if (container && !container.contains(e.target)) {
                const list = document.getElementById('vehicleDropdownList');
                if (list) list.classList.add('hidden');
            }
        });
        // ==========================================

        function fetchHistoryData() {
            const vehicleId = document.getElementById('arventoVehicleSelect').value;
            const dateFilter = document.getElementById('arventoDateSelect').value;
            const startDate = document.getElementById('historyStartDate').value;
            const endDate = document.getElementById('historyEndDate').value;

            if (!vehicleId) {
                alert('Lütfen bir araç seçiniz.');
                return;
            }

            if (dateFilter === 'custom' && (!startDate || !endDate)) {
                alert('Lütfen özel tarih aralığı için başlangıç ve bitiş tarihlerini giriniz.');
                return;
            }

            // Canlı takibi durdur
            isHistoryMode = true;
            document.getElementById('customDatePanel').classList.add('hidden');
            
            // Markerları temizle
            markerClusterGroup.clearLayers();
            for (let key in markers) {
                map.removeLayer(markers[key]);
            }
            markers = {};

            const url = `{{ url('/vehicle-tracking/history') }}?vehicle_id=${vehicleId}&date_filter=${dateFilter}&start_date=${startDate}&end_date=${endDate}`;

            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.history.length > 0) {
                        historyData = data.history;
                        tripData = data.trips || [];
                        window.learnedStopsData = data.learnedStops || [];
                        initArventoPlaybackUI();
                    } else {
                        alert('Seçilen tarih aralığında araca ait konum verisi bulunamadı.');
                        exitHistoryMode();
                    }
                })
                .catch(err => {
                    console.error('Geçmiş veri çekilirken hata:', err);
                    alert('Geçmiş veri çekilirken hata oluştu.');
                    exitHistoryMode();
                });
        }

        function initArventoPlaybackUI() {
            // Sağ paneldeki veri bölümlerini görünür yap
            const rightPlaybackContainer = document.getElementById('rightPlaybackContainer');
            if (rightPlaybackContainer) {
                rightPlaybackContainer.classList.remove('opacity-50', 'pointer-events-none');
            }
            
            const rightHistorySummary = document.getElementById('rightHistorySummary');
            if (rightHistorySummary) {
                rightHistorySummary.classList.remove('opacity-50', 'pointer-events-none');
            }
            
            const rightTimelineContainer = document.getElementById('rightTimelineContainer');
            if (rightTimelineContainer) {
                rightTimelineContainer.classList.remove('opacity-50', 'pointer-events-none');
            }
            
            // Özet Kartı Hesaplama
            let totalKm = 0;
            let maxSpd = 0;
            let spdSum = 0;
            let tripCnt = tripData.length;
            
            let movSec = 0, idleSec = 0, stopSec = 0;
            historyData.forEach((loc) => {
                if(loc.speed > 0) movSec += 30; // varsayılan saniye
                else if(loc.acc) idleSec += 30;
                else stopSec += 30;
            });

            tripData.forEach(t => {
                totalKm += (t.distance_km || 0);
                if (t.max_speed > maxSpd) maxSpd = t.max_speed;
                spdSum += (t.avg_speed || 0);
            });

            const avgSpd = tripCnt > 0 ? (spdSum / tripCnt).toFixed(1) : 0;

            const totalDistEl = document.getElementById('summaryTotalDistance');
            if(totalDistEl) totalDistEl.innerHTML = `${totalKm.toFixed(1)}<span class="text-sm font-bold text-indigo-300 ml-1">km</span>`;
            
            const maxSpdEl = document.getElementById('summaryMaxSpeed');
            if(maxSpdEl) maxSpdEl.innerHTML = `${maxSpd}<span class="text-sm font-bold text-purple-300 ml-1">km/s</span>`;
            
            const countEl = document.getElementById('advHistoryCount');
            if(countEl) countEl.innerText = tripCnt + ' Kayıt';
            
            // Pasta Grafik Güncelle (Conic Gradient)
            const totalSec = movSec + stopSec + idleSec || 1;
            const movPct = Math.round((movSec / totalSec) * 100);
            const stopPct = Math.round((stopSec / totalSec) * 100);
            const idlePct = Math.round((idleSec / totalSec) * 100);
            
            const movEl = document.getElementById('summaryMovPct');
            if(movEl) movEl.innerText = `%${movPct}`;
            const stpEl = document.getElementById('summaryStpPct');
            if(stpEl) stpEl.innerText = `%${stopPct}`;
            const idlEl = document.getElementById('summaryIdlPct');
            if(idlEl) idlEl.innerText = `%${idlePct}`;
            
            const p1 = movPct;
            const p2 = p1 + stopPct;
            const pieChartEl = document.getElementById('summaryPieChart');
            if(pieChartEl) pieChartEl.style.background = `conic-gradient(#3b82f6 0% ${p1}%, #ef4444 ${p1}% ${p2}%, #f472b6 ${p2}% 100%)`;

            renderTripList();

            // Tüm rotayı çiz
            const latlngs = historyData.map(loc => [parseFloat(loc.lat), parseFloat(loc.lng)]);
            if (historyPolyline) map.removeLayer(historyPolyline);
            historyPolyline = L.polyline(latlngs, {color: '#2563eb', weight: 5, opacity: 0.8}).addTo(map);
            map.fitBounds(historyPolyline.getBounds());
            
            // Çizgiye Tıklama Olayı (Geçiş Noktası Detayları)
            historyPolyline.on('click', function(e) {
                let closestPoint = null;
                let minDistance = Infinity;
                
                historyData.forEach(loc => {
                    let d = map.distance(e.latlng, [loc.lat, loc.lng]);
                    if (d < minDistance) {
                        minDistance = d;
                        closestPoint = loc;
                    }
                });
                
                if (closestPoint) {
                    // Tarih formatını ayarla (Eğer datetime varsa onu kullan, yoksa timestamp'ten üret)
                    let dtStr = closestPoint.datetime || new Date(closestPoint.timestamp * 1000).toLocaleString('tr-TR');
                    
                    let popupContent = `<div class="p-1 max-w-[200px]">
                        <div class="font-bold text-sm mb-1 text-slate-800 border-b pb-1">Geçiş Noktası</div>
                        <div class="text-xs text-slate-700 mt-1"><b>Tarih/Saat:</b> ${dtStr}</div>
                        <div class="text-xs text-slate-700"><b>Hız:</b> <span class="text-blue-600 font-bold">${closestPoint.speed} km/s</span></div>
                        <div class="text-xs text-slate-700 mt-1 leading-tight" id="clickedPointAddress"><i>Adres yükleniyor...</i></div>
                    </div>`;
                    
                    let popup = L.popup()
                        .setLatLng(e.latlng)
                        .setContent(popupContent)
                        .openOn(map);
                        
                    // Nominatim ile adres çöz
                    fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${closestPoint.lat}&lon=${closestPoint.lng}`)
                        .then(r => r.json())
                        .then(data => {
                            let addrStr = data && data.display_name ? data.display_name : 'Adres bulunamadı';
                            // Uzun adresleri kısalt (Sadece mahalle, ilçe, il vb.)
                            let addrParts = addrStr.split(', ');
                            let shortAddr = addrParts.length > 3 ? addrParts.slice(0, 3).join(', ') + '...' : addrStr;
                            let addrEl = document.getElementById('clickedPointAddress');
                            if(addrEl) addrEl.innerHTML = `<b>Adres:</b> ${shortAddr}`;
                        }).catch(err => {
                            let addrEl = document.getElementById('clickedPointAddress');
                            if(addrEl) addrEl.innerHTML = `<b>Adres:</b> Bulunamadı`;
                        });
                }
            });
            
            // YENİ: Bekleme / Durak Noktalarını Hesapla ve Çiz (Arvento Style)
            if(historyStopMarkers) historyStopMarkers.clearLayers();
            historyStopMarkers.addTo(map);
            
            let currentStop = null;
            historyData.forEach((loc, idx) => {
                const speed = parseFloat(loc.speed);
                if (speed === 0) {
                    if (!currentStop) {
                        currentStop = { startIdx: idx, lat: loc.lat, lng: loc.lng, duration: 0, startTime: loc.timestamp };
                    } else {
                        currentStop.duration = loc.timestamp - currentStop.startTime;
                    }
                } else {
                    if (currentStop) {
                        if (currentStop.duration >= 15) { // Sadece 15 saniyeden uzun duruşları al
                            addStopMarkerToMap(currentStop);
                        }
                        currentStop = null;
                    }
                }
            });
            if (currentStop && currentStop.duration >= 15) {
                addStopMarkerToMap(currentStop);
            }

            function addStopMarkerToMap(stop) {
                let color = '';
                let title = '';
                
                let durationMins = Math.floor(stop.duration / 60);
                let durationSecs = stop.duration % 60;
                let formattedTime = durationMins > 0 ? `${durationMins} dk ${durationSecs} sn` : `${durationSecs} sn`;
                
                // KURAL: 0 - 20 dk arası -> Turuncu
                // KURAL: 50 dk üzeri -> Kırmızı
                // (Ara değer 20 - 50 dk arası -> Mor)
                
                if (stop.duration > 3000) { // 50 dk üzeri (50 * 60 = 3000 saniye)
                    color = '#ef4444'; // Kırmızı
                    title = `🛑 Uzun Süreli Park (${formattedTime})`;
                } else if (stop.duration <= 1200) { // 0 - 20 dk arası (20 * 60 = 1200 saniye)
                    color = '#f97316'; // Turuncu
                    title = `🔸 Kısa Bekleme / Durak (${formattedTime})`;
                } else { // 20 - 50 dk arası
                    color = '#a855f7'; // Mor
                    title = `🚏 Orta Süreli Bekleme (${formattedTime})`;
                }
                
                const marker = L.circleMarker([stop.lat, stop.lng], {
                    radius: stop.duration > 3000 ? 8 : 6,
                    fillColor: color,
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 1
                }).bindPopup(`<div class="font-bold text-slate-800 text-xs">${title}</div>`);
                
                historyStopMarkers.addLayer(marker);
            }

            // İlk hareket anını bul
            let firstMoveIdx = 0;
            if (historyData && historyData.length > 0) {
                for (let i = 0; i < historyData.length; i++) {
                    if (parseFloat(historyData[i].speed) > 0) {
                        firstMoveIdx = i;
                        break;
                    }
                }
            }

            // Slider
            const slider = document.getElementById('playerSlider');
            slider.max = historyData.length - 1;
            slider.value = firstMoveIdx;
            currentPlaybackIndex = firstMoveIdx;

            // Marker
            if (historyMarker) map.removeLayer(historyMarker);
            const firstLoc = historyData[firstMoveIdx] || historyData[0];
            historyMarker = L.marker([parseFloat(firstLoc.lat), parseFloat(firstLoc.lng)], {
                icon: createHistoryCarIcon(firstLoc)

            }).addTo(map);
            
            updatePlayerUI();

            slider.addEventListener('input', function() {
                currentPlaybackIndex = parseInt(this.value);
                updateHistoryMarker();
                updatePlayerUI();
            });
        }

        function renderTripList() {
            const container = document.getElementById('advHistoryListContainer');
            if(container) container.innerHTML = '';

            tripData.forEach((trip, index) => {
                const durationMins = Math.floor(trip.duration_seconds / 60);
                const html = `
                    <div class="bg-slate-800/50 border border-white/10 rounded-xl p-4 shadow-inner hover:bg-slate-700/50 transition-all cursor-pointer mb-3 group" onclick="playTrip(${index})">
                        <div class="flex items-start gap-3">
                            <div class="flex flex-col items-center mt-1">
                                <div class="w-3 h-3 rounded-full border-2 border-indigo-500 bg-slate-900"></div>
                                <div class="w-0.5 h-12 bg-slate-700 my-1"></div>
                                <div class="w-3 h-3 rounded-full bg-indigo-500 shadow-[0_0_8px_rgba(99,102,241,0.8)]"></div>
                            </div>
                            <div class="flex-1">
                                <div class="text-[10px] text-slate-400 font-bold tracking-widest uppercase mb-1">${trip.start_time}</div>
                                <div class="text-xs font-bold text-white truncate w-56 group-hover:text-indigo-300 transition-colors">${trip.start_lat}, ${trip.start_lng}</div>
                                
                                <div class="flex items-center gap-4 my-3 text-[10px] font-black text-slate-400">
                                    <div class="flex items-center gap-1.5"><svg class="w-3 h-3 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg> ${durationMins} dk</div>
                                    <div class="flex items-center gap-1.5"><svg class="w-3 h-3 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path></svg> ${(trip.distance_km || 0).toFixed(1)} km</div>
                                    <div class="flex items-center gap-1.5"><svg class="w-3 h-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg> ${trip.max_speed} km/s</div>
                                </div>
                                
                                <div class="text-[10px] text-slate-400 font-bold tracking-widest uppercase mb-1">${trip.end_time}</div>
                                <div class="text-xs font-bold text-slate-300 truncate w-56">${trip.end_lat}, ${trip.end_lng}</div>
                            </div>
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', html);
            });
        }

        function playTrip(tripIndex) {
            const trip = tripData[tripIndex];
            // Find start index in historyData
            const startIndex = historyData.findIndex(h => h.timestamp === trip.start_timestamp);
            if (startIndex !== -1) {
                stopPlayback();
                currentPlaybackIndex = startIndex;
                document.getElementById('playerSlider').value = currentPlaybackIndex;
                updateHistoryMarker();
                updatePlayerUI();
                
                // Odaklan
                map.flyTo([trip.start_lat, trip.start_lng], 16, {duration: 1.5});
                setTimeout(() => { togglePlayback(); }, 1500);
            }
        }

        function setPlaybackSpeed(speed) {
            playbackSpeed = speed;
            
            document.querySelectorAll('#speedMultipliers .speed-btn').forEach(btn => {
                btn.classList.remove('bg-indigo-500', 'shadow-[0_0_15px_rgba(99,102,241,0.6)]', 'border-indigo-400', 'text-white', 'active-speed');
                btn.classList.add('bg-white/5', 'border-white/10', 'text-slate-400');
            });
            
            const targetBtn = Array.from(document.querySelectorAll('#speedMultipliers .speed-btn')).find(btn => btn.innerText === speed + 'x');
            if(targetBtn) {
                targetBtn.classList.remove('bg-white/5', 'border-white/10', 'text-slate-400');
                targetBtn.classList.add('active-speed', 'bg-indigo-500', 'shadow-[0_0_15px_rgba(99,102,241,0.6)]', 'border-indigo-400', 'text-white');
            }

            if (isPlaying) {
                clearInterval(playbackInterval);
                playbackInterval = setInterval(playNextFrame, 1000 / playbackSpeed);
            }
        }

        function toggleMobileHistoryPanel() {
            const panel = document.getElementById('rightHistoryPanel');
            const icon = document.getElementById('mobileCollapseIcon');
            if (panel.classList.contains('mobile-collapsed')) {
                panel.classList.remove('mobile-collapsed');
                icon.style.transform = 'rotate(0deg)';
            } else {
                panel.classList.add('mobile-collapsed');
                icon.style.transform = 'rotate(180deg)';
            }
        }

        function togglePlayback() {
            const btn = document.getElementById('playPauseBtn');
            if (isPlaying) {
                clearInterval(playbackInterval);
                isPlaying = false;
                btn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd"></path></svg>'; // Play
                
                if(window.innerWidth <= 768) {
                    const panel = document.getElementById('rightHistoryPanel');
                    const icon = document.getElementById('mobileCollapseIcon');
                    if (panel) panel.classList.remove('panel-collapsed');
                    if (icon) icon.style.transform = 'rotate(0deg)';
                }
            } else {
                isPlaying = true;
                btn.innerHTML = '<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>'; // Pause
                
                if (currentPlaybackIndex >= historyData.length - 1) {
                    currentPlaybackIndex = 0;
                }
                playbackInterval = setInterval(playNextFrame, 1000 / playbackSpeed);

                if(window.innerWidth <= 768) {
                    const panel = document.getElementById('rightHistoryPanel');
                    const icon = document.getElementById('mobileCollapseIcon');
                    if (panel) panel.classList.add('panel-collapsed');
                    if (icon) icon.style.transform = 'rotate(180deg)';
                }
            }
        }

        function stopPlayback() {
            if (isPlaying) togglePlayback();
            
            let firstMoveIdx = 0;
            if (historyData && historyData.length > 0) {
                for (let i = 0; i < historyData.length; i++) {
                    if (parseFloat(historyData[i].speed) > 0) {
                        firstMoveIdx = i;
                        break;
                    }
                }
            }
            
            currentPlaybackIndex = firstMoveIdx;
            document.getElementById('playerSlider').value = firstMoveIdx;
            updateHistoryMarker();
            updatePlayerUI();
            map.fitBounds(historyPolyline.getBounds());
        }

        function playNextFrame() {
            if (currentPlaybackIndex < historyData.length - 1) {
                currentPlaybackIndex++;
                document.getElementById('playerSlider').value = currentPlaybackIndex;
                updateHistoryMarker();
                updatePlayerUI();
            } else {
                togglePlayback();
            }
        }

        function updateHistoryMarker() {
            const loc = historyData[currentPlaybackIndex];
            const transitionMs = 1000 / playbackSpeed;
            
            historyMarker.setLatLng([parseFloat(loc.lat), parseFloat(loc.lng)]);
            historyMarker.setIcon(createHistoryCarIcon(loc));
            
            if (historyMarker._icon) {
                historyMarker._icon.style.transition = `transform ${transitionMs}ms linear`;
            }
            
            if (!map.getBounds().contains(historyMarker.getLatLng())) {
                map.panTo(historyMarker.getLatLng());
            }
        }

        function updatePlayerUI() {
            const loc = historyData[currentPlaybackIndex];
            
            // Timeline ve Oynatma hızı UI güncellemeleri
            const timeEl = document.getElementById('playerCurrentTime');
            if(timeEl) timeEl.innerText = loc.time;
            
            const spdEl = document.getElementById('playerCurrentSpeed');
            if(spdEl) spdEl.innerText = loc.speed + ' km/s';
            
            // YENİ EKLENEN ARVENTO TARZI KPI ALANI (Date, Address, Gauges)
            
            const dateTimeEl = document.getElementById('playbackCurrentDateTime');
            if(dateTimeEl) dateTimeEl.innerText = loc.time;

            const addrEl = document.getElementById('playbackCurrentAddress');
            if(addrEl) {
                if (!loc.addressFetched) {
                    // API banlanmaması için 1.5 saniyede bir istek atalım
                    if (Date.now() - (window.lastNominatimFetch || 0) > 1500) {
                        window.lastNominatimFetch = Date.now();
                        addrEl.innerText = window.lastPlaybackAddress || "Adres yükleniyor...";
                        
                        fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${loc.lat}&lon=${loc.lng}`)
                            .then(r => r.json())
                            .then(data => {
                                const addr = data.display_name || 'Adres bulunamadı';
                                // Uzun adresleri kısalt (Mahalle, İlçe, İl)
                                let addrParts = addr.split(', ');
                                let shortAddr = addrParts.length > 3 ? addrParts.slice(0, 3).join(', ') + '...' : addr;
                                
                                loc.addressCache = shortAddr;
                                loc.addressFetched = true;
                                window.lastPlaybackAddress = shortAddr;
                                
                                // Eğer hala aynı noktadaysak (hızlı geçmediyse) ekrana yaz
                                if (historyData[currentPlaybackIndex] === loc) {
                                    addrEl.innerText = shortAddr;
                                }
                            }).catch(() => {
                                addrEl.innerText = window.lastPlaybackAddress || 'Adres alınamadı';
                            });
                    } else {
                        // İstek atılamıyorsa son bilinen adresi göster, koordinat GÖSTERME
                        addrEl.innerText = window.lastPlaybackAddress || "Adres taranıyor...";
                    }
                } else {
                    // Önceden çekilmişse direkt yaz
                    addrEl.innerText = loc.addressCache;
                    window.lastPlaybackAddress = loc.addressCache;
                }
            }
            
            // Canlı Gösterge (Speedometer)
            const speed = parseInt(loc.speed) || 0;
            const liveSpeedEl = document.getElementById('liveSpeedValue');
            if(liveSpeedEl) {
                liveSpeedEl.innerText = speed;
                const maxSpeed = 160;
                const dashArray = 125.6; // SVG çember çevresi
                const offset = dashArray - (Math.min(speed, maxSpeed) / maxSpeed) * dashArray;
                const pathEl = document.getElementById('speedGaugePath');
                if(pathEl) pathEl.style.strokeDashoffset = offset;
                
                // Hareket Süresi (Tahmini - her nokta 15sn varsayımı)
                const durationSec = currentPlaybackIndex * 15;
                const h = Math.floor(durationSec / 3600).toString().padStart(2, '0');
                const m = Math.floor((durationSec % 3600) / 60).toString().padStart(2, '0');
                const s = (durationSec % 60).toString().padStart(2, '0');
                const durationEl = document.getElementById('liveDurationValue');
                if(durationEl) durationEl.innerText = `${h}:${m}:${s}`;
                
                // Odometer (Tahmini Gidilen Mesafe)
                if (!loc.cumDist) {
                    let dist = 0;
                    for(let i=1; i<=currentPlaybackIndex; i++){
                        dist += (historyData[i].speed / 3600) * 15;
                    }
                    loc.cumDist = dist;
                }
                const distStr = loc.cumDist.toFixed(1).padStart(7, '0').replace('.', '');
                for(let i=1; i<=6; i++) {
                    const el = document.getElementById('odo_' + i);
                    if (el) el.innerText = distStr[i-1] || '0';
                }
            }
        }

        function exitHistoryMode() {
            isHistoryMode = false;
            clearInterval(playbackInterval);
            isPlaying = false;
            
            const rightPanel = document.getElementById('rightHistoryPanel');
            if (rightPanel) {
                rightPanel.style.transform = 'translateX(120%)';
            }
            
            const customDatePanel = document.getElementById('customDatePanel');
            if (customDatePanel) {
                customDatePanel.classList.add('hidden');
            }
            
            if (historyPolyline) map.removeLayer(historyPolyline);
            if (historyMarker) map.removeLayer(historyMarker);
            
            historyData = [];
            tripData = [];
            currentPlaybackIndex = 0;
            
            window.location.reload();
        }

        // ==========================================
        // SMART SEARCH LOGIC (Navbar)
        // ==========================================
        const globalSearchInput = document.getElementById('globalVehicleSearch');
        const globalSearchResults = document.getElementById('globalSearchResults');

        document.addEventListener("DOMContentLoaded", function() {
            if (globalSearchInput) {
                globalSearchInput.addEventListener('input', function(e) {
                    const val = e.target.value.toLowerCase().trim();
                    globalSearchResults.innerHTML = '';
                    
                    if (val.length === 0) {
                        globalSearchResults.classList.add('hidden');
                        return;
                    }
                    
                    const results = globalVehicles.filter(v => v.LicensePlate && v.LicensePlate.toLowerCase().includes(val));
            
            if (results.length > 0) {
                globalSearchResults.classList.remove('hidden');
                results.forEach(vehicle => {
                    const li = document.createElement('li');
                    li.className = 'px-4 py-3 border-b border-white/5 hover:bg-indigo-500/20 cursor-pointer flex justify-between items-center transition-colors group';
                    
                    let dotColor = 'bg-red-500 shadow-[0_0_8px_rgba(239,68,68,0.8)]';
                    if (vehicle.Speed > 0) dotColor = 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)]';
                    else if (vehicle.ACC) dotColor = 'bg-purple-500 shadow-[0_0_8px_rgba(168,85,247,0.8)]';
                    
                    li.innerHTML = `
                        <div class="flex items-center gap-3">
                            <div class="w-2.5 h-2.5 rounded-full ${dotColor}"></div>
                            <span class="font-bold text-slate-300 group-hover:text-white text-sm transition-colors">${vehicle.LicensePlate}</span>
                        </div>
                        <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400 opacity-0 group-hover:opacity-100 transition-opacity">Seç</span>
                    `;
                    li.addEventListener('click', () => {
                        globalSearchInput.value = vehicle.LicensePlate;
                        globalSearchResults.classList.add('hidden');
                        
                        // Kamera odaklanması ve Gelişmiş Panelin açılması (Aşama 2)
                        focusOnVehicle(vehicle.Node);
                        openAdvancedVehiclePanel(vehicle);
                    });
                    globalSearchResults.appendChild(li);
                });
            } else {
                globalSearchResults.classList.remove('hidden');
                globalSearchResults.innerHTML = '<li class="px-4 py-3 text-xs font-bold text-slate-500 text-center uppercase tracking-widest">Araç bulunamadı</li>';
            }
        });
        }
    });

        document.addEventListener('click', function(e) {
            if (!document.getElementById('globalSearchWrapper').contains(e.target)) {
                globalSearchResults.classList.add('hidden');
            }
        });
        
        // ==========================================
        // ARAÇ DETAY PANELİ LOGIC (Aşama 2 & 3)
        // ==========================================
        let currentAdvVehicle = null;

        function openAdvancedVehiclePanel(vehicle) {
            currentAdvVehicle = vehicle;
            const panel = document.getElementById('advancedVehiclePanel');
            panel.classList.remove('hidden');
            
            // Başlık Güncelleme
            document.getElementById('advPanelPlate').innerText = vehicle.LicensePlate;
            document.getElementById('advPanelDriver').innerText = vehicle.Driver || 'Şoför Seçilmedi';
            
            // Renk Güncelleme
            const dot = document.getElementById('advPanelStatusDot');
            dot.className = 'w-3 h-3 rounded-full shadow-sm transition-colors duration-500';
            let barColor = 'bg-red-600';
            if (vehicle.Speed > 0) {
                dot.classList.add('bg-cyan-500');
                barColor = 'bg-cyan-600';
            } else if (vehicle.ACC) {
                dot.classList.add('bg-purple-500');
                barColor = 'bg-purple-600';
            } else {
                dot.classList.add('bg-red-500');
            }
            document.getElementById('advTabSensorBar').className = `text-white flex justify-between items-center px-5 py-3 text-[11px] font-bold mt-auto transition-colors duration-500 ${barColor}`;
            
            // Tab 1 Verilerini Doldur
            const hizHtml = `${vehicle.Speed} <span class="text-xs text-slate-400 font-bold">km/s</span>`;
            document.getElementById('advTabHiz').innerHTML = hizHtml;
            document.getElementById('advTabMesafe').innerText = (vehicle.DailyDistance || '0.0') + ' km';
            // Kontak Durumu ve Rengi
            const kontakEl = document.getElementById('advTabKontak');
            const ignitionStatusEl = document.getElementById('advTabIgnitionStatus');
            
            if (vehicle.Speed > 0) {
                kontakEl.innerText = 'AÇIK';
                kontakEl.className = 'text-sm font-black drop-shadow-[0_0_10px_rgba(52,211,153,0.5)]';
                kontakEl.style.color = '#34d399'; // Emerald (Moving)
                ignitionStatusEl.innerText = 'Açık';
            } else if (vehicle.ACC) {
                // Hız 0 ama Kontak Açık. Voltaj 13.0V'dan düşükse motor çalışmıyordur.
                if (vehicle.Voltage && vehicle.Voltage < 13.0) {
                    kontakEl.innerText = 'KONTAK AÇIK';
                    kontakEl.className = 'text-sm font-black drop-shadow-[0_0_10px_rgba(168,85,247,0.5)]';
                    kontakEl.style.color = '#c084fc'; // Purple (Ignition On, Engine Off)
                    ignitionStatusEl.innerText = 'Akü (Motor Kapalı)';
                } else {
                    kontakEl.innerText = 'RÖLANTİ';
                    kontakEl.className = 'text-sm font-black drop-shadow-[0_0_10px_rgba(251,146,60,0.5)]';
                    kontakEl.style.color = '#fb923c'; // Orange (Idling)
                    ignitionStatusEl.innerText = 'Rölanti';
                }
            } else {
                kontakEl.innerText = 'KAPALI';
                kontakEl.className = 'text-sm font-black drop-shadow-[0_0_10px_rgba(251,113,133,0.5)]';
                kontakEl.style.color = '#fb7185'; // Rose (Off)
                ignitionStatusEl.innerText = 'Kapalı';
            }
            // Ekstra Sensör ve Veriler
            document.getElementById('advTabMaxHiz').innerText = (vehicle.MaxSpeed || vehicle.Speed || 0) + ' km/s';
            
            let voltageHtml = `<svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                               <span class="text-slate-400 text-base">Veri Yok</span>`;
            if (vehicle.Voltage) {
                let vColor = 'text-rose-500';
                if (vehicle.Voltage >= 13.0) vColor = 'text-emerald-400';
                else if (vehicle.Voltage >= 12.0) vColor = 'text-yellow-400';
                else if (vehicle.Voltage >= 11.0) vColor = 'text-orange-400';
                
                let powerStatusHTML = `<div class="flex items-center gap-2"><svg class="w-5 h-5 ${vColor}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                                       <span class="${vColor}">${vehicle.Voltage}V</span></div>`;

                if (vehicle.Charging === false || vehicle.Alarm === 'Güç Kesildi' || vehicle.Alarm === 'Düşük Pil') {
                    powerStatusHTML = `<div class="flex flex-col">
                                          <div class="flex items-center gap-2">
                                            <svg class="w-5 h-5 text-rose-500 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M5.636 5.636a9 9 0 000 12.728m0 0l2.829-2.829m-2.829 2.829L3 21"></path></svg>
                                            <span class="text-rose-500 font-bold animate-pulse">${vehicle.Voltage}V (Dahili)</span>
                                          </div>
                                          <span class="text-[9px] font-black text-rose-400 uppercase mt-1 tracking-wider bg-rose-500/10 px-1 py-0.5 rounded border border-rose-500/20 inline-block w-max">⚠️ ANA GÜÇ KESİLDİ</span>
                                       </div>`;
                }
                
                voltageHtml = powerStatusHTML;
            }
            document.getElementById('advTabVoltageContainer').innerHTML = voltageHtml;
            
            document.getElementById('advTabFirstIgnition').innerText = vehicle.FirstIgnitionTime || 'Veri Yok';
            
            // Altitude & Satellites (Eğer API'den geliyorsa)
            document.getElementById('advTabAltitude').innerText = (vehicle.Altitude || '0') + ' m';
            document.getElementById('advTabSatellites').innerText = vehicle.Satellites || '0';
            
            // Adres Getir
            if (vehicle.Latitude && vehicle.Longitude) {
                fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${vehicle.Latitude}&lon=${vehicle.Longitude}`)
                    .then(r => r.json())
                    .then(data => {
                        document.getElementById('advTabAdres').innerText = data.display_name || 'Adres bulunamadı';
                    }).catch(() => {
                        document.getElementById('advTabAdres').innerText = 'Adres alınamadı';
                    });
            } else {
                document.getElementById('advTabAdres').innerText = '-';
            }
            
            // Sadece Anlık Görünümü Aç
            switchAdvPanelTab('tab-realtime');
            document.getElementById('advPanelTabSelect').value = 'tab-realtime';
        }

        function closeAdvancedVehiclePanel() {
            document.getElementById('advancedVehiclePanel').classList.add('hidden');
            currentAdvVehicle = null;
        }

        // Üst navbar'dan Geçmiş İzleme ikonuna tıklandığında çağrılır
        function openNavHistoryMode() {
            // Sağ paneli aç
            const rightPanel = document.getElementById('rightHistoryPanel');
            if (rightPanel) {
                rightPanel.style.transform = 'translateX(0)';
                rightPanel.classList.remove('panel-collapsed'); // Açılırken collapse durumunu sıfırla
            }
            
            // Eğer bir araç daha önce seçildiyse, dropdown'ı doldur
            if (currentAdvVehicle) {
                selectVehicle(currentAdvVehicle.Node, currentAdvVehicle.LicensePlate);
            }
        }

        // Mobil (ve artık Web) için paneli aşağıya/yukarıya gizleme
        function toggleMobileHistoryPanel() {
            const panel = document.getElementById('rightHistoryPanel');
            const icon = document.getElementById('mobileCollapseIcon');
            
            if (panel.classList.contains('panel-collapsed')) {
                // Paneli Yukarı Kaldır
                panel.classList.remove('panel-collapsed');
                icon.style.transform = 'rotate(0deg)';
                // Panelin orijinal yerine geçmesini sağlamak için
                panel.style.transform = 'translateX(0)';
            } else {
                // Paneli Aşağı Gizle
                panel.classList.add('panel-collapsed');
                icon.style.transform = 'rotate(180deg)';
                // translateY ile gizliyoruz (CSS tarafında hallediliyor)
            }
        }

        function switchAdvPanelTab(tabId) {
            // Önce tüm tabları gizle
            const tabs = ['tab-realtime', 'tab-history', 'tab-alarms', 'tab-other'];
            tabs.forEach(t => {
                const el = document.getElementById(t);
                if(el) el.classList.add('hidden');
            });
            document.getElementById('advHistorySummary').classList.add('hidden');
            
            // Seçileni aç (Eğer diğer falansa tab-other'a yönlendir)
            const el = document.getElementById(tabId);
            if(el) {
                el.classList.remove('hidden');
            } else {
                document.getElementById('tab-other').classList.remove('hidden');
            }
        }

        function toggleCustomDatesAdv() {
            const val = document.getElementById('advHistoryFastFilter').value;
            if (val === 'custom') {
                document.getElementById('advHistoryCustomDates').classList.remove('hidden');
                document.getElementById('advHistoryCustomDates').classList.add('flex');
            } else {
                document.getElementById('advHistoryCustomDates').classList.add('hidden');
                document.getElementById('advHistoryCustomDates').classList.remove('flex');
            }
        }
        
        function startAdvancedHistoryPlayback() {
            const vehicleId = currentAdvVehicle ? currentAdvVehicle.Node : null;
            if (!vehicleId) return alert('Lütfen bir araç seçiniz.');

            const fastFilter = document.getElementById('advHistoryFastFilter').value;
            let startDate = '', endDate = '';
            
            // Yerel saati düzeltmek için timezone offset'i çıkarıyoruz
            const tzoffset = (new Date()).getTimezoneOffset() * 60000; 
            const now = new Date(Date.now() - tzoffset);

            if (fastFilter === 'last_1_hour') {
                endDate = now.toISOString().slice(0,16);
                now.setHours(now.getHours() - 1);
                startDate = now.toISOString().slice(0,16);
            } else if (fastFilter === 'last_3_hours') {
                endDate = now.toISOString().slice(0,16);
                now.setHours(now.getHours() - 3);
                startDate = now.toISOString().slice(0,16);
            } else if (fastFilter === 'today') {
                endDate = now.toISOString().slice(0,16);
                now.setUTCHours(0,0,0,0);
                startDate = now.toISOString().slice(0,16);
            } else if (fastFilter === 'yesterday') {
                const yest = new Date(Date.now() - tzoffset);
                yest.setDate(yest.getDate() - 1);
                yest.setUTCHours(0,0,0,0);
                startDate = yest.toISOString().slice(0,16);
                yest.setUTCHours(23,59,59,999);
                endDate = yest.toISOString().slice(0,16);
            } else if (fastFilter === 'last_3_days') {
                endDate = now.toISOString().slice(0,16);
                now.setDate(now.getDate() - 3);
                startDate = now.toISOString().slice(0,16);
            } else if (fastFilter === 'custom') {
                startDate = document.getElementById('advHistoryStart').value;
                endDate = document.getElementById('advHistoryEnd').value;
            }

            if (!startDate || !endDate) return alert('Geçerli bir tarih aralığı bulunamadı.');

            isHistoryMode = true;
            
            markerClusterGroup.clearLayers();
            for (let key in markers) {
                map.removeLayer(markers[key]);
            }
            markers = {};

            const url = `{{ url('/vehicle-tracking/history') }}?vehicle_id=${vehicleId}&date_filter=custom&start_date=${startDate}&end_date=${endDate}`;

            fetch(url)
                .then(res => res.json())
                .then(data => {
                    if (data.success && data.history.length > 0) {
                        historyData = data.history;
                        tripData = data.trips || [];
                        initAdvancedPlaybackUI();
                    } else {
                        alert('Seçilen tarih aralığında veri bulunamadı.');
                        exitHistoryMode();
                    }
                })
                .catch(err => {
                    console.error('Geçmiş veri çekilirken hata:', err);
                    alert('Hata oluştu.');
                    exitHistoryMode();
                });
        }
        
        function initAdvancedPlaybackUI() {
            switchAdvPanelTab('advHistorySummary');
            document.getElementById('advHistorySummary').classList.remove('hidden');
            
            // Player UI
            document.getElementById('arventoSliderContainer').classList.remove('hidden');
            document.getElementById('arventoSliderContainer').classList.add('flex');
            
            // Sağ Paneli Aç
            document.getElementById('rightHistoryPanel').style.transform = 'translateX(0)';
            document.getElementById('advHistoryCount').innerText = historyData.length;
            
            let totalKm = 0, maxSpd = 0, spdSum = 0, movSec = 0, idleSec = 0, stopSec = 0;
            const container = document.getElementById('advHistoryListContainer');
            container.innerHTML = '';
            
            // Başlangıç ve Bitiş Bilgilerini Doldur
            if (historyData.length > 0) {
                const firstLoc = historyData[0];
                const lastLoc = historyData[historyData.length - 1];
                const startAddr = firstLoc.lat + ', ' + firstLoc.lng;
                const endAddr = lastLoc.lat + ', ' + lastLoc.lng;
                
                const routeDiv = document.getElementById('advSumRouteDetails');
                routeDiv.classList.remove('hidden');
                routeDiv.innerHTML = `
                    <div class="relative">
                        <div class="absolute -left-[23px] top-1 w-3 h-3 rounded-full bg-orange-500 ring-4 ring-slate-900 shadow-[0_0_10px_rgba(249,115,22,0.8)]"></div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Başlangıç</div>
                        <div class="text-xs font-bold text-slate-200 line-clamp-2" id="routeStartAddr" title="${startAddr}">${startAddr}</div>
                        <div class="text-[10px] font-bold text-slate-500 mt-1">${firstLoc.time}</div>
                    </div>
                    <div class="relative mt-2">
                        <div class="absolute -left-[23px] top-1 w-3 h-3 rounded-full bg-amber-500 ring-4 ring-slate-900 shadow-[0_0_10px_rgba(245,158,11,0.8)]"></div>
                        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Bitiş</div>
                        <div class="text-xs font-bold text-slate-200 line-clamp-2" id="routeEndAddr" title="${endAddr}">${endAddr}</div>
                        <div class="text-[10px] font-bold text-slate-500 mt-1">${lastLoc.time}</div>
                    </div>
                `;
                
                // Fetch real addresses using Nominatim (arka planda çalışır, gecikme yapmaz)
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${firstLoc.lat}&lon=${firstLoc.lng}&zoom=18&addressdetails=1&accept-language=tr`)
                    .then(res => res.json()).then(data => { if(data.display_name) document.getElementById('routeStartAddr').innerText = data.display_name; });
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lastLoc.lat}&lon=${lastLoc.lng}&zoom=18&addressdetails=1&accept-language=tr`)
                    .then(res => res.json()).then(data => { if(data.display_name) document.getElementById('routeEndAddr').innerText = data.display_name; });
            }
            
            historyData.forEach((loc, idx) => {
                // Pie Chart verileri (Basit Tahmin: 0 hız stop, >0 mov)
                if(loc.speed > 0) movSec += 30; // varsayılan saniye
                else if(loc.acc) idleSec += 30;
                else stopSec += 30;
                
                // Sağ panele liste elemanı ekle (Zaman Çizelgesi / Timeline Modeli)
                const speedColor = loc.speed > 0 ? 'text-emerald-400 drop-shadow-[0_0_5px_rgba(52,211,153,0.8)]' : 'text-rose-400';
                const dotColor = loc.speed > 0 ? 'bg-emerald-500 shadow-[0_0_10px_rgba(16,185,129,0.8)]' : (loc.acc ? 'bg-indigo-500 shadow-[0_0_10px_rgba(99,102,241,0.8)]' : 'bg-rose-500 shadow-[0_0_10px_rgba(244,63,94,0.8)]');
                const lineColor = idx === historyData.length - 1 ? 'bg-transparent' : (loc.speed > 0 ? 'bg-emerald-500/30' : 'bg-rose-500/30');

                container.insertAdjacentHTML('beforeend', `
                    <div class="relative pl-7 py-3 cursor-pointer group hover:bg-white/5 transition-colors rounded-xl" onclick="playTripFromIndex(${idx})">
                        <!-- Timeline Çizgisi -->
                        <div class="absolute left-3 top-8 bottom-[-1rem] w-0.5 ${lineColor} rounded-full group-hover:bg-indigo-500/50 transition-colors"></div>
                        <!-- Timeline Noktası -->
                        <div class="absolute left-[7.5px] top-[18px] w-2.5 h-2.5 rounded-full ${dotColor} ring-4 ring-slate-900 group-hover:scale-125 transition-transform z-10"></div>
                        
                        <div class="flex items-start justify-between gap-3 relative z-10">
                            <div class="flex-1">
                                <div class="text-[10px] text-indigo-300/80 font-black tracking-widest mb-0.5">${loc.time}</div>
                                <div class="text-xs font-bold text-slate-200 line-clamp-1 group-hover:text-white transition-colors" title="${loc.lat}, ${loc.lng}">${loc.lat}, ${loc.lng}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-sm font-black ${speedColor}">${loc.speed}</div>
                                <div class="text-[9px] font-bold text-slate-500 uppercase tracking-widest mt-0.5">km/s</div>
                            </div>
                        </div>
                    </div>
                `);
            });

            tripData.forEach(t => {
                totalKm += (t.distance_km || 0);
                if (t.max_speed > maxSpd) maxSpd = t.max_speed;
                spdSum += (t.avg_speed || 0);
            });
            const avgSpd = tripData.length > 0 ? (spdSum / tripData.length).toFixed(1) : 0;
            
            // Özet Panelini Güncelle
            document.getElementById('advSumTotalKm').innerHTML = `${totalKm.toFixed(1)}<span class="text-sm text-slate-500 font-bold ml-1">km</span>`;
            document.getElementById('advSumAvgSpd').innerHTML = `${avgSpd}<span class="text-xs text-slate-400 font-bold ml-1">km/sa</span>`;
            document.getElementById('advSumMaxSpd').innerHTML = `${maxSpd}<span class="text-xs text-slate-400 font-bold ml-1">km/sa</span>`;
            
            // Pasta Grafik Güncelle (Conic Gradient)
            const totalSec = movSec + stopSec + idleSec || 1;
            const movPct = Math.round((movSec / totalSec) * 100);
            const stopPct = Math.round((stopSec / totalSec) * 100);
            const idlePct = Math.round((idleSec / totalSec) * 100);
            
            document.getElementById('advSumMovPct').innerText = `%${movPct}`;
            document.getElementById('advSumStpPct').innerText = `%${stopPct}`;
            document.getElementById('advSumIdlPct').innerText = `%${idlePct}`;
            
            const p1 = movPct;
            const p2 = p1 + stopPct;
            document.getElementById('advSumPieChart').style.background = `conic-gradient(#3b82f6 0% ${p1}%, #ef4444 ${p1}% ${p2}%, #f472b6 ${p2}% 100%)`;
            
            // Haritada Çiz
            const latlngs = historyData.map(loc => [parseFloat(loc.lat), parseFloat(loc.lng)]);
            if (historyPolyline) map.removeLayer(historyPolyline);
            historyPolyline = L.polyline(latlngs, {color: '#6366f1', weight: 6, opacity: 0.9, lineCap: 'round'}).addTo(map);
            map.fitBounds(historyPolyline.getBounds());
            
            const slider = document.getElementById('playerSlider');
            slider.max = historyData.length - 1;
            slider.value = 0;
            currentPlaybackIndex = 0;
            
            if (historyMarker) map.removeLayer(historyMarker);
            const firstLoc = historyData[0];
            historyMarker = L.marker([parseFloat(firstLoc.lat), parseFloat(firstLoc.lng)], {
                icon: createIcon({ Speed: firstLoc.speed, ACC: firstLoc.acc, Course: firstLoc.course })
            }).addTo(map);
            
            updatePlayerUI();
            slider.addEventListener('input', function() {
                currentPlaybackIndex = parseInt(this.value);
                updateHistoryMarker();
                updatePlayerUI();
            });
        }
        
        function playTripFromIndex(idx) {
            currentPlaybackIndex = idx;
            document.getElementById('playerSlider').value = idx;
            updateHistoryMarker();
            updatePlayerUI();
            map.flyTo([historyData[idx].lat, historyData[idx].lng], 16, {duration: 1});
        }

        // --- ICON SELECTION MODAL LOGIC ---
        function openIconModal() {
            const modal = document.getElementById('iconSelectionModal');
            const box = document.getElementById('iconModalBox');
            modal.classList.remove('hidden');
            // Small delay to allow transition
            setTimeout(() => {
                modal.classList.remove('opacity-0');
                box.classList.remove('scale-95');
            }, 10);
            renderIconGrid();
        }

        function closeIconModal() {
            const modal = document.getElementById('iconSelectionModal');
            const box = document.getElementById('iconModalBox');
            modal.classList.add('opacity-0');
            box.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        function selectIcon(id) {
            localStorage.setItem('selectedPlaybackIcon', id);
            renderIconGrid(); // Re-render to show active state
            
            // Eğer geçmiş izleme oynatılıyorsa veya marker haritadaysa anında güncelle
            if (typeof historyMarker !== 'undefined' && historyMarker) {
                const loc = historyData[currentPlaybackIndex] || historyData[0];
                const transitionMs = (typeof isPlaying !== 'undefined' && isPlaying) ? (1000 / playbackSpeed) : 100;
                
                historyMarker.setIcon(createHistoryCarIcon(loc));
                if (historyMarker._icon) {
                    historyMarker._icon.style.transition = `transform ${transitionMs}ms linear`;
                }
            }
        }

        function renderIconGrid() {
            const container = document.getElementById('iconGridContainer');
            if(!container) return;
            container.innerHTML = '';
            
            const activeId = localStorage.getItem('selectedPlaybackIcon') || 'sedan_white';

            premiumVehicleIcons.forEach(icon => {
                const isActive = (icon.id === activeId);
                const activeClass = isActive ? 'border-indigo-500 bg-indigo-500/20 shadow-[0_0_20px_rgba(99,102,241,0.4)]' : 'border-white/10 bg-slate-800/50 hover:bg-slate-700/50 hover:border-indigo-400/50';
                const checkmark = isActive ? `<div class="absolute top-2 right-2 w-5 h-5 bg-indigo-500 rounded-full flex items-center justify-center text-white shadow-md z-10"><svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg></div>` : '';
                
                let width = 40, height = 70, rx = 8;
                if (icon.id.includes('suv') || icon.id.includes('jeep')) { width = 44; height = 72; rx = 6; }
                if (icon.id.includes('van') || icon.id.includes('vip')) { width = 44; height = 80; rx = 4; }
                if (icon.id.includes('sports')) { width = 42; height = 66; rx = 12; }
                if (icon.id.includes('pickup')) { width = 42; height = 76; rx = 4; }
                
                let extraSvg = '';
                if (icon.id.includes('pickup')) {
                    extraSvg = `<rect x="31" y="55" width="38" height="28" fill="#334155" opacity="0.8"/>`;
                }
                
                let svgHtml = `<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" style="width: 100%; height: auto; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.5)); transform: rotate(0deg); display: block; margin: 0 auto;">
                    <rect x="${50 - width/2}" y="${50 - height/2}" width="${width}" height="${height}" rx="${rx}" fill="${icon.color}" stroke="#334155" stroke-width="2"/>
                    ${extraSvg}
                    <path d="M35 35 Q50 30 65 35 L62 45 L38 45 Z" fill="#0f172a"/>
                    <path d="M35 65 Q50 70 65 65 L62 55 L38 55 Z" fill="#0f172a"/>
                    <circle cx="36" cy="${50 - height/2 + 3}" r="4" fill="#fef08a"/>
                    <circle cx="64" cy="${50 - height/2 + 3}" r="4" fill="#fef08a"/>
                    <rect x="34" y="${50 + height/2 - 5}" width="8" height="4" rx="2" fill="#ef4444"/>
                    <rect x="58" y="${50 + height/2 - 5}" width="8" height="4" rx="2" fill="#ef4444"/>
                </svg>`;

                const item = `
                    <div onclick="selectIcon('${icon.id}')" class="relative rounded-2xl border ${activeClass} p-3 cursor-pointer transition-all transform hover:-translate-y-1 group flex flex-col items-center">
                        ${checkmark}
                        <div class="w-16 h-16 mb-2">
                            ${svgHtml}
                        </div>
                        <div class="text-[10px] font-black text-slate-300 text-center uppercase tracking-widest leading-tight">
                            ${icon.name}
                        </div>
                    </div>
                `;
                container.insertAdjacentHTML('beforeend', item);
            });
        }
        // ==========================================
        // PAYLAŞIM MODALI (SHARE)
        // ==========================================
        function openShareModal() {
            if (historyData.length === 0) {
                alert('Lütfen önce bir araca ait geçmiş kayıtları getirin.');
                return;
            }
            document.getElementById('shareLinkResultContainer').classList.add('hidden');
            document.getElementById('generateLinkBtn').classList.remove('hidden');
            
            const modal = document.getElementById('sharePlaybackModal');
            const box = document.getElementById('shareModalBox');
            modal.classList.remove('hidden');
            
            // Trigger reflow
            void modal.offsetWidth; 
            
            modal.classList.remove('opacity-0');
            modal.classList.add('opacity-100');
            box.classList.remove('scale-95');
            box.classList.add('scale-100');
        }

        function closeShareModal() {
            const modal = document.getElementById('sharePlaybackModal');
            const box = document.getElementById('shareModalBox');
            modal.classList.remove('opacity-100');
            modal.classList.add('opacity-0');
            box.classList.remove('scale-100');
            box.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        function generateShareLink() {
            const vehicleId = document.getElementById('arventoVehicleSelect').value;
            const dateFilter = document.getElementById('arventoDateSelect').value;
            const startDate = document.getElementById('historyStartDate') ? document.getElementById('historyStartDate').value : '';
            const endDate = document.getElementById('historyEndDate') ? document.getElementById('historyEndDate').value : '';
            const duration = document.getElementById('shareDuration').value;

            fetch('{{ route("vehicle.tracking.share") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    vehicle_id: vehicleId,
                    date_filter: dateFilter,
                    start_date: startDate,
                    end_date: endDate,
                    duration: duration
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('generateLinkBtn').classList.add('hidden');
                    document.getElementById('shareLinkResultContainer').classList.remove('hidden');
                    document.getElementById('generatedShareLink').value = data.link;
                } else {
                    alert('Link üretilirken bir hata oluştu: ' + (data.message || ''));
                }
            })
            .catch(err => {
                console.error(err);
                alert('Bir hata oluştu.');
            });
        }

        function copyShareLink() {
            const copyText = document.getElementById("generatedShareLink");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            document.execCommand("copy");
            
            // Sadece alert yerine şık bir tost bildirimi yapabiliriz ama basitçe alert tutalım
            alert("Link başarıyla kopyalandı!");
        }
    </script>
</body>
</html>
