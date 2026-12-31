@php
    $r = $sectionData;
    $canEditPenalty = $user->hasPermission('penalties.edit');
    $saving = $r['pay_late'] - $r['pay_now'];
@endphp
<div class="v">
    @if($r['all_count'])
    <section class="v-card f-sum" aria-label="Ceza özeti">
        <div class="f-hero">
            @if($r['unpaid_count'])
                <span><img src="{{ asset('assets/emoji/police-car-light.webp') }}" alt="">Bugün ödenirse</span>
                <strong>{{ $number($r['pay_now']) }} <small>₺</small></strong>
                <p>Ödenmemiş ceza<b>{{ $r['unpaid_count'] }}</b></p>
                @if($saving > 0)<p>İndirimle kazanç<b>{{ $number($saving) }} ₺</b></p>@endif
            @else
                <span><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt="">Borç durumu</span>
                <strong>Temiz</strong><p>Ödenmemiş ceza yok</p>
            @endif
        </div>
        {{-- İndirimin son günü: takvim yaprağı --}}
        <div class="p-days">
            <h3>İndirimin son günü</h3>
            @forelse($r['deadlines'] as $row)
                <div class="p-day {{ $row->days <= 5 ? 'is-near' : '' }}">
                    <time datetime="{{ $row->discount_deadline->toDateString() }}"><small>{{ \Illuminate\Support\Str::ucfirst($row->discount_deadline->locale('tr')->translatedFormat('F')) }}</small><b>{{ $row->discount_deadline->day }}</b></time>
                    <span><strong class="{{ $row->days <= 5 ? 'f-low' : '' }}">{{ $row->days }} gün kaldı</strong><small>{{ $number($row->pay, 2) }} ₺, sonra {{ $number($row->penalty_amount, 2) }} ₺</small><small>{{ $row->penalty_article }}</small></span>
                </div>
            @empty
                <p class="v-sub">{{ $r['unpaid_count'] ? 'Ödenmemiş cezaların indirim süresi dolmuş.' : 'İndirim süresi izlenecek ceza yok.' }}</p>
            @endforelse
        </div>
        <dl class="f-facts is-auto">
            <div><img src="{{ asset('assets/emoji/calendar.webp') }}" alt=""><div><dt>{{ now()->year }} yılında</dt><dd>{{ $r['this_year'] }} ceza</dd></div></div>
            <div><img src="{{ asset('assets/emoji/receipt.webp') }}" alt=""><div><dt>Bugüne kadar ödenen</dt><dd>{{ $number($r['paid_total']) }} ₺</dd></div></div>
        </dl>
    </section>
    @endif

    <section class="v-card is-flush">
        @component('vehicles.partials.section-list', ['vehicle' => $vehicle, 'section' => 'penalties', 'title' => 'Trafik cezaları', 'words' => 'Ceza no, madde, yer veya şoför', 'r' => $r])
            @if($user->hasPermission('penalties.create'))<a class="v-btn is-small is-main" href="{{ route('traffic-penalties.create', ['vehicle_id' => $vehicle->id, 'back' => 'vehicle']) }}"><x-ico name="plus" />Ceza ekle</a>@endif
        @endcomponent
        @if($r['rows']->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt=""><strong>{{ $r['all_count'] ? 'Kayıt bulunamadı' : 'Ceza kaydı yok' }}</strong>{{ $r['all_count'] ? 'Aradığınız bilgilere uyan kayıt yok.' : 'Bu araca yazılan cezalar burada görünür.' }}</div>
        @else
            <div class="d-wrap"><table class="v-table d-table g-table" data-table-raw>
                <thead><tr><th class="d-name">Ceza</th><th>Tarih</th><th>Şoför</th><th>Durum</th><th class="is-num">Tutar</th><th><span class="sr-only">İşlemler</span></th></tr></thead>
                <tbody>@foreach($r['rows'] as $row)
                    <tr>
                        <td class="d-name"><div class="d-open"><img src="{{ asset('assets/emoji/police-car-light.webp') }}" alt=""><span><strong>{{ $row->penalty_article ?: 'Ceza' }}</strong><small>{{ implode(' · ', array_filter([$row->penalty_no, $row->penalty_location])) }}</small></span></div></td>
                        <td data-th="Tarih">{{ $row->penalty_date?->format('d.m.Y') ?? '–' }}@if($row->penalty_time)<small>{{ substr($row->penalty_time, 0, 5) }}</small>@endif</td>
                        <td data-th="Şoför">{{ $row->driver_name ?: '–' }}</td>
                        <td data-th="Durum"><span class="v-tag {{ $row->paid ? 'is-ok' : 'is-bad' }}">{{ $row->paid ? 'Ödendi' : 'Ödenmedi' }}</span><small>{{ $row->paid ? $row->payment_date?->format('d.m.Y') : ($row->days > 0 ? "İndirime {$row->days} gün" : 'İndirim bitti') }}</small></td>
                        <td class="is-num g-cost" data-th="Tutar">{{ $number($row->pay, 2) }} ₺@if((float) $row->penalty_amount !== $row->pay)<small>İndirimsiz {{ $number($row->penalty_amount, 2) }} ₺</small>@endif</td>
                        <td class="d-acts"><div class="v-actions">
                            @if($row->traffic_penalty_document)<a class="v-btn is-small is-icon" href="{{ $file($row->traffic_penalty_document) }}" target="_blank" rel="noopener" title="Tutanağı aç" aria-label="{{ $row->penalty_no }} tutanağını aç"><x-ico name="eye" /></a>@endif
                            @if($row->payment_receipt)<a class="v-btn is-small is-icon" href="{{ $file($row->payment_receipt) }}" target="_blank" rel="noopener" title="Dekontu aç" aria-label="{{ $row->penalty_no }} dekontunu aç"><x-ico name="check" /></a>@endif
                            @if($canEditPenalty)<a class="v-btn is-small is-icon" href="{{ route('traffic-penalties.edit', ['traffic_penalty' => $row->id, 'back' => 'vehicle']) }}" title="Düzenle" aria-label="{{ $row->penalty_no }} cezasını düzenle"><x-ico name="edit" /></a>@endif
                        </div></td>
                    </tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </section>
</div>
