@php
    $sheet = $r['sheet'];
    $show = fn ($value, $type) => $value === null || $value === '' ? '–' : match ($type) {
        'date' => $value->format('d.m.Y'), 'int' => number_format($value, 0, ',', '.'), 'km' => number_format($value, 0, ',', '.') . ' km',
        'money' => number_format($value, 2, ',', '.') . ' ₺', 'percent' => '%' . round($value * 100), default => $value,
    };
@endphp
@component('vehicles.partials.pdf-layout', ['vehicle' => $vehicle, 'title' => $sheet['kind'], 'kind' => $sheet['kind'], 'period' => $r['period'], 'count' => $r['count'] . ' ' . $sheet['unit']])
    <table class="boxes"><tr>
        @foreach($sheet['boxes'] as $box)<td class="{{ ($box[3] ?? false) ? 'bad' : '' }}"><small>{{ $box[0] }}</small><b>{{ $show($box[1], $box[2]) }}</b></td>@endforeach
    </tr></table>
    @foreach($sheet['tables'] as $table)
        @php $total = array_sum(array_column($table['columns'], 1)); @endphp
        <h2>{{ $table['title'] }}</h2>
        <table class="list">
            <thead><tr>@foreach($table['columns'] as [$label, $width, $type])<th class="{{ in_array($type, ['text', 'date']) ? 'l' : '' }}" style="width:{{ round(100 * $width / $total, 1) }}%">{{ $label }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse($table['rows'] as $i => $row)
                <tr class="{{ $i % 2 ? 'odd' : '' }}">@foreach($row as $c => $value)@php $type = $table['columns'][$c][2]; @endphp<td class="{{ in_array($type, ['text', 'date']) ? 'l' : '' }} {{ $type === 'text' ? 'wrap' : '' }} {{ in_array("{$i}:{$c}", $table['bad'], true) ? 'bad-text' : '' }}">{{ $show($value, $type) }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($table['columns']) }}" style="text-align:center">{{ $table['empty'] }}</td></tr>
            @endforelse
            @if($table['rows'])<tr class="sum">@foreach($table['columns'] as $c => $column)<td class="{{ $c ? '' : 'l' }}">{{ $c ? (($column[3] ?? false) ? $show(array_sum(array_column($table['rows'], $c)), $column[2]) : '') : 'Toplam' }}</td>@endforeach</tr>@endif
            </tbody>
        </table>
    @endforeach
    <p class="note">{{ $sheet['note'] }}</p>
@endcomponent
