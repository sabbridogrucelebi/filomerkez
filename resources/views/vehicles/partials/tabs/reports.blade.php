@php
    $month = \Carbon\Carbon::parse($reportsMonth . '-01')->locale('tr');
    $go = fn ($date) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => 'reports', 'reports_month' => $date->format('Y-m')]);
@endphp
<div class="v-bar">
    <a class="v-btn is-icon" href="{{ $go($month->copy()->subMonth()) }}" aria-label="Önceki ay"><x-ico name="left" /></a>
    <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="v-field" style="flex:1 1 150px;max-width:260px">
        <input type="hidden" name="tab" value="reports">
        <input type="month" name="reports_month" value="{{ $reportsMonth }}" aria-label="Ay" onchange="if (this.value) this.form.submit()">
    </form>
    <a class="v-btn is-icon" href="{{ $go($month->copy()->addMonth()) }}" aria-label="Sonraki ay"><x-ico name="right" /></a>
</div>
<div class="v-stats is-kpi is-two">
    <x-kpi label="Sabah" icon="emoji/school" tone="245 142 38" :value="$reportTotals['morning']" note="Sabah seferi" />
    <x-kpi label="Akşam" icon="emoji/house" tone="152 92 240" :value="$reportTotals['evening']" note="Akşam seferi" />
    @if($canSeeMoney)<x-kpi label="Gelir" icon="emoji/money-bag" tone="30 168 114" :value="$number($reportTotals['income'], 2) . ' ₺'" note="Bu ayki seferlerden" />@endif
</div>
<section class="v-card is-flush">
    <div class="v-head"><div><h3>Müşteriye göre seferler</h3><p class="v-sub">{{ \Illuminate\Support\Str::ucfirst($month->translatedFormat('F Y')) }}</p></div></div>
    @if($monthlyReports->isEmpty())
        <div class="v-empty"><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><strong>Bu ay sefer yok</strong>Puantaja girilen seferler burada toplanır.</div>
    @else
        <ul class="v-rows">
            @foreach($monthlyReports as $row)
                <li><span class="v-face">{{ mb_substr($row['customer_name'], 0, 1) }}</span><span class="v-grow"><strong>{{ $row['customer_name'] }}</strong><small>{{ $row['morning_count'] }} sabah · {{ $row['evening_count'] }} akşam</small></span>@if($canSeeMoney)<span class="v-amount">{{ $number($row['total_price'], 2) }} ₺</span>@endif</li>
            @endforeach
        </ul>
    @endif
</section>
