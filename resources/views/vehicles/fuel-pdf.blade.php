@php
    use App\Services\VehicleFuels;
    $n = fn ($value, $digits = 0) => number_format((float) $value, $digits, ',', '.');
    $low = VehicleFuels::isLow($r['average'], $r['limit']);
    $months = $r['shown_months'];
@endphp
@component('vehicles.partials.pdf-layout', ['vehicle' => $vehicle, 'title' => 'Yakıt Raporu', 'kind' => 'YAKIT RAPORU', 'period' => $r['period'], 'count' => $r['count'] . ' alım'])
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
@endcomponent
