@php
    $names = ['Ruhsat' => 'RUHSAT BELGESİ', 'Muayene' => 'MUAYENE RAPORU', 'Sigorta' => 'SİGORTA POLİÇESİ', 'Kasko' => 'KASKO POLİÇESİ', 'Egzoz' => 'EGZOZ MUAYENE RAPORU', 'Koltuk Sigortası' => 'KOLTUK SİGORTASI', 'İMM Poliçesi' => 'İMM POLİÇESİ', 'Vergi / Harç' => '', 'Diğer' => ''];
    $canUpload = $canAdd || $canEdit;
@endphp
<div class="v" x-data="{
    open: @js($errors->any()), type: @js(old('document_type', '')), name: @js(old('document_name', '')), issuer: @js(old('issuer_name', '')), names: @js($names),
    pick() { if (this.names[this.type]) this.name = this.names[this.type]; this.issuer = { 'Muayene': 'TÜVTÜRK', 'Egzoz': 'ÇEV.ŞEH.BAKANLIĞI' }[this.type] || ''; },
}">
    <section class="v-card is-flush">
        <div class="v-head">
            <div><h3>Güncel belgeler</h3></div>
            <div class="v-tools">
                @if($activeVehicleDocuments->concat($archivedVehicleDocuments)->contains(fn ($d) => $d->file_path))<a class="v-btn" href="{{ route('vehicles.documents.zip', $vehicle) }}"><x-ico name="down" />Hepsini indir</a>@endif
                @if($canUpload)<button type="button" class="v-btn is-main" @click="open = true"><x-ico name="plus" />Belge yükle</button>@endif
            </div>
        </div>
        @include('vehicles.partials.documents', ['documents' => $activeVehicleDocuments, 'empty' => 'Güncel belge yok.'])
    </section>

    @if($archivedVehicleDocuments->isNotEmpty())
        <section class="v-card is-flush">
            <details class="v-more" @if($activeVehicleDocuments->isEmpty()) open @endif>
                <summary style="padding:4px 20px">Eski belgeler ({{ $archivedVehicleDocuments->count() }})<span class="v-sub">süresi geçen veya yenisi yüklenen</span></summary>
                @include('vehicles.partials.documents', ['documents' => $archivedVehicleDocuments, 'empty' => ''])
            </details>
        </section>
    @endif

    @if($canUpload)
        <div class="sheet" x-show="open" x-cloak x-transition.opacity @click.self="open = false" @keydown.escape.window="open = false" role="dialog" aria-modal="true" aria-label="Belge yükle">
            <div class="sheet-card">
                <div class="sheet-head"><h2>Belge yükle</h2><button type="button" class="ibtn" @click="open = false" aria-label="Kapat"><x-ico name="close" /></button></div>
                <div class="sheet-body">
                    <p class="v-sub">Aynı türden yeni belge yüklediğinizde öncekisi silinmez, eski belgelere geçer.</p>
                    <form action="{{ route('vehicles.documents.store', $vehicle) }}" method="POST" enctype="multipart/form-data" class="v-form">
                        @csrf
                        <input type="hidden" name="issuer_name" :value="issuer">
                        <label class="v-field"><span>Belge türü *</span><select name="document_type" x-model="type" @change="pick()" required><option value="">Seçin</option>@foreach($names as $type => $unused)<option value="{{ $type }}">{{ $type }}</option>@endforeach</select></label>
                        <label class="v-field"><span>Belge adı *</span><input type="text" name="document_name" x-model="name" required maxlength="255"></label>
                        <label class="v-field"><span>Başlangıç tarihi</span><input type="date" name="start_date" value="{{ old('start_date') }}"></label>
                        <label class="v-field"><span>Bitiş tarihi</span><input type="date" name="end_date" value="{{ old('end_date') }}"></label>
                        <label class="v-field is-full"><span>Dosya veya fotoğraf</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"><small>En fazla 20 MB</small></label>
                        <label class="v-field is-full"><span>Not</span><textarea name="notes" rows="2">{{ old('notes') }}</textarea></label>
                        <button class="v-btn is-main" style="grid-column:1/-1">Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
