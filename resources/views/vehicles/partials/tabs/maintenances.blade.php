<div class="v" x-data="{ importOpen: false }">
    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Bakım kayıtları</h3><p class="v-sub">{{ $vehicleMaintenances->count() }} kayıt{{ $canSeeMoney ? ', toplam ' . $number($vehicleMaintenances->sum('amount')) . ' ₺' : '' }}</p></div>
            <div class="v-tools">
                @if($vehicleMaintenances->isNotEmpty())
                    <a class="v-btn" href="{{ route('maintenances.export.excel', ['vehicle_id' => $vehicle->id]) }}">Excel</a>
                    <a class="v-btn" href="{{ route('maintenances.export.pdf', ['vehicle_id' => $vehicle->id]) }}">PDF</a>
                @endif
                @if($user->hasPermission('maintenances.create'))
                    <button type="button" class="v-btn is-icon" @click="importOpen = true" title="Excel'den toplu ekle" aria-label="Excel'den toplu ekle"><x-ico name="up" /></button>
                    <a class="v-btn is-main" href="{{ route('maintenances.create', ['vehicle_id' => $vehicle->id]) }}"><x-ico name="plus" />Bakım ekle</a>
                @endif
            </div>
        </div>
        @if($vehicleMaintenances->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/hammer-and-wrench.webp') }}" alt=""><strong>Bakım kaydı yok</strong>Yapılan bakımları ekledikçe geçmişi burada görünür.</div>
        @else
            <ul class="v-rows">
                @foreach($vehicleMaintenances as $row)
                    @php $next = array_filter([$row->next_service_date?->format('d.m.Y'), $row->next_service_km ? $number($row->next_service_km) . ' km' : null]); @endphp
                    <li>
                        <img src="{{ asset('assets/emoji/' . (str_contains(\App\Services\GlobalSearch::plain($row->maintenance_type . $row->title), 'yag') ? 'oil-drum-3d' : 'hammer-and-wrench') . '.webp') }}" alt="">
                        <span class="v-grow"><strong>{{ $row->title ?: ($row->maintenance_type ?: 'Bakım') }}</strong>
                            <small>{{ implode(' · ', array_filter([$row->service_date?->format('d.m.Y'), $row->km ? $number($row->km) . ' km' : null, $row->service_name])) }}</small>
                            @if($row->description)<small>{{ $row->description }}</small>@endif
                            @if($next)<small>Sonraki bakım: {{ implode(' veya ', $next) }}</small>@endif
                        </span>
                        <span class="v-amount">{{ $number($row->amount, 2) }} ₺</span>
                    </li>
                @endforeach
            </ul>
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
