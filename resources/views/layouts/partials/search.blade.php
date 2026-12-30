{{-- Bütün bölümlerde arama: üst çubuktaki büyüteç, Ctrl+K ya da ana sayfadaki kutu açar --}}
<div class="sheet find" x-data="finder()" x-show="open" x-cloak @mct:find.window="show($event.detail)" @click.self="close()" @keydown.escape.window="close()" role="dialog" aria-modal="true" aria-label="Arama">
    <div class="sheet-card">
        <div class="find-head">
            <x-ico name="search" />
            <input type="search" x-ref="box" x-model="q" @input="typed()" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="go()" autocomplete="off" spellcheck="false" enterkeyhint="go" maxlength="100" placeholder="Plaka, şoför, müşteri, belge, ceza no, tarih…" aria-label="Her yerde ara">
            <button type="button" class="ibtn" @click="close()" aria-label="Kapat"><x-ico name="close" /></button>
        </div>
        <div class="find-body" x-ref="list" :aria-busy="busy">
            <template x-for="group in groups" :key="group.title">
                <section>
                    <h3 x-text="group.title"></h3>
                    <template x-for="item in group.items" :key="item.no">
                        <div class="find-row" :class="{ 'is-on': item.no === at }" @mousemove="at = item.no">
                            <a :href="item.url" :target="item.target || null" @click="close()">
                                <img :src="item.image || icons + item.icon + '.webp'" alt="" width="34" height="34">
                                <span><strong x-text="item.title"></strong><small x-text="item.sub" x-show="item.sub"></small></span>
                            </a>
                            <template x-for="a in item.actions || []" :key="a[0]"><a class="v-btn is-small" :href="a[1]" x-text="a[0]"></a></template>
                        </div>
                    </template>
                </section>
            </template>
            <p class="find-note" x-show="failed">Arama yapılamadı. Bağlantınızı kontrol edip tekrar deneyin.</p>
            <p class="find-note" x-show="!failed && !busy && q.trim().length > 1 && !groups.length">“<span x-text="q.trim()"></span>” için sonuç yok.</p>
            <p class="find-note" x-show="q.trim().length < 2">Birkaç kelimeyi birlikte yazabilirsiniz: “0149 yağ”, “yakıt 42 C 0149”, “12.05.2026”.</p>
        </div>
    </div>
</div>
<script>
    function finder() {
        const plain = (s) => String(s || '').toLocaleLowerCase('tr').replace(/[çğıöşü]/g, (c) => ({ ç: 'c', ğ: 'g', ı: 'i', ö: 'o', ş: 's', ü: 'u' })[c]).trim();
        const pages = @js($sideMenu->map(fn ($i) => ['title' => $i['label'], 'sub' => $i['sub'] ?? '', 'image' => asset($i['image']), 'url' => $i['href'], 'target' => $i['target'] ?? null])->values());
        let timer, request;
        return {
            open: false, q: '', at: 0, groups: [], busy: false, failed: false, icons: @js(asset('assets/emoji').'/'),
            show(text) {
                this.open = true;
                if (typeof text === 'string') this.q = text;
                this.fill([]);
                this.$nextTick(() => { this.$refs.box.focus(); this.$refs.box.select(); });
                if (this.q.trim().length > 1) this.typed();
            },
            close() { this.open = false; request?.abort(); },
            fill(found) {
                const words = plain(this.q).split(/\s+/).filter(Boolean);
                const menu = pages.filter((p) => words.every((w) => plain(p.title + ' ' + p.sub).includes(w))).slice(0, words.length ? 4 : 8);
                let no = 0;
                this.groups = [...(menu.length ? [{ title: 'Sayfalar', items: menu }] : []), ...found]
                    .map((g) => ({ title: g.title, items: g.items.map((i) => ({ ...i, no: no++ })) }));
                this.at = 0;
            },
            typed() {
                clearTimeout(timer);
                request?.abort();
                this.failed = false;
                if (this.q.trim().length < 2) { this.busy = false; this.fill([]); return; }
                this.busy = true;
                timer = setTimeout(async () => {
                    const mine = request = new AbortController();
                    try {
                        const res = await fetch(@js(route('search')) + '?q=' + encodeURIComponent(this.q.trim()), { headers: { Accept: 'application/json' }, signal: mine.signal });
                        if (!res.ok) throw new Error(res.status);
                        const { data } = await res.json();
                        if (mine === request) { this.fill(data); this.busy = false; }
                    } catch (e) {
                        if (e.name !== 'AbortError' && mine === request) { this.fill([]); this.failed = true; this.busy = false; }
                    }
                }, 180);
            },
            move(step) {
                const count = this.groups.reduce((n, g) => n + g.items.length, 0);
                if (count) this.at = (this.at + step + count) % count;
                this.$nextTick(() => this.$refs.list.querySelector('.is-on')?.scrollIntoView({ block: 'nearest' }));
            },
            go() { if (!this.busy) this.$refs.list.querySelector('.is-on > a')?.click(); },
        };
    }
</script>
