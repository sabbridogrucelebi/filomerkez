@extends('layouts.app')

@section('title', $vehicle->plate)
@section('eyebrow', 'Araçlar')
@section('badge', 'Araç Detay Sayfası')
@section('subtitle', implode(' · ', array_filter([trim("{$vehicle->brand} {$vehicle->model}") ?: 'Marka girilmemiş', $vehicle->vehicle_type, $vehicle->model_year ? "{$vehicle->model_year} model" : null, $vehicle->seat_count ? "{$vehicle->seat_count} koltuk" : null, $vehicle->is_active ? null : 'Pasif'])))
@section('actions')
    @if(auth()->user()->hasPermission('vehicles.edit'))<a class="v-btn is-main" href="{{ route('vehicles.edit', $vehicle) }}"><x-ico name="edit" />Düzenle</a>@endif
    @if(auth()->user()->hasPermission('vehicles.delete'))
        <form action="{{ route('vehicles.destroy', $vehicle) }}" method="POST" onsubmit="return confirm(@js($vehicle->plate . ' geri dönüşüm kutusuna taşınacak. Emin misiniz?'))">
            @csrf @method('DELETE')
            <button class="v-btn"><x-ico name="trash" />Sil</button>
        </form>
    @endif
@endsection

@section('content')
@php
    $user = auth()->user();
    [$canAdd, $canEdit, $canDelete] = [$user->hasPermission('vehicles.create'), $user->hasPermission('vehicles.edit'), $user->hasPermission('vehicles.delete')];
    $canSeeMoney = $user->hasPermission('financials.view');
    $driver = $assignedDrivers->first();
    $photo = $vehicleImages->firstWhere('is_featured', true) ?? $vehicleImages->first();
    $number = fn ($value, $digits = 0) => number_format((float) $value, $digits, ',', '.');
    $file = fn ($path) => asset('storage/' . $path);

    $icon = asset('assets/emoji/' . (['Otobüs' => 'bus', 'Minibüs' => 'minibus', 'Midibüs' => 'minibus'][$vehicle->vehicle_type] ?? 'automobile') . '.webp');

    // Kalan süre: [metin, renk]
    $left = function ($date) {
        if (!$date) return ['Girilmemiş', ''];
        $days = (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false);
        return $days < 0 ? [abs($days) . ' gün geçti', 'is-bad'] : [$days === 0 ? 'Bugün bitiyor' : "{$days} gün kaldı", $days <= 30 ? 'is-warn' : 'is-ok'];
    };

    // Her tür için en ileri tarihli belge; yoksa araç kartındaki tarih
    $latest = $activeVehicleDocuments->concat($archivedVehicleDocuments)->filter(fn ($d) => $d->end_date)->sortByDesc('end_date')->groupBy('document_type');
    $deadlines = [
        ['Muayene', 'magnifying-glass-tilted-right', $vehicle->alertDate('inspection'), '245 142 38'],
        ['Sigorta', 'shield', $vehicle->alertDate('insurance'), '240 78 100'],
        ['Kasko', 'briefcase', $vehicle->kaskoExpiryDate(), '30 168 114'],
        ['İMM', 'page-with-curl', ($latest->get('İMM Poliçesi') ?? $latest->get('İMM POLİÇESİ'))?->first()->end_date, '152 92 240'],
        ['Koltuk sigortası', 'seat', $latest->get('Koltuk Sigortası')?->first()->end_date, '22 166 192'],
        ['Egzoz', 'factory', $latest->get('Egzoz')?->first()->end_date ?? $vehicle->exhaust_date, '62 128 242'],
    ];
@endphp

<div class="v" x-data="{ assign: null }">
    @include('vehicles.partials.flash')

    <nav class="v-seg v-tabs" aria-label="Araç bölümleri">
        @foreach([
            'general' => ['Özet', 'bar-chart'], 'documents' => ['Belgeler', 'open-file-folder'], 'fuels' => ['Yakıt', 'fuel-pump'], 'maintenances' => ['Bakım', 'hammer-and-wrench'],
            'tires' => ['Lastik', 'lastik'], 'accidents' => ['Hasar', 'automobile'], 'penalties' => ['Cezalar', 'police-car-light'], 'economy' => ['Kazanç', 'money-bag'], 'reports' => ['Seferler', 'chart-increasing'], 'images' => ['Fotoğraflar', 'camera-with-flash'],
        ] as $key => [$label, $image])
            @continue(!in_array($key, $tabs))
            <a href="{{ route('vehicles.show', ['vehicle' => $vehicle, 'tab' => $key]) }}" @if($tab === $key) aria-current="page" @endif><img src="{{ asset("assets/emoji/{$image}.webp") }}" alt="">{{ $label }}</a>
        @endforeach
    </nav>
    <script>(() => { const a = document.querySelector('.v-tabs [aria-current]'), go = () => { a.parentElement.scrollLeft = a.offsetLeft - (a.parentElement.clientWidth - a.offsetWidth) / 2; }; if (a) { go(); addEventListener('load', go); } })();</script>

    @if($fuelAlert)
        <p class="v-flash is-bad" role="status">Bu araç normalden %{{ $fuelAlert['percent'] }} fazla yakıyor. Son iki alımda litreyle {{ $number($fuelAlert['rate'], 1) }} km gitti, normali {{ $number($fuelAlert['normal'], 1) }} km.</p>
    @endif

    @include("vehicles.partials.tabs.{$tab}")

    @if($canEdit && $tab === 'general') @include('vehicles.partials.assign') @endif
</div>
@endsection
