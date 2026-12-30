@extends('layouts.app')

@section('title', 'Ana Sayfa')
@section('subtitle', now()->locale('tr')->translatedFormat('j F Y, l'))

@section('content')
@php
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Günaydın' : ($hour < 18 ? 'İyi günler' : 'İyi akşamlar');
    $firstName = explode(' ', trim(auth()->user()->name))[0];
    $kinds = ['belge' => ['Belge', 'file-cabinet'], 'bakim' => ['Bakım', 'hammer-and-wrench'], 'puantaj' => ['Puantaj', 'high-speed-train'], 'ceza' => ['Ceza', 'police-car-light'], 'yakit' => ['Yakıt', 'fuel-pump'], 'maas' => ['Maaş', 'money-with-wings']];
    $kindCounts = array_count_values(array_column($tasks, 'kind'));
    $money0 = fn ($v) => number_format((float) $v, 0, ',', '.').' ₺';
@endphp

<div class="hp" x-data="homePanel()">
    <section class="hp-top">
        <h2>{{ $greeting }}, {{ $firstName }}.
            <span>
                @if($late_count) {{ $late_count }} iş gecikmiş{{ $soon_count ? ', '.$soon_count.' iş yaklaşıyor.' : '.' }}
                @elseif($soon_count) Geciken iş yok, {{ $soon_count }} iş yaklaşıyor.
                @else Bekleyen iş yok.
                @endif
            </span>
        </h2>

        <button type="button" class="hp-search" data-find-open><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>Plaka, şoför, müşteri, belge veya tarih ara</button>

        @if($shortcuts)
            <nav class="hp-shortcuts" aria-label="Hızlı işlemler">
                @foreach($shortcuts as [, $label, $icon, $url])
                    <a href="{{ $url }}"><img src="{{ asset("assets/emoji/{$icon}.webp") }}" alt="" width="34" height="34"><span>{{ $label }}</span></a>
                @endforeach
            </nav>
        @endif
    </section>

    <div class="hp-cols">
        <section class="hp-card hp-tasks" aria-labelledby="hp-tasks">
            <header>
                <h3 id="hp-tasks">Yapılacaklar</h3>
                @if(count($kindCounts) > 1)
                    <div class="hp-chips" role="group" aria-label="Yapılacakları süz">
                        <button type="button" @click="kind = ''" :aria-pressed="kind === ''">Hepsi <b>{{ count($tasks) }}</b></button>
                        @foreach($kinds as $key => [$label])
                            @if(!empty($kindCounts[$key]))
                                <button type="button" @click="kind = '{{ $key }}'" :aria-pressed="kind === '{{ $key }}'">{{ $label }} <b>{{ $kindCounts[$key] }}</b></button>
                            @endif
                        @endforeach
                    </div>
                @endif
            </header>

            @foreach(['late' => 'Gecikenler', 'soon' => 'Yaklaşanlar', 'check' => 'Yakıt kontrolü'] as $level => $heading)
                @php
                    $rows = array_values(array_filter($tasks, fn ($t) => $t['level'] === $level));
                    $first = $level === 'check' ? 3 : 6;
                @endphp
                @if($rows)
                    <div x-show="has('{{ $level }}')">
                        <h4 class="is-{{ $level }}">{{ $heading }}</h4>
                        <ul>
                            @foreach($rows as $task)
                                <li x-show="shown('{{ $level }}', '{{ $task['kind'] }}', {{ $loop->index }}, {{ $first }})" @if($loop->index >= $first) x-cloak @endif>
                                    <a href="{{ $task['url'] }}">
                                        <img src="{{ asset('assets/emoji/'.$kinds[$task['kind']][1].'.webp') }}" alt="{{ $kinds[$task['kind']][0] }}" width="30" height="30">
                                        <span class="hp-task-text"><strong>{{ $task['title'] }}</strong><small>{{ $task['text'] }}</small></span>
                                        <span class="hp-badge is-{{ $level }}">{{ $task['badge'] }}</span>
                                        <span class="hp-go">{{ $task['action'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <button type="button" class="hp-more" x-show="!kind && !all.{{ $level }} && {{ count($rows) }} > {{ $first }}" @click="all.{{ $level }} = true">{{ count($rows) - $first }} {{ $level === 'check' ? 'araç' : 'iş' }} daha göster</button>
                    </div>
                @endif
            @endforeach
            @if(!$tasks)
                <p class="hp-empty">Geciken ya da yaklaşan iş yok. Belgeler, bakımlar ve puantaj güncel.</p>
            @endif
        </section>

        <div class="hp-side">
            @if($money)
                @php
                    $diff = $money['income'] - $money['cost'];
                    $peak = max(1, ...array_column($money['months'], 'income'), ...array_column($money['months'], 'cost'));
                @endphp
                <section class="hp-card" aria-labelledby="hp-money">
                    <header><h3 id="hp-money">{{ $money['month'] }}</h3><a href="{{ route('reports.index') }}">Raporlar</a></header>
                    <dl class="hp-money">
                        <div><dt><i class="is-income"></i>Gelir</dt><dd>{{ $money0($money['income']) }}</dd></div>
                        <div><dt><i class="is-cost"></i>Gider</dt><dd>{{ $money0($money['cost']) }}</dd></div>
                        <div class="hp-diff"><dt>Fark</dt><dd>{{ ($diff < 0 ? '−' : '').$money0(abs($diff)) }}</dd></div>
                    </dl>
                    <p class="hp-costs">
                        @foreach($money['cost_items'] as $item)
                            @if($item['amount'] > 0)<span>{{ $item['label'] }} {{ $money0($item['amount']) }}</span>@endif
                        @endforeach
                    </p>
                    @if($money['notes'])<p class="hp-note">{{ implode(' ', $money['notes']) }}</p>@endif

                    <div class="hp-bars" aria-hidden="true" @mouseleave="tip = null">
                        @foreach($money['months'] as $i => $m)
                            <div @mouseenter="tip = {{ $i }}" @click="tip = {{ $i }}" :class="tip === {{ $i }} && 'is-on'">
                                <span><i class="is-income" style="height: {{ round($m['income'] / $peak * 100, 1) }}%"></i><i class="is-cost" style="height: {{ round($m['cost'] / $peak * 100, 1) }}%"></i></span>
                                <small>{{ $m['label'] }}</small>
                            </div>
                        @endforeach
                    </div>
                    <p class="hp-tip" aria-hidden="true">
                        <span x-show="tip === null">Son 6 ay. Tutarı görmek için aya dokunun.</span>
                        @foreach($money['months'] as $i => $m)
                            <span x-show="tip === {{ $i }}" x-cloak><b>{{ $m['name'] }}</b> Gelir {{ $money0($m['income']) }}, gider {{ $money0($m['cost']) }}</span>
                        @endforeach
                    </p>
                    <div class="sr-only">
                        <table data-table-raw><caption>Son 6 ayın gelir ve gideri</caption>
                            <thead><tr><th>Ay</th><th>Gelir</th><th>Gider</th></tr></thead>
                            <tbody>@foreach($money['months'] as $m)<tr><td>{{ $m['name'] }}</td><td>{{ $money0($m['income']) }}</td><td>{{ $money0($m['cost']) }}</td></tr>@endforeach</tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if($today)
                <section class="hp-card" aria-labelledby="hp-today">
                    <header><h3 id="hp-today">Bugün girilenler</h3></header>
                    <ul class="hp-rows">
                        @foreach($today as $row)<li><a href="{{ $row['url'] }}"><span>{{ $row['label'] }}</span><b>{{ $row['value'] }}</b></a></li>@endforeach
                    </ul>
                </section>
            @endif

            @if($station_debts)
                <section class="hp-card" aria-labelledby="hp-debt">
                    <header><h3 id="hp-debt">İstasyon borçları</h3><a href="{{ route('fuel-stations.index') }}">Ödeme gir</a></header>
                    <ul class="hp-rows">
                        @foreach($station_debts as $row)<li><a href="{{ $row['url'] }}"><span>{{ $row['name'] }}</span><b>{{ $money0($row['debt']) }}</b></a></li>@endforeach
                    </ul>
                </section>
            @endif

            @if($recent)
                <section class="hp-card" aria-labelledby="hp-recent">
                    <header><h3 id="hp-recent">Son işlemler</h3><a href="{{ route('activity-logs.index') }}">Tümü</a></header>
                    <ul class="hp-rows">
                        @foreach($recent as $row)<li><span>{{ $row['title'] }}<small>{{ $row['who'] }} · {{ $row['when'] }}</small></span></li>@endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</div>

<script>
    function homePanel() {
        const counts = @js(collect($tasks)->groupBy('level')->map(fn ($g) => $g->pluck('kind')->countBy()));
        return {
            kind: '', tip: null, all: { late: false, soon: false, check: false },
            has(level) { return !this.kind || !!(counts[level] || {})[this.kind]; },
            shown(level, kind, index, first) { return this.kind ? this.kind === kind : (this.all[level] || index < first); },
        };
    }
</script>
@endsection
