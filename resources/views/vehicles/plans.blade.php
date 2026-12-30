@extends('layouts.app')

@section('title', 'Bakım Planları')
@section('eyebrow', 'Araçlar')
@section('subtitle', 'Her aracın yağ bakımı ve alt yağlama kaç km\'de bir yapılacak')

@section('content')
@php
    $left = function ($vehicle, string $kind) {
        $status = $vehicle->maintenance_status;
        if ($status["{$kind}_remaining"] === null) return ['Aralık girilmemiş', ''];
        if (!$vehicle->{"latest_{$kind}_km"}) return ['Yapılmış bakım kaydı yok', ''];
        $km = $status["{$kind}_remaining"];
        return [number_format(abs($km), 0, ',', '.').($km < 0 ? ' km geçti' : ' km kaldı'), $km < 0 ? 'is-bad' : ($km < \App\Models\Fleet\Vehicle::MAINTENANCE_ALERT_KM[$kind] ? 'is-warn' : 'is-ok')];
    };
@endphp
<div class="v" x-data="{ q: '', oil: '', lube: '', dirty: false, has(text) { return text.includes(this.q.toLocaleUpperCase('tr').replace(/\s+/g, '')) }, fill() { this.$refs.rows.querySelectorAll('.v-plan').forEach((row) => { if (row.offsetParent) ['oil', 'lube'].forEach((k) => { if (this[k] !== '') row.querySelector('[data-' + k + ']').value = this[k] }) }); this.dirty = true } }" @beforeunload.window="if (dirty) $event.preventDefault()">
    @include('vehicles.partials.flash')

    @if($canEdit && $vehicles->isNotEmpty())
        <section class="v-card v-plan-all">
            <div><h3>Hepsine aynı aralığı yaz</h3><p class="v-sub">Aşağıda görünen araçların kutularını doldurur. Kaydet'e basana kadar kaydedilmez.</p></div>
            <label class="v-field"><span>Yağ bakımı (km)</span><input type="number" min="0" max="1000000" inputmode="numeric" x-model="oil" placeholder="örn. 10000"></label>
            <label class="v-field"><span>Alt yağlama (km)</span><input type="number" min="0" max="1000000" inputmode="numeric" x-model="lube" placeholder="örn. 5000"></label>
            <button type="button" class="v-btn" @click="fill()" :disabled="oil === '' && lube === ''">Doldur</button>
        </section>
    @endif

    <div class="v-bar"><div class="v-search"><x-ico name="search" /><input type="search" x-model="q" placeholder="Plaka, marka veya model" aria-label="Araç ara"></div></div>

    <form method="POST" action="{{ route('vehicles.plans.store') }}" @input="dirty = true" @submit="dirty = false">
        @csrf
        <ul class="v-fleet v-plans" x-ref="rows">
            <li class="v-plan-head" aria-hidden="true"><span></span><span>Araç</span><span>Yağ bakımı aralığı</span><span>Alt yağlama aralığı</span></li>
            @forelse($vehicles as $vehicle)
                <li @class(['v-plan', 'is-off' => !$vehicle->is_active]) x-show="has(@js(str_replace(' ', '', mb_strtoupper(strtr($vehicle->plate.$vehicle->brand.$vehicle->model, ['i' => 'İ'])))))">
                    <img src="{{ asset('assets/menu3d/otobus2.webp') }}" alt="" loading="lazy">
                    <div><strong class="v-ride-plate">{{ $vehicle->plate }}</strong><small>{{ trim("{$vehicle->brand} {$vehicle->model}") }}{{ $vehicle->latestKm() ? ' · '.number_format($vehicle->latestKm(), 0, ',', '.').' km' : '' }}</small></div>
                    @foreach(['oil' => ['Yağ bakımı', 'oil_change_interval_km', 'örn. 10000'], 'lube' => ['Alt yağlama', 'under_lubrication_interval_km', 'örn. 5000']] as $kind => [$label, $column, $hint])
                        @php [$text, $tone] = $left($vehicle, $kind); @endphp
                        <label class="v-field">
                            <em>{{ $label }}</em>
                            <span class="v-unit"><input type="number" min="0" max="1000000" inputmode="numeric" name="plans[{{ $vehicle->id }}][{{ $kind }}]" data-{{ $kind }} value="{{ old("plans.{$vehicle->id}.{$kind}", $vehicle->maintenanceSetting?->$column) }}" placeholder="{{ $hint }}" aria-label="{{ $vehicle->plate }} {{ mb_strtolower($label) }} aralığı" @disabled(!$canEdit)><i>km</i></span>
                            <small class="{{ $tone }}">{{ $text }}</small>
                        </label>
                    @endforeach
                </li>
            @empty
                <li class="v-empty"><strong>Araç yok</strong></li>
            @endforelse
        </ul>
        @if($canEdit && $vehicles->isNotEmpty())<div class="v-save"><button class="v-btn is-main"><x-ico name="check" />Kaydet</button></div>@endif
    </form>
</div>
@endsection
