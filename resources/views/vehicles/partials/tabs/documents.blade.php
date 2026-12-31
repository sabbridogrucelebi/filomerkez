@php
    use App\Services\VehicleDocuments as Docs;
    $canUpload = $canAdd || $canEdit;
    $size = fn ($bytes) => $bytes >= 1048576 ? $number($bytes / 1048576, 1) . ' MB' : max(1, round($bytes / 1024)) . ' KB';
    $rows = fn ($documents, $archived) => $documents->map(function ($doc) use ($vehicle, $left, $archived, $size) {
        $has = Docs::hasFile($doc);
        [$text, $tone] = $archived ? ['Arşiv · ' . Docs::year($doc), ''] : ($doc->end_date ? $left($doc->end_date) : ['Süresiz', '']);

        return [
            'id' => $doc->id, 'title' => $doc->document_name ?: $doc->document_type, 'type' => Docs::type($doc->document_type), 'notes' => $doc->notes,
            'start' => $doc->start_date?->toDateString() ?? '', 'end' => $doc->end_date?->toDateString() ?? '',
            'from' => $doc->start_date?->format('d.m.Y') ?? '–', 'until' => $doc->end_date?->format('d.m.Y') ?? '–',
            'text' => $text, 'tone' => $tone, 'archived' => $archived, 'year' => Docs::year($doc), 'expired' => $doc->isExpired(),
            'url' => $has ? route('vehicles.documents.file', [$vehicle, $doc]) : null, 'kind' => Docs::kind($doc), 'missing' => !$has && $doc->file_path,
            'size' => $has ? $size(\Illuminate\Support\Facades\Storage::disk('public')->size($doc->file_path)) : null,
        ];
    });
    $active = $rows($activeVehicleDocuments, false);
    $archive = $rows($archivedVehicleDocuments, true);
    $years = $archive->countBy('year')->sortKeysDesc();
    $all = $active->concat($archive);
    $hasFiles = $all->whereNotNull('url')->isNotEmpty();
    $mailReady = \App\Services\CorporateMailer::ready();
@endphp
<div class="v" x-data="vehicleDocs" @keydown.escape.window="close()">
    <section class="v-card is-flush">
        <div class="v-head">
            <div>
                <h3 x-text="archive ? 'Arşiv belgeler' : 'Araç belgeleri'">Araç belgeleri</h3>
                <p class="v-sub" x-text="archive ? 'Yenilenmiş eski belgeler, yıllara göre' : 'Ruhsat, sigorta, muayene ve diğer belgeler, önem sırasıyla'">Ruhsat, sigorta, muayene ve diğer belgeler, önem sırasıyla</p>
            </div>
            <div class="v-tools">
                @if($canUpload && $hasFiles)<button type="button" class="v-btn is-small" :class="picked.length && 'is-main'" @click="openMail()"><x-ico name="mail" />Mail gönder<b class="d-count" x-show="picked.length" x-cloak x-text="picked.length"></b></button>@endif
                <button type="button" class="v-btn is-small" @click="archive = !archive; picked = []" :aria-pressed="archive">
                    <span class="d-flip" x-show="!archive"><x-ico name="archive" />Arşiv belgeler<b class="d-count">{{ $archive->count() }}</b></span>
                    <span class="d-flip" x-show="archive" x-cloak><x-ico name="left" />Güncel belgeler<b class="d-count">{{ $active->count() }}</b></span>
                </button>
                @if($hasFiles)<a class="v-btn is-small" href="{{ route('vehicles.documents.zip', $vehicle) }}"><x-ico name="down" />Tümünü indir</a>@endif
                @if($canUpload)<button type="button" class="v-btn is-small is-main" @click="openForm()"><x-ico name="up" />Yeni belge yükle</button>@endif
            </div>
        </div>

        <div x-show="!archive">
            @include('vehicles.partials.documents', ['documents' => $active, 'empty' => 'Henüz güncel belge yok. Ruhsat, muayene raporu ve poliçeleri yükleyin.'])
        </div>
        <div x-show="archive" x-cloak>
            @if($years->count() > 1)
                <div class="d-years" role="group" aria-label="Arşiv yılları">
                    <button type="button" :aria-pressed="year === 0" @click="year = 0">Tümü <small>{{ $archive->count() }}</small></button>
                    @foreach($years as $year => $count)<button type="button" :aria-pressed="year === {{ $year }}" @click="year = {{ $year }}">{{ $year }} <small>{{ $count }}</small></button>@endforeach
                </div>
            @endif
            @forelse($years as $year => $count)
                <div x-show="!year || year === {{ $year }}">
                    <h4 class="d-year"><x-ico name="archive" />{{ $year }} yılı arşivi<span class="v-tag">{{ $count }} belge</span></h4>
                    @include('vehicles.partials.documents', ['documents' => $archive->where('year', $year), 'empty' => ''])
                </div>
            @empty
                <div class="v-empty"><img src="{{ asset('assets/emoji/open-file-folder.webp') }}" alt="">Arşivde belge yok. Süresi dolan belgenin yenisi yüklenince eskisi burada saklanır.</div>
            @endforelse
        </div>
    </section>

    {{-- Önizleme --}}
    <div class="sheet" x-show="view" x-cloak x-transition.opacity @click.self="close()" role="dialog" aria-modal="true" aria-label="Belge önizleme">
        <div class="sheet-card d-view">
            <div class="sheet-head">
                <div class="v-grow"><h2 x-text="view?.title"></h2><p class="v-sub" x-text="view && [@js($vehicle->plate), view.type, view.size, view.end && view.from + ' – ' + view.until].filter(Boolean).join(' · ')"></p></div>
                <span class="v-tag" :class="view?.tone" x-text="view?.text"></span>
                <button type="button" class="ibtn" @click="close()" aria-label="Kapat"><x-ico name="close" /></button>
            </div>
            <div class="d-bar">
                <button type="button" class="v-btn is-small is-main" x-show="view?.kind !== 'other'" @click="print(view)"><x-ico name="print" />Yazdır</button>
                <a class="v-btn is-small" x-show="view?.kind !== 'other'" :href="view?.url" target="_blank" rel="noopener"><x-ico name="external" />Yeni sekme</a>
                <a class="v-btn is-small" :href="view && view.url + '?download=1'"><x-ico name="down" />İndir</a>
                <button type="button" class="v-btn is-small" x-show="view?.kind === 'image'" @click="zoom = !zoom" x-text="zoom ? 'Ekrana sığdır' : 'Yakınlaştır'"></button>
            </div>
            <div class="d-stage" :class="zoom && 'is-zoom'">
                <template x-if="view?.kind === 'image'"><img :src="view.url" :alt="view.title" @click="zoom = !zoom"></template>
                <template x-if="view?.kind === 'pdf' && !touch"><iframe :src="view.url" :title="view.title" x-ref="pdf"></iframe></template>
                <template x-if="view && (view.kind === 'other' || (view.kind === 'pdf' && touch))">
                    <div class="v-empty"><img src="{{ asset('assets/emoji/page-with-curl.webp') }}" alt=""><span x-text="view.kind === 'pdf' ? 'PDF telefonda yeni sekmede açılır.' : 'Bu dosya türü burada gösterilemez, indirip açabilirsiniz.'"></span>
                        <a class="v-btn is-main" :href="view.url + (view.kind === 'pdf' ? '' : '?download=1')" target="_blank" rel="noopener" x-text="view.kind === 'pdf' ? 'PDF’yi aç' : 'İndir'"></a></div>
                </template>
            </div>
        </div>
    </div>

    @if($canUpload)
        {{-- Yükleme, düzenleme ve yenileme --}}
        <div class="sheet" x-show="form" x-cloak x-transition.opacity @click.self="close()" role="dialog" aria-modal="true" aria-label="Belge formu">
            <div class="sheet-card" :class="pages.length && 'is-scan'">
                <div class="sheet-head">
                    <div class="v-grow"><h2 x-text="form?.heading"></h2><p class="v-sub">PDF, fotoğraf, Word veya Excel · en fazla 20 MB</p></div>
                    <button type="button" class="ibtn" @click="close()" aria-label="Kapat"><x-ico name="close" /></button>
                </div>
                <div class="sheet-body">
                    <p class="d-note" x-show="form?.replaces"><x-ico name="archive" /><span><strong x-text="form?.old"></strong> silinmez, arşivde saklanır.</span></p>
                    <div class="s-split">
                    <form class="v-form is-pair" @submit.prevent="save($el)" novalidate x-ref="form">
                        <label class="v-field"><span>Belge türü *</span><select name="document_type" x-model="f.type" @change="pick()"><option value="">Seçin</option>
                            @foreach(Docs::TYPES as $type => $unused)<option value="{{ $type }}">{{ $type }}</option>@endforeach
                            <template x-if="f.type && !types[f.type]"><option :value="f.type" x-text="f.type" selected></option></template></select>
                            <small class="is-bad" x-show="errors.document_type" x-text="errors.document_type"></small></label>
                        <label class="v-field"><span>Belge adı *</span><input type="text" name="document_name" x-model="f.title" maxlength="255" placeholder="MUAYENE RAPORU"><small class="is-bad" x-show="errors.document_name" x-text="errors.document_name"></small></label>
                        <label class="v-field"><span>Başlangıç tarihi</span><input type="date" name="start_date" x-model="f.start"><small class="is-bad" x-show="errors.start_date" x-text="errors.start_date"></small></label>
                        <label class="v-field"><span x-text="types[f.type]?.[2] ? 'Bitiş tarihi *' : 'Bitiş tarihi'">Bitiş tarihi</span><input type="date" name="end_date" x-model="f.end"><small class="is-bad" x-show="errors.end_date" x-text="errors.end_date"></small></label>
                        <label class="v-field is-full"><span>Not</span><textarea name="notes" rows="2" maxlength="1000" x-model="f.notes" placeholder="İsteğe bağlı açıklama"></textarea></label>
                        <div class="v-field is-full"><span x-text="form?.has ? 'Yeni dosya (değiştirmek istemiyorsanız boş bırakın)' : 'Dosya'"></span>
                            <label class="d-drop" x-show="!pages.length" :class="over && 'is-over'" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; take($event.dataTransfer.files[0])">
                                <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" x-ref="file" @change="take($el.files[0])">
                                <img :src="thumb || @js(asset('assets/emoji/open-file-folder.webp'))" :class="thumb && 'is-thumb'" alt="">
                                <strong x-text="file ? file.name : 'Dosya seçin veya buraya sürükleyin'"></strong>
                                <small x-text="file ? (file.size / 1048576).toLocaleString('tr-TR', { maximumFractionDigits: 1 }) + ' MB' : 'Telefonda fotoğrafını da çekebilirsiniz'"></small>
                            </label>
                            <small class="is-bad" x-show="errors.file" x-text="errors.file"></small>
                            <div class="s-bar">
                                <template x-if="!touch && bridge.startsWith('http')"><div class="v-tools">
                                    <button type="button" class="v-btn is-small is-main" :disabled="scanBusy || !scanners.length" @click="scan()"><x-ico name="scan" /><span x-text="scanBusy ? 'Taranıyor…' : pages.length ? 'Sayfa daha tara' : 'Tara'"></span></button>
                                    <select x-show="scanners.length > 1" x-model="device" aria-label="Tarayıcı"><template x-for="s in scanners" :key="s.id"><option :value="s.id" x-text="s.name"></option></template></select>
                                    <label class="s-color"><input type="checkbox" class="v-check" x-model="color">Renkli</label>
                                    <span class="v-sub" x-show="scanners.length < 2" x-text="scanners[0]?.name ?? 'Tarayıcı bulunamadı, açık olduğunu kontrol edin'"></span>
                                </div></template>
                                <span class="v-sub" x-show="bridge === 'wait'">Tarayıcı aranıyor…</span>
                                <div x-show="bridge === 'none'" class="s-missing"><p><strong>Tarayıcıdan taramak için</strong> bu bilgisayara bir kez küçük bir program kurulur. Tarayıcınız yerel ağ izni sorarsa “İzin ver” deyin.</p>
                                    <div class="v-tools"><a class="v-btn is-small" href="{{ route('scanner.setup') }}"><x-ico name="down" />Kurulumu indir</a><button type="button" class="v-btn is-small" @click="findScanner()"><x-ico name="refresh" />Kurdum, tekrar dene</button></div></div>
                                <label class="v-btn is-small s-add"><x-ico name="camera" /><span x-text="(touch ? 'Fotoğrafla tara' : 'Fotoğraf ekle') + (pages.length ? ' (sayfa daha)' : ', kes ve birleştir')"></span><input type="file" accept="image/*" multiple :disabled="scanBusy" @change="addImages($el)"></label>
                                <small class="is-bad" x-show="scanError" x-text="scanError" role="alert"></small>
                            </div></div>
                        <p class="v-flash is-bad is-full" x-show="errors._" x-text="errors._" role="alert"></p>
                        <div class="v-end is-full"><button type="button" class="v-btn" @click="close()">Vazgeç</button><button class="v-btn is-main" :disabled="busy" x-text="busy ? 'Yükleniyor… ' + (percent ? '%' + percent : '') : (form?.id ? 'Güncelle' : 'Kaydet')"></button></div>
                    </form>
                    @include('vehicles.partials.scan')
                    </div>
                </div>
            </div>
        </div>

        {{-- E-posta --}}
        <div class="sheet" x-show="mail" x-cloak x-transition.opacity @click.self="close()" role="dialog" aria-modal="true" aria-label="Belgeleri e-postayla gönder">
            <div class="sheet-card">
                <div class="sheet-head"><div class="v-grow"><h2>Belgeleri mail gönder</h2><p class="v-sub" x-text="picked.length + ' belge ek olarak gönderilecek'"></p></div><button type="button" class="ibtn" @click="close()" aria-label="Kapat"><x-ico name="close" /></button></div>
                <div class="sheet-body">
                    @unless($mailReady)<p class="v-flash is-soft" style="margin-bottom:12px">Kurumsal mail hesabı henüz tanımlanmamış. @if($user->isCompanyAdmin() || $user->isSuperAdmin())<a href="{{ route('company-settings.mail') }}" style="text-decoration:underline">Ayarlardan tanımlayın</a>.@else Yöneticiniz Ayarlar’dan tanımlayabilir.@endif</p>@endunless
                    <div class="v-tags" style="margin-bottom:14px"><template x-for="id in picked" :key="id"><span class="v-tag" x-text="docs[id].title + ' · ' + docs[id].size"></span></template></div>
                    <form class="v-form is-pair" @submit.prevent="send($el)" novalidate>
                        <label class="v-field"><span>Alıcı *</span><input type="text" inputmode="email" name="to" autocapitalize="none" placeholder="alici@firma.com"><small>Birden fazlaysa virgülle ayırın</small><small class="is-bad" x-show="errors.to" x-text="errors.to"></small></label>
                        <label class="v-field"><span>Bilgi (CC)</span><input type="text" inputmode="email" name="cc" autocapitalize="none"><small>İsteğe bağlı</small><small class="is-bad" x-show="errors.cc" x-text="errors.cc"></small></label>
                        <label class="v-field is-full"><span>Konu *</span><input type="text" name="subject" maxlength="160" value="{{ $vehicle->plate }} PLAKALI ARAÇ BELGELERİ"><small class="is-bad" x-show="errors.subject" x-text="errors.subject"></small></label>
                        <label class="v-field is-full"><span>Mesaj</span><textarea name="message" rows="6" maxlength="3000" x-model="letter"></textarea></label>
                        <p class="v-flash is-bad is-full" x-show="errors.mail || errors.ids || errors._" x-text="errors.mail || errors.ids || errors._" role="alert"></p>
                        <div class="v-end is-full"><button type="button" class="v-btn" @click="close()">Vazgeç</button><button class="v-btn is-main" :disabled="busy || {{ $mailReady ? 'false' : 'true' }}" x-text="busy ? 'Gönderiliyor…' : 'Gönder'"></button></div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
<script>
    document.addEventListener('alpine:init', () => Alpine.data('vehicleDocs', () => ({
        ...window.docScan(),
        docs: @js($all->keyBy('id')), types: @js(Docs::TYPES), base: @js(route('vehicles.documents.store', $vehicle)), token: @js(csrf_token()),
        archive: false, year: 0, picked: [], view: null, zoom: false, form: null, f: {}, file: null, thumb: null, over: false, mail: false, letter: '', errors: {}, busy: false, percent: 0,
        touch: /Android|iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.maxTouchPoints > 1 && /Mac/.test(navigator.platform)),
        close() { if (this.busy) return; this.view = this.form = null; this.mail = this.zoom = false; this.errors = {}; this.take(null); this.clearPages(); },
        toggleAll(ids) { const all = ids.every(id => this.picked.includes(id)); this.picked = all ? this.picked.filter(id => !ids.includes(id)) : [...new Set([...this.picked, ...ids])]; },
        openForm(id = null, renew = false) {
            const d = id ? this.docs[id] : null, now = new Date(), today = new Date(now - now.getTimezoneOffset() * 6e4).toISOString().slice(0, 10);
            this.errors = {}; this.take(null); this.clearPages(); this.findScanner();
            this.f = { type: d?.type || '', title: d?.title || '', start: renew ? today : d?.start || '', end: renew ? '' : d?.end || '', notes: renew ? '' : d?.notes || '' };
            this.form = { id: renew ? null : id, replaces: renew ? id : null, has: !renew && !!d?.url, old: d ? d.title + ' (bitiş ' + d.until + ')' : '', heading: renew ? 'Süresi dolan belgeyi yenile' : d ? (d.url ? 'Belgeyi düzenle' : 'Belge dosyası ekle') : 'Yeni belge yükle' };
        },
        pick() { const names = Object.values(this.types).map(t => t[0]); if (!this.f.title || names.includes(this.f.title)) this.f.title = this.types[this.f.type]?.[0] || ''; },
        take(file) {
            if (this.thumb) URL.revokeObjectURL(this.thumb);
            this.file = file || null; this.thumb = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
            if (!file && this.$refs.file) this.$refs.file.value = '';
        },
        async save(el) {
            const e = {}, f = this.f;
            if (!f.type) e.document_type = 'Belge türünü seçin.';
            if (!f.title.trim()) e.document_name = 'Belge adı zorunludur.';
            if (this.types[f.type]?.[2] && !f.end) e.end_date = 'Bu belge türünde bitiş tarihi zorunludur.';
            else if (f.start && f.end && f.end < f.start) e.end_date = 'Bitiş, başlangıçtan önce olamaz.';
            if (this.file && this.file.size > 20 * 1048576) e.file = 'Dosya 20 MB’tan büyük olamaz.';
            this.errors = e; if (Object.keys(e).length) return;
            const data = new FormData(el);
            if (this.pages.length) {
                this.busy = true;
                try { this.file = await this.scanFile(); } catch (x) { this.busy = false; this.errors = { file: x.message }; return; }
                if (this.file.size > 20 * 1048576) { this.busy = false; this.file = null; this.errors = { file: 'Taranan sayfalar 20 MB’ı aşıyor, sayfa azaltın.' }; return; }
            }
            if (this.file) data.append('file', this.file);
            if (this.form.id) data.append('_method', 'PUT'); else data.append('issuer_name', this.types[f.type]?.[1] || '');
            if (this.form.replaces) data.append('replaces_id', this.form.replaces);
            this.post(this.base + (this.form.id ? '/' + this.form.id : ''), data);
        },
        openMail() {
            if (!this.picked.length) return alert('Önce listeden göndermek istediğiniz belgelerin kutucuklarını işaretleyin.');
            this.errors = {}; this.mail = true;
            this.letter = @js("{$vehicle->plate} plakalı " . trim("{$vehicle->brand} {$vehicle->model}") . ' aracımıza ait belgeler ektedir:') + '\n\n' + this.picked.map(id => '• ' + this.docs[id].title + (this.docs[id].end ? ' (geçerlilik ' + this.docs[id].until + ')' : '')).join('\n');
        },
        send(el) { const data = new FormData(el); this.picked.forEach(id => data.append('ids[]', id)); this.errors = {}; this.post(this.base + '/mail', data); },
        post(url, data) {
            this.busy = true; this.percent = 0;
            const x = new XMLHttpRequest(); x.open('POST', url);
            x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-CSRF-TOKEN', this.token);
            x.upload.onprogress = e => { if (this.file && e.lengthComputable) this.percent = Math.round(e.loaded / e.total * 100); };
            const fail = text => { this.busy = false; this.errors = { _: text }; };
            x.onerror = () => fail('Bağlantı kurulamadı, tekrar deneyin.');
            x.onload = () => {
                let r = {}; try { r = JSON.parse(x.responseText); } catch {}
                if (x.status < 300 && r.url) return location.assign(r.url);
                if (x.status === 422 && r.errors) { this.busy = false; this.errors = Object.fromEntries(Object.entries(r.errors).map(([k, v]) => [k.split('.')[0], v[0]])); if (this.errors.replaces_id) this.errors._ = this.errors.replaces_id; return; }
                fail({ 403: 'Bu işlem için yetkiniz yok.', 413: 'Dosya sunucunun kabul ettiğinden büyük.', 419: 'Oturum süresi doldu, sayfayı yenileyin.', 429: 'Çok sık denediniz, biraz bekleyin.' }[x.status] || 'İşlem tamamlanamadı, tekrar deneyin.');
            };
            x.send(data);
        },
        print(d) {
            if (d.kind === 'pdf' && this.touch) return window.open(d.url, '_blank', 'noopener');
            const go = frame => { try { frame.contentWindow.focus(); frame.contentWindow.print(); } catch { window.open(d.url, '_blank', 'noopener'); } };
            if (d.kind === 'pdf' && this.view && this.$refs.pdf) return go(this.$refs.pdf);
            document.querySelector('.d-print')?.remove();
            const frame = document.createElement('iframe'); frame.className = 'd-print'; frame.setAttribute('aria-hidden', 'true'); frame.tabIndex = -1;
            frame.onload = () => setTimeout(() => go(frame), 300);
            if (d.kind === 'pdf') frame.src = d.url;
            else {
                const img = document.createElement('img'); img.src = d.url;
                frame.srcdoc = '<!doctype html><style>@page{margin:10mm}body{margin:0;text-align:center}img{max-width:100%;max-height:95vh}</style>' + img.outerHTML;
            }
            document.body.append(frame);
        },
    })));
</script>
