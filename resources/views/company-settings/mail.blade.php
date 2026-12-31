@extends('layouts.app')

@section('title', 'Kurumsal mail')
@section('eyebrow', 'Ayarlar')
@section('subtitle', 'Programdan gönderilen maillerin hesabı ve imzası')

@section('content')
@php
    $v = fn ($key) => old($key, $s[$key]);
    // Deneme maili formundan dönüşte anahtarlar kayıtlı haliyle kalır
    $on = fn ($key) => old('host') !== null ? (bool) old($key) : $s[$key];
@endphp
<div class="v">
    @include('company-settings.tabs')
    @include('vehicles.partials.flash')

    <div class="m-cols">
        <form class="v" method="POST" action="{{ route('company-settings.mail.update') }}" autocomplete="off">
            @csrf @method('PUT')
            <section class="v-card">
                <div class="v-head"><div><h3>Gönderen hesap</h3><p class="v-sub">Natro’daki kurumsal mail adresiniz ve o mailin şifresi</p></div><span class="v-tag {{ $ready ? 'is-ok' : 'is-warn' }}">{{ $ready ? 'Tanımlı' : 'Tanımlanmadı' }}</span></div>
                <div class="v-form">
                    <label class="v-switch is-full"><span>Mail gönderimi açık</span><input type="checkbox" name="enabled" value="1" @checked($on('enabled'))></label>
                    @foreach([
                        ['username', 'Mail adresi *', 'email', 'info@mehmetcelebiturizm.com', ''],
                        ['password', $hasPassword ? 'Mail şifresi' : 'Mail şifresi *', 'password', $hasPassword ? 'Kayıtlı, değiştirmek için yazın' : '', 'Şifreli saklanır, ekranda bir daha gösterilmez.'],
                        ['from_name', 'Gönderen adı *', 'text', '', ''],
                        ['reply_to', 'Yanıt adresi', 'email', '', 'Boşsa yanıtlar gönderen adrese gelir.'],
                    ] as [$key, $label, $type, $hint, $note])
                        <label class="v-field" @if($type === 'password') x-data="{ show: false, has: false }" @endif><span>{{ $label }}</span><input type="{{ $type }}" name="{{ $key }}" value="{{ $type === 'password' ? '' : $v($key) }}" placeholder="{{ $hint }}" @if($type === 'password') :type="show ? 'text' : 'password'" @input="has = $el.value !== ''" autocomplete="new-password" autocapitalize="none" spellcheck="false" @elseif($type === 'email') autocapitalize="none" @endif>
                            @if($type === 'password')<button type="button" class="v-btn is-small" x-show="has" x-cloak @click.prevent="show = !show" x-text="show ? 'Şifreyi gizle' : 'Yazdığım şifreyi göster'"></button>@endif @if($note)<small>{{ $note }}</small>@endif @error($key)<small class="is-bad">{{ $message }}</small>@enderror</label>
                    @endforeach
                </div>
                <details class="v-more" style="margin-top:14px" @if($errors->hasAny(['host', 'port', 'encryption'])) open @endif>
                    <summary>Sunucu ayarları<span class="v-sub">Natro için hazır, değiştirmeniz gerekmez</span></summary>
                    <div class="v-form">
                        <label class="v-field"><span>Sunucu</span><input name="host" value="{{ $v('host') }}">@error('host')<small class="is-bad">{{ $message }}</small>@enderror</label>
                        <label class="v-field"><span>Port</span><select name="port">@foreach([465, 587] as $port)<option @selected($v('port') == $port)>{{ $port }}</option>@endforeach</select></label>
                        <label class="v-field"><span>Güvenlik</span><select name="encryption"><option value="ssl" @selected($v('encryption') === 'ssl')>SSL (465)</option><option value="tls" @selected($v('encryption') === 'tls')>TLS (587)</option></select></label>
                    </div>
                </details>
            </section>
            <section class="v-card">
                <div class="v-head"><div><h3>İmza</h3><p class="v-sub">Her mailin altına kendiliğinden eklenir</p></div></div>
                <div class="v-form">
                    <label class="v-switch is-full"><span>İmza eklensin</span><input type="checkbox" name="sign" value="1" @checked($on('sign'))></label>
                    @foreach(['sign_name' => 'Ad soyad', 'sign_title' => 'Unvan', 'sign_phone' => 'Sabit telefon', 'sign_mobile' => 'Cep telefonu', 'sign_website' => 'Web sitesi', 'sign_address' => 'Adres'] as $key => $label)
                        <label class="v-field"><span>{{ $label }}</span><input name="{{ $key }}" value="{{ $v($key) }}">@error($key)<small class="is-bad">{{ $message }}</small>@enderror</label>
                    @endforeach
                    <label class="v-field is-full"><span>Gizlilik notu</span><textarea name="sign_note" rows="3">{{ $v('sign_note') }}</textarea></label>
                    <div class="v-end is-full"><button class="v-btn is-main">Kaydet</button></div>
                </div>
            </section>
        </form>
        <div class="v">
            <section class="v-card">
                <div class="v-head"><div><h3>Deneme maili</h3><p class="v-sub">Kaydettikten sonra kendinize bir mail gönderin</p></div></div>
                <form class="v-form" method="POST" action="{{ route('company-settings.mail.test') }}">
                    @csrf
                    <label class="v-field is-full"><span>Kime</span><input type="email" name="to" value="{{ old('to') }}" autocapitalize="none" required>@error('to')<small class="is-bad">{{ $message }}</small>@enderror</label>
                    <button class="v-btn is-full" @disabled(!$ready)><x-ico name="mail" />Deneme maili gönder</button>
                </form>
            </section>
            <section class="v-card is-flush">
                <div class="v-head"><div><h3>Mailin görünümü</h3><p class="v-sub">Son kaydettiğiniz bilgilerle örnek</p></div></div>
                <iframe class="m-view" src="{{ route('company-settings.mail.preview') }}" title="Örnek mail" loading="lazy"></iframe>
            </section>
        </div>
    </div>
</div>
@endsection
