@php
    use App\Services\VehicleFuels;
    $n = fn ($value, $digits = 0) => number_format((float) $value, $digits, ',', '.');
    $low = VehicleFuels::isLow($r['average'], $r['limit']);
    $months = $r['shown_months'];
    $car = implode(' · ', array_filter([trim("{$vehicle->brand} {$vehicle->model}"), $vehicle->vehicle_type, $vehicle->model_year ? "{$vehicle->model_year} model" : null]));
    // Sunucuda görsel eklentisi yoksa logo yerine firma adı yazılır
    $logo = extension_loaded('gd') ? 'data:image/png;base64,' . base64_encode(file_get_contents(resource_path('brand/logo-white.png'))) : null;
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>{{ $vehicle->plate }} Yakıt Raporu</title>
    <style>
        @page { margin: 34px 34px 52px; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f1f38; }
        table { width: 100%; border-collapse: collapse; }
        .top { background: #0b3a75; border-bottom: 4px solid #2272c8; }
        .top td { padding: 14px 18px; vertical-align: middle; color: #fff; }
        .top img { width: 190px; }
        .top .kind { font-size: 9px; font-weight: bold; letter-spacing: 1.5px; color: #a9cbf2; }
        .top .plate { font-size: 21px; font-weight: bold; }
        .top .car { font-size: 9px; color: #dceafb; }
        .period { margin: 14px 0 10px; font-size: 13px; font-weight: bold; color: #0b3a75; }
        .period span { font-size: 9px; font-weight: normal; color: #5b6b82; }
        .boxes { border-collapse: separate; border-spacing: 6px 0; width: 101.6%; margin: 0 -6px; }
        .boxes td { width: 25%; padding: 10px 12px; background: #eaf2fb; border-radius: 8px; }
        .boxes small { font-size: 8px; color: #5b6b82; }
        .boxes b { display: block; margin-top: 3px; font-size: 15px; color: #0b3a75; }
        .boxes .bad { background: #fdecec; }
        .boxes .bad small, .boxes .bad b, .bad-text { color: #c62828; }
        .bad-text { font-weight: bold; }
        h2 { margin: 18px 0 6px; font-size: 11px; color: #0b3a75; }
        .list th { padding: 7px 7px; background: #0e56a4; color: #fff; font-size: 8px; text-align: right; }
        .list td { padding: 6px 7px; border-bottom: 1px solid #dce5f0; text-align: right; white-space: nowrap; }
        .list .l { text-align: left; }
        .list .wrap { white-space: normal; }
        .list .odd td { background: #f6f9fd; }
        .list .sum td { background: #eaf2fb; border-top: 2px solid #0e56a4; border-bottom: 0; font-weight: bold; }
        .list tr { page-break-inside: avoid; }
        .bar { width: 100%; height: 9px; background: #eaf2fb; border-radius: 4px; }
        .bar div { height: 9px; background: #2272c8; border-radius: 4px; }
        .note { margin-top: 10px; font-size: 8px; color: #5b6b82; }
        .foot { position: fixed; left: 0; right: 0; bottom: -34px; padding-top: 6px; border-top: 1px solid #dce5f0; font-size: 8px; color: #5b6b82; }
        .foot td:last-child { text-align: right; }
        .page:after { content: counter(page); }
    </style>
</head>
<body>
    <div class="foot"><table><tr><td>Mehmet Çelebi Turizm · www.mehmetcelebiturizm.com</td><td>{{ now()->format('d.m.Y H:i') }} · Sayfa <span class="page"></span></td></tr></table></div>

    <table class="top"><tr>
        <td>@if($logo)<img src="{{ $logo }}" alt="">@else<span class="plate">Mehmet Çelebi Turizm</span>@endif</td>
        <td style="text-align:right"><div class="kind">YAKIT RAPORU</div><div class="plate">{{ $vehicle->plate }}</div><div class="car">{{ $car }}</div></td>
    </tr></table>

    <div class="period">{{ $r['period'] }} <span>· {{ $r['count'] }} alım</span></div>
    <table class="boxes"><tr>
        <td><small>Toplam gider</small><b>{{ $n($r['cost'], 2) }} ₺</b></td>
        <td><small>Alınan yakıt</small><b>{{ $n($r['liters'], 2) }} L</b></td>
        <td><small>Yapılan yol</small><b>{{ $r['distance'] ? $n($r['distance']) . ' km' : '–' }}</b></td>
        <td class="{{ $low ? 'bad' : '' }}"><small>1 litreyle gidilen</small><b>{{ $r['average'] ? $n($r['average'], 2) . ' km' : '–' }}</b></td>
    </tr></table>

    @if($months->count() > 1)
        <h2>Aylara göre</h2>
        <table class="list">
            <thead><tr><th class="l">Ay</th><th class="l" style="width:34%">Gider</th><th>Alım</th><th>Litre</th><th>Yol</th><th>Km / litre</th><th>Tutar</th></tr></thead>
            <tbody>@foreach($months as $month => $sum)
                <tr><td class="l">{{ VehicleFuels::monthName($month) }}</td>
                    <td class="l"><div class="bar"><div style="width:{{ $months->max('cost') > 0 ? max(2, round($sum['cost'] / $months->max('cost') * 100)) : 0 }}%"></div></div></td>
                    <td>{{ $sum['count'] }}</td><td>{{ $n($sum['liters'], 2) }}</td><td>{{ $sum['distance'] ? $n($sum['distance']) . ' km' : '–' }}</td>
                    <td class="{{ VehicleFuels::isLow($sum['average'], $r['limit']) ? 'bad-text' : '' }}">{{ $sum['average'] ? $n($sum['average'], 2) : '–' }}</td><td><b>{{ $n($sum['cost'], 2) }} ₺</b></td></tr>
            @endforeach</tbody>
        </table>
    @endif

    <h2>Yakıt alımları</h2>
    <table class="list">
        <thead><tr><th class="l">Tarih</th><th class="l">İstasyon</th><th class="l">Yakıt</th><th>Litre</th><th>Litre fiyatı</th><th>Km</th><th>Yapılan yol</th><th>Km / litre</th><th>Tutar</th></tr></thead>
        <tbody>
        @forelse($r['rows'] as $row)
            <tr class="{{ $loop->even ? 'odd' : '' }}">
                <td class="l">{{ $row->date?->format('d.m.Y') ?? '–' }}</td><td class="l wrap">{{ $row->place ?: '–' }}</td><td class="l">{{ $row->fuel_type ?: 'Dizel' }}</td>
                <td>{{ $n($row->liters, 2) }}</td><td>{{ $n($row->price_per_liter, 2) }} ₺</td><td>{{ $row->km ? $n($row->km) : '–' }}</td><td>{{ $row->km_difference ? $n($row->km_difference) : '–' }}</td>
                <td class="{{ $row->is_low ? 'bad-text' : '' }}">{{ $row->km_per_liter ? $n($row->km_per_liter, 2) : '–' }}</td><td><b>{{ $n($row->total_cost, 2) }} ₺</b></td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align:center">Bu döneme ait yakıt alımı yok.</td></tr>
        @endforelse
        @if($r['count'])<tr class="sum"><td class="l" colspan="3">Toplam</td><td>{{ $n($r['liters'], 2) }}</td><td></td><td></td><td>{{ $n($r['distance']) }}</td><td>{{ $r['average'] ? $n($r['average'], 2) : '–' }}</td><td>{{ $n($r['cost'], 2) }} ₺</td></tr>@endif
        </tbody>
    </table>
    <p class="note">{{ $r['limit'] ? 'Bu araç için sınır: 1 litreyle en az ' . $n($r['limit'], 2) . ' km. Altında kalanlar kırmızı yazılır. ' : '' }}Yapılan yol, bir önceki alımın km’sine göre hesaplanır.</p>
</body>
</html>
