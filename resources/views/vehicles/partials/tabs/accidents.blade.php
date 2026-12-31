@php
    [$canAddRecord, $canEditRecord, $canDeleteRecord] = [$user->hasPermission('maintenances.create'), $user->hasPermission('maintenances.edit'), $user->hasPermission('maintenances.delete')];
    $blank = ['kind' => 'Kaza', 'status' => 'Açık', 'fault' => '', 'driver_id' => $driver?->id ?? '', 'happened_at' => now()->toDateString()];
    $old = old('happened_at') !== null ? collect(old())->except(['_token', '_method', 'file'])->all() : null;
    $r = $sectionData;
    $share = $r['cost'] > 0 ? 100 * $r['insurance'] / $r['cost'] : 0;
@endphp
<div class="v" x-data="{ edit: @js($old) }">
    @if($r['all_count'])
    <section class="v-card f-sum" aria-label="Hasar özeti">
        <div class="f-hero">
            <span><img src="{{ asset('assets/emoji/automobile.webp') }}" alt="">{{ $r['open'] ? 'Kapanmamış hasar' : 'Hasar dosyası' }}</span>
            <strong>{{ $r['open'] ?: 'Hepsi kapandı' }}@if($r['open']) <small>dosya</small>@endif</strong>
            <p>Bugüne kadar<b>{{ $r['all_count'] }} hasar</b></p>
            <p>Kusur bizde<b>{{ $r['ours'] }}</b></p>
        </div>
        @if($canSeeMoney)
            {{-- Masrafı kim ödedi: tek çubuk, iki pay --}}
            <div class="h-pay">
                <h3>Masrafı kim ödedi?</h3>
                @if($r['cost'] > 0)
                    <div class="h-bar" role="img" aria-label="Sigorta {{ $number($r['insurance']) }} lira, firma {{ $number($r['own']) }} lira ödedi">@if($share > 0)<i style="flex-grow:{{ round($share, 2) }}"></i>@endif @if($share < 100)<i class="is-own" style="flex-grow:{{ round(100 - $share, 2) }}"></i>@endif</div>
                    <dl><div><dt>Sigorta ödedi</dt><dd>{{ $number($r['insurance']) }} ₺</dd></div><div class="is-own"><dt>Firmaya kaldı</dt><dd>{{ $number($r['own']) }} ₺</dd></div><div class="is-all"><dt>Toplam masraf</dt><dd>{{ $number($r['cost']) }} ₺</dd></div></dl>
                @else
                    <p class="v-sub">Masraf girilince sigortanın ve firmanın payı burada görünür.</p>
                @endif
            </div>
        @endif
    </section>
    @endif

    <section class="v-card is-flush">
        @component('vehicles.partials.section-list', ['vehicle' => $vehicle, 'section' => 'accidents', 'title' => 'Hasar ve kaza', 'words' => 'Yer, şoför veya açıklama', 'r' => $r])
            @if($canAddRecord)<button type="button" class="v-btn is-small is-main" @click="edit = @js($blank)"><x-ico name="plus" />Hasar ekle</button>@endif
        @endcomponent
        @if($r['rows']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt=""><strong>{{ $r['all_count'] ? 'Kayıt bulunamadı' : 'Hasar kaydı yok' }}</strong>{{ $r['all_count'] ? 'Aradığınız bilgilere uyan kayıt yok.' : 'Kaza veya hasar olursa tutanağıyla birlikte buraya ekleyin.' }}</div>
        @else
            <div class="d-wrap"><table class="v-table d-table g-table" data-table-raw>
                <thead><tr><th class="d-name">Hasar</th><th>Tarih</th><th>Şoför</th><th>Durum</th><th class="is-num">Masraf</th><th><span class="sr-only">İşlemler</span></th></tr></thead>
                <tbody>@foreach($r['rows'] as $row)
                    @php $isPhoto = $row->file_path && preg_match('/\.(jpe?g|png|webp)$/i', $row->file_path); @endphp
                    <tr>
                        <td class="d-name"><div class="d-open"><img @if($isPhoto) class="h-photo" src="{{ $file($row->file_path) }}" loading="lazy" @else src="{{ asset('assets/emoji/automobile.webp') }}" @endif alt=""><span><strong>{{ $row->kind }}{{ $row->location ? " · {$row->location}" : '' }}</strong>@if($row->description)<small>{{ $row->description }}</small>@endif</span></div></td>
                        <td data-th="Tarih">{{ $row->happened_at->format('d.m.Y') }}</td>
                        <td data-th="Şoför">{{ $row->driver?->full_name ?? '–' }}@if($row->fault)<small>Kusur: {{ $row->fault }}</small>@endif</td>
                        <td data-th="Durum"><span class="v-tag {{ ['Açık' => 'is-bad', 'Serviste' => 'is-warn', 'Kapandı' => 'is-ok'][$row->status] ?? '' }}">{{ $row->status }}</span></td>
                        <td class="is-num g-cost" data-th="Masraf">{{ $row->cost ? $number($row->cost) . ' ₺' : '–' }}@if($row->insurance_paid)<small>Sigorta {{ $number($row->insurance_paid) }} ₺</small>@endif</td>
                        <td class="d-acts"><div class="v-actions">
                            @if($row->file_path)<a class="v-btn is-small is-icon" href="{{ $file($row->file_path) }}" target="_blank" rel="noopener" title="Dosyayı aç" aria-label="{{ $row->happened_at->format('d.m.Y') }} hasarının dosyasını aç"><x-ico name="eye" /></a>@endif
                            @if($canEditRecord)<button type="button" class="v-btn is-small is-icon" @click="edit = @js(['id' => $row->id, 'happened_at' => $row->happened_at->toDateString(), 'driver_id' => $row->driver_id ?? '', 'fault' => $row->fault ?? ''] + $row->only(['kind', 'status', 'location', 'description', 'cost', 'insurance_paid']))" aria-label="Hasar kaydını düzenle"><x-ico name="edit" /></button>@endif
                        </div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

    @component('vehicles.partials.record-sheet', ['vehicle' => $vehicle, 'type' => 'accidents', 'label' => 'Hasar', 'canDelete' => $canDeleteRecord])
        <input type="hidden" name="id" :value="edit?.id">
        <label class="v-field"><span>Tarih</span><input type="date" name="happened_at" max="{{ now()->toDateString() }}" :value="edit?.happened_at" required></label>
        @foreach(['kind' => ['Tür', \App\Models\VehicleAccident::KINDS], 'status' => ['Durum', \App\Models\VehicleAccident::STATUSES], 'fault' => ['Kusur', ['' => 'Seçilmedi'] + \App\Models\VehicleAccident::FAULTS]] as $name => [$label, $options])
            <label class="v-field"><span>{{ $label }}</span><select name="{{ $name }}" :value="edit?.{{ $name }}">@foreach($options as $value => $option)<option value="{{ $value === '' ? '' : $option }}">{{ $option }}</option>@endforeach</select></label>
        @endforeach
        <label class="v-field"><span>Şoför</span><select name="driver_id" :value="edit?.driver_id"><option value="">Seçilmedi</option>@foreach($accidentDrivers as $person)<option value="{{ $person->id }}">{{ $person->full_name }}</option>@endforeach</select></label>
        <label class="v-field"><span>Yer</span><input name="location" maxlength="255" :value="edit?.location"></label>
        <label class="v-field"><span>Masraf (₺)</span><input type="number" name="cost" min="0" step="0.01" :value="edit?.cost"></label>
        <label class="v-field"><span>Sigortanın ödediği (₺)</span><input type="number" name="insurance_paid" min="0" step="0.01" :value="edit?.insurance_paid"></label>
        <label class="v-field is-full"><span>Ne oldu?</span><textarea name="description" rows="3" maxlength="3000" :value="edit?.description"></textarea></label>
        <label class="v-field is-full"><span>Tutanak veya fotoğraf</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp"></label>
    @endcomponent
</div>
