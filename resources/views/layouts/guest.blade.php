<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Mehmet Çelebi Turizm</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/celebi-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200;300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .glass-card {
            background: rgba(6, 18, 46, 0.6);
            backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .glass-card .text-slate-500 { color: #a3b4d0; }
        .glass-card input::placeholder { color: #8397b8 !important; }
        .sea-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
            background: linear-gradient(180deg, #050f29 0%, #103f86 58%, #0b2d62 72%, #040c20 100%);
        }
        .sea-bg canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
        }
        .sea-bg i {
            position: absolute;
            top: 58%;
            width: 80vmax;
            height: 80vmax;
            margin: -40vmax 0 0 -40vmax;
            border-radius: 50%;
            background: radial-gradient(closest-side, var(--c), transparent);
            animation: sea-drift 26s ease-in-out infinite alternate;
        }
        .sea-bg i:nth-child(1) { --c: rgba(122, 106, 240, .34); --x: 22vw; left: 4%; }
        .sea-bg i:nth-child(2) { --c: rgba(46, 140, 255, .36); --x: -14vw; left: 50%; }
        .sea-bg i:nth-child(3) { --c: rgba(240, 74, 96, .28); --x: -24vw; left: 97%; }
        @keyframes sea-drift {
            to { transform: translateX(var(--x)) scale(1.12); }
        }
        .glass-card input:-webkit-autofill,
        .glass-card input:-webkit-autofill:hover,
        .glass-card input:-webkit-autofill:focus {
            -webkit-text-fill-color: #fff;
            caret-color: #fff;
            -webkit-box-shadow: 0 0 0 100px #14294f inset;
        }
        .guest-grid { display: grid; gap: 40px; }
        .guest-panel { width: 100%; max-width: 480px; margin: 0 auto; }
        .brand { min-width: 0; max-width: 420px; margin: 0 auto; width: 100%; }
        .brand-logo {
            position: relative;
            animation: brand-in 1.2s cubic-bezier(.22, 1, .36, 1) both, brand-float 7s ease-in-out 1.2s infinite alternate;
        }
        .brand-logo::before {
            content: '';
            position: absolute;
            inset: -45% 0;
            z-index: -1;
            border-radius: 50%;
            background: radial-gradient(closest-side, rgba(90, 170, 255, .34), transparent);
            animation: brand-halo 5s ease-in-out infinite alternate;
        }
        .brand-logo img { display: block; width: 100%; height: auto; }
        .brand-shine {
            position: absolute;
            inset: 0;
            overflow: hidden;
            -webkit-mask: url("{{ asset('assets/images/celebi-logo-white.png') }}") center / 100% 100% no-repeat;
            mask: url("{{ asset('assets/images/celebi-logo-white.png') }}") center / 100% 100% no-repeat;
        }
        .brand-shine::before {
            content: '';
            position: absolute;
            inset: -10% auto -10% 0;
            width: 46%;
            transform: translateX(-130%) skewX(-20deg);
            background: linear-gradient(90deg, transparent, #4aa3ff 22%, #5fe0f5 40%, #fff 52%, #a792ff 66%, #ff6b7a 80%, transparent);
            animation: brand-shine 6.5s cubic-bezier(.45, 0, .3, 1) 1.6s infinite;
        }
        .brand-services {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 6px 10px;
            margin-top: 22px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .08em;
            color: #d3e0f5;
        }
        .brand-services span { text-transform: uppercase; }
        .brand-services i { width: 5px; height: 5px; border-radius: 50%; background: #e52221; }
        @media (min-width: 1024px) {
            /* Kutu sağda; logo, sol kenar ile kutu arasındaki boşluğun tam ortasında */
            .guest-grid {
                --edge: clamp(32px, 7vw, 190px);
                grid-template-columns: minmax(0, 1fr) clamp(400px, 30vw, 500px);
                gap: 0;
                align-items: center;
                min-height: 100vh;
                padding: 32px var(--edge) 32px 0;
            }
            .brand { width: min(86%, 900px); max-width: none; padding-bottom: 16vh; }
            .brand-services { gap: 12px; margin-top: 34px; font-size: clamp(10px, 1.05vw, 19px); flex-wrap: nowrap; white-space: nowrap; }
        }
        @keyframes brand-in { from { opacity: 0; filter: blur(10px); transform: scale(1.1); } }
        @keyframes brand-float {
            from { transform: perspective(1100px) translateY(0); }
            to { transform: perspective(1100px) translateY(-9px) rotateY(5deg) rotateX(-2deg); }
        }
        @keyframes brand-halo { from { opacity: .35; transform: scale(.92); } to { opacity: 1; transform: scale(1.06); } }
        @keyframes brand-shine {
            0% { transform: translateX(-130%) skewX(-20deg); }
            42%, 100% { transform: translateX(260%) skewX(-20deg); }
        }
        @media (prefers-reduced-motion: reduce) {
            .sea-bg i, .brand-logo, .brand-logo::before, .brand-shine::before { animation: none; }
        }
    </style>
    <script defer src="{{ asset('assets/light-sea.js') }}?v=1"></script>
</head>
<body class="min-h-screen bg-[#020617] text-white antialiased overflow-x-hidden">
    {{-- Işık denizi arka planı --}}
    <div class="sea-bg" aria-hidden="true">
        <i></i><i></i><i></i>
        <canvas id="light-sea"></canvas>
    </div>

    <div class="relative min-h-screen z-10 flex items-center">
        <div class="relative w-full px-6 py-12 lg:p-0">
            <div class="guest-grid">
                {{-- Marka --}}
                <div class="brand">
                    <div class="brand-logo">
                        <img src="{{ asset('assets/images/celebi-logo-white.png') }}" alt="Mehmet Çelebi Turizm" width="1600" height="373">
                        <span class="brand-shine" aria-hidden="true"></span>
                    </div>
                    <p class="brand-services">
                        <span>Personel</span><i></i><span>Öğrenci</span><i></i><span>Turizm</span><i></i><span>VIP Transfer</span><i></i><span>Organizasyon</span>
                    </p>
                </div>

                {{-- Right Side: Login Form --}}
                <div class="guest-panel">
                    <div class="w-full rounded-[32px] sm:rounded-[48px] glass-card p-7 sm:p-10 shadow-2xl relative overflow-hidden">
                        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-[#0E56A4] via-[#4aa3ff] to-[#E52221] opacity-80"></div>
                        
                        <div class="text-white">
                            {{ $slot }}
                        </div>
                        <p class="mt-8 text-center text-xs text-slate-400">Geliştirici <strong class="ml-0.5 text-sm font-extrabold text-white">Sabri Doğru</strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
