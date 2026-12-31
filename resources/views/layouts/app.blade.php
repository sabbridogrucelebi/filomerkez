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

    $canSeeVehicles = $company && $user->hasPermission('vehicles.view');
    // Süresi dolanlar yukarıdaki belge listesinde; burada bitmesine 30 gün ve daha az kalanlar
    $soonDeadlines = $canSeeVehicles ? \App\Services\VehicleAlerts::deadlines($company->id)->filter(fn ($row) => $row['days'] >= 0) : collect();
    $fuelAlerts = $canSeeVehicles && $user->hasPermission('fuels.view') ? \App\Services\VehicleAlerts::fuel($company->id) : collect();
    $fuelPlates = $fuelAlerts->isEmpty() ? collect() : \App\Models\Fleet\Vehicle::whereIn('id', $fuelAlerts->keys())->pluck('plate', 'id');

    $alertCount = $expiredVehicleDocuments->count() + $driverDocumentAlerts->count() + ($criticalMaintenances ?? collect())->count() + $soonDeadlines->count() + $fuelAlerts->count();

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
    // Mesajlar menüde değil, sağ alttaki düğmede açılır; pencere aynı sayfayı ?pencere=1 ile çerçevesiz yükler
    $canChat = $menu->contains(fn ($i) => ($i['route'] ?? null) === 'chat.index');
    $onChat = request()->routeIs('chat.index');
    $chatWindow = $onChat && request()->boolean('pencere');
    $sideMenu = $menu->reject(fn ($i) => ($i['route'] ?? null) === 'chat.index');
@endphp
<!DOCTYPE html>
<html lang="tr" data-theme="dark" @class(['is-window' => $chatWindow])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#000000">
    <title>{{ trim($__env->yieldContent('title')) ?: ($title ?? $pageName) }} • Mehmet Çelebi Turizm</title>
    <script>try { if (localStorage.getItem('mct_theme') === 'light') { document.documentElement.dataset.theme = 'light'; document.querySelector('meta[name="theme-color"]').content = '#f2f4f8'; } if (localStorage.getItem('mct_nav') === 'mini') document.documentElement.classList.add('nav-mini'); if (!sessionStorage.getItem('mct_logo')) { sessionStorage.setItem('mct_logo', '1'); document.documentElement.classList.add('logo-in'); } } catch (e) {}</script>
    @include('layouts.partials.app-icons')
    <link rel="stylesheet" href="{{ asset('assets/ui-fonts.css') }}?v=2">
    @vite(['resources/css/app.css', 'resources/css/shell.css', 'resources/js/app.js'])
    @stack('page-styles')
    @stack('styles')
</head>
<body class="app-body">

@unless($chatWindow)
<aside class="sb" aria-label="Ana menü">
    <div class="sb-brand">
        <a class="sb-mark" href="{{ $menu->first()['href'] ?? '#' }}" style="--logo: url('{{ asset('assets/images/celebi-logo-white.png') }}')">
            <img class="sb-logo only-dark" src="{{ asset('assets/images/celebi-logo-white.png') }}" alt="Mehmet Çelebi Turizm" width="1600" height="373">
            <img class="sb-logo only-light" src="{{ asset('assets/images/celebi-logo-color.png') }}" alt="Mehmet Çelebi Turizm" width="1600" height="373">
        </a>
        <button type="button" class="sb-fold" data-nav-fold aria-label="Menüyü daralt" title="Menüyü daralt"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.500" y="5" width="17" height="14" rx="3.500"/><path d="M9.500 5v14"/></svg></button>
    </div>
    <div class="sb-search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.500"/><path d="M16 16l4 4"/></svg>
        <input id="menuSearch" type="search" placeholder="Menüde ara" aria-label="Menüde ara" autocomplete="off">
    </div>
    <nav class="sb-nav">
        @foreach($sideMenu->groupBy(fn ($i) => $i['group'] ?? 'Yönetim') as $group => $items)
            <div class="sb-sec">
                <div class="sb-group"><span>{{ $group }}</span></div>
                @foreach($items as $item)
                    <a href="{{ $item['href'] }}" class="sb-link {{ $item['active'] ? 'is-active' : '' }}" @if($item['active']) aria-current="page" @endif @isset($item['target']) target="{{ $item['target'] }}" rel="noopener" @endisset>
                        @include('layouts.partials.menu-icon', ['name' => $item['route'] ?? 'tracking'])
                        <span class="sb-label">{{ $item['label'] }}</span>
                        @isset($item['target'])
                            <svg class="sb-out" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 16 16 8M9.500 8H16v6.500"/></svg>
                        @endisset
                    </a>
                @endforeach
            </div>
        @endforeach
        <p class="sb-none" role="status" hidden>Menüde bulunamadı</p>
    </nav>
    <div class="sb-foot">
        <a href="{{ route('profile.edit') }}" title="Profil ayarları">
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper($initials) }}</span>
            <span class="sb-who"><strong>{{ $user?->name }}</strong><small>Profil ayarları</small></span>
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sb-fold" aria-label="Çıkış yap" title="Çıkış yap"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 16.500 19.500 12 15 7.500M19.500 12H9.500M10 4.500H7A2.500 2.500 0 0 0 4.500 7v10A2.500 2.500 0 0 0 7 19.500h3"/></svg></button>
        </form>
    </div>
    <p class="sb-sign">Geliştirici <b>Sabri Doğru</b></p>
</aside>
<div class="sb-scrim"></div>
@endunless

<div class="app-shell"@hasSection('width') style="--content: @yield('width')"@endif>
    @unless($chatWindow)
    <header class="top">
        @unless($isTopLevel)
            <a class="ibtn" data-back href="{{ $menu->firstWhere('active', true)['href'] ?? url('/') }}" aria-label="Geri" title="Geri"><svg viewBox="0 0 24 24"><path d="M15 5l-7 7 7 7"/></svg></a>
        @endunless
        <div @class(['top-title', 'is-lead' => View::hasSection('eyebrow')])>
            @hasSection('eyebrow')<span class="top-eyebrow">@yield('eyebrow')</span>@endif
            <h1>@yield('title', $pageName)@hasSection('badge')<span class="top-badge">@yield('badge')</span>@endif</h1>
            <p>@yield('subtitle', 'Mehmet Çelebi Turizm')</p>
        </div>
        @hasSection('actions')<div class="top-actions">@yield('actions')</div>@endif
        <div class="top-tools">
        @if($user && !$user->isSuperAdmin())<button type="button" class="ibtn" data-find-open aria-label="Her yerde ara" title="Ara (Ctrl+K)"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M16 16l4.5 4.5"/></svg></button>@endif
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
                <button type="button" class="is-theme" data-theme-toggle><span class="only-dark">Açık temaya geç</span><span class="only-light">Koyu temaya geç</span></button>
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="danger">Çıkış yap</button></form>
            </div>
        </div>
        </div>
    </header>
    @endunless

    <main class="app-main">
        @yield('content')
        {{ $slot ?? '' }}
    </main>
</div>

@unless($chatWindow)
@if($user && !$user->isSuperAdmin())@include('layouts.partials.search')@endif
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
                @if($soonDeadlines->count())
                    <h3>Muayene, sigorta ve kaskosu yaklaşanlar</h3>
                    @foreach($soonDeadlines as $row)
                        <a class="alert-row" href="{{ route('vehicles.show', ['vehicle' => $row['vehicle']->id]) }}">
                            <span><strong>{{ $row['vehicle']->plate }}</strong><small>{{ $row['label'] }} · bitiş {{ $row['date']->format('d.m.Y') }}</small></span>
                            <span class="pill {{ $row['days'] <= 3 ? 'is-red' : '' }}">{{ $row['days'] ? $row['days'].' gün kaldı' : 'Bugün bitiyor' }}</span>
                        </a>
                    @endforeach
                @endif
                @if($fuelAlerts->count())
                    <h3>Normalden fazla yakanlar</h3>
                    @foreach($fuelAlerts as $id => $row)
                        <a class="alert-row" href="{{ route('vehicles.show', ['vehicle' => $id, 'tab' => 'fuels']) }}">
                            <span><strong>{{ $fuelPlates[$id] ?? 'Araç' }}</strong><small>Litreyle {{ number_format($row['rate'], 1, ',', '.') }} km, normali {{ number_format($row['normal'], 1, ',', '.') }} km</small></span>
                            <span class="pill is-red">%{{ $row['percent'] }} fazla</span>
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

@if($canChat && !$onChat)
    <section id="chatWindow" class="msg-win" role="dialog" aria-label="Mesajlar" data-src="{{ route('chat.index', ['pencere' => 1]) }}" hidden>
        <div class="msg-head">
            <h2>Mesajlar</h2>
            <a class="ibtn" href="{{ route('chat.index') }}" aria-label="Tam ekran aç" title="Tam ekran aç"><svg viewBox="0 0 24 24"><path d="M14 5h5v5M19 5l-6 6M10 19H5v-5M5 19l6-6"/></svg></a>
            <button type="button" class="ibtn" data-chat-toggle aria-label="Mesajları kapat" title="Kapat"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        </div>
    </section>
    <button type="button" id="chatButton" class="msg-btn" data-chat-toggle data-unread-url="{{ route('chat.unread') }}" aria-expanded="false" aria-controls="chatWindow" aria-label="Mesajlar" title="Mesajlar">
        <span class="sb-3d is-talk" aria-hidden="true"><img src="{{ asset('assets/menu3d/sohbet.webp') }}" alt="" width="36" height="36" draggable="false"></span>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.500 9.500 12 15l5.500-5.500"/></svg>
        <b class="msg-count" hidden></b>
    </button>
@endif
@endunless
@stack('scripts')
</body>
</html>
