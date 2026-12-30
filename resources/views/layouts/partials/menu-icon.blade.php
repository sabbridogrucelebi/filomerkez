{{-- Sol menünün 3B ikonları (Microsoft Fluent Emoji, MIT). Rota => [görsel, hareket, ışık rengi]; hareketler shell.css'te --}}
@php
    [$file, $motion, $tint] = [
        'dashboard' => ['ev', 'hop', '255 138 76'],
        'vehicles.index' => ['otobus2', 'drive', '255 170 40'],
        'tracking' => ['uydu', 'orbit', '139 108 255'],
        'drivers.index' => ['pilot', 'nod', '92 124 200'],
        'maintenances.index' => ['tamir', 'work', '150 165 190'],
        'fuels.index' => ['yakit', 'pump', '255 82 104'],
        'traffic-penalties.index' => ['siren', 'siren', '255 60 80'],
        'trips.index' => ['takvim', 'flip', '48 148 255'],
        'pilotcell.dashboard' => ['telefon', 'ring', '64 176 255'],
        'payrolls.index' => ['para', 'fly', '38 200 110'],
        'expenses.index' => ['fis', 'print', '160 150 215'],
        'customers.index' => ['tokalasma', 'shake', '255 190 50'],
        'tenders.index' => ['kurum', 'hop', '150 150 205'],
        'reports.index' => ['grafik', 'rise', '40 170 235'],
        'company-documents.index' => ['dosya', 'flip', '255 186 48'],
        'activity-logs.index' => ['saat', 'ring', '255 84 110'],
        'company-users.index' => ['anahtar', 'work', '255 172 44'],
        'support-tickets.index' => ['simit', 'spin', '255 80 112'],
        'company-settings.edit' => ['disli', 'spin', '140 150 185'],
        'backups.index' => ['disket', 'print', '110 108 220'],
        'trash.index' => ['cop', 'shake', '120 160 200'],
        'telegram-kasko.index' => ['ucak', 'fly', '60 160 255'],
        'super-admin.dashboard' => ['dugme', 'flip', '70 160 240'],
        'super-admin.companies.index' => ['bina', 'hop', '70 170 230'],
    ][$name] ?? ['dugme', 'hop', '70 160 240'];
@endphp
<span class="sb-3d is-{{ $motion }}" style="--tint: {{ $tint }}" aria-hidden="true"><img src="{{ asset("assets/menu3d/{$file}.webp") }}" alt="" width="36" height="36" draggable="false"></span>
