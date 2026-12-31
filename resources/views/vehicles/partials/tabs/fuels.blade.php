@php
    $f = $fuelData['filters'];
    $months = $fuelData['months'];
    $here = fn (array $extra = []) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => 'fuels'] + $extra);
    $monthName = \App\Services\VehicleFuels::monthName(...);
    $filtered = $fuelData['filtered'];
    $canEditFuel = $user->hasPermission('fuels.edit');

    $before = $f['month'] ? $months->keys()->first(fn ($month) => $month < $f['month']) : null;
    $period = $fuelData['period'];
    // Grafik: ilk kayıttan son kayda her ay; alım olmayan ay boş görünür
    $chart = $months->isEmpty() ? [] : collect(\Carbon\CarbonPeriod::create($months->keys()->last() . '-01', '1 month', $months->keys()->first() . '-01'))->map->format('Y-m');
    $top = $months->max('cost');
    // Yakıt tüketim limitlerinde bu araca girilen en az km/L; altı kırmızı yanıp söner
    $limit = $fuelData['limit'];
    $low = fn ($rate) => \App\Services\VehicleFuels::isLow($rate, $limit);
    $facts = [
        ['liters', 'Alınan yakıt', 'fuel-pump', 'L', 0],
        ['distance', 'Yapılan yol', 'kadran', 'km', 0],
        ['average', ($f['month'] ? 'Ay' : 'Dönem') . ' ortalaması, 1 litreyle', 'chart-increasing', 'km', 2],
    ];
@endphp
<div class="v" x-data="{ find: @js((bool) $filtered) }">
    @if($months->isNotEmpty())
    <section class="v-card f-sum" aria-label="{{ $period }} yakıt özeti">
        <div class="f-hero">
            <span><img src="{{ asset('assets/emoji/money-bag.webp') }}" alt="">{{ $filtered ? 'Bulunanların gideri' : $period . ' gideri' }}</span>
            <strong>{{ $number($fuelData['cost']) }} <small>₺</small></strong>
            @if($before)<p>{{ $monthName($before) }}<b>{{ $number($months[$before]['cost']) }} ₺</b></p>@endif
            <p>Aylık ortalama<b>{{ $number($months->avg('cost')) }} ₺</b></p>
        </div>
        <div class="f-chart" x-data="{ tip: null, show(el) { const a = el.getBoundingClientRect(), b = this.$root.getBoundingClientRect(); this.tip = JSON.parse(el.dataset.tip); this.$nextTick(() => { const t = this.$refs.tip; t.style.left = Math.max(0, Math.min(b.width - t.offsetWidth, a.left - b.left + a.width / 2 - t.offsetWidth / 2)) + 'px'; }); } }">
            <nav class="f-bars" aria-label="Aylara göre yakıt gideri, ay seçin" @scroll="tip = null">
                @foreach($chart as $month)
                    @php
                        $sum = $months[$month] ?? null;
                        $short = $monthName($month, 'M');
                        $year = $loop->first || str_ends_with($month, '-01') ? substr($month, 0, 4) : '';
                    @endphp
                    @if($sum)
                        <a class="f-bar" href="{{ $here(['fuel_month' => $month]) }}" @if($f['month'] === $month) aria-current="true" @endif style="--part:{{ $top > 0 ? round($sum['cost'] / $top * 100, 1) : 0 }}%"
                            aria-label="{{ $monthName($month) }}, {{ $number($sum['cost']) }} lira, {{ $sum['count'] }} alım"
                            data-tip="{{ json_encode([$number($sum['cost']) . ' ₺', $monthName($month) . ' · ' . $sum['count'] . ' alım · ' . $number($sum['liters']) . ' L']) }}"
                            @mouseenter="show($el)" @mouseleave="tip = null" @focus="show($el)" @blur="tip = null"><span><i></i></span><em>{{ $short }}<small>{{ $year }}</small></em></a>
                    @else
                        <div class="f-bar is-none" style="--part:0%" title="{{ $monthName($month) }}: alım yok"><span><i></i></span><em>{{ $short }}<small>{{ $year }}</small></em></div>
                    @endif
                @endforeach
            </nav>
            <div class="f-tip" x-ref="tip" x-show="tip" x-cloak aria-hidden="true"><b x-text="tip?.[0]"></b><span x-text="tip?.[1]"></span></div>
        </div>
        <dl class="f-facts">
            @foreach($facts as [$key, $label, $image, $unit, $digits])
                <div><img src="{{ asset("assets/emoji/{$image}.webp") }}" alt=""><div><dt>{{ $label }}</dt><dd>@if($key === 'average' && $low($fuelData[$key]))<span class="f-low">{{ $number($fuelData[$key], $digits) }} {{ $unit }}</span>@else{{ $fuelData[$key] ? $number($fuelData[$key], $digits) . ' ' . $unit : ($key === 'liters' ? '0 L' : 'Ölçülemedi') }}@endif @if($before && $months[$before][$key]) <small>{{ $monthName($before, 'F') }} {{ $number($months[$before][$key], $digits) }}</small>@endif</dd>@if($key === 'average')@if($limit > 0)<dd class="f-limit {{ $low($fuelData[$key]) ? 'is-bad' : '' }}">{{ $low($fuelData[$key]) ? 'Sınırın altında, en az' : 'Sınır: en az' }} {{ $number($limit, 2) }} km</dd>@elseif($canEditFuel)<dd class="f-limit"><a class="v-link" href="{{ route('fuels.consumption-settings') }}">Sınır girilmemiş, belirle</a></dd>@endif @endif</div></div>
            @endforeach
        </dl>
    </section>
    @endif

    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Yakıt alımları</h3><p class="v-sub">{{ $period }}, {{ $fuelData['count'] }} alım · bugüne kadar toplam {{ $number($fuelData['all_time']) }} ₺</p></div>
            <div class="v-tools">
                @if($months->isNotEmpty())<button type="button" class="v-btn is-small" @click="find = !find" :aria-expanded="find" aria-controls="fuel-find"><x-ico name="filter" />Ara</button>@endif
                @if($months->count() > 1 && !$filtered)<a class="v-btn is-small" href="{{ $here($f['month'] ? ['fuel_month' => 'all'] : []) }}">{{ $f['month'] ? 'Tüm aylar' : 'Son ay' }}</a>@endif
                @if($user->hasPermission('reports.view'))
                    @foreach(['excel' => 'Excel', 'pdf' => 'PDF'] as $format => $label)<a class="v-btn is-small" href="{{ route('vehicles.report', ['id' => $vehicle->id, 'section' => 'fuels', 'format' => $format] + $fuelData['export']) }}" title="Ekranda görünen kayıtları {{ $label }} olarak indir"><x-ico name="down" />{{ $label }}</a>@endforeach
                @endif
                @if($user->hasPermission('fuels.create'))<a class="v-btn is-small is-main" href="{{ route('fuels.create', ['vehicle_id' => $vehicle->id, 'back' => 'vehicle']) }}"><x-ico name="plus" />Yakıt ekle</a>@endif
            </div>
        </div>

        <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="v-form f-find" id="fuel-find" x-show="find" @if(!$filtered) x-cloak @endif>
            <input type="hidden" name="tab" value="fuels">
            <label class="v-field"><span>Başlangıç</span><input type="date" name="fuel_start_date" value="{{ $f['from'] }}"></label>
            <label class="v-field"><span>Bitiş</span><input type="date" name="fuel_end_date" value="{{ $f['to'] }}"></label>
            <label class="v-field"><span>İstasyon</span><select name="fuel_station"><option value="">Tümü</option>@foreach($fuelData['stations'] as $station)<option @selected($f['station'] === $station)>{{ $station }}</option>@endforeach</select></label>
            <label class="v-field"><span>Kelime veya km</span><input type="search" name="fuel_search" value="{{ $f['search'] }}"></label>
            <div class="v-end is-full"><span class="v-sub v-grow">Bütün aylarda arar</span><a class="v-btn" href="{{ $here() }}">Temizle</a><button class="v-btn is-main">Göster</button></div>
        </form>

        @if($fuelData['rows']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/fuel-pump.webp') }}" alt=""><strong>Kayıt yok</strong>{{ $months->isEmpty() ? 'Bu araca henüz yakıt girilmemiş.' : 'Seçtiğiniz döneme ait yakıt alımı bulunmuyor.' }}</div>
        @else
            <div class="d-wrap">
                <table class="v-table d-table f-table" data-table-raw>
                    <thead><tr><th class="d-name">Tarih ve istasyon</th><th class="is-num">Litre</th><th class="is-num">Km</th><th class="is-num">Yapılan yol</th><th class="is-num">Litreyle gidilen</th><th class="is-num">Tutar</th>@if($canEditFuel)<th><span class="sr-only">İşlemler</span></th>@endif</tr></thead>
                    <tbody>@foreach($fuelData['rows'] as $row)
                        <tr>
                            <td class="d-name"><div class="d-open"><img src="{{ asset('assets/emoji/fuel-pump.webp') }}" alt=""><span><strong>{{ $row->date?->format('d.m.Y') ?? 'Tarihsiz' }}</strong><small>{{ implode(' · ', array_filter([$row->place ?: 'İstasyon yok', $row->fuel_type ?: 'Dizel', $row->notes])) }}</small></span></div></td>
                            <td class="is-num" data-th="Litre">{{ $number($row->liters, 2) }} L<small>{{ $number($row->price_per_liter, 2) }} ₺/L</small></td>
                            <td class="is-num" data-th="Km">{{ $row->km ? $number($row->km) . ' km' : 'Girilmemiş' }}</td>
                            <td class="is-num" data-th="Yapılan yol">{{ $row->km_difference ? $number($row->km_difference) . ' km' : '–' }}</td>
                            <td class="is-num" data-th="Litreyle gidilen">@if($row->km_per_liter)<span class="{{ $row->is_low ? 'f-low' : 'v-tag' }}" @if($row->is_low) title="Sınırın altında, en az {{ $number($limit, 2) }} km olmalı" @endif>{{ $number($row->km_per_liter, 2) }} km</span>@else–@endif</td>
                            <td class="is-num f-cost" data-th="Tutar">{{ $number($row->total_cost, 2) }} ₺</td>
                            @if($canEditFuel)<td class="d-acts"><div class="v-actions"><a class="v-btn is-small is-icon" href="{{ route('fuels.edit', ['fuel' => $row->id, 'back' => 'vehicle']) }}" title="Düzenle" aria-label="{{ $row->date?->format('d.m.Y') }} alımını düzenle"><x-ico name="edit" /></a></div></td>@endif
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
        @endif
    </section>
</div>
<script>
    // Seçili ay (yoksa en yeni ay) görünür alanda açılır; sayfa kaymaz
    (() => { const bars = document.querySelector('.f-bars'), now = bars?.querySelector('[aria-current]') ?? bars?.lastElementChild; if (now) bars.scrollLeft = now.offsetLeft - bars.offsetLeft - bars.clientWidth + now.offsetWidth * 2; })();
</script>
