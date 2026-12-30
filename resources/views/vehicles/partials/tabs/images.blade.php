@php
    $canUpload = $canAdd || $canEdit;
    $types = ['front' => 'Ön', 'right_side' => 'Sağ yan', 'left_side' => 'Sol yan', 'rear' => 'Arka', 'interior_1' => 'İç 1', 'interior_2' => 'İç 2', 'dashboard' => 'Göğüs', 'other' => 'Diğer'];
    $message = "Merhaba,\n*{$vehicle->plate}* plakalı aracın güncel fotoğraflarını (ön, arka, yanlar, iç) aşağıdaki bağlantıdan çekip yükler misiniz?\n\n{$publicImageUploadUrl}\n\nTeşekkürler.";
@endphp
<div class="v-cols">
    <div>
        <section class="v-card">
            <div class="v-head"><h3>Fotoğraflar</h3></div>
            @if($vehicleImages->isEmpty())
                <div class="v-empty"><img src="{{ asset('assets/emoji/camera-with-flash.webp') }}" alt=""><strong>Fotoğraf yok</strong>Kendiniz yükleyin ya da bağlantıyı şoföre gönderin.</div>
            @else
                <div class="v-shots">
                    @foreach($vehicleImages as $image)
                        <figure class="v-shot" style="margin:0">
                            <a href="{{ $file($image->file_path) }}" target="_blank" rel="noopener"><img src="{{ $file($image->file_path) }}" alt="{{ $image->title ?: 'Araç fotoğrafı' }}" loading="lazy"></a>
                            <div>
                                <span class="v-grow"><strong>{{ $image->image_type_label }}</strong><small>{{ $image->is_featured ? 'Kapak fotoğrafı' : $image->upload_source_label }}</small></span>
                                @if(!$image->is_featured && $canEdit)
                                    <form action="{{ route('vehicles.images.featured', [$vehicle, $image]) }}" method="POST">@csrf @method('PATCH')<button class="v-btn is-small is-icon" title="Kapak yap" aria-label="Kapak fotoğrafı yap"><x-ico name="star" /></button></form>
                                @endif
                                <a class="v-btn is-small is-icon" href="{{ $file($image->file_path) }}" download="{{ \Illuminate\Support\Str::slug($vehicle->plate . ' ' . $image->title) }}.{{ pathinfo($image->file_path, PATHINFO_EXTENSION) }}" title="İndir" aria-label="İndir"><x-ico name="down" /></a>
                                @if($canDelete)
                                    <form action="{{ route('vehicles.images.destroy', [$vehicle, $image]) }}" method="POST" onsubmit="return confirm('Bu fotoğraf geri dönüşüm kutusuna taşınacak. Emin misiniz?')">@csrf @method('DELETE')<button class="v-btn is-small is-icon is-danger" title="Sil" aria-label="Fotoğrafı sil"><x-ico name="trash" /></button></form>
                                @endif
                            </div>
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
    @if($canUpload)
        <div>
            <section class="v-card">
                <div class="v-head"><div><h3>Şoförden iste</h3><p class="v-sub">Şoför bağlantıya dokunup telefon kamerasıyla çeker, giriş yapması gerekmez.</p></div></div>
                <div class="v-tools" x-data="{ copied: false }">
                    <a class="v-btn is-main" href="https://wa.me/{{ $driver?->phone ? '90' . substr(preg_replace('/\D/', '', $driver->phone), -10) : '' }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener">WhatsApp'tan gönder</a>
                    <button type="button" class="v-btn" @click="navigator.clipboard.writeText(@js($message)); copied = true; setTimeout(() => copied = false, 1800)"><x-ico name="copy" /><span x-text="copied ? 'Kopyalandı' : 'Mesajı kopyala'">Mesajı kopyala</span></button>
                    <a class="v-btn" href="{{ $publicImageUploadUrl }}" target="_blank" rel="noopener">Ekranı aç</a>
                    <a class="v-btn" href="{{ route('vehicles.admin.fast-photo-upload') }}">Başka araç seç</a>
                </div>
            </section>
            <section class="v-card">
                <div class="v-head"><h3>Buradan yükle</h3></div>
                <form action="{{ route('vehicles.images.store', $vehicle) }}" method="POST" enctype="multipart/form-data" class="v-form is-single">
                    @csrf
                    <label class="v-field is-full"><span>Fotoğraf *</span><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp" required><small>JPG, PNG veya WEBP, en fazla 20 MB</small></label>
                    <label class="v-field"><span>Neresi</span><select name="image_type">@foreach($types as $key => $label)<option value="{{ $key }}" @selected(old('image_type') === $key)>{{ $label }}</option>@endforeach</select></label>
                    <label class="v-field"><span>Başlık</span><input type="text" name="title" value="{{ old('title') }}" placeholder="İsteğe bağlı"></label>
                    <label class="v-switch" style="grid-column:1/-1"><span>Kapak fotoğrafı yap</span><input type="checkbox" name="is_featured" value="1"></label>
                    <button class="v-btn is-main" style="grid-column:1/-1">Yükle</button>
                </form>
            </section>
        </div>
    @endif
</div>
