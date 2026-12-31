@php
    [$canAddRecord, $canEditRecord, $canDeleteRecord] = [$user->hasPermission('maintenances.create'), $user->hasPermission('maintenances.edit'), $user->hasPermission('maintenances.delete')];
    $blank = ['season' => 'Yaz', 'position' => 'Hepsi', 'quantity' => 4, 'installed_at' => now()->toDateString(), 'installed_km' => $currentKm ?: null];
    $old = old('season') !== null ? collect(old())->except(['_token', '_method'])->all() : null;
    $r = $sectionData;
@endphp
<div class="v" x-data="{ edit: @js($old) }">
    @if($r['all_count'])
    <section class="v-card t-sum" aria-label="Takılı lastikler">
        {{-- Araca üstten bakış: tekerlek rengi o dingildeki lastiğin durumudur --}}
        <svg class="t-car" viewBox="0 0 300 130" role="img" aria-label="Ön lastikler: {{ $r['axles']['Ön']->state ?? 'kayıt yok' }}. Arka lastikler: {{ $r['axles']['Arka']->state ?? 'kayıt yok' }}.">
            @foreach(['Ön' => 52, 'Arka' => 212] as $side => $x)@foreach([4, 110] as $y)<rect class="t-wheel {{ $r['axles'][$side]->tone ?? 'is-none' }}" x="{{ $x }}" y="{{ $y }}" width="40" height="16" rx="6"/>@endforeach @endforeach
            <rect class="t-body" x="8" y="14" width="284" height="102" rx="24"/><path class="t-glass" d="M30 28Q20 65 30 102L46 96Q39 65 46 34Z"/><path class="t-line" d="M62 28H270M62 102H270"/>
            @foreach([92, 132, 172, 212] as $x)<rect class="t-seat" x="{{ $x }}" y="38" width="20" height="17" rx="5"/><rect class="t-seat" x="{{ $x }}" y="75" width="20" height="17" rx="5"/>@endforeach
        </svg>
        <div class="t-axles">
            @foreach($r['axles'] as $side => $tire)
                <div class="t-axle {{ $tire->tone ?? '' }}">
                    <span>{{ $side }} lastikler</span>
                    @if($tire)
                        <strong class="{{ $tire->tone === 'is-bad' ? 'f-low' : '' }}">{{ $tire->state }}</strong>
                        @if($tire->rest !== null)<i class="t-life"><b style="width:{{ max(2, min(100, 100 * $tire->rest / $tire->lifetime_km)) }}%"></b></i>@endif
                        <small>{{ implode(' · ', array_filter([$tire->season, $tire->brand, $tire->size])) }}</small>
                        <small>{{ $tire->installed_at->format('d.m.Y') }} takıldı{{ $tire->rest === null ? ', ömür girilmemiş' : '' }}</small>
                    @else
                        <strong class="is-none">Kayıt yok</strong><small>Takılan lastiği ekleyin</small>
                    @endif
                </div>
            @endforeach
        </div>
        <dl class="f-facts is-auto">
            <div><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><div><dt>{{ now()->year }} lastik gideri</dt><dd>{{ $number($r['this_year']) }} ₺</dd></div></div>
            <div><img src="{{ asset('assets/emoji/money-bag.webp') }}" alt=""><div><dt>Bugüne kadar</dt><dd>{{ $number($r['all_time']) }} ₺</dd></div></div>
            <div><img src="{{ asset('assets/emoji/lastik.webp') }}" alt=""><div><dt>Yedek lastik</dt><dd>{{ $r['spare'] ? ($r['spare']->brand ?: 'Var') : 'Girilmemiş' }}</dd></div></div>
        </dl>
    </section>
    @endif

    <section class="v-card is-flush">
        @component('vehicles.partials.section-list', ['vehicle' => $vehicle, 'section' => 'tires', 'title' => 'Lastik kayıtları', 'words' => 'Marka, ebat veya not', 'r' => $r])
            @if($canAddRecord)<button type="button" class="v-btn is-small is-main" @click="edit = @js($blank)"><x-ico name="plus" />Lastik ekle</button>@endif
        @endcomponent
        @if($r['rows']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/lastik.webp') }}" alt=""><strong>{{ $r['all_count'] ? 'Kayıt bulunamadı' : 'Lastik kaydı yok' }}</strong>{{ $r['all_count'] ? 'Aradığınız bilgilere uyan kayıt yok.' : 'Takılan lastikleri ekleyin, kaç km kaldığını buradan izleyin.' }}</div>
        @else
            <div class="d-wrap"><table class="v-table d-table g-table" data-table-raw>
                <thead><tr><th class="d-name">Lastik</th><th>Takıldı</th><th>Söküldü</th><th class="is-num">Durum</th><th class="is-num">Tutar</th>@if($canEditRecord)<th><span class="sr-only">İşlemler</span></th>@endif</tr></thead>
                <tbody>@foreach($r['rows'] as $tire)
                    <tr>
                        <td class="d-name"><div class="d-open"><img src="{{ asset('assets/emoji/lastik.webp') }}" alt=""><span><strong>{{ $tire->season }} · {{ $tire->position }} · {{ $tire->quantity }} adet</strong><small>{{ implode(' · ', array_filter([$tire->brand, $tire->size, $tire->notes])) ?: 'Marka girilmemiş' }}</small></span></div></td>
                        <td data-th="Takıldı">{{ $tire->installed_at->format('d.m.Y') }}@if($tire->installed_km)<small>{{ $number($tire->installed_km) }} km</small>@endif</td>
                        <td data-th="Söküldü">{{ $tire->removed_at?->format('d.m.Y') ?? '–' }}@if($tire->removed_km)<small>{{ $number($tire->removed_km) }} km</small>@endif</td>
                        <td class="is-num" data-th="Durum"><span class="{{ $tire->tone === 'is-bad' ? 'f-low' : "v-tag {$tire->tone}" }}">{{ $tire->state }}</span></td>
                        <td class="is-num g-cost" data-th="Tutar">{{ $tire->price ? $number($tire->price, 2) . ' ₺' : '–' }}</td>
                        @if($canEditRecord)<td class="d-acts"><div class="v-actions"><button type="button" class="v-btn is-small is-icon" @click="edit = @js(['id' => $tire->id, 'installed_at' => $tire->installed_at->toDateString(), 'removed_at' => $tire->removed_at?->toDateString()] + $tire->only(['season', 'position', 'quantity', 'brand', 'size', 'installed_km', 'lifetime_km', 'removed_km', 'price', 'notes']))" aria-label="Lastik kaydını düzenle"><x-ico name="edit" /></button></div></td>@endif
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>

    @component('vehicles.partials.record-sheet', ['vehicle' => $vehicle, 'type' => 'tires', 'label' => 'Lastik', 'canDelete' => $canDeleteRecord])
        <input type="hidden" name="id" :value="edit?.id">
        <label class="v-field"><span>Mevsim</span><select name="season" :value="edit?.season" required>@foreach(\App\Models\VehicleTire::SEASONS as $option)<option>{{ $option }}</option>@endforeach</select></label>
        <label class="v-field"><span>Yer</span><select name="position" :value="edit?.position" required>@foreach(\App\Models\VehicleTire::POSITIONS as $option)<option>{{ $option }}</option>@endforeach</select></label>
        @foreach([
            ['quantity', 'Adet', 'number', 'min=1 max=20 required'], ['brand', 'Marka', 'text', 'maxlength=100'], ['size', 'Ebat', 'text', 'maxlength=50 placeholder=205/75R16'], ['price', 'Toplam tutar (₺)', 'number', 'min=0 step=0.01'],
            ['installed_at', 'Takılma tarihi', 'date', 'required'], ['installed_km', 'Takıldığı km', 'number', 'min=0'], ['lifetime_km', 'Beklenen ömür (km)', 'number', 'min=0 placeholder=50000'],
            ['removed_at', 'Sökülme tarihi', 'date', ''], ['removed_km', 'Söküldüğü km', 'number', 'min=0'],
        ] as [$name, $label, $kind, $attributes])
            <label class="v-field"><span>{{ $label }}</span><input type="{{ $kind }}" name="{{ $name }}" :value="edit?.{{ $name }}" {{ $attributes }}></label>
        @endforeach
        <label class="v-field is-full"><span>Not</span><textarea name="notes" rows="2" maxlength="2000" :value="edit?.notes"></textarea></label>
    @endcomponent
</div>
