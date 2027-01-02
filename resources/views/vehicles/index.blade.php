@extends('layouts.app')

@section('title', 'Araçlar')
@section('eyebrow', 'Operasyon')
@section('subtitle', 'Filonuzun evrak, bakım, yakıt ve ceza durumunu tek ekrandan yönetin.')

@section('actions')
    @if(auth()->user()->hasPermission('maintenances.view'))<a class="v-btn" href="{{ route('vehicles.plans') }}"><x-ico name="wrench" />Bakım Planları</a>@endif
    <div class="has-pop" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
        <button type="button" class="v-btn" @click="open = !open" :aria-expanded="open"><x-ico name="down" /><span>Excel / PDF<span class="v-desk"> İndir</span></span></button>
        <div class="menu-pop v-pop" x-show="open" x-cloak @click="open = false">
            <a href="{{ route('vehicles.export.excel') }}"><img src="{{ asset('assets/emoji/bar-chart.webp') }}" alt="">Excel indir</a>
            <a href="{{ route('vehicles.export.pdf') }}"><img src="{{ asset('assets/emoji/page-facing-up.webp') }}" alt="">PDF indir</a>
        </div>
    </div>
    @if(auth()->user()->hasPermission('vehicles.create'))<a class="v-btn is-main" href="{{ route('vehicles.create') }}"><x-ico name="plus" />Yeni Araç</a>@endif
@endsection

@section('content')
@php
    $canEdit = auth()->user()->hasPermission('vehicles.edit');
    $filter = $filters['filter'] ?? null;
    $status = in_array($filters['status'] ?? null, ['active', 'passive']) ? $filters['status'] : null;
    $type = $filters['type'] ?? null;
    // Seçili süzgeçleri koruyarak yalnız verileni değiştirir
    $url = fn (array $change) => route('vehicles.index', array_filter(array_merge(['search' => $filters['search'] ?? null, 'status' => $status, 'type' => $type, 'filter' => $filter], $change)));
@endphp

<div class="v">
    @include('vehicles.partials.flash')

    @if($takipProblems->isNotEmpty())
        <details class="v-flash is-soft v-takip">
            <summary>Takip sistemindeki {{ $takipProblems->count() }} şoför buraya geçirilemedi</summary>
            <ul>
                @foreach($takipProblems as $row)
                    <li><a href="{{ route('vehicles.show', $row['vehicle_id']) }}">{{ $row['plate'] }}</a> <b>{{ $row['driver'] }}</b> <span>{{ $row['reason'] }}</span></li>
                @endforeach
            </ul>
            <p>Takipteki ad ile Personeller sayfasındaki ad aynı yazılınca şoför kendiliğinden değişir.</p>
        </details>
    @endif

    <nav class="v-stats is-kpi" aria-label="Filo özeti">
        <x-kpi label="Toplam" icon="menu3d/otobus2" tone="62 128 242" :value="$kpi['total']" :note="($kpi['total'] - $kpi['passive']) . ' aktif · ' . $kpi['passive'] . ' pasif'" :href="route('vehicles.index')" :on="!$filter && !$status && !$type && empty($filters['search'])" />
        @foreach([
            ['upcoming_inspection', 'magnifying-glass-tilted-right', 'Muayene', '245 142 38', '30 gün içinde / geçmiş'],
            ['upcoming_insurance', 'shield', 'Sigorta', '240 78 100', '30 gün içinde / geçmiş'],
            ['upcoming_kasko', 'briefcase', 'Kasko', '30 168 114', '30 gün içinde / geçmiş'],
            ['has_imm', 'page-with-curl', 'İMM', '152 92 240', 'Poliçesi olan araç'],
            ['no_driver', 'seat', 'Şoförsüz', '22 166 192', 'Şoför atanmamış'],
            ['high_fuel', 'fuel-pump', 'Fazla yakan', '226 66 58', 'Ortalamanın üstünde'],
        ] as [$key, $icon, $label, $tone, $note])
            @continue($key === 'high_fuel' && !$kpi[$key] && $filter !== $key)
            <x-kpi :label="$label" icon="emoji/{{ $icon }}" :tone="$tone" :value="$kpi[$key]" :note="$note" :href="$url(['filter' => $filter === $key ? null : $key])" :on="$filter === $key" />
        @endforeach
    </nav>

    <div class="v-bar">
        <form method="GET" action="{{ route('vehicles.index') }}" class="v-search" role="search">
            <x-ico name="search" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Plaka, marka veya şoför" aria-label="Araç ara" enterkeyhint="search">
            @foreach(array_filter(compact('status', 'type', 'filter')) as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        </form>
        <nav class="v-seg" aria-label="Durum">
            <a href="{{ $url(['status' => null]) }}" @if(!$status) aria-current="true" @endif>Tümü <small>{{ $kpi['total'] }}</small></a>
            <a href="{{ $url(['status' => 'active']) }}" @if($status === 'active') aria-current="true" @endif>Aktif <small>{{ $kpi['total'] - $kpi['passive'] }}</small></a>
            <a href="{{ $url(['status' => 'passive']) }}" @if($status === 'passive') aria-current="true" @endif>Pasif <small>{{ $kpi['passive'] }}</small></a>
        </nav>
    </div>

    @if(count($kpi['types']) > 1)
        <nav class="v-chips" aria-label="Araç tipi">
            @foreach($kpi['types'] as $name => $count)
                <a href="{{ $url(['type' => $type === $name ? null : $name]) }}" @if($type === $name) aria-current="true" @endif>{{ $name }} <b>{{ $count }}</b></a>
            @endforeach
        </nav>
    @endif

    @if($vehicles->isEmpty())
        <section class="v-card"><div class="v-empty">
            <img src="{{ asset('assets/emoji/magnifying-glass-tilted-right.webp') }}" alt="">
            <strong>Araç bulunamadı</strong>
            <a class="v-link" href="{{ route('vehicles.index') }}">Aramayı ve süzgeçleri temizle</a>
        </div></section>
    @else
        @php $reasonTitle = ['upcoming_inspection' => 'Muayene', 'upcoming_insurance' => 'Sigorta', 'upcoming_kasko' => 'Kasko', 'upcoming_maintenance' => 'Bakım', 'has_imm' => 'İMM', 'high_fuel' => 'Yakıt'][$filter] ?? null; @endphp
        <ul @class(['v-fleet', 'has-reason' => $reasonTitle])>
            <li class="v-fleet-head" aria-hidden="true"><span>Plaka</span><span>Marka model</span><span>Model yılı</span><span>Koltuk</span><span class="has-icon">Şoför</span>@if($reasonTitle)<span>{{ $reasonTitle }}</span>@endif<span class="has-icon">Güncel km</span></li>
            @foreach($vehicles as $vehicle)
                @php $driver = $vehicle->drivers->first(); $km = $vehicle->latestKm(); @endphp
                <li @class(['v-ride', 'is-off' => !$vehicle->is_active]) style="--i:{{ min($loop->index, 14) }}">
                    <a class="v-ride-link" href="{{ route('vehicles.show', $vehicle) }}">
                        <img src="{{ asset('assets/menu3d/otobus2.webp') }}" alt="" loading="lazy">
                        <strong class="v-ride-plate">{{ $vehicle->plate }}</strong>
                        <span @class(['v-ride-model', 'is-none' => !trim($vehicle->brand . $vehicle->model)])>{{ trim("{$vehicle->brand} {$vehicle->model}") ?: 'Marka girilmemiş' }}</span>
                        <span @class(['v-ride-year', 'is-none' => !$vehicle->model_year])><i>{{ $vehicle->model_year ?: '–' }}</i></span>
                        <span @class(['v-ride-seat', 'is-none' => !$vehicle->seat_count])><img src="{{ asset('assets/emoji/seat.webp') }}" alt="Koltuk" loading="lazy">{{ $vehicle->seat_count ?: '–' }}</span>
                        <span @class(['v-ride-driver', 'is-none' => !$driver])><img src="{{ asset('assets/emoji/man-pilot.webp') }}" alt="" loading="lazy">{{ $driver?->full_name ?? 'Atanmamış' }}</span>
                        @if($reasonTitle)<span class="v-ride-why">@isset($reasons[$vehicle->id])<span class="v-tag {{ $reasons[$vehicle->id][1] }}">{{ $reasons[$vehicle->id][0] }}</span>@endisset</span>@endif
                        <span @class(['v-ride-km', 'is-none' => !$km])><img src="{{ asset('assets/emoji/kadran.webp') }}" alt="" loading="lazy">{{ $km ? number_format($km, 0, ',', '.') . ' km' : 'Girilmemiş' }}</span>
                    </a>
                    @if($canEdit)<a class="v-btn is-icon" href="{{ route('vehicles.edit', $vehicle) }}" title="Düzenle" aria-label="{{ $vehicle->plate }} düzenle"><x-ico name="edit" /></a>@endif
                </li>
            @endforeach
        </ul>
    @endif

    {{ $vehicles->links() }}
</div>
@endsection
