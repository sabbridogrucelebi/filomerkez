<!DOCTYPE html>
<html lang="tr" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $vehicle->plate }} • Fotoğraf yükleme</title>
    <script>if (matchMedia('(prefers-color-scheme: dark)').matches) document.documentElement.dataset.theme = 'dark';</script>
    @vite(['resources/css/app.css', 'resources/css/shell.css'])
</head>
<body class="app-body">
<main class="app-main" style="max-width:640px;margin:0 auto;padding:max(20px,env(safe-area-inset-top)) 16px 40px">
    <div class="v">
        <header class="v-card">
            <h2 style="display:flex;font-size:26px"><span class="v-plate"><span>{{ $vehicle->plate }}</span></span></h2>
            <p class="v-sub" style="margin-top:10px">{{ trim("{$vehicle->brand} {$vehicle->model}") ?: "Araç" }}. Aracın fotoğraflarını çekin. Her fotoğraf seçtiğiniz anda yüklenir.</p>
        </header>
        @include('vehicles.partials.flash')
        <section class="v-card is-flush">
            <div class="v-rows">
                @foreach($imageTypeOptions as $key => $label)
                    <form action="{{ route('vehicles.public-images.store', ['vehicle' => $vehicle->id, 'token' => $token]) }}" method="POST" enctype="multipart/form-data" data-shot>
                        @csrf
                        <input type="hidden" name="image_type" value="{{ $key }}">
                        <span class="v-grow"><strong>{{ $label }}</strong><small role="status" aria-live="polite">Henüz çekilmedi</small></span>
                        <label class="v-btn is-main"><span>Çek</span><input type="file" name="image" accept="image/*" capture="environment" class="sr-only"></label>
                    </form>
                @endforeach
            </div>
        </section>
        <p class="v-note">İnternet zayıfsa yükleme biraz sürebilir. "Yüklendi" yazısını görmeden sayfayı kapatmayın.</p>
    </div>
</main>
<script>
    /** Telefon fotoğrafını 2000 piksele indirir: hızlı yüklenir, sunucu sınırına ve HEIC biçimine takılmaz */
    async function shrink(file) {
        try {
            const pic = await createImageBitmap(file, { imageOrientation: 'from-image' });
            const scale = Math.min(1, 2000 / Math.max(pic.width, pic.height));
            const canvas = Object.assign(document.createElement('canvas'), { width: Math.round(pic.width * scale), height: Math.round(pic.height * scale) });
            canvas.getContext('2d').drawImage(pic, 0, 0, canvas.width, canvas.height);
            return await new Promise((ok) => canvas.toBlob((blob) => ok(blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', .86));
        } catch (e) { return file; }
    }
    document.querySelectorAll('[data-shot]').forEach((form) => {
        const input = form.querySelector('[type=file]'), text = form.querySelector('small'), button = form.querySelector('label'), word = button.querySelector('span');
        const say = (message, tone = '') => { text.textContent = message; text.className = tone; };
        form.addEventListener('submit', (e) => e.preventDefault());
        input.addEventListener('change', async () => {
            if (!input.files.length) return;
            button.style.pointerEvents = 'none'; say('Hazırlanıyor…');
            const data = new FormData(form);
            data.set('image', await shrink(input.files[0]));
            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action);
            xhr.setRequestHeader('Accept', 'application/json'); // hata olursa yönlendirme yerine açık yanıt gelsin
            xhr.upload.onprogress = (e) => e.lengthComputable && say(`Yükleniyor… %${Math.round(e.loaded / e.total * 100)}`);
            xhr.onloadend = () => {
                const ok = xhr.status >= 200 && xhr.status < 300;
                let why = 'Yüklenemedi, tekrar deneyin';
                if (!ok) try { why = Object.values(JSON.parse(xhr.responseText).errors)[0][0]; } catch (e) {}
                say(ok ? 'Yüklendi ✓' : why);
                word.textContent = ok ? 'Yeniden çek' : 'Tekrar dene';
                button.classList.toggle('is-main', !ok);
                button.style.pointerEvents = ''; input.value = '';
            };
            xhr.send(data);
        });
    });
</script>
</body>
</html>
