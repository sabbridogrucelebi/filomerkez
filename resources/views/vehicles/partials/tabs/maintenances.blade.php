@php
    use App\Services\VehicleCare;
    $f = $careData['filters'];
    $here = fn (array $extra = []) => route('vehicles.show', ['vehicle' => $vehicle, 'tab' => 'maintenances'] + $extra);
    $canAddCare = $user->hasPermission('maintenances.create');
    $canEditCare = $user->hasPermission('maintenances.edit');
    $searching = $f['from'] || $f['to'] || $f['search'] !== '';
    $kept = \Illuminate\Support\Arr::except($careData['export'], ['care_type']);
    $latest = $careData['latest'];
@endphp
<div class="v" x-data="{ importOpen: false, find: @js((bool) $searching) }">
    <section class="v-card" aria-label="Sıradaki bakımlar">
        <div class="c-next">
            @foreach($careData['status'] as $kind => $care)
                @php $rest = $care['remaining']; $used = max(0, min(100, 100 - $care['percent'])); @endphp
                <div class="c-road {{ $care['tone'] }}">
                    <div class="c-top">
                        <img src="{{ asset('assets/emoji/' . VehicleCare::icon($care['type']) . '.webp') }}" alt="">
                        <div><h3>{{ $care['label'] }}</h3>
                            @if($rest !== null)
                                <strong class="{{ $rest < 0 ? 'f-low' : '' }}">{{ $number(abs($rest)) }} km {{ $rest < 0 ? 'geçti' : 'kaldı' }}</strong>
                            @else
                                <strong class="is-none">{{ $care['planned'] ? 'Km bilgisi yok' : 'Aralık girilmemiş' }}</strong>
                            @endif
                        </div>
                    </div>
                    @if($rest !== null)
                        {{-- Yol: soldaki uç son bakım, sağdaki uç sıradaki bakım, otobüs şu anki km --}}
                        <div class="c-line" style="--at:{{ $used }}%" role="img" aria-label="Son bakım {{ $number($care['last']->km) }} km, araç şimdi {{ $number($careData['current_km']) }} km, sıradaki bakım {{ $number($care['next_km']) }} km"><i></i><img src="{{ asset('assets/menu3d/otobus2.webp') }}" alt=""></div>
                        <div class="c-ends">
                            <span>Son yapılan<b>{{ $number($care['last']->km) }} km</b>{{ $care['last']->service_date?->format('d.m.Y') }}</span>
                            <span>Sıradaki<b>{{ $number($care['next_km']) }} km</b>{{ $rest < 0 ? 'Zamanı geçti' : ($care['tone'] === 'is-warn' ? 'Yaklaştı' : '') }}</span>
                        </div>
                    @elseif($care['planned'])
                        <p class="v-sub">{{ $care['last'] ? 'Son kayıtta km yazılmamış. Km girilince kalan yol burada görünür.' : 'Bu bakım kilometresiyle kaydedilince kalan yol burada görünür.' }}</p>
                    @else
                        <p class="v-sub">Kaç km’de bir yapılacağını girin, kalan yolu hesaplayalım.@if($canEditCare) <a class="v-link" href="{{ route('vehicles.plans') }}">Aralığı belirle</a>@endif</p>
                    @endif
                </div>
            @endforeach
        </div>
        @if($latest)
            <dl class="f-facts">
                @if($canSeeMoney)
                    <div><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><div><dt>{{ now()->year }} bakım gideri</dt><dd>{{ $number($careData['this_year']) }} ₺ <small>{{ now()->year - 1 }}: {{ $number($careData['last_year']) }} ₺</small></dd></div></div>
                    <div><img src="{{ asset('assets/emoji/money-bag.webp') }}" alt=""><div><dt>Bugüne kadar</dt><dd>{{ $number($careData['all_time']) }} ₺ <small>{{ $careData['all_count'] }} bakım</small></dd></div></div>
                @endif
                <div><img src="{{ asset('assets/emoji/' . VehicleCare::icon($latest->kind) . '.webp') }}" alt=""><div><dt>En son bakım</dt><dd>{{ $latest->service_date?->format('d.m.Y') ?? 'Tarihsiz' }} <small>{{ $latest->kind_name }}</small></dd></div></div>
            </dl>
        @endif
    </section>

    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Bakım kayıtları</h3><p class="v-sub">{{ $careData['period'] }}, {{ $careData['count'] }} kayıt{{ $canSeeMoney && $careData['count'] ? ' · ' . $number($careData['cost']) . "\u{A0}₺" : '' }}</p></div>
            <div class="v-tools">
                @if($latest)
                    <button type="button" class="v-btn is-small" @click="find = !find" :aria-expanded="find" aria-controls="care-find"><x-ico name="filter" />Ara</button>
                    @foreach(['excel' => 'Excel', 'pdf' => 'PDF'] as $format => $label)<a class="v-btn is-small" href="{{ route('vehicles.report', ['id' => $vehicle->id, 'section' => 'maintenances', 'format' => $format] + $careData['export']) }}" title="Ekranda görünen kayıtları {{ $label }} olarak indir"><x-ico name="down" />{{ $label }}</a>@endforeach
                @endif
                @if($canAddCare)
                    <button type="button" class="v-btn is-small" @click="importOpen = true" title="Excel dosyasından toplu bakım ekle"><x-ico name="up" />Excel’den ekle</button>
                    <a class="v-btn is-small is-main" href="{{ route('maintenances.create', ['vehicle_id' => $vehicle->id, 'back' => 'vehicle']) }}"><x-ico name="plus" />Bakım ekle</a>
                @endif
            </div>
        </div>

        <form method="GET" action="{{ route('vehicles.show', $vehicle) }}" class="v-form f-find" id="care-find" x-show="find" @if(!$searching) x-cloak @endif>
            <input type="hidden" name="tab" value="maintenances">
            @if($f['type'] !== '')<input type="hidden" name="care_type" value="{{ $f['type'] }}">@endif
            <label class="v-field"><span>Başlangıç</span><input type="date" name="care_start_date" value="{{ $f['from'] }}"></label>
            <label class="v-field"><span>Bitiş</span><input type="date" name="care_end_date" value="{{ $f['to'] }}"></label>
            <label class="v-field"><span>İşlem, servis, açıklama veya km</span><input type="search" name="care_search" value="{{ $f['search'] }}"></label>
            <div class="v-end is-full"><a class="v-btn" href="{{ $here() }}">Temizle</a><button class="v-btn is-main">Göster</button></div>
        </form>

        @if($careData['types']->count() > 1)
            <nav class="v-chips c-chips" aria-label="Bakım türü">
                <a href="{{ $here($kept) }}" @if($f['type'] === '') aria-current="true" @endif>Tümü<b>{{ $careData['all_count'] }}</b></a>
                @foreach($careData['types'] as $type => $count)<a href="{{ $here(['care_type' => $type] + $kept) }}" @if($f['type'] === $type) aria-current="true" @endif><img src="{{ asset('assets/emoji/' . VehicleCare::icon($type) . '.webp') }}" alt="">{{ VehicleCare::sentence($type) }}<b>{{ $count }}</b></a>@endforeach
            </nav>
        @endif

        @if($careData['rows']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/hammer-and-wrench.webp') }}" alt=""><strong>{{ $latest ? 'Kayıt bulunamadı' : 'Bakım kaydı yok' }}</strong>{{ $latest ? 'Aradığınız bilgilere uyan bakım yok.' : 'Yapılan bakımları ekledikçe geçmişi burada görünür.' }}</div>
        @else
            <div class="d-wrap">
                <table class="v-table d-table c-table" data-table-raw>
                    <thead><tr><th class="d-name">Yapılan işlem</th><th>Tarih</th><th class="is-num">Km</th><th>Servis</th><th class="is-num">Sonraki bakım</th><th class="is-num">Tutar</th>@if($canEditCare)<th><span class="sr-only">İşlemler</span></th>@endif</tr></thead>
                    <tbody>@foreach($careData['rows'] as $row)
                        @php $next = implode(' / ', array_filter([$row->next_km ? $number($row->next_km) . ' km' : null, $row->next_date?->format('d.m.Y')])); @endphp
                        <tr>
                            <td class="d-name"><div class="d-open"><img src="{{ asset('assets/emoji/' . VehicleCare::icon($row->kind) . '.webp') }}" alt=""><span><strong>{{ $row->title ?: $row->kind_name }}</strong><small>{{ implode(' · ', array_filter([$row->kind_name, $row->description])) }}</small></span></div></td>
                            <td data-th="Tarih">{{ $row->service_date?->format('d.m.Y') ?? 'Tarihsiz' }}</td>
                            <td class="is-num" data-th="Km">{{ $row->km ? $number($row->km) . ' km' : 'Girilmemiş' }}</td>
                            <td data-th="Servis">{{ $row->service_name ?: '–' }}</td>
                            <td class="is-num" data-th="Sonraki bakım">@if($next)<span class="{{ $row->is_late ? 'f-low' : 'v-tag' }}">{{ $next }}</span>@else–@endif</td>
                            <td class="is-num f-cost" data-th="Tutar">{{ $number($row->amount, 2) }} ₺</td>
                            @if($canEditCare)<td class="d-acts"><div class="v-actions"><a class="v-btn is-small is-icon" href="{{ route('maintenances.edit', ['maintenance' => $row->id, 'back' => 'vehicle']) }}" title="Düzenle" aria-label="{{ $row->service_date?->format('d.m.Y') }} {{ $row->title }} kaydını düzenle"><x-ico name="edit" /></a></div></td>@endif
                        </tr>
                    @endforeach</tbody>
                </table>
            </div>
        @endif
    </section>

    @if($user->hasPermission('maintenances.create'))
        <div class="sheet" x-show="importOpen" x-cloak x-transition.opacity @click.self="importOpen = false" @keydown.escape.window="importOpen = false" role="dialog" aria-modal="true" aria-label="Toplu bakım ekle">
            <div class="sheet-card">
                <div class="sheet-head"><h2>Excel'den bakım ekle</h2><button type="button" class="ibtn" @click="importOpen = false" aria-label="Kapat"><x-ico name="close" /></button></div>
                <div class="sheet-body">
                    <p class="v-sub">Şablonu indirip doldurun, sonra dosyayı yükleyin. Boş alanlar sorun olmaz.</p>
                    <form action="{{ route('maintenances.import') }}" method="POST" enctype="multipart/form-data" class="v-form">
                        @csrf
                        <a class="v-btn" href="{{ route('maintenances.import.template') }}"><x-ico name="down" />Şablonu indir</a>
                        <label class="v-field is-full"><span>Excel dosyası</span><input type="file" name="excel_file" required accept=".xlsx,.xls,.csv"></label>
                        <button class="v-btn is-main">Yükle</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
