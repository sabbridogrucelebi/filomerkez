{{-- Şoför seçme penceresi. Sayfanın x-data'sında "assign" ({ id, plate } | null) bulunmalı --}}
<div class="sheet" x-show="assign" x-cloak x-transition.opacity @click.self="assign = null" @keydown.escape.window="assign = null" role="dialog" aria-modal="true" aria-label="Şoför ata">
    <div class="sheet-card" x-data="{ find: '', keep: false, low: (t) => t.toLocaleLowerCase('tr') }">
        <div class="sheet-head">
            <h2>Şoför ata · <span x-text="assign?.plate"></span></h2>
            <button type="button" class="ibtn" @click="assign = null" aria-label="Kapat"><x-ico name="close" /></button>
        </div>
        <div class="sheet-body">
            <label class="v-search" style="display:block"><x-ico name="search" /><input type="search" x-model="find" placeholder="İsim, telefon veya plaka" aria-label="Personel ara"></label>
            <label class="v-switch">
                <span>Araçtaki şoför de kalsın<small>Kapalıyken önceki şoför araçtan ayrılır ve zimmet geçmişine yazılır.</small></span>
                <input type="checkbox" x-model="keep">
            </label>
            @forelse($availableDrivers as $d)
                <form method="POST" :action="`{{ url('/vehicles') }}/${assign?.id}/assign-driver`" x-show="low($el.dataset.find).includes(low(find.trim()))" data-find="{{ $d->full_name }} {{ $d->phone }} {{ $d->vehicle?->plate }}">
                    @csrf
                    <input type="hidden" name="driver_id" value="{{ $d->id }}">
                    <input type="hidden" name="keep_current" :value="keep ? 1 : 0">
                    <button class="v-pick">
                        <span class="v-face">{{ mb_substr($d->full_name ?: '?', 0, 1) }}</span>
                        <span class="v-grow"><strong>{{ $d->full_name }}</strong><small>{{ $d->phone ?: 'Telefon yok' }}</small></span>
                        @if($d->vehicle)<span class="v-tag is-warn">{{ $d->vehicle->plate }} aracında</span>@else<span class="v-tag is-ok">Boşta</span>@endif
                    </button>
                </form>
            @empty
                <div class="v-empty">Aktif personel yok.@if(auth()->user()->hasPermission('drivers.create'))<a class="v-link" href="{{ route('drivers.create') }}">Personel ekle</a>@endif</div>
            @endforelse
        </div>
    </div>
</div>
