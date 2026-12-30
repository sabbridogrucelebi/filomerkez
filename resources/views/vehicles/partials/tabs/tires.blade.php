@php
    [$canAddRecord, $canEditRecord, $canDeleteRecord] = [$user->hasPermission('maintenances.create'), $user->hasPermission('maintenances.edit'), $user->hasPermission('maintenances.delete')];
    $blank = ['season' => 'Yaz', 'position' => 'Hepsi', 'quantity' => 4, 'installed_at' => now()->toDateString(), 'installed_km' => $currentKm ?: null];
    $old = old('season') !== null ? collect(old())->except(['_token', '_method'])->all() : null;
@endphp
<div class="v" x-data="{ edit: @js($old) }">
    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Lastikler</h3><p class="v-sub">{{ $currentKm ? 'Araç şu an ' . $number($currentKm) . ' km' : 'Araç km bilgisi girilmemiş' }}</p></div>
            @if($canAddRecord)<button type="button" class="v-btn is-main" @click="edit = @js($blank)"><x-ico name="plus" />Lastik ekle</button>@endif
        </div>
        @if($tires->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/lastik.webp') }}" alt=""><strong>Lastik kaydı yok</strong>Takılan lastikleri ekleyin, kaç km kaldığını buradan izleyin.</div>
        @else
            <ul class="v-rows">
                @foreach($tires as $tire)
                    @php $rest = $tire->remainingKm($currentKm); @endphp
                    <li>
                        <img src="{{ asset('assets/emoji/lastik.webp') }}" alt="">
                        <span class="v-grow"><strong>{{ $tire->season }} · {{ $tire->position }} · {{ $tire->quantity }} adet</strong>
                            <small>{{ implode(' · ', array_filter([$tire->brand, $tire->size, $tire->price ? $number($tire->price) . ' ₺' : null])) ?: 'Marka girilmemiş' }}</small>
                            <small>{{ $tire->installed_at->format('d.m.Y') }}{{ $tire->installed_km ? ', ' . $number($tire->installed_km) . ' km' : '' }}{{ $tire->removed_at ? ' – ' . $tire->removed_at->format('d.m.Y') . ($tire->removed_km ? ', ' . $number($tire->removed_km) . ' km' : '') : '' }}</small>
                            @if($tire->notes)<small>{{ $tire->notes }}</small>@endif
                            <span style="margin-top:8px" class="v-tag {{ $tire->removed_at ? '' : ($rest === null ? 'is-ok' : ($rest <= 0 ? 'is-bad' : ($rest < 5000 ? 'is-warn' : 'is-ok'))) }}">{{ $tire->removed_at ? 'Söküldü' : ($rest === null ? 'Takılı' : ($rest <= 0 ? $number(-$rest) . ' km geçti' : $number($rest) . ' km kaldı')) }}</span>
                            @if($rest !== null)<span class="v-meter {{ $rest <= 0 ? 'is-bad' : ($rest < 5000 ? 'is-warn' : '') }}" style="display:block"><i style="width:{{ min(100, max(3, 100 * $rest / $tire->lifetime_km)) }}%"></i></span>@endif
                        </span>
                        @if($canEditRecord)<button type="button" class="v-btn is-small is-icon" @click="edit = @js(['id' => $tire->id, 'installed_at' => $tire->installed_at->toDateString(), 'removed_at' => $tire->removed_at?->toDateString()] + $tire->only(['season', 'position', 'quantity', 'brand', 'size', 'installed_km', 'lifetime_km', 'removed_km', 'price', 'notes']))" aria-label="Lastik kaydını düzenle"><x-ico name="edit" /></button>@endif
                    </li>
                @endforeach
            </ul>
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
