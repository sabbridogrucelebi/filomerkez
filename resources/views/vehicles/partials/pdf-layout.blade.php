{{-- Kurumsal PDF şablonu: logolu üst bant, dönem, alt bilgi. Araç raporlarının (fuel, care, sheet) hepsi kullanır --}}
@php
    $car = implode(' · ', array_filter([trim("{$vehicle->brand} {$vehicle->model}"), $vehicle->vehicle_type, $vehicle->model_year ? "{$vehicle->model_year} model" : null]));
    // Sunucuda görsel eklentisi yoksa logo yerine firma adı yazılır
    $logo = extension_loaded('gd') ? 'data:image/png;base64,' . base64_encode(file_get_contents(resource_path('brand/logo-white.png'))) : null;
@endphp
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>{{ $vehicle->plate }} {{ $title }}</title>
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
        <td style="text-align:right"><div class="kind">{{ $kind }}</div><div class="plate">{{ $vehicle->plate }}</div><div class="car">{{ $car }}</div></td>
    </tr></table>

    <div class="period">{{ $period }} <span>· {{ $count }}</span></div>
    {{ $slot }}
</body>
</html>
