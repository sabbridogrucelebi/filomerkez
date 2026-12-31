@if(auth()->user()->isCompanyAdmin() || auth()->user()->isSuperAdmin())
<nav class="v-seg" aria-label="Ayarlar" style="margin-bottom:18px">
    <a href="{{ route('company-settings.edit') }}" @if(request()->routeIs('company-settings.edit')) aria-current="page" @endif><img src="{{ asset('assets/emoji/gear.webp') }}" alt="">Firma bilgileri</a>
    <a href="{{ route('company-settings.mail') }}" @if(request()->routeIs('company-settings.mail')) aria-current="page" @endif><img src="{{ asset('assets/emoji/page-with-curl.webp') }}" alt="">Kurumsal mail</a>
</nav>
@endif
