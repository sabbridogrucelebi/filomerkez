@extends('layouts.app')

@section('title', 'Km maliyeti')
@section('subtitle', 'Aylık kazanç ve gider')

@section('content')
@php
    $number = fn ($value, $digits = 0) => number_format((float) $value, $digits, ',', '.');
    $name = \Illuminate\Support\Str::ucfirst($month->copy()->locale('tr')->translatedFormat('F Y'));
@endphp
<div class="v">
    <div class="v-bar">
        <a class="v-btn is-icon" href="{{ route('vehicles.costs', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" aria-label="Önceki ay"><x-ico name="left" /></a>
        <form method="GET" class="v-field" style="flex:1 1 150px;max-width:260px"><input type="month" name="month" value="{{ $month->format('Y-m') }}" aria-label="Ay" onchange="if (this.value) this.form.submit()"></form>
        <a class="v-btn is-icon" href="{{ route('vehicles.costs', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" aria-label="Sonraki ay"><x-ico name="right" /></a>
    </div>
    <div class="v-stats is-kpi is-two">
        <x-kpi label="Sefer geliri" icon="emoji/money-bag" tone="62 128 242" :value="$number($total['income']) . ' ₺'" :note="$name" />
        <x-kpi label="Toplam gider" icon="emoji/receipt" tone="245 142 38" :value="$number($total['cost']) . ' ₺'" :note="$name" />
        <x-kpi :label="$total['net'] < 0 ? 'Zarar' : 'Kâr'" icon="emoji/chart-increasing" :tone="$total['net'] < 0 ? '240 78 100' : '30 168 114'" :value="$number($total['net']) . ' ₺'" note="Gelirden gider çıkınca" />
        <x-kpi label="Km maliyeti" icon="emoji/kadran" tone="152 92 240" :value="$total['per_km'] ? $number($total['per_km'], 2) . ' ₺' : '–'" note="Km başına gider" />
    </div>
    <section class="v-card is-flush">
        <div class="v-head"><div><h3>{{ $name }}</h3><p class="v-sub">En çok zarar eden araç üstte. Ayrıntı için araca dokunun.</p></div></div>
        @if($rows->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><strong>Bu ay kayıt yok</strong>Başka bir ay seçin.</div>
        @else
            <div class="v-rows">
                @foreach($rows as [$vehicle, $row])
                    <a href="{{ route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'economy']) }}">
                        <span class="v-grow"><strong>{{ $vehicle->plate }}</strong><small>Gelir {{ $number($row['income']) }} ₺ · gider {{ $number($row['cost']) }} ₺</small><small>{{ $row['km'] ? $number($row['km']) . ' km · km başına ' . $number($row['per_km'], 2) . ' ₺' : 'Km okunamadı' }}</small></span>
                        <span class="v-amount {{ $row['net'] < 0 ? 'is-bad' : 'is-ok' }}">{{ $number($row['net']) }} ₺</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
