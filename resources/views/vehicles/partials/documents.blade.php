@if($documents->isEmpty())
    <div class="v-empty"><img src="{{ asset('assets/emoji/open-file-folder.webp') }}" alt="">{{ $empty }}</div>
@else
    @php $ids = $documents->whereNotNull('url')->pluck('id')->values(); @endphp
    <div class="d-wrap">
        <table class="v-table d-table">
            <thead><tr>
                @if($canUpload)<th class="d-pick"><input type="checkbox" class="v-check" aria-label="Tümünü seç" @disabled($ids->isEmpty()) :checked="@js($ids).length > 0 && @js($ids).every(id => picked.includes(id))" @change="toggleAll(@js($ids))"></th>@endif
                <th>Belge</th><th>Tür</th><th>Başlangıç</th><th>Bitiş</th><th>Durum</th><th><span class="sr-only">İşlemler</span></th>
            </tr></thead>
            <tbody>
            @foreach($documents as $d)
                <tr>
                    @if($canUpload)<td class="d-pick"><input type="checkbox" class="v-check" value="{{ $d['id'] }}" x-model.number="picked" aria-label="{{ $d['title'] }} seç" @disabled(!$d['url'])></td>@endif
                    <td class="d-name">
                        <{{ $d['url'] ? 'button type=button' : 'div' }} class="d-open" @if($d['url']) @click="view = docs[{{ $d['id'] }}]" title="Önizle" @endif>
                            <img src="{{ asset('assets/emoji/' . (\App\Services\VehicleDocuments::TYPES[$d['type']][3] ?? 'file-folder') . '.webp') }}" alt="">
                            <span><strong>{{ $d['title'] }}</strong>
                            <small>{{ implode(' · ', array_filter([$d['url'] ? ['pdf' => 'PDF', 'image' => 'Fotoğraf', 'other' => 'Dosya'][$d['kind']] : ($d['missing'] ? 'Dosya sunucuda bulunamadı' : 'Dosya eklenmedi'), $d['size'], $d['notes']])) }}</small></span>
                        </{{ $d['url'] ? 'button' : 'div' }}>
                    </td>
                    <td data-th="Tür">{{ $d['type'] }}</td>
                    <td data-th="Başlangıç" class="d-date">{{ $d['from'] }}</td>
                    <td data-th="Bitiş" class="d-date">{{ $d['until'] }}</td>
                    <td class="d-state"><span class="v-tag {{ $d['tone'] }}">{{ $d['text'] }}</span></td>
                    <td class="d-acts"><div class="v-actions">
                        @if($d['url'])
                            <button type="button" class="v-btn is-small is-icon" @click="view = docs[{{ $d['id'] }}]" title="Önizle" aria-label="{{ $d['title'] }} önizle"><x-ico name="eye" /></button>
                            @if($d['kind'] !== 'other')<button type="button" class="v-btn is-small is-icon" @click="print(docs[{{ $d['id'] }}])" title="Yazdır" aria-label="{{ $d['title'] }} yazdır"><x-ico name="print" /></button>@endif
                            <a class="v-btn is-small is-icon" href="{{ $d['url'] }}?download=1" title="İndir" aria-label="{{ $d['title'] }} indir"><x-ico name="down" /></a>
                        @elseif($canEdit && !$d['archived'])
                            <button type="button" class="v-btn is-small" @click="openForm({{ $d['id'] }})"><x-ico name="up" />Dosya ekle</button>
                        @endif
                        @if(!$d['archived'])
                            @if($d['expired'] && $canUpload)<button type="button" class="v-btn is-small is-main" @click="openForm({{ $d['id'] }}, true)" title="Yerine yeni belge yükle"><x-ico name="refresh" />Yenile</button>@endif
                            @if($canEdit && $d['url'])<button type="button" class="v-btn is-small is-icon" @click="openForm({{ $d['id'] }})" title="Düzenle" aria-label="{{ $d['title'] }} düzenle"><x-ico name="edit" /></button>@endif
                        @endif
                        @if($canDelete)
                            <form action="{{ route('vehicles.documents.destroy', [$vehicle, $d['id']]) }}" method="POST" onsubmit="return confirm('Bu belge geri dönüşüm kutusuna taşınacak. Emin misiniz?')">
                                @csrf @method('DELETE')
                                <button class="v-btn is-small is-icon is-danger" title="Sil" aria-label="{{ $d['title'] }} sil"><x-ico name="trash" /></button>
                            </form>
                        @endif
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
