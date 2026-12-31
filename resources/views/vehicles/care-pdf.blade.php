@php
    $n = fn ($value, $digits = 0) => number_format((float) $value, $digits, ',', '.');
@endphp
@component('vehicles.partials.pdf-layout', ['vehicle' => $vehicle, 'title' => 'Bakım Raporu', 'kind' => 'BAKIM RAPORU', 'period' => $r['period'], 'count' => $r['count'] . ' bakım'])
    <table class="boxes"><tr>
        @foreach($r['status'] as $care)
            <td class="{{ $care['tone'] === 'is-bad' ? 'bad' : '' }}"><small>{{ $care['label'] }}</small><b>{{ $care['remaining'] === null ? '–' : $n(abs($care['remaining'])) . ($care['remaining'] < 0 ? ' km geçti' : ' km kaldı') }}</b></td>
        @endforeach
        <td><small>Güncel km</small><b>{{ $r['current_km'] ? $n($r['current_km']) . ' km' : '–' }}</b></td>
        <td><small>Toplam tutar</small><b>{{ $n($r['cost'], 2) }} ₺</b></td>
    </tr></table>

    <h2>Bakım kayıtları</h2>
    <table class="list">
        <thead><tr><th class="l">Tarih</th><th class="l" style="width:36%">Yapılan işlem</th><th>Km</th><th class="l">Servis</th><th>Sonraki bakım</th><th>Tutar</th></tr></thead>
        <tbody>
        @forelse($r['rows'] as $row)
            <tr class="{{ $loop->even ? 'odd' : '' }}">
                <td class="l">{{ $row->service_date?->format('d.m.Y') ?? '–' }}</td>
                <td class="l wrap"><b>{{ $row->title ?: $row->kind_name }}</b><br><span style="color:#5b6b82">{{ implode(' · ', array_filter([$row->kind_name, $row->description])) }}</span></td>
                <td>{{ $row->km ? $n($row->km) : '–' }}</td><td class="l wrap">{{ $row->service_name ?: '–' }}</td>
                <td class="{{ $row->is_late ? 'bad-text' : '' }}">{{ implode(' / ', array_filter([$row->next_km ? $n($row->next_km) . ' km' : null, $row->next_date?->format('d.m.Y')])) ?: '–' }}</td>
                <td><b>{{ $n($row->amount, 2) }} ₺</b></td>
            </tr>
        @empty
            <tr><td colspan="6" style="text-align:center">Bu süzgece uyan bakım kaydı yok.</td></tr>
        @endforelse
        @if($r['count'])<tr class="sum"><td class="l" colspan="5">Toplam</td><td>{{ $n($r['cost'], 2) }} ₺</td></tr>@endif
        </tbody>
    </table>
    <p class="note">Sonraki bakım, her türün en son yapılan kaydında yazar. Zamanı geçenler kırmızı yazılır.</p>
@endcomponent
