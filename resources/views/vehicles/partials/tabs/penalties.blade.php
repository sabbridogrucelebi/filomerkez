@php $unpaid = $vehiclePenalties->where('payment_status', '!=', 'paid'); @endphp
<section class="v-card is-flush">
    <div class="v-head">
        <div><h3>Trafik cezaları</h3><p class="v-sub">{{ $unpaid->isEmpty() ? 'Ödenmemiş ceza yok' : $unpaid->count() . ' ödenmemiş, bugün ödenirse ' . $number($unpaid->sum('calculated_payable_amount'), 2) . ' ₺' }}</p></div>
        <div class="v-tools">
            @if($vehiclePenalties->isNotEmpty())
                <a class="v-btn" href="{{ route('traffic-penalties.export.excel', ['vehicle_id' => $vehicle->id]) }}">Excel</a>
                <a class="v-btn" href="{{ route('traffic-penalties.export.pdf', ['vehicle_id' => $vehicle->id]) }}">PDF</a>
            @endif
            @if($user->hasPermission('penalties.create'))<a class="v-btn is-main" href="{{ route('traffic-penalties.create', ['vehicle_id' => $vehicle->id]) }}"><x-ico name="plus" />Ceza ekle</a>@endif
        </div>
    </div>
    @if($vehiclePenalties->isEmpty())
        <div class="v-empty"><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt=""><strong>Ceza kaydı yok</strong></div>
    @else
        <ul class="v-rows">
            @foreach($vehiclePenalties as $row)
                @php $paid = $row->payment_status === 'paid'; $days = $row->remaining_days_for_discount; @endphp
                <li style="flex-wrap:wrap">
                    <img src="{{ asset('assets/emoji/police-car-light.webp') }}" alt="">
                    <span class="v-grow" style="flex-basis:190px"><strong>{{ $row->penalty_article ?: 'Ceza' }}{{ $row->penalty_no ? " · {$row->penalty_no}" : '' }}</strong>
                        <small>{{ implode(' · ', array_filter([$row->penalty_date?->format('d.m.Y') . ($row->penalty_time ? ' ' . substr($row->penalty_time, 0, 5) : ''), $row->penalty_location, $row->driver_name])) }}</small>
                        @if($paid)<small>{{ $row->payment_date?->format('d.m.Y') }} tarihinde {{ $row->is_discount_eligible ? 'indirimli' : 'indirimsiz' }} ödendi</small>
                        @elseif($days > 0)<small>İndirim için {{ $days }} gün var</small>@endif
                    </span>
                    <span class="v-tag {{ $paid ? 'is-ok' : 'is-bad' }}">{{ $paid ? 'Ödendi' : 'Ödenmedi' }}</span>
                    <span class="v-amount">{{ $number($paid ? $row->paid_amount : $row->calculated_payable_amount, 2) }} ₺</span>
                    @if($row->traffic_penalty_document || $row->payment_receipt)
                        <span class="v-tools">
                            @if($row->traffic_penalty_document)<a class="v-btn is-small" href="{{ $file($row->traffic_penalty_document) }}" target="_blank" rel="noopener">Tutanak</a>@endif
                            @if($row->payment_receipt)<a class="v-btn is-small" href="{{ $file($row->payment_receipt) }}" target="_blank" rel="noopener">Dekont</a>@endif
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
