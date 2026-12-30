<div class="v-lead">
    <img src="{{ asset('assets/emoji/' . $item->type()['icon'] . '.webp') }}" alt="">
    <span class="v-grow"><strong>{{ $item->title }}</strong><small>{{ $item->type()['label'] }} · {{ $item->created_at->format('d.m.Y H:i') }} tarihinde {{ $item->deletedBy ? $item->deletedBy->name . ' sildi' : 'silindi' }}</small></span>
</div>
@foreach($details['files'] as $file)
    @if(!$file['exists'])
        <p class="v-note">Bu kaydın dosyası sunucuda bulunamadı. Kayıt geri gelir, dosyayı yeniden yüklemeniz gerekir.</p>
    @elseif($file['is_image'])
        <a class="v-preview" href="{{ $file['url'] }}" target="_blank" rel="noopener"><img src="{{ $file['url'] }}" alt="Silinen dosya"></a>
    @else
        <a class="v-btn is-wide" href="{{ $file['url'] }}" target="_blank" rel="noopener"><x-ico name="eye" />Dosyayı aç</a>
    @endif
@endforeach
<dl class="v-rows">
    @foreach($details['lines'] as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
</dl>
@if($details['with'])<p class="v-note">{{ $item->is_soft ? 'Bağlı kayıtları' : 'Birlikte geri gelecekler' }}: {{ implode(', ', $details['with']) }}</p>@endif
@if($details['note'])<p class="v-note">{{ $details['note'] }}</p>@endif
<form method="POST" action="{{ route('trash.restore', $item->id) }}">
    @csrf
    <button class="v-btn is-main is-wide"><x-ico name="undo" />Geri getir</button>
</form>
