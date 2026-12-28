<x-guest-layout>
    <section class="card" aria-label="Şifre yenileme">
        <header class="card-head">
            <span class="eyebrow">Hesap kurtarma</span>
            <h1>Şifremi unuttum</h1>
            <p>E-posta adresinizi yazın, size yeni şifre belirleme bağlantısı gönderelim.</p>
        </header>

        <form class="form" method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field @error('email') is-invalid @enderror">
                <span class="field-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7.5l8 6 8-6"/></svg></span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder=" " required autofocus>
                <label for="email">E-posta adresi</label>
            </div>
            @error('email')
                <div class="alert error" role="alert"><span>{{ $message }}</span></div>
            @enderror
            @if (session('status'))
                <div class="alert success" role="status"><span>{{ __(session('status')) }}</span></div>
            @endif
            <button type="submit" class="submit" data-busy="Gönderiliyor…"><span class="submit-label">Bağlantı gönder</span><span class="spinner" aria-hidden="true"></span></button>
        </form>

        <p class="legal-links"><a href="{{ route('login') }}">← Girişe dön</a></p>
        <p class="signature">Geliştirici <strong>Sabri Doğru</strong></p>
    </section>
</x-guest-layout>
