@php
    [$canAddRecord, $canEditRecord, $canDeleteRecord] = [$user->hasPermission('maintenances.create'), $user->hasPermission('maintenances.edit'), $user->hasPermission('maintenances.delete')];
    $blank = ['kind' => 'Kaza', 'status' => 'Açık', 'fault' => '', 'driver_id' => $driver?->id ?? '', 'happened_at' => now()->toDateString()];
    $old = old('happened_at') !== null ? collect(old())->except(['_token', '_method', 'file'])->all() : null;
@endphp
<div class="v" x-data="{ edit: @js($old) }">
    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Hasar ve kaza</h3><p class="v-sub">{{ $accidents->count() }} kayıt{{ $canSeeMoney && $accidents->isNotEmpty() ? ', firmaya kalan ' . $number($accidents->sum(fn ($a) => max(0, $a->cost - $a->insurance_paid))) . ' ₺' : '' }}</p></div>
            @if($canAddRecord)<button type="button" class="v-btn is-main" @click="edit = @js($blank)"><x-ico name="plus" />Hasar ekle</button>@endif
        </div>
        @if($accidents->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt=""><strong>Hasar kaydı yok</strong>Kaza veya hasar olursa tutanağıyla birlikte buraya ekleyin.</div>
        @else
            <ul class="v-rows">
                @foreach($accidents as $row)
                    <li>
                        <img src="{{ asset('assets/emoji/automobile.webp') }}" alt="">
                        <span class="v-grow"><strong>{{ $row->kind }} · {{ $row->happened_at->format('d.m.Y') }}</strong>
                            <small>{{ implode(' · ', array_filter([$row->driver?->full_name, $row->location, $row->fault ? 'Kusur: ' . $row->fault : null])) }}</small>
                            @if($row->description)<small>{{ $row->description }}</small>@endif
                            @if($row->cost)<small>Masraf {{ $number($row->cost) }} ₺{{ $row->insurance_paid ? ', sigorta ' . $number($row->insurance_paid) . ' ₺ ödedi' : '' }}</small>@endif
                            <span style="margin:8px 8px 0 0" class="v-tag {{ ['Açık' => 'is-bad', 'Serviste' => 'is-warn', 'Kapandı' => 'is-ok'][$row->status] ?? '' }}">{{ $row->status }}</span>
                            @if($row->file_path)<a class="v-link" href="{{ $file($row->file_path) }}" target="_blank" rel="noopener">Dosyayı aç</a>@endif
                        </span>
                        @if($canEditRecord)<button type="button" class="v-btn is-small is-icon" @click="edit = @js(['id' => $row->id, 'happened_at' => $row->happened_at->toDateString(), 'driver_id' => $row->driver_id ?? '', 'fault' => $row->fault ?? ''] + $row->only(['kind', 'status', 'location', 'description', 'cost', 'insurance_paid']))" aria-label="Hasar kaydını düzenle"><x-ico name="edit" /></button>@endif
                    </li>
                @endforeach
            </ul>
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
