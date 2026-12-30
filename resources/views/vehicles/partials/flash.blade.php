@if(session('success'))<p class="v-flash" role="status">{{ session('success') }}</p>@endif
@if(session('error'))<p class="v-flash is-bad" role="alert">{{ session('error') }}</p>@endif
@if($errors->any())
    <div class="v-flash is-bad" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
