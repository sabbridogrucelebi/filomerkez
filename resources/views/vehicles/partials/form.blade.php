{{-- Araç ekleme ve düzenleme aynı formu kullanır --}}
@php
    $v = fn ($name) => old($name, $vehicle->$name instanceof \Carbon\CarbonInterface ? $vehicle->$name->format('Y-m-d') : $vehicle->$name);
    $sections = [
        ['Kimlik', 'Listede ve raporlarda görünen bilgiler', [
            ['plate', 'Plaka', 'text', '42 C 0149'], ['brand', 'Marka', 'text', 'Mercedes'], ['model', 'Model', 'text', 'Sprinter'],
            ['vehicle_type', 'Araç tipi', ['Minibüs', 'Midibüs', 'Otobüs', 'Binek Araç', 'Panelvan', 'Kamyonet', 'Diğer']],
            ['vehicle_package', 'Kullanım şekli', ['Hususi', 'Yolcu Nakli', 'Okul Taşıtı']],
            ['model_year', 'Model yılı', 'number', '2021'], ['seat_count', 'Koltuk sayısı', 'number', '16'],
            ['current_km', 'Güncel km', 'number', '125000', 'Yakıt veya bakımda daha yüksek km varsa o gösterilir.'],
            ['color', 'Renk', ['Beyaz', 'Siyah', 'Diğer']], ['other_color', 'Renk adı', 'text', 'Gri'],
        ]],
        ['Süreler', 'Belge yüklediğinizde bitiş tarihi belgeden okunur; burası belgesi olmayanlar içindir', [
            ['inspection_date', 'Muayene bitişi', 'date'], ['exhaust_date', 'Egzoz bitişi', 'date'], ['insurance_end_date', 'Sigorta bitişi', 'date'], ['kasko_end_date', 'Kasko bitişi', 'date'],
        ]],
        ['Ruhsat ve teknik', 'Muayene randevusu ve resmi işlemler için', [
            ['license_serial_no', 'Ruhsat seri no', 'text'], ['license_owner', 'Ruhsat sahibi', 'text'], ['owner_tax_or_tc_no', 'Vergi / T.C. no', 'text'], ['registration_date', 'Tescil tarihi', 'date'],
            ['engine_no', 'Motor no', 'text'], ['chassis_no', 'Şasi no', 'text'],
            ['fuel_type', 'Yakıt', ['Dizel', 'Benzin', 'LPG', 'Benzin + LPG', 'Elektrik']], ['gear_type', 'Vites', ['Manuel', 'Otomatik', 'Yarı Otomatik']],
        ]],
    ];
@endphp
<form action="{{ $vehicle->exists ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" method="POST" class="v" x-data="{ color: @js($v('color') ?? '') }">
    @csrf
    @if($vehicle->exists) @method('PUT') @endif
    @include('vehicles.partials.flash')

    @foreach($sections as [$title, $hint, $fields])
        <section class="v-card">
            <div class="v-head"><div><h3>{{ $title }}</h3><p class="v-sub">{{ $hint }}</p></div></div>
            <div class="v-form">
                @foreach($fields as $field)
                    @php [$name, $label, $kind] = $field; $value = $v($name); @endphp
                    <label @class(['v-field', 'is-full' => $name === 'plate']) @if($name === 'other_color') x-show="color === 'Diğer'" x-cloak @endif>
                        <span>{{ $label }}{{ $name === 'plate' ? ' *' : '' }}</span>
                        @if(is_array($kind))
                            <select name="{{ $name }}" @if($name === 'color') x-model="color" @endif>
                                <option value="">Seçin</option>
                                {{-- Listede olmayan eski değer kaydederken kaybolmasın --}}
                                @foreach(array_unique(array_filter([...$kind, $value])) as $option)<option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>@endforeach
                            </select>
                        @else
                            <input type="{{ $kind }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $field[3] ?? '' }}" @if($kind === 'number') inputmode="numeric" min="0" @endif @if($name === 'plate') required maxlength="20" autocapitalize="characters" autocomplete="off" onchange="const p = this.value.toLocaleUpperCase('en').replace(/İ/g, 'I').replace(/[^A-Z0-9]/g, '').match(/^(\d{2})([A-Z]{1,3})(\d{2,5})$/); if (p) this.value = p.slice(1).join(' ')" @endif>
                        @endif
                        @error($name)<small class="is-bad">{{ $message }}</small>@else @isset($field[4])<small>{{ $field[4] }}</small>@endisset @enderror
                    </label>
                @endforeach
            </div>
        </section>
    @endforeach

    <section class="v-card">
        <div class="v-form is-single">
            <label class="v-field is-full"><span>Not</span><textarea name="notes" rows="3" placeholder="Araçla ilgili hatırlatmalar">{{ $v('notes') }}</textarea></label>
            <label class="v-switch is-full" style="grid-column:1/-1"><span>Araç aktif<small>Pasif araçlar uyarılarda ve seçim listelerinde çıkmaz.</small></span>
                <input type="checkbox" name="is_active" value="1" @checked(session()->hasOldInput() ? old('is_active') : ($vehicle->is_active ?? true))></label>
        </div>
    </section>

    <div class="v-end">
        <a class="v-btn" href="{{ $vehicle->exists ? route('vehicles.show', $vehicle) : route('vehicles.index') }}">Vazgeç</a>
        <button class="v-btn is-main">{{ $vehicle->exists ? 'Değişiklikleri kaydet' : 'Aracı ekle' }}</button>
    </div>
</form>
