{{-- Lastik ve hasar kayıtlarının ekleme/düzenleme penceresi; "edit" içindeki id varsa düzenler --}}
@php $base = url("/vehicles/{$vehicle->id}/records/{$type}"); @endphp
<div class="sheet" x-show="edit" x-cloak x-transition.opacity @click.self="edit = null" @keydown.escape.window="edit = null" role="dialog" aria-modal="true" aria-label="{{ $label }} kaydı">
    <div class="sheet-card">
        <div class="sheet-head"><h2 x-text="edit?.id ? @js($label . ' kaydını düzenle') : @js($label . ' ekle')"></h2><button type="button" class="ibtn" @click="edit = null" aria-label="Kapat"><x-ico name="close" /></button></div>
        <div class="sheet-body">
            <template x-if="edit">
                <form method="POST" enctype="multipart/form-data" class="v-form is-pair" :action="edit.id ? `{{ $base }}/${edit.id}` : @js($base)">
                    @csrf
                    <template x-if="edit.id"><input type="hidden" name="_method" value="PUT"></template>
                    {{ $slot }}
                    <button class="v-btn is-main is-full">Kaydet</button>
                </form>
            </template>
            @if($canDelete)
                <form method="POST" x-show="edit?.id" :action="`{{ $base }}/${edit?.id}`" @submit="confirm('Kayıt geri dönüşüm kutusuna taşınacak. Emin misiniz?') || $event.preventDefault()" style="margin-top:10px">
                    @csrf @method('DELETE')
                    <button class="v-btn is-danger is-wide"><x-ico name="trash" />Sil</button>
                </form>
            @endif
        </div>
    </div>
</div>
