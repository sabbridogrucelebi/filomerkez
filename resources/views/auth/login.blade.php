<x-guest-layout>
    <section class="card" aria-label="Kullanıcı girişi">
        <header class="card-head">
            <span class="eyebrow">Kurumsal giriş</span>
            <h1>Tekrar hoş geldiniz</h1>
            <p>Devam etmek için hesabınıza güvenli şekilde giriş yapın. Hesaplar şirket yönetimi tarafından açılır.</p>
        </header>

        <div class="segment" role="radiogroup" aria-label="Giriş türü" data-active="{{ old('login_type') === 'customer' ? 'customer' : 'staff' }}">
            <span class="segment-thumb" aria-hidden="true"></span>
            <button type="button" role="radio" data-value="staff" aria-checked="true">Personel</button>
            <button type="button" role="radio" data-value="customer" aria-checked="false">Müşteri</button>
        </div>

        <form class="form" method="POST" action="{{ route('login') }}">
            @csrf
            <input type="hidden" id="login_type" name="login_type" value="staff">

            <div class="field @if($errors->any()) is-invalid @endif">
                <span class="field-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-3.6 3.6-6 8-6s8 2.4 8 6"/></svg></span>
                <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="140" placeholder=" " required autofocus @if($errors->any()) aria-invalid="true" aria-describedby="alert" @endif>
                <label for="login">E-posta adresi</label>
            </div>

            <div class="field @if($errors->any()) is-invalid @endif">
                <span class="field-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg></span>
                <input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" placeholder=" " required>
                <label for="password">Şifre</label>
                <button type="button" class="field-action" id="password-toggle" aria-label="Şifreyi göster" aria-pressed="false"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>
            <p class="caps" id="caps-warning" role="status" hidden>⇪ Caps Lock açık</p>

            <div class="form-row">
                <label class="switch">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span class="switch-track" aria-hidden="true"><span class="switch-thumb"></span></span>
                    <span>Beni hatırla</span>
                </label>
                <a class="link" href="{{ route('password.request') }}">Şifremi unuttum</a>
            </div>

            @if ($errors->any())
                <div class="alert error" id="alert" role="alert"><span>{{ $errors->first() }}</span></div>
            @elseif (session('status'))
                <div class="alert success" role="status"><span>{{ __(session('status')) }}</span></div>
            @endif

            <button type="submit" class="submit" data-busy="Doğrulanıyor…">
                <span class="submit-label">Giriş yap</span>
                <span class="submit-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                <span class="spinner" aria-hidden="true"></span>
            </button>
        </form>

        <p class="secure-note"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3.2v5.6c0 4.6-3.3 8.3-8 9.7-4.7-1.4-8-5.1-8-9.7V6.2L12 3zM8.8 12.2l2.2 2.2 4.3-4.5"/></svg>Bağlantınız şifrelidir ve tüm girişler kayıt altına alınır.</p>
        <p class="legal-links"><a href="{{ route('insurer.login') }}">Sigortacı girişi</a><span aria-hidden="true">·</span><a href="{{ route('gizlilik') }}">Gizlilik Politikası</a></p>
        <p class="signature">Geliştirici <strong>Sabri Doğru</strong></p>
    </section>
</x-guest-layout>
