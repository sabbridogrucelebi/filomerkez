@php
    $r = $sectionData;
    $total = $r['total'];
    $monthName = \App\Services\VehicleFuels::monthName(...);
    // Artı aylar çizginin üstünde, eksi aylar altında; iki taraf aynı ölçekte
    $up = max(0, ...array_column($r['months'], 'net'));
    $down = max(0, -min(0, ...array_column($r['months'], 'net')));
    $scale = max(1, $up + $down);
@endphp
<div class="v">
    @if($r['rows'])
    <section class="v-card f-sum" aria-label="Son 12 ayın kazancı">
        <div class="f-hero">
            <span><img src="{{ asset('assets/emoji/money-bag.webp') }}" alt="">12 ayda {{ $total['net'] < 0 ? 'zarar' : 'kâr' }}</span>
            <strong class="{{ $total['net'] < 0 ? 'is-loss' : '' }}">{{ $number($total['net']) }} <small>₺</small></strong>
            <p>Sefer geliri<b>{{ $number($total['income']) }} ₺</b></p>
            <p>Toplam gider<b>{{ $number($total['cost']) }} ₺</b></p>
            <p>Km başına gider<b>{{ $total['per_km'] ? $number($total['per_km'], 2) . ' ₺' : 'Ölçülemedi' }}</b></p>
        </div>
        <div class="f-chart" x-data="{ tip: null, show(el) { const a = el.getBoundingClientRect(), b = this.$root.getBoundingClientRect(); this.tip = JSON.parse(el.dataset.tip); this.$nextTick(() => { const t = this.$refs.tip; t.style.left = Math.max(0, Math.min(b.width - t.offsetWidth, a.left - b.left + a.width / 2 - t.offsetWidth / 2)) + 'px'; }); } }">
            <nav class="f-bars e-bars" style="--zero:{{ round(100 * $up / $scale, 2) }}%" aria-label="Aylara göre kazanç, dökümü açmak için ay seçin" @scroll="tip = null">
                @foreach($r['months'] as $month => $row)
                    <button type="button" class="f-bar" @if(!isset($r['rows'][$month])) disabled @endif aria-label="{{ $monthName($month) }}, {{ $number($row['net']) }} lira {{ $row['net'] < 0 ? 'zarar' : 'kâr' }}"
                        data-tip="{{ json_encode([$number($row['net']) . ' ₺', $monthName($month) . ' · gelir ' . $number($row['income']) . ' ₺ · gider ' . $number($row['cost']) . ' ₺']) }}"
                        @mouseenter="show($el)" @mouseleave="tip = null" @focus="show($el)" @blur="tip = null" @click="const d = document.getElementById('ay-{{ $month }}'); d.open = true; d.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' })">
                        <span><i class="{{ $row['net'] < 0 ? 'is-loss' : '' }}" style="height:{{ round(100 * abs($row['net']) / $scale, 2) }}%"></i></span><em>{{ $monthName($month, 'M') }}<small>{{ $loop->first || str_ends_with($month, '-01') ? substr($month, 0, 4) : '' }}</small></em></button>
                @endforeach
            </nav>
            <div class="f-tip" x-ref="tip" x-show="tip" x-cloak aria-hidden="true"><b x-text="tip?.[0]"></b><span x-text="tip?.[1]"></span></div>
        </div>
    </section>

    @if($r['costs']->isNotEmpty())
    <section class="v-card">
        <div class="v-head"><h3>Gider nereye gitti?</h3></div>
        <ul class="e-costs">
            @foreach($r['costs'] as $key => [$label, $amount])
                <li><img src="{{ asset('assets/emoji/' . (['fuel' => 'fuel-pump', 'salary' => 'man-pilot', 'maintenance' => 'hammer-and-wrench', 'tires' => 'lastik', 'accidents' => 'automobile', 'penalties' => 'police-car-light'][$key] ?? 'receipt') . '.webp') }}" alt=""><span>{{ $label }}</span><b>{{ $number($amount) }} ₺</b><i><u style="width:{{ round(100 * $amount / $r['costs']->first()[1], 1) }}%"></u></i><small>%{{ round(100 * $amount / $total['cost']) }}</small></li>
            @endforeach
        </ul>
    </section>
    @endif
    @endif

    <section class="v-card is-flush">
        <div class="v-head"><div><h3>Ay ay kazanç</h3><p class="v-sub">Dökümü görmek için aya dokunun.</p></div><div class="v-tools">@if($r['rows'])@include('vehicles.partials.section-export', ['section' => 'economy'])@endif<a class="v-btn is-small" href="{{ route('vehicles.costs') }}">Tüm araçlar</a></div></div>
        @forelse($r['rows'] as $month => $row)
            <details class="v-month" id="ay-{{ $month }}">
                <summary><span class="v-grow"><strong>{{ $monthName($month) }}</strong><small>{{ $row['km'] ? $number($row['km']) . ' km · km başına ' . $number($row['per_km'], 2) . ' ₺' : 'Km okunamadı' }}</small></span><span class="v-amount {{ $row['net'] < 0 ? 'is-bad' : 'is-ok' }}">{{ $number($row['net']) }} ₺</span><x-ico name="right" /></summary>
                <dl class="v-rows">
                    <div><dt>Sefer geliri</dt><dd>{{ $number($row['income']) }} ₺</dd></div>
                    @foreach(\App\Services\VehicleEconomy::COSTS as $key => $label)@if($row[$key])<div><dt>{{ $label }}</dt><dd>−{{ $number($row[$key]) }} ₺</dd></div>@endif @endforeach
                </dl>
            </details>
        @empty
            <div class="v-empty"><img src="{{ asset('assets/emoji/chart-increasing.webp') }}" alt=""><strong>Son 12 ayda kayıt yok</strong>Sefer, yakıt ve bakım girildikçe hesap burada oluşur.</div>
        @endforelse
    </section>
    <p class="v-note">Şoför maaşı, şoförün ay içinde bu araçta zimmetli olduğu gün kadar eklenir. Km, yakıt ve bakım kayıtlarındaki sayaçtan hesaplanır. Muayene, sigorta ve kasko primleri yalnız gider olarak bu araca girildiyse sayılır.</p>
</div>
<script>(() => { const bars = document.querySelector('.e-bars'); if (bars) bars.scrollLeft = bars.scrollWidth; })();</script>
