@php
    $care = $vehicle->maintenance_status;
    $tabUrl = fn (string $key) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => $key]);
    $seesDocuments = in_array('documents', $tabs);
    $inspection = $left($deadlines[0][2])[1];
    // Girilmemiş olanlar en sağda toplanır
    $deadlines = collect($deadlines)->sortBy(fn ($d) => $d[2] ? 0 : 1);
@endphp
{{-- 1. Süreler: her tüp bir yıldır, gün geçtikçe sıvısı azalır --}}
<section class="v-card v-tubes" aria-label="Belge süreleri">
    @foreach($deadlines as [$label, $image, $date, $tone])
        @php
            $days = $date ? (int) now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false) : null;
            $state = $left($date)[1];
            $tag = $seesDocuments ? 'a' : 'div';
        @endphp
        <{{ $tag }} @if($seesDocuments) href="{{ $tabUrl('documents') }}" @endif @class(['v-tube', $state, 'is-none' => !$date]) style="--tone:{{ $tone }};--fill:{{ $date ? max(0, min(100, round($days / 365 * 100, 1))) : 0 }}%">
            <em><img src="{{ asset("assets/emoji/{$image}.webp") }}" alt="">{{ $label }}</em>
            @if($date)
                <b><span data-days="{{ abs($days) }}">{{ $days === 0 ? 'Bugün' : abs($days) }}</span>{{ $days === 0 ? '' : ' gün' }} <small>{{ $days < 0 ? 'geçti' : ($days === 0 ? 'bitiyor' : 'kaldı') }}</small></b>
            @else
                <b>Girilmemiş</b>
            @endif
            <span class="v-glass" aria-hidden="true"><i></i></span>
            @if($date)<time datetime="{{ $date->toDateString() }}">Bitiş {{ $date->format('d.m.Y') }}</time>@else<time>Tarih yok</time>@endif
        </{{ $tag }}>
    @endforeach
</section>
<script>
    // Açılışta sayılar sıvıyla birlikte geri sayar
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches) document.querySelectorAll('.v-tube:not(.is-bad) [data-days]').forEach((el) => {
        const end = +el.dataset.days, from = Math.max(365, end), start = performance.now();
        if (!end) return;
        const step = (now) => {
            const t = Math.min(1, Math.max(0, now - start) / 1500);
            el.textContent = Math.round(from + (end - from) * (1 - (1 - t) ** 3));
            if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    });
</script>
@if(in_array($inspection, ['is-warn', 'is-bad']))
    <p class="v-flash is-soft">Muayene {{ $inspection === 'is-bad' ? 'süresi geçti' : 'zamanı yaklaşıyor' }}. <a class="v-link" href="https://www.tuvturk.com.tr/hizmetlerimiz/hizli-islemler/arac-muayene-randevusu-alma" target="_blank" rel="noopener">TÜVTÜRK'ten randevu al</a></p>
@endif

{{-- 2. Şoför, km ve bakım, kazanç --}}
<div class="v-trio">
    <section class="v-card">
        <div class="v-head"><h3>Şoför</h3>@if($canEdit)<button type="button" class="v-btn is-small" @click="assign = @js(['id' => $vehicle->id, 'plate' => $vehicle->plate])"><x-ico name="swap" />{{ $driver ? 'Değiştir' : 'Ata' }}</button>@endif</div>
        @forelse($assignedDrivers as $person)
            <div class="v-person">
                <img src="{{ asset('assets/emoji/man-pilot.webp') }}" alt="">
                <span class="v-grow"><strong>{{ $person->full_name }}</strong><small>{{ $person->phone ?: 'Telefon yok' }}</small></span>
                @if($person->phone)<a class="v-btn is-icon" href="tel:{{ preg_replace('/[^\d+]/', '', $person->phone) }}" aria-label="{{ $person->full_name }} ara"><x-ico name="phone" /></a>@endif
            </div>
            @if($user->hasPermission('drivers.view'))
                @foreach(['T.C. no' => $person->tc_no, 'Yaş' => $person->birth_date?->age, 'Adres' => $person->address] as $label => $value)
                    @if(filled($value))
                        <button type="button" class="v-copy" x-data="{ done: false }" @click="navigator.clipboard.writeText(@js((string) $value)).then(() => { done = true; setTimeout(() => done = false, 1600) })" aria-label="{{ $label }} kopyala">
                            <span :class="done && 'is-done'" x-text="done ? 'Kopyalandı' : @js($label)" role="status">{{ $label }}</span><b>{{ $value }}</b>
                            <i :class="done && 'is-done'"><x-ico name="copy" x-show="!done" /><x-ico name="check" x-show="done" x-cloak /></i>
                        </button>
                    @else
                        <div class="v-copy is-none"><span>{{ $label }}</span><b>Girilmemiş</b></div>
                    @endif
                @endforeach
            @endif
        @empty
            <div class="v-person is-none"><img src="{{ asset('assets/emoji/man-pilot.webp') }}" alt=""><span class="v-grow"><strong>Atanmamış</strong><small>Bu aracın aktif şoförü yok</small></span></div>
        @endforelse
    </section>

    <section class="v-card">
        <div class="v-head"><h3>Km ve bakım</h3>@if($user->hasPermission('maintenances.view'))<a class="v-link" href="{{ route('vehicles.plans') }}">Bakım planı</a>@endif</div>
        <div class="v-person"><img src="{{ asset('assets/emoji/kadran.webp') }}" alt=""><span class="v-grow"><strong>{{ $currentKm ? $number($currentKm) . ' km' : 'Girilmemiş' }}</strong><small>Güncel km</small></span></div>
        @foreach(['oil' => 'Yağ değişimi', 'lube' => 'Alt yağlama'] as $kind => $label)
            @php
                $rest = $care["{$kind}_remaining"];
                $tone = $rest === null ? '' : ($rest < 0 ? 'is-bad' : ($rest < \App\Models\Fleet\Vehicle::MAINTENANCE_ALERT_KM[$kind] ? 'is-warn' : 'is-ok'));
            @endphp
            <div class="v-care">
                <span>{{ $label }}</span><b class="{{ $tone }}">{{ $rest === null ? 'Aralık girilmemiş' : $number(abs($rest)) . ($rest < 0 ? ' km geçti' : ' km kaldı') }}</b>
                @if($rest !== null)<span class="v-meter {{ $tone }}"><i style="width:{{ min(100, max(3, (float) $care["{$kind}_percent"])) }}%"></i></span>@endif
            </div>
        @endforeach
    </section>

    @if($canSeeMoney)
        <section class="v-card">
            <div class="v-head"><h3>Son 12 ay</h3><a class="v-link" href="{{ $tabUrl('economy') }}">Ay ay gör</a></div>
            <div class="v-person"><img src="{{ asset('assets/emoji/money-bag.webp') }}" alt=""><span class="v-grow"><strong class="{{ $economy['total']['net'] < 0 ? 'is-bad' : '' }}">{{ $number($economy['total']['net']) }} ₺</strong><small>{{ $economy['total']['net'] < 0 ? 'Zarar' : 'Kâr' }}</small></span></div>
            <div class="v-care"><span>Sefer geliri</span><b>{{ $number($economy['total']['income']) }} ₺</b></div>
            <div class="v-care"><span>Toplam gider</span><b>{{ $number($economy['total']['cost']) }} ₺</b></div>
            <div class="v-care"><span>Km başına gider</span><b>{{ $economy['total']['per_km'] ? $number($economy['total']['per_km'], 2) . ' ₺' : '–' }}</b></div>
        </section>
    @endif
</div>

{{-- 3. Araç bilgileri ve fotoğraf --}}
<section class="v-card v-about">
    <div class="v-head"><h3>Araç bilgileri</h3><a class="v-link" href="{{ $tabUrl('images') }}">{{ $vehicleImages->isEmpty() ? 'Fotoğraf ekle' : 'Fotoğraflar (' . $vehicleImages->count() . ')' }}</a></div>
    <a class="v-cover" href="{{ $tabUrl('images') }}" aria-label="Fotoğraflar">
        <img @class(['is-icon' => !$photo]) src="{{ $photo ? $file($photo->file_path) : $icon }}" alt="{{ $photo ? $vehicle->plate : '' }}" onerror="this.onerror = null; this.className = 'is-icon'; this.src = '{{ $icon }}'">
    </a>
    <dl class="v-facts">
        @foreach([
            'Marka' => $vehicle->brand, 'Model' => $vehicle->model, 'Model yılı' => $vehicle->model_year,
            'Araç tipi' => $vehicle->vehicle_type, 'Koltuk' => $vehicle->seat_count, 'Kullanım şekli' => $vehicle->vehicle_package,
            'Yakıt' => $vehicle->fuel_type, 'Vites' => $vehicle->gear_type, 'Renk' => $vehicle->color === 'Diğer' ? ($vehicle->other_color ?: 'Diğer') : $vehicle->color,
            'Tescil tarihi' => $vehicle->registration_date?->format('d.m.Y'), 'Ruhsat seri no' => $vehicle->license_serial_no, 'Ruhsat sahibi' => $vehicle->license_owner,
            'Vergi / T.C. no' => $vehicle->owner_tax_or_tc_no, 'Motor no' => $vehicle->engine_no, 'Şasi no' => $vehicle->chassis_no,
        ] as $label => $value)
            @if($value && in_array($label, ['Ruhsat seri no', 'Ruhsat sahibi', 'Vergi / T.C. no', 'Motor no', 'Şasi no'], true))
                <div class="is-copy" x-data="{ done: false }">
                    <dt :class="done && 'is-done'" x-text="done ? 'Kopyalandı' : @js($label)" role="status">{{ $label }}</dt>
                    <dd><button type="button" @click="navigator.clipboard.writeText(@js((string) $value)).then(() => { done = true; setTimeout(() => done = false, 1600) })" aria-label="{{ $label }} kopyala: {{ $value }}"><span>{{ $value }}</span><x-ico name="copy" x-show="!done" /><x-ico name="check" class="is-done" x-show="done" x-cloak /></button></dd>
                </div>
            @else
                <div @class(['is-none' => !$value])><dt>{{ $label }}</dt><dd>{{ $value ?: 'Girilmemiş' }}</dd></div>
            @endif
        @endforeach
    </dl>
    @if($vehicle->notes)<p class="v-note" style="white-space:pre-line">{{ $vehicle->notes }}</p>@endif
</section>

@if($driverHistory->isNotEmpty())
    <section class="v-card is-flush">
        <div class="v-head"><div><h3>Aracı kullananlar</h3><p class="v-sub">Puantaj kayıtlarına göre</p></div></div>
        <div class="v-rows">
            @foreach($driverHistory as $row)
                <{!! $row['driver'] ? 'a href="' . e(route('drivers.show', $row['driver']->id)) . '"' : 'div' !!}>
                    <img src="{{ asset('assets/emoji/man-pilot.webp') }}" alt="">
                    <span class="v-grow"><strong>{{ $row['driver']?->full_name ?? 'Silinmiş personel' }}</strong><small>{{ \Carbon\Carbon::parse($row['start'])->format('d.m.Y') }} – {{ \Carbon\Carbon::parse($row['end'])->format('d.m.Y') }}</small></span>
                    <span class="v-tag">{{ $row['count'] }} gün</span>
                </{{ $row['driver'] ? 'a' : 'div' }}>
            @endforeach
        </div>
    </section>
@endif
