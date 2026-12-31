@php
    $r = $sectionData;
    [$start, $total] = [$r['start']->copy()->locale('tr'), $r['total']];
    $go = fn ($date) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => 'reports', 'reports_month' => $date->format('Y-m')]);
    $most = $r['customers']->max(fn ($c) => $c['morning'] + $c['evening']) ?: 1;
@endphp
<div class="v">
    <section class="v-card f-sum k-sum" aria-label="{{ $r['period'] }} seferleri">
        <div class="f-hero">
            <span><img src="{{ asset('assets/emoji/bus.webp') }}" alt="">Toplam sefer</span>
            <strong>{{ $number($r['count']) }}</strong>
            <p><span><i class="k-dot"></i>Sabah</span><b>{{ $total['morning'] }}</b></p>
            <p><span><i class="k-dot is-eve"></i>Akşam</span><b>{{ $total['evening'] }}</b></p>
            <p>Çalışılan gün<b>{{ $total['days'] }}</b></p>
            @if($canSeeMoney)<p>Gelir<b>{{ $number($total['income']) }} ₺</b></p>@endif
        </div>
        {{-- Ay takvimi: hangi gün sabah/akşam sefer yapıldığı --}}
        <div class="k-cal">
            <div class="k-nav">
                <a class="v-btn is-small is-icon" href="{{ $go($start->copy()->subMonth()) }}" aria-label="Önceki ay"><x-ico name="left" /></a>
                <h3>{{ $r['period'] }}</h3>
                <a class="v-btn is-small is-icon" href="{{ $go($start->copy()->addMonth()) }}" aria-label="Sonraki ay"><x-ico name="right" /></a>
                <form method="GET" action="{{ route('vehicles.show', $vehicle) }}"><input type="hidden" name="tab" value="reports"><input type="month" name="reports_month" value="{{ $start->format('Y-m') }}" aria-label="Ay seç" onchange="if (this.value) this.form.submit()"></form>
            </div>
            <ol class="k-grid">
                @foreach(['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'] as $name)<li class="k-name" aria-hidden="true">{{ $name }}</li>@endforeach
                @for($d = 1; $d <= $start->daysInMonth; $d++)
                    @php $day = $r['days'][$d] ?? null; $has = $day && ($day['morning'] || $day['evening']); @endphp
                    <li class="{{ $has ? 'is-on' : '' }} {{ $start->copy()->day($d)->isToday() ? 'is-today' : '' }}" @if($d === 1) style="grid-column-start:{{ $start->dayOfWeekIso }}" @endif @if($has) title="{{ $d }} {{ $start->translatedFormat('F') }}: {{ $day['morning'] }} sabah, {{ $day['evening'] }} akşam" @endif>{{ $d }}<span>@if($has && $day['morning'])<i class="k-dot"></i>@endif @if($has && $day['evening'])<i class="k-dot is-eve"></i>@endif</span>@if($has)<span class="sr-only">{{ $day['morning'] }} sabah, {{ $day['evening'] }} akşam seferi</span>@endif</li>
                @endfor
            </ol>
        </div>
    </section>

    <section class="v-card is-flush">
        <div class="v-head"><div><h3>Müşteriye göre seferler</h3><p class="v-sub">{{ $r['period'] }}, {{ $r['customers']->count() }} müşteri</p></div>@if($r['customers']->isNotEmpty())<div class="v-tools">@include('vehicles.partials.section-export', ['section' => 'reports'])</div>@endif</div>
        @if($r['customers']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><strong>Bu ay sefer yok</strong>Puantaja girilen seferler burada toplanır.</div>
        @else
            <ul class="v-rows k-list">
                @foreach($r['customers'] as $name => $row)
                    <li><span class="v-face">{{ mb_substr($name, 0, 1) }}</span><span class="v-grow"><strong>{{ $name }}</strong><small>{{ $row['days'] }} gün · {{ $row['morning'] }} sabah · {{ $row['evening'] }} akşam</small><i><u style="width:{{ round(100 * ($row['morning'] + $row['evening']) / $most, 1) }}%"></u></i></span>@if($canSeeMoney)<span class="v-amount">{{ $number($row['income'], 2) }} ₺</span>@endif</li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
