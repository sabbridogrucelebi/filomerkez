@php
    $user = auth()->user();
    $company = $user?->company;

    $expiredVehicleDocuments = collect();
    $driverDocumentAlerts = collect();

    if ($user && $company) {
        $expiredVehicleDocuments = \App\Models\Document::query()
            ->where('documentable_type', \App\Models\Fleet\Vehicle::class)
            ->whereNull('archived_at') // Arşivlenmiş belgeleri tamamen yoksay
            ->whereNotNull('end_date')
            ->with('documentable')
            ->orderByDesc('end_date') // En yeni tarihli olanı en üste al
            ->get()
            ->filter(fn ($doc) => $doc->documentable && $doc->documentable->is_active)
            ->unique(fn ($doc) => $doc->documentable_id . '_' . $doc->document_type) // Her araç için her belge tipinden sadece EN GÜNCEL olanı tut
            ->filter(fn ($doc) => $doc->end_date->startOfDay()->lt(now()->startOfDay())) // Kalan en güncel belgelerden günü geçmiş olanları filtrele
            ->sortBy('end_date') // Yakın tarihte bitenleri önce göster
            ->values();

        $driverDocumentAlerts = collect(\App\Http\Controllers\DriverController::getDriverDocumentAlertsForLayout());

        $criticalMaintenances = collect();
        $vehiclesForMaint = \App\Models\Fleet\Vehicle::withMaintenanceReadings()->whereHas('maintenanceSetting')
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->get();
            
        foreach ($vehiclesForMaint as $v) {
            $mStatus = $v->maintenance_status;
            if ($mStatus['has_oil_setting'] && $mStatus['oil_remaining'] !== null && $mStatus['oil_remaining'] <= 200) {
                $criticalMaintenances->push([
                    'vehicle_id' => $v->id,
                    'plate' => $v->plate,
                    'type' => 'Yağ Değişimi',
                    'remaining' => $mStatus['oil_remaining'],
                    'critical' => $mStatus['oil_remaining'] < 0
                ]);
            }
            if ($mStatus['has_lube_setting'] && $mStatus['lube_remaining'] !== null && $mStatus['lube_remaining'] <= 200) {
                $criticalMaintenances->push([
                    'vehicle_id' => $v->id,
                    'plate' => $v->plate,
                    'type' => 'Alt Yağlama',
                    'remaining' => $mStatus['lube_remaining'],
                    'critical' => $mStatus['lube_remaining'] < 0
                ]);
            }
        }
    }

    $alertCount = $expiredVehicleDocuments->count() + $driverDocumentAlerts->count() + ($criticalMaintenances ?? collect())->count();

    $nameParts = preg_split('/\s+/u', trim($user->name ?? 'K')) ?: ['K'];
    $initials = mb_substr($nameParts[0], 0, 1).(count($nameParts) > 1 ? mb_substr(end($nameParts), 0, 1) : '');

    $menu = $user?->isSuperAdmin()
        ? collect([
            ['route' => 'super-admin.dashboard', 'group' => 'Yönetim', 'label' => 'Genel Bakış', 'image' => 'assets/emoji/control-knobs.webp'],
            ['route' => 'super-admin.companies.index', 'group' => 'Yönetim', 'label' => 'Firma', 'image' => 'assets/emoji/office-building.webp'],
            ['route' => 'backups.index', 'group' => 'Yönetim', 'label' => 'Yedeklemeler', 'image' => 'assets/emoji/floppy-disk.webp'],
        ])
        : collect($navItems)->filter(fn ($i) => $user
            && (empty($i['module']) || $user->canAccessModule($i['module']))
            && (empty($i['permission']) || $user->hasPermission($i['permission']))
            && (($i['route'] ?? '') !== 'backups.index' || $user->isCompanyAdmin()));
    $menu = $menu->map(function ($i) {
        $route = $i['route'] ?? null;
        $i['active'] = $route && (request()->routeIs($route) || request()->routeIs(\Illuminate\Support\Str::beforeLast($route, '.').'.*'));
        $i['href'] = $i['url'] ?? route($route);

        return $i;
    });
    $tabItems = collect(['dashboard' => 'Ana Sayfa', 'vehicles.index' => 'Araçlar', 'trips.index' => 'Puantaj', 'fuels.index' => 'Yakıt'])
        ->map(fn ($label, $route) => ($hit = $menu->firstWhere('route', $route)) ? ['label' => $label] + $hit : null)->filter();
    $pageName = match (true) {
        request()->routeIs('profile.*') => 'Profil',
        request()->routeIs('documents.*') => 'Belgeler',
        request()->routeIs('service-routes.*') => 'Servis Hatları',
        request()->routeIs('route-stops.*') => 'Duraklar',
        default => $menu->firstWhere('active', true)['label'] ?? 'Yönetim Paneli',
    };
    $isTopLevel = $menu->contains(fn ($i) => ($i['route'] ?? null) && request()->routeIs($i['route']));
@endphp
<!DOCTYPE html>
<html lang="tr" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071530">
    <title>{{ trim($__env->yieldContent('title')) ?: ($title ?? $pageName) }} • Mehmet Çelebi Turizm</title>
    <script>try { if (localStorage.getItem('mct_theme') === 'light') { document.documentElement.dataset.theme = 'light'; document.querySelector('meta[name="theme-color"]').content = '#f2f4f8'; } } catch (e) {}</script>
    @include('layouts.partials.app-icons')
    <link rel="stylesheet" href="{{ asset('assets/ui-fonts.css') }}">
    @vite(['resources/css/app.css', 'resources/css/shell.css', 'resources/js/app.js'])
    @stack('page-styles')
    @stack('styles')
</head>
<body class="app-body">


<aside class="sb" aria-label="Ana menü">
    <a href="{{ $menu->first()['href'] ?? '#' }}" class="sb-brand">
        <img class="only-dark" src="{{ asset('assets/images/celebi-logo-white.png') }}" alt="Mehmet Çelebi Turizm">
        <img class="only-light" src="{{ asset('assets/images/celebi-logo-color.png') }}" alt="Mehmet Çelebi Turizm">
    </a>
    <div class="sb-search"><input id="menuSearch" type="search" placeholder="Menüde ara" aria-label="Menüde ara" autocomplete="off"></div>
    <nav class="sb-nav">
        @foreach($menu->groupBy(fn ($i) => $i['group'] ?? 'Yönetim') as $group => $items)
            <div class="sb-group">{{ $group }}</div>
            @foreach($items as $item)
                <a href="{{ $item['href'] }}" class="sb-link {{ $item['active'] ? 'is-active' : '' }}" @if($item['active']) aria-current="page" @endif @isset($item['target']) target="{{ $item['target'] }}" rel="noopener" @endisset>
                    <img src="{{ asset($item['image']) }}" alt="" width="26" height="26">
                    <span>{{ $item['label'] }}</span>
                    @if(($item['route'] ?? '') === 'chat.index')
                        <span id="sidebar-chat-badge" class="sb-badge" style="display:none"></span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="sb-foot">
        <span class="avatar" aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
        <a href="{{ route('profile.edit') }}"><strong>{{ $user?->name }}</strong><small>{{ $user?->email }}</small></a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="ibtn" aria-label="Çıkış yap" title="Çıkış yap"><svg viewBox="0 0 24 24"><path d="M15 17l5-5-5-5M20 12H9M9 4H6a2 2 0 00-2 2v12a2 2 0 002 2h3"/></svg></button>
        </form>
    </div>
</aside>
<div class="sb-scrim"></div>

<div class="app-shell">
    <header class="top">
        @unless($isTopLevel)
            <a class="ibtn" data-back href="{{ $menu->firstWhere('active', true)['href'] ?? url('/') }}" aria-label="Geri" title="Geri"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></a>
        @endunless
        <div class="top-title">
            <h1>@yield('title', $pageName)</h1>
            <p>@yield('subtitle', 'Mehmet Çelebi Turizm')</p>
        </div>
        @if($alertCount)
            <button type="button" class="ibtn" data-sheet-open aria-label="{{ $alertCount }} uyarı" title="Uyarılar"><svg viewBox="0 0 24 24"><path d="M6 9a6 6 0 1112 0c0 6 2 7 2 7H4s2-1 2-7M10 20a2 2 0 004 0"/></svg><span class="dot">{{ $alertCount > 99 ? '99+' : $alertCount }}</span></button>
        @endif
        <button type="button" class="ibtn" data-theme-toggle aria-label="Açık veya koyu temaya geç" title="Tema">
            <svg class="only-dark" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            <svg class="only-light" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/></svg>
        </button>
        <div class="relative" x-data="{ open: false }" @keydown.escape="open = false">
            <button type="button" class="avatar" style="border:0;cursor:pointer;width:40px;height:40px" @click="open = !open" :aria-expanded="open" aria-label="Hesap menüsü">{{ mb_strtoupper($initials) }}</button>
            <div class="menu-pop" x-show="open" x-transition.opacity.duration.150ms @click.away="open = false" x-cloak>
                <a href="{{ route('profile.edit') }}">Profil ayarları</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="danger">Çıkış yap</button></form>
            </div>
        </div>
    </header>

    <main class="app-main">
        @yield('content')
        {{ $slot ?? '' }}
    </main>
</div>

<nav class="tabs" aria-label="Hızlı menü">
    @foreach($tabItems as $item)
        <a href="{{ $item['href'] }}" class="{{ $item['active'] ? 'is-active' : '' }}"><img src="{{ asset($item['image']) }}" alt="" width="26" height="26">{{ $item['label'] }}</a>
    @endforeach
    <button type="button" data-nav-toggle aria-expanded="false" class="{{ $tabItems->contains('active', true) ? '' : 'is-active' }}"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>Menü</button>
</nav>

@if($alertCount)
    <div id="alertSheet" class="sheet" role="dialog" aria-modal="true" aria-labelledby="alertSheetTitle" hidden>
        <div class="sheet-card">
            <div class="sheet-head">
                <h2 id="alertSheetTitle">{{ $alertCount }} uyarı var</h2>
                <button type="button" class="ibtn" data-sheet-close aria-label="Kapat"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
            </div>
            <div class="sheet-body">
                @if($expiredVehicleDocuments->count())
                    <h3>Günü geçen araç belgeleri</h3>
                    @foreach($expiredVehicleDocuments as $document)
                        <a class="alert-row" href="{{ route('vehicles.show', ['vehicle' => $document->documentable_id, 'tab' => 'documents']) }}">
                            <span><strong>{{ $document->documentable->plate ?? 'Araç' }}</strong><small>{{ $document->document_type }} · bitiş {{ $document->end_date->format('d.m.Y') }}</small></span>
                            <span class="pill is-red">{{ (int) $document->end_date->copy()->startOfDay()->diffInDays(now()->startOfDay(), true) }} gün geçti</span>
                        </a>
                    @endforeach
                @endif
                @if($driverDocumentAlerts->count())
                    <h3>Personel belgeleri</h3>
                    @foreach($driverDocumentAlerts as $alert)
                        <a class="alert-row" href="{{ $alert['route'] }}">
                            <span><strong>{{ $alert['driver_name'] }}</strong><small>{{ $alert['document_type'] }} · bitiş {{ \Illuminate\Support\Carbon::parse($alert['end_date'])->format('d.m.Y') }}</small></span>
                            <span class="pill {{ $alert['status'] === 'expired' ? 'is-red' : '' }}">{{ $alert['status'] === 'expired' ? abs((int) $alert['remaining_days']).' gün geçti' : (int) $alert['remaining_days'].' gün kaldı' }}</span>
                        </a>
                    @endforeach
                @endif
                @if(isset($criticalMaintenances) && $criticalMaintenances->count())
                    <h3>Bakım zamanı</h3>
                    @foreach($criticalMaintenances as $alert)
                        <a class="alert-row" href="{{ route('vehicles.show', ['vehicle' => $alert['vehicle_id'], 'tab' => 'maintenances']) }}">
                            <span><strong>{{ $alert['plate'] }}</strong><small>{{ $alert['type'] }}</small></span>
                            <span class="pill {{ $alert['critical'] ? 'is-red' : '' }}">{{ number_format(abs($alert['remaining']), 0, ',', '.') }} km {{ $alert['critical'] ? 'gecikti' : 'kaldı' }}</span>
                        </a>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endif

{{-- Global Chat Notification --}}
@auth
<audio id="global-chat-notification-sound" src="data:audio/wav;base64,UklGRigAAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQQAAAAAAAD//w==" preload="auto"></audio>

<div id="global-chat-toast" class="fixed bottom-24 lg:bottom-6 right-4 lg:right-6 z-50 transform transition-all duration-300 translate-y-20 opacity-0 bg-white rounded-2xl shadow-2xl border border-slate-100 p-4 w-80" style="display: none;">
    <div class="flex items-start gap-3 cursor-pointer" onclick="window.location.href='{{ route('chat.index') }}'">
        <div class="w-10 h-10 rounded-full bg-[#00a884] text-white flex items-center justify-center font-bold shadow-lg">
            💬
        </div>
        <div class="flex-1">
            <h4 class="text-sm font-bold text-slate-800" id="global-chat-sender">Mesaj</h4>
            <p class="text-xs text-slate-500 mt-0.5 line-clamp-2" id="global-chat-body">Mesaj içeriği...</p>
        </div>
        <button onclick="event.stopPropagation(); document.getElementById('global-chat-toast').classList.replace('translate-y-0', 'translate-y-20'); document.getElementById('global-chat-toast').classList.replace('opacity-100', 'opacity-0'); setTimeout(() => document.getElementById('global-chat-toast').style.display = 'none', 300); " class="text-slate-400 hover:text-slate-600">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
        </button>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let lastUnreadCount = 0;
        
        // Sadece chat sayfasında değilsek polling yap (chat sayfası kendi içinde güncelleniyor)
        if (window.location.pathname.indexOf('/chat') === -1) {
            setInterval(() => {
                if (document.hidden) return;
                fetch('{{ route("chat.unread") }}')
                    .then(res => res.json())
                    .then(data => {
                        if (data.count > lastUnreadCount && data.latest) {
                            // Sesi Çal
                            const audio = document.getElementById('global-chat-notification-sound');
                            if (audio) {
                                audio.currentTime = 0;
                                audio.play().catch(e => console.log('Audio blocked:', e));
                            }
                            
                            // Toast Göster
                            document.getElementById('global-chat-sender').textContent = data.latest.sender;
                            document.getElementById('global-chat-body').textContent = data.latest.body;
                            
                            const toast = document.getElementById('global-chat-toast');
                            toast.style.display = 'block';
                            setTimeout(() => {
                                toast.classList.remove('translate-y-20', 'opacity-0');
                                toast.classList.add('translate-y-0', 'opacity-100');
                            }, 50);
                            
                            // 5 saniye sonra gizle
                            setTimeout(() => {
                                toast.classList.remove('translate-y-0', 'opacity-100');
                                toast.classList.add('translate-y-20', 'opacity-0');
                                setTimeout(() => toast.style.display = 'none', 300);
                            }, 5000);
                        }
                        
                        lastUnreadCount = data.count;
                        
                        // Sidebar badge güncellemesi
                        const badge = document.getElementById('sidebar-chat-badge');
                        if (badge) {
                            if (data.count > 0) {
                                badge.textContent = data.count;
                                badge.style.display = 'flex';
                            } else {
                                badge.style.display = 'none';
                            }
                        }
                    })
                    .catch(e => console.log(e));
            }, 20000);
        }
    });
</script>
@endauth
@stack('scripts')
</body>
</html>
