@php
    $costs = \App\Services\VehicleEconomy::COSTS;
    $total = $economy['total'];
    $monthName = fn ($month) => \Illuminate\Support\Str::ucfirst(\Carbon\Carbon::parse($month . '-01')->locale('tr')->translatedFormat('F Y'));
    $rows = array_filter(array_reverse($economy['months'], true), fn ($row) => $row['income'] || $row['cost'] || $row['km']);
@endphp
<div class="v-stats is-kpi is-two">
    <x-kpi label="Sefer geliri" icon="emoji/money-bag" tone="62 128 242" :value="$number($total['income']) . ' ₺'" note="Son 12 ay" />
    <x-kpi label="Toplam gider" icon="emoji/receipt" tone="245 142 38" :value="$number($total['cost']) . ' ₺'" note="Son 12 ay" />
    <x-kpi :label="$total['net'] < 0 ? 'Zarar' : 'Kâr'" icon="emoji/chart-increasing" :tone="$total['net'] < 0 ? '240 78 100' : '30 168 114'" :value="$number($total['net']) . ' ₺'" note="Gelirden gider çıkınca" />
    <x-kpi label="Km maliyeti" icon="emoji/kadran" tone="152 92 240" :value="$total['per_km'] ? $number($total['per_km'], 2) . ' ₺' : '–'" note="Km başına gider" />
</div>
<section class="v-card is-flush">
    <div class="v-head"><div><h3>Ay ay kazanç</h3><p class="v-sub">Üstteki toplamlar son 12 aya ait. Dökümü görmek için aya dokunun.</p></div><a class="v-btn" href="{{ route('vehicles.costs') }}">Tüm araçlar</a></div>
    @forelse($rows as $month => $row)
        <details class="v-month">
            <summary><span class="v-grow"><strong>{{ $monthName($month) }}</strong><small>{{ $row['km'] ? $number($row['km']) . ' km · km başına ' . $number($row['per_km'], 2) . ' ₺' : 'Km okunamadı' }}</small></span><span class="v-amount {{ $row['net'] < 0 ? 'is-bad' : 'is-ok' }}">{{ $number($row['net']) }} ₺</span><x-ico name="right" /></summary>
            <dl class="v-rows">
                <div><dt>Sefer geliri</dt><dd>{{ $number($row['income']) }} ₺</dd></div>
                @foreach($costs as $key => $label)@if($row[$key])<div><dt>{{ $label }}</dt><dd>−{{ $number($row[$key]) }} ₺</dd></div>@endif @endforeach
            </dl>
        </details>
    @empty
        <div class="v-empty"><img src="{{ asset('assets/emoji/chart-increasing.webp') }}" alt=""><strong>Son 12 ayda kayıt yok</strong>Sefer, yakıt ve bakım girildikçe hesap burada oluşur.</div>
    @endforelse
</section>
<p class="v-note">Şoför maaşı, şoförün ay içinde bu araçta zimmetli olduğu gün kadar eklenir. Km, yakıt ve bakım kayıtlarındaki sayaçtan hesaplanır. Muayene, sigorta ve kasko primleri yalnız gider olarak bu araca girildiyse sayılır.</p>
