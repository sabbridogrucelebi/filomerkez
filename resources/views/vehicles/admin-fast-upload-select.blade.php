@extends('layouts.app')
@section('title', 'Hızlı fotoğraf yükleme')
@section('subtitle', 'Aracı seçin, telefonla çekip yükleyin')
@section('content')
<div class="v" x-data="{ find: '', low: (t) => t.toLocaleLowerCase('tr').replace(/\s+/g, '') }">
    <label class="v-search" style="display:block"><x-ico name="search" /><input type="search" x-model="find" placeholder="Plaka veya marka" aria-label="Araç ara"></label>
    <section class="v-card is-flush">
        <div class="v-rows">
            @foreach($vehicles as $v)
                <a href="{{ route('vehicles.public-images.form', ['vehicle' => $v->id, 'token' => $v->public_image_upload_token]) }}" x-show="low($el.dataset.find).includes(low(find))" data-find="{{ $v->plate }} {{ $v->brand }} {{ $v->model }}">
                    <span class="v-plate"><span>{{ $v->plate }}</span></span><span class="v-grow"><small>{{ trim("{$v->brand} {$v->model}") }}</small></span><x-ico name="right" />
                </a>
            @endforeach
        </div>
    </section>
</div>
@endsection
