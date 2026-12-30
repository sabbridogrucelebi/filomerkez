@if($documents->isEmpty())
    <div class="v-empty"><img src="{{ asset('assets/emoji/open-file-folder.webp') }}" alt="">{{ $empty }}</div>
@else
    <ul class="v-rows">
        @foreach($documents as $document)
            @php [$text, $tone] = $left($document->end_date); @endphp
            <li style="flex-wrap:wrap">
                <img src="{{ asset('assets/emoji/' . (['Muayene' => 'magnifying-glass-tilted-right', 'Sigorta' => 'shield', 'Kasko' => 'briefcase', 'Egzoz' => 'factory', 'Koltuk Sigortası' => 'seat', 'İMM Poliçesi' => 'page-with-curl'][$document->document_type] ?? 'file-folder') . '.webp') }}" alt="">
                <span class="v-grow" style="flex-basis:190px"><strong>{{ $document->document_name ?: $document->document_type }}</strong>
                    <small>{{ $document->document_type }}{{ $document->end_date ? ' · ' . ($document->start_date ? $document->start_date->format('d.m.Y') . ' – ' : 'Bitiş ') . $document->end_date->format('d.m.Y') : '' }}</small>
                    @if($document->notes)<small>{{ $document->notes }}</small>@endif
                </span>
                @if($document->archived_at)<span class="v-tag">Yenilendi</span>@elseif($document->end_date)<span class="v-tag {{ $tone }}">{{ $text }}</span>@endif
                <span class="v-tools">
                    @if($document->file_path)<a class="v-btn is-small" href="{{ $file($document->file_path) }}" target="_blank" rel="noopener"><x-ico name="eye" />Aç</a>@else<span class="v-tag">Dosya yok</span>@endif
                    @if($canDelete)
                        <form action="{{ route('vehicles.documents.destroy', [$vehicle, $document]) }}" method="POST" onsubmit="return confirm('Bu belge geri dönüşüm kutusuna taşınacak. Emin misiniz?')">
                            @csrf @method('DELETE')
                            <button class="v-btn is-small is-icon is-danger" aria-label="{{ $document->document_name }} sil"><x-ico name="trash" /></button>
                        </form>
                    @endif
                </span>
            </li>
        @endforeach
    </ul>
@endif
