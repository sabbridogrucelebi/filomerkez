{{-- Kayıt listesi üstü: başlık, ara, Excel/PDF, durum düğmeleri. $section = sekme, $r = VehicleSections sonucu, slot = ekleme düğmesi --}}
@php
    $f = $r['filters'];
    $here = fn (array $extra = []) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => $section] + $extra);
    $kept = \Illuminate\Support\Arr::except($r['export'], ['durum']);
@endphp
<div x-data="{ find: @js($r['filtered']) }">
    <div class="v-head">
        <div><h3>{{ $title }}</h3><p class="v-sub">{{ $r['period'] }}, {{ $r['count'] }} kayıt</p></div>
        <div class="v-tools">
            @if($r['all_count'])
                <button type="button" class="v-btn is-small" @click="find = !find" :aria-expanded="find" aria-controls="{{ $section }}-find"><x-ico name="filter" />Ara</button>
                @include('vehicles.partials.section-export')
            @endif
            {{ $slot }}
        </div>
    </div>
    <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="v-form f-find" id="{{ $section }}-find" x-show="find" @if(!$r['filtered']) x-cloak @endif>
        <input type="hidden" name="tab" value="{{ $section }}">
        @if($f['durum'] !== '')<input type="hidden" name="durum" value="{{ $f['durum'] }}">@endif
        <label class="v-field"><span>Başlangıç</span><input type="date" name="bas" value="{{ $f['bas'] }}"></label>
        <label class="v-field"><span>Bitiş</span><input type="date" name="son" value="{{ $f['son'] }}"></label>
        <label class="v-field"><span>{{ $words }}</span><input type="search" name="ara" value="{{ $f['ara'] }}"></label>
        <div class="v-end is-full"><a class="v-btn" href="{{ $here() }}">Temizle</a><button class="v-btn is-main">Göster</button></div>
    </form>
    @if(count(array_filter(array_column($r['states'], 1))) > 1 || $f['durum'] !== '')
        <nav class="v-chips c-chips" aria-label="Durum">
            <a href="{{ $here($kept) }}" @if($f['durum'] === '') aria-current="true" @endif>Tümü<b>{{ $r['all_count'] }}</b></a>
            @foreach($r['states'] as $key => [$label, $count])@if($count)<a href="{{ $here(['durum' => $key] + $kept) }}" @if($f['durum'] === $key) aria-current="true" @endif>{{ $label }}<b>{{ $count }}</b></a>@endif @endforeach
        </nav>
    @endif
</div>
