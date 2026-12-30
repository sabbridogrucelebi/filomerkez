@extends('layouts.app')

@section('title', 'Geri Dönüşüm')
@section('subtitle', 'Silinen kayıtlar')

@section('content')
@php
    $type = $filters['type'] ?? null;
    $url = fn ($type) => route('trash.index', array_filter(['type' => $type, 'search' => $filters['search'] ?? null]));
@endphp
<div class="v" x-data="{
    open: false, html: '',
    async show(url) {
        this.open = true; this.html = '<p class=&quot;v-sub&quot;>Açılıyor…</p>';
        try {
            const r = await fetch(url, { headers: { 'X-Requested-With': 'fetch' } });
            if (! r.ok) throw 0;
            this.html = await r.text();
        } catch (e) { this.html = '<p class=&quot;v-flash is-bad&quot;>Kayıt açılamadı. Sayfayı yenileyip tekrar deneyin.</p>'; }
    },
}">
    @include('vehicles.partials.flash')

    <div class="v-bar">
        <form method="GET" action="{{ route('trash.index') }}" class="v-search" role="search">
            <x-ico name="search" />
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Plaka, ad veya tarih" aria-label="Silinenlerde ara" enterkeyhint="search">
            @if($type)<input type="hidden" name="type" value="{{ $type }}">@endif
        </form>
    </div>
    @if($types->count() > 1 || $type)
        <nav class="v-chips" aria-label="Kayıt türü">
            <a href="{{ $url(null) }}" @if(!$type) aria-current="true" @endif>Tümü <b>{{ $types->sum('count') }}</b></a>
            @foreach($types as $row)<a href="{{ $url($row['key']) }}" @if($type === $row['key']) aria-current="true" @endif>{{ $row['label'] }} <b>{{ $row['count'] }}</b></a>@endforeach
        </nav>
    @endif

    <section class="v-card is-flush">
        @if($items->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/wastebasket.webp') }}" alt=""><strong>{{ $type || !empty($filters['search']) ? 'Eşleşen kayıt yok' : 'Kutu boş' }}</strong>Sildiğiniz araç, personel, belge ve diğer kayıtlar burada birikir.</div>
        @else
            <div class="v-rows">
                @foreach($items as $item)
                    <button type="button" class="v-line" @click="show(@js(route('trash.show', $item->id)))">
                        <img src="{{ asset('assets/emoji/' . $item->type()['icon'] . '.webp') }}" alt="" loading="lazy">
                        <span class="v-grow"><strong>{{ $item->title }}</strong><small>{{ $item->type()['label'] }} · {{ $item->created_at->format('d.m.Y H:i') }}{{ $item->deletedBy ? ' · ' . $item->deletedBy->name : '' }}</small></span>
                        <x-ico name="right" />
                    </button>
                @endforeach
            </div>
        @endif
    </section>
    {{ $items->links() }}

    <div class="sheet" x-show="open" x-cloak x-transition.opacity @click.self="open = false" @keydown.escape.window="open = false" role="dialog" aria-modal="true" aria-label="Silinen kayıt">
        <div class="sheet-card">
            <div class="sheet-head"><h2>Silinen kayıt</h2><button type="button" class="ibtn" @click="open = false" aria-label="Kapat"><x-ico name="close" /></button></div>
            <div class="sheet-body" x-html="html"></div>
        </div>
    </div>
</div>
@endsection
