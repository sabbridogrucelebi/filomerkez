<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Araç Listesi</title>
    <style>
        @page { margin: 26px 26px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #0f172a; }
        h1 { margin: 0; font-size: 17px; }
        p { margin: 3px 0 12px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th { padding: 7px 6px; background: #0e56a4; color: #fff; text-align: left; font-size: 8.5px; }
        td { padding: 6px; border-bottom: 1px solid #e2e8f0; }
        tr { page-break-inside: avoid; }
        .plate { font-weight: 700; white-space: nowrap; }
        .right { text-align: right; white-space: nowrap; }
        .late { color: #b91c1c; font-weight: 700; }
    </style>
</head>
<body>
    <h1>Mehmet Çelebi Turizm · Araç Listesi</h1>
    <p>{{ $rows->count() }} araç · {{ now()->format('d.m.Y H:i') }} · Tarihi geçenler kırmızı yazılır</p>
    <table>
        <thead><tr><th>#</th><th>Plaka</th><th>Marka model</th><th>Tip</th><th>Model yılı</th><th>Koltuk</th><th>Şoför</th><th class="right">Güncel km</th><th>Muayene</th><th>Sigorta</th><th>Kasko</th><th>Durum</th></tr></thead>
        <tbody>
            @foreach($rows as [$vehicle, $dates])
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="plate">{{ $vehicle->plate }}</td>
                    <td>{{ trim("{$vehicle->brand} {$vehicle->model}") ?: '–' }}</td>
                    <td>{{ $vehicle->vehicle_type ?: '–' }}</td>
                    <td>{{ $vehicle->model_year ?: '–' }}</td>
                    <td>{{ $vehicle->seat_count ?: '–' }}</td>
                    <td>{{ $vehicle->drivers->first()?->full_name ?? '–' }}</td>
                    <td class="right">{{ $vehicle->latestKm() ? number_format($vehicle->latestKm(), 0, ',', '.') : '–' }}</td>
                    @foreach($dates as $date)
                        @php $date = $date ? \Carbon\Carbon::parse($date) : null; @endphp
                        <td class="{{ $date?->lt(today()) ? 'late' : '' }}">{{ $date?->format('d.m.Y') ?? '–' }}</td>
                    @endforeach
                    <td>{{ $vehicle->is_active ? 'Aktif' : 'Pasif' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
