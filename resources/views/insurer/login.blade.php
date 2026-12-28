<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sigortacı Girişi · Mehmet Çelebi Turizm</title>
    <link rel="stylesheet" href="{{ asset('assets/insurer-portal.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/insurer-login.css') }}">
    <script defer src="{{ asset('assets/insurer-hologram.js') }}"></script>
</head>
<body class="insurer-login">
    <main class="login-shell">
        <header class="login-brand">
            <img class="sb-logo" src="{{ asset('assets/images/celebi-icon.png') }}" alt="">
            <div>
                <div class="sb-title">Mehmet Çelebi Turizm</div>
                <div class="sb-sub">Sigortacı Portalı</div>
            </div>
        </header>

        <div class="login-frame">
            <section class="login-access" aria-labelledby="login-title">
                <h1 id="login-title">Sigortacı girişi</h1>
                <p class="login-intro">Size tanımlanan hesapla panele girin.</p>

                @if($errors->any())
                    <div class="login-error" id="login-error" role="alert">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form class="login-form" method="POST" action="{{ route('insurer.authenticate') }}">
                    @csrf
                    <div class="login-field">
                        <label for="username">Kullanıcı adı veya e-posta</label>
                        <input id="username" name="username" type="text" value="{{ old('username') }}"
                               autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="100" required
                               @error('username') aria-invalid="true" aria-describedby="login-error" @enderror>
                    </div>

                    <div class="login-field">
                        <label for="password">Şifre</label>
                        <div class="login-password">
                            <input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" required
                                   @error('password') aria-invalid="true" aria-describedby="login-error" @enderror>
                            <button type="button" aria-controls="password" onclick="toggleInsurerPassword(this)">Göster</button>
                        </div>
                    </div>

                    <button class="login-submit" type="submit">Panele giriş yap <span aria-hidden="true">→</span></button>
                </form>

                <a class="login-other" href="{{ route('login') }}">Diğer giriş seçenekleri</a>
            </section>

            <aside class="login-scene" aria-labelledby="login-scene-title">
                <h2 id="login-scene-title">Sigorta ve ruhsat takibi</h2>
                <canvas id="fleet-hologram" class="hero-vehicle" aria-hidden="true"></canvas>
                <ul class="login-documents" aria-label="Görüntülenebilen belgeler">
                    <li class="doc-registration">Ruhsat</li>
                    <li class="doc-traffic">Trafik sigortası</li>
                    <li class="doc-kasko">Kasko</li>
                    <li class="doc-imm">İMM poliçesi</li>
                </ul>
            </aside>
        </div>
    </main>

    <footer class="login-credit">Yazılım &amp; Tasarım · Sabri DOĞRU</footer>

    <script>
        function toggleInsurerPassword(button) {
            const password = document.getElementById('password');
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            button.textContent = show ? 'Gizle' : 'Göster';
        }
    </script>
</body>
</html>
