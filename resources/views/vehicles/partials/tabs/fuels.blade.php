@php
    $f = $fuelData['filters'];
    $here = fn (array $extra = []) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => 'fuels'] + $extra);
    $monthName = fn ($month) => \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($month . '-01')->locale('tr')->translatedFormat('F Y'));
@endphp
<div class="v-stats is-kpi is-two">
    <x-kpi label="Gider" icon="emoji/money-bag" tone="62 128 242" :value="$number($fuelData['cost']) . ' ₺'" :note="$f['month'] ? $monthName($f['month']) : 'Seçili dönem'" />
    <x-kpi label="Alınan yakıt" icon="emoji/fuel-pump" tone="240 78 100" :value="$number($fuelData['liters']) . ' L'" :note="$fuelData['rows']->count() . ' alım'" />
    <x-kpi label="Yapılan yol" icon="emoji/kadran" tone="245 142 38" :value="$number($fuelData['distance']) . ' km'" note="Yakıt kayıtlarına göre" />
    <x-kpi label="Ortalama" icon="emoji/chart-increasing" tone="30 168 114" :value="$fuelData['average'] ? $number($fuelData['average'], 2) : '–'" note="Litreyle gidilen km" />
</div>

<section class="v-card is-flush">
    <div class="v-head">
        <div><h3>Yakıt alımları</h3><p class="v-sub">Bugüne kadar toplam {{ $number($fuelData['all_time']) }} ₺</p></div>
        <div class="v-tools">
            @if($user->hasPermission('reports.view'))<a class="v-btn" href="{{ route('reports.fuels.csv', array_filter($fuelData['export'])) }}"><x-ico name="down" />Excel</a>@endif
            @if($user->hasPermission('fuels.create'))<a class="v-btn is-main" href="{{ route('fuels.create', ['vehicle_id' => $vehicle->id]) }}"><x-ico name="plus" />Yakıt ekle</a>@endif
        </div>
    </div>
    <div style="padding:0 16px 8px">
        <nav class="v-chips" aria-label="Ay">@foreach($fuelData['months'] as $month)<a href="{{ $here(['fuel_month' => $month]) }}" @if($f['month'] === $month) aria-current="true" @endif>{{ $monthName($month) }}</a>@endforeach</nav>
        <details class="v-more" @if($f['from'] || $f['to'] || $f['station'] || $f['search']) open @endif>
            <summary><x-ico name="filter" />Tarih veya istasyona göre ara</summary>
            <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="v-form">
                <input type="hidden" name="tab" value="fuels">
                @if($f['month'])<input type="hidden" name="fuel_month" value="{{ $f['month'] }}">@endif
                <label class="v-field"><span>Başlangıç</span><input type="date" name="fuel_start_date" value="{{ $f['from'] }}"></label>
                <label class="v-field"><span>Bitiş</span><input type="date" name="fuel_end_date" value="{{ $f['to'] }}"></label>
                <label class="v-field"><span>İstasyon</span><select name="fuel_station"><option value="">Tümü</option>@foreach($fuelData['stations'] as $station)<option @selected($f['station'] === $station)>{{ $station }}</option>@endforeach</select></label>
                <label class="v-field"><span>Kelime veya km</span><input type="search" name="fuel_search" value="{{ $f['search'] }}"></label>
                <div class="v-end" style="grid-column:1/-1"><a class="v-btn" href="{{ $here() }}">Temizle</a><button class="v-btn is-main">Göster</button></div>
            </form>
        </details>
    </div>
    @if($fuelData['rows']->isEmpty())
        <div class="v-empty"><img src="{{ asset('assets/emoji/fuel-pump.webp') }}" alt=""><strong>Kayıt yok</strong>Bu araçta seçtiğiniz döneme ait yakıt alımı bulunmuyor.</div>
    @else
        <table class="v-table is-cards" data-table-raw>
            <thead><tr><th>Tarih ve istasyon</th><th class="is-num">Tutar</th><th class="is-num">Litre</th><th class="is-num">Km</th><th class="is-num">Yapılan yol</th></tr></thead>
            <tbody>@foreach($fuelData['rows'] as $row)
                <tr>
                    <td><strong>{{ $row->date?->format('d.m.Y') ?? 'Tarihsiz' }}</strong><small>{{ $row->place ?: 'İstasyon yok' }} · {{ $row->fuel_type ?: 'Dizel' }}</small></td>
                    <td class="is-num"><strong>{{ $number($row->total_cost, 2) }} ₺</strong></td>
                    <td class="is-num is-first">{{ $number($row->liters, 2) }} L<small>{{ $number($row->price_per_liter, 2) }} ₺/L</small></td>
                    <td class="is-num">{{ $row->km ? $number($row->km) . ' km' : 'Km yok' }}@if($row->km_difference)<small class="v-phone" style="display:block">+{{ $number($row->km_difference) }} km · {{ $number($row->km_per_liter, 2) }} km/L</small>@endif</td>
                    <td class="is-num v-desk">{{ $row->km_difference ? $number($row->km_difference) . ' km' : '–' }}@if($row->km_per_liter)<small>{{ $number($row->km_per_liter, 2) }} km/L</small>@endif</td>
                </tr>
            @endforeach</tbody>
        </table>
    @endif
</section>
