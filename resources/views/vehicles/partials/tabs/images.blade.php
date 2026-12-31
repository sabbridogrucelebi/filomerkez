@php
    $canUpload = $canAdd || $canEdit;
    $types = \App\Models\Fleet\VehicleImage::TYPES;
    $shots = $vehicleImages->sortByDesc('is_featured')->values()->map(fn ($i) => [
        'id' => $i->id, 'url' => $file($i->file_path), 'thumb' => $i->thumbUrl(), 'label' => $i->image_type_label, 'title' => $i->title && $i->title !== $i->image_type_label ? $i->title : '',
        'info' => implode(' · ', array_filter([$i->created_at?->format('d.m.Y'), $i->upload_source === 'driver_link' ? 'bağlantıyla' : null])), 'cover' => $i->is_featured,
        'name' => \Illuminate\Support\Str::slug("{$vehicle->plate} {$i->image_type_label}") . '.' . pathinfo($i->file_path, PATHINFO_EXTENSION),
    ]);
    $guided = \App\Models\Fleet\VehicleImage::GUIDED;
    $missing = array_values(array_diff($guided, $vehicleImages->pluck('image_type')->all()));
    $phone = $driver?->phone ? '90' . substr(preg_replace('/\D/', '', $driver->phone), -10) : '';
    $base = url("/vehicles/{$vehicle->id}");
@endphp
<div class="v" x-data="vehiclePhotos({ shots: @js($shots), links: @js($photoLinks), base: @js($base), phone: @js($phone) })" @keydown.escape.window="open = null; sheet = null" @keydown.arrow-right.window="step(1)" @keydown.arrow-left.window="step(-1)">
    <section class="v-card">
        <div class="v-head">
            <div><h3>Fotoğraflar</h3><p class="v-sub">{{ $shots->isEmpty() ? 'Henüz fotoğraf yok' : $shots->count() . ' fotoğraf, büyütmek için dokunun' }}</p></div>
            @if($canUpload)
                <div class="v-tools">
                    <button type="button" class="v-btn is-small" @click="sheet = 'link'"><x-ico name="link" />Bağlantı gönder</button>
                    <button type="button" class="v-btn is-small" @click="sheet = 'upload'"><x-ico name="up" />Dosyadan yükle</button>
                    <a class="v-btn is-small is-main" href="{{ $publicImageUploadUrl }}" target="_blank" rel="noopener"><x-ico name="camera" />Şimdi çek</a>
                </div>
            @endif
        </div>
        @if($canUpload && $missing)
            <div class="g-need">
                <div class="g-ring" style="--part:{{ round(100 * (count($guided) - count($missing)) / count($guided)) }}%" aria-hidden="true"><b>{{ count($guided) - count($missing) }}</b></div>
                <p><strong>{{ count($guided) }} açıdan {{ count($guided) - count($missing) }} tanesi var</strong><span>Eksik: {{ implode(', ', array_map(fn ($k) => mb_strtolower($types[$k]), array_slice($missing, 0, 4))) }}{{ count($missing) > 4 ? ' ve ' . (count($missing) - 4) . ' açı daha' : '' }}</span></p>
            </div>
        @endif
        @if($shots->isEmpty())
            <div class="v-empty"><img src="{{ asset('assets/emoji/camera-with-flash.webp') }}" alt=""><strong>Fotoğraf yok</strong>Kendiniz çekin ya da bağlantıyı şoföre gönderin. Ekrandaki çizgiler her açıyı sırayla gösterir.</div>
        @else
            <ul class="g-grid">
                @foreach($shots as $i => $shot)
                    <li class="{{ $shot['cover'] ? 'is-cover' : '' }}">
                        <button type="button" class="g-open" @click="open = {{ $i }}" aria-label="{{ $shot['label'] }}, büyüt"><img src="{{ $i === 0 && $shot['cover'] ? $shot['url'] : $shot['thumb'] }}" alt="" loading="{{ $i < 6 ? 'eager' : 'lazy' }}" decoding="async">@if($shot['cover'])<span><x-ico name="star" />Kapak</span>@endif</button>
                        <div><p><strong>{{ $shot['title'] ?: $shot['label'] }}</strong><small>{{ $shot['info'] }}</small></p>
                            @if(!$shot['cover'] && $canEdit)<form action="{{ route('vehicles.images.featured', [$vehicle, $shot['id']]) }}" method="POST">@csrf @method('PATCH')<button class="v-btn is-small is-icon" title="Kapak yap" aria-label="{{ $shot['label'] }} fotoğrafını kapak yap"><x-ico name="star" /></button></form>@endif
                            @if($canDelete)<form action="{{ route('vehicles.images.destroy', [$vehicle, $shot['id']]) }}" method="POST" onsubmit="return confirm('Bu fotoğraf geri dönüşüm kutusuna taşınacak. Emin misiniz?')">@csrf @method('DELETE')<button class="v-btn is-small is-icon is-danger" title="Sil" aria-label="{{ $shot['label'] }} fotoğrafını sil"><x-ico name="trash" /></button></form>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Tam ekran: ok tuşları, kaydırma ve Esc çalışır --}}
    <template x-teleport="body">
        <div class="g-full" x-show="open !== null" x-cloak x-transition.opacity role="dialog" aria-modal="true" aria-label="{{ $vehicle->plate }} fotoğrafları" @click.self="open = null" @touchstart.passive="x0 = $event.touches[0].clientX" @touchend.passive="swipe($event.changedTouches[0].clientX)">
            <template x-if="open !== null">
                <figure><img :src="shots[open].url" :alt="shots[open].label" @click="shots.length > 1 && step(1)">
                    <figcaption><span><strong x-text="shots[open].title || shots[open].label"></strong><small x-text="`${open + 1} / ${shots.length} · ${shots[open].info}`"></small></span><a :href="shots[open].url" :download="shots[open].name"><x-ico name="down" />İndir</a></figcaption></figure>
            </template>
            <button type="button" class="g-nav is-prev" x-show="shots.length > 1" @click="step(-1)" aria-label="Önceki fotoğraf"><x-ico name="left" /></button>
            <button type="button" class="g-nav is-next" x-show="shots.length > 1" @click="step(1)" aria-label="Sonraki fotoğraf"><x-ico name="right" /></button>
            <button type="button" class="g-nav is-close" x-ref="close" @click="open = null" aria-label="Kapat"><x-ico name="close" /></button>
        </div>
    </template>

    @if($canUpload)
        {{-- Bağlantı --}}
        <div class="sheet" x-show="sheet === 'link'" x-cloak x-transition.opacity @click.self="sheet = null" role="dialog" aria-modal="true" aria-label="Fotoğraf çektirme bağlantısı">
            <div class="sheet-card">
                <div class="sheet-head"><h2>Fotoğraf çektirme bağlantısı</h2><button type="button" class="ibtn" @click="sheet = null" aria-label="Kapat"><x-ico name="close" /></button></div>
                <div class="sheet-body">
                    <ol class="g-how">
                        <li><img src="{{ asset('assets/emoji/mobile-phone-with-arrow.webp') }}" alt="">Bağlantıyı şoföre gönderin. Giriş yapması gerekmez.</li>
                        <li><img src="{{ asset('assets/emoji/camera-with-flash.webp') }}" alt="">Ekrandaki araç çizgileri her açıyı sırayla gösterir, araç oturunca fotoğraf kendiliğinden çekilir.</li>
                        <li><img src="{{ asset('assets/emoji/check-mark-button.webp') }}" alt="">Fotoğraflar doğrudan bu araca yüklenir.</li>
                    </ol>
                    <form class="v-form is-single" @submit.prevent="create()">
                        <fieldset class="v-field is-full g-days"><legend>Kaç gün geçerli olsun?</legend><div class="v-seg s-seg">@foreach([1, 3, 7, 14, 30] as $days)<button type="button" :aria-pressed="days === {{ $days }}" @click="days = {{ $days }}">{{ $days }} gün</button>@endforeach</div></fieldset>
                        <label class="v-field is-full"><span>Not (isteğe bağlı)</span><input type="text" x-model="note" maxlength="160" placeholder="Gündüz ışığında çekin"><small>Bağlantıyı açan kişi bu notu görür.</small></label>
                        <button class="v-btn is-main is-full" :disabled="busy"><x-ico name="link" />Yeni bağlantı oluştur</button>
                    </form>
                    <p class="g-say" role="status" x-text="say" x-show="say"></p>
                    <ul class="g-links" x-show="links.length">
                        <template x-for="link in links" :key="link.id">
                            <li :class="link.status !== 'active' && 'is-off'">
                                <p><span class="v-tag" :class="{ active: 'is-ok', revoked: 'is-bad', full: 'is-warn' }[link.status]" x-text="{ active: 'Açık', expired: 'Süresi doldu', revoked: 'İptal edildi', full: 'Sınır doldu' }[link.status]"></span><small x-text="`${link.uploads} fotoğraf · son gün ${link.expires_at}`"></small></p>
                                <small x-show="link.note" x-text="link.note"></small>
                                <template x-if="link.status === 'active'"><div class="v-tools">
                                    <a class="v-btn is-small is-main" :href="`https://wa.me/${phone}?text=${encodeURIComponent(link.message)}`" target="_blank" rel="noopener">WhatsApp'tan gönder</a>
                                    <button type="button" class="v-btn is-small" @click="copy(link)"><x-ico name="copy" /><span x-text="copied === link.id ? 'Kopyalandı' : 'Kopyala'"></span></button>
                                    <button type="button" class="v-btn is-small" x-show="canShare" @click="navigator.share({ text: link.message }).catch(() => {})"><x-ico name="external" />Paylaş</button>
                                    <button type="button" class="v-btn is-small is-danger" @click="revoke(link)">İptal et</button>
                                </div></template>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Dosyadan toplu yükleme --}}
        <div class="sheet" x-show="sheet === 'upload'" x-cloak x-transition.opacity @click.self="busy || (sheet = null)" role="dialog" aria-modal="true" aria-label="Fotoğraf yükle">
            <div class="sheet-card">
                <div class="sheet-head"><h2>Fotoğraf yükle</h2><button type="button" class="ibtn" @click="busy || (sheet = null)" aria-label="Kapat"><x-ico name="close" /></button></div>
                <div class="sheet-body">
                    <label class="g-drop" @dragover.prevent @drop.prevent="pick($event.dataTransfer.files)"><img src="{{ asset('assets/emoji/camera-with-flash.webp') }}" alt=""><strong>Fotoğrafları seçin</strong><span>Birden çok fotoğraf seçebilir ya da buraya sürükleyebilirsiniz.</span><input type="file" class="sr-only" accept="image/*" multiple @change="pick($event.target.files); $event.target.value = ''"></label>
                    <ul class="g-files">
                        <template x-for="(item, i) in files" :key="item.url">
                            <li><img :src="item.url" alt=""><select x-model="item.type" :disabled="busy || item.state === 'done'" aria-label="Fotoğrafın yeri">@foreach($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
                                <span :class="item.state === 'error' && 'is-bad'" x-text="{ wait: 'Hazır', send: 'Yükleniyor…', done: 'Yüklendi', error: item.error }[item.state]"></span>
                                <button type="button" class="ibtn" x-show="!busy && item.state !== 'done'" @click="files.splice(i, 1)" aria-label="Listeden çıkar"><x-ico name="close" /></button></li>
                        </template>
                    </ul>
                    <button type="button" class="v-btn is-main is-wide" x-show="files.length" :disabled="busy" @click="upload()" x-text="busy ? 'Yükleniyor…' : 'Yükle'"></button>
                    <a class="v-btn is-wide" style="margin-top:12px" x-show="!files.length" href="{{ route('vehicles.admin.fast-photo-upload') }}">Başka araca yükle</a>
                </div>
            </div>
        </div>
    @endif
</div>
<script>
    document.addEventListener('alpine:init', () => Alpine.data('vehiclePhotos', (init) => ({
        ...init, open: null, sheet: null, x0: 0, days: 7, note: '', busy: false, say: '', copied: null, files: [], canShare: !!navigator.share,
        init() {
            this.$watch('open', (now, was) => {
                document.documentElement.style.overflow = now === null ? '' : 'hidden';
                if (now === null) return;
                if (was === null) this.$nextTick(() => this.$refs.close?.focus());
                [1, -1].forEach((d) => { new Image().src = this.shots.at((now + d) % this.shots.length).url; }); // komşular önceden iner
            });
        },
        step(d) { if (this.open !== null) this.open = (this.open + d + this.shots.length) % this.shots.length; },
        swipe(x) { if (Math.abs(x - this.x0) > 50) this.step(x < this.x0 ? 1 : -1); },
        async call(method, path, body) {
            const reply = await fetch(this.base + path, { method, headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, ...(body instanceof FormData ? {} : { 'Content-Type': 'application/json' }) }, body: body instanceof FormData ? body : JSON.stringify(body ?? {}) }).catch(() => { throw new Error('Bağlantı kurulamadı, tekrar deneyin.'); });
            const data = await reply.json().catch(() => ({}));
            if (!reply.ok) throw new Error(data.errors ? Object.values(data.errors)[0][0] : reply.status === 419 ? 'Oturum süresi doldu, sayfayı yenileyin.' : 'İşlem yapılamadı, tekrar deneyin.');
            return data;
        },
        async links_(method, path, body) {
            this.busy = true; this.say = '';
            try { const data = await this.call(method, path, body); this.links = data.data; this.say = data.message; return true; }
            catch (e) { this.say = e.message; } finally { this.busy = false; }
        },
        async create() { if (await this.links_('POST', '/photo-links', { days: this.days, note: this.note })) this.note = ''; },
        revoke(link) { if (confirm('Bağlantı hemen kapanacak. Yüklenen fotoğraflar kalır. İptal edilsin mi?')) this.links_('DELETE', `/photo-links/${link.id}`); },
        async copy(link) { try { await navigator.clipboard.writeText(link.message); this.copied = link.id; setTimeout(() => this.copied = null, 1800); } catch { prompt('Bağlantıyı kopyalayın', link.url); } },
        pick(list) { for (const file of list) if (file.type.startsWith('image/')) this.files.push({ file, url: URL.createObjectURL(file), type: 'other', state: 'wait', error: '' }); },
        async upload() {
            this.busy = true;
            for (const item of this.files.filter((f) => f.state !== 'done')) {
                item.state = 'send';
                try {
                    const form = new FormData();
                    const blob = await window.shrinkPhoto(item.file).catch(() => null);
                    form.append('image', blob ?? item.file, blob ? 'foto.jpg' : item.file.name);
                    form.append('image_type', item.type);
                    await this.call('POST', '/images', form);
                    item.state = 'done';
                } catch (e) { item.state = 'error'; item.error = e.message; }
            }
            this.busy = false;
            if (this.files.every((f) => f.state === 'done')) location.reload();
        },
    })));
</script>
