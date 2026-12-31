{{-- Tarama alanı: kesme, döndürme, birleştirme ve kaydedilecek PDF'in önizlemesi (resources/js/scan/index.js) --}}
<section class="s-work" x-show="pages.length" x-cloak aria-label="Taranan sayfalar">
    <template x-if="crop">
        <div class="s-box">
            <h3 x-text="'Kes · ' + (pages.findIndex(p => p.key === crop.key) + 1) + '. sayfa'"></h3>
            <div class="s-stage" :style="`aspect-ratio:${crop.W}/${crop.H};width:min(100%, calc(52vh * ${crop.W / crop.H}))`" @pointermove="pull($event)" @pointerup="drop()" @pointercancel="drop()">
                <canvas x-ref="crop"></canvas>
                <div class="s-frame" :style="`left:${crop.x / crop.W * 100}%;top:${crop.y / crop.H * 100}%;width:${crop.w / crop.W * 100}%;height:${crop.h / crop.H * 100}%`" @pointerdown.prevent="grab($event, 'move')">
                    <output x-text="cropMm()"></output>
                    @foreach(['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'] as $side)<i class="is-{{ $side }}" @pointerdown.prevent.stop="grab($event, '{{ $side }}')"></i>@endforeach
                </div>
            </div>
            <p class="v-sub">Çerçeveyi köşelerinden tutup belgenin kenarına oturtun.</p>
            <label class="s-tilt"><span>Eğim</span><input type="range" min="-15" max="15" step="0.25" x-model="crop.angle" @input="$nextTick(() => drawCrop())" aria-label="Eğim düzeltme"><output x-text="(+crop.angle).toLocaleString('tr-TR') + '°'"></output></label>
            <div class="v-tools">
                <button type="button" class="v-btn is-small" @click="cropCard()">Kart ölçüsü</button>
                <button type="button" class="v-btn is-small" @click="cropAll()">Tamamı</button>
                <span class="v-grow"></span>
                <button type="button" class="v-btn is-small" @click="cancelCrop()">Vazgeç</button>
                <button type="button" class="v-btn is-small is-main" @click="applyCrop()"><x-ico name="check" />Kes ve kullan</button>
            </div>
        </div>
    </template>
    <div class="s-box" x-show="!crop">
        <h3>Sayfalar</h3>
        <div class="s-pages">
            <template x-for="(p, i) in pages" :key="p.key">
                <figure>
                    <img :src="p.url" :alt="(i + 1) + '. sayfa'">
                    <figcaption x-text="['Ön yüz / 1', 'Arka yüz / 2'][i] ?? i + 1 + '. sayfa'"></figcaption>
                    <div>
                        <button type="button" x-show="i" @click="movePage(i)" title="Öne al" aria-label="Öne al"><x-ico name="left" /></button>
                        <button type="button" @click="openCrop(p)" title="Kes" aria-label="Kes"><x-ico name="crop" /></button>
                        <button type="button" @click="rotatePage(p)" title="Döndür" aria-label="Döndür"><x-ico name="refresh" /></button>
                        <button type="button" @click="removePage(p)" title="Kaldır" aria-label="Kaldır"><x-ico name="trash" /></button>
                    </div>
                </figure>
            </template>
        </div>
    </div>
    <div class="s-box" x-show="!crop && pages.length > 1">
        <div class="v-seg s-seg" role="group" aria-label="Sayfa düzeni">
            <button type="button" :aria-pressed="single" :disabled="!pagesFit()" @click="single = true">Tek sayfada birleştir</button>
            <button type="button" :aria-pressed="!single" @click="single = false">Ayrı sayfalar</button>
        </div>
        <p class="v-sub" x-text="pagesFit() ? 'Ön ve arka yüz fotokopi gibi tek A4 sayfasına alt alta gelir.' : 'Tek A4 sayfasına sığmıyor, hepsi tek PDF içinde ayrı sayfa olur.'"></p>
    </div>
    <div class="s-box" x-show="!crop">
        <h3 x-text="'Kaydedilecek PDF · ' + sheets().length + ' sayfa'"></h3>
        <div class="s-sheets">
            <template x-for="(sheet, n) in sheets()" :key="n">
                <div class="s-sheet"><template x-for="at in sheet" :key="at.page.key"><img :src="at.page.url" alt="" :style="`left:${at.x / 2.1}%;top:${at.y / 2.97}%;width:${at.w / 2.1}%`"></template></div>
            </template>
        </div>
    </div>
</section>
