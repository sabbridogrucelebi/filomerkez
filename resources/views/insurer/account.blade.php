@extends('layouts.app')
@section('title', $account ? 'Sigortacı hesabını düzenle' : 'Sigortacı hesabı oluştur')
@section('content')
<form method="post" action="{{ $account ? route('insurer-accounts.update', $account->id) : route('insurer-accounts.store') }}"
      class="max-w-3xl space-y-5 rounded-3xl bg-white p-6 shadow-sm" x-data="{ all: @js(old('vehicle_scope', $account?->all_vehicles ? 'all' : 'selected') === 'all'), search: '' }">
    @csrf
    @if($account) @method('PUT') @endif
    <h2 class="text-xl font-bold">Sigortacı erişimi</h2>
    <x-input-error :messages="$errors->all()" />
    @foreach(['name' => 'Ad soyad', 'username' => 'Kullanıcı adı'] as $field => $caption)
        <label class="block">{{ $caption }}
            <input class="mt-1 w-full rounded-xl" name="{{ $field }}" value="{{ old($field, $account?->$field) }}" required>
        </label>
    @endforeach
    <label class="block">{{ $account ? 'Yeni şifre (değiştirmek için)' : 'Şifre' }}
        <input class="mt-1 w-full rounded-xl" name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" @required(!$account)>
    </label>
    <input type="hidden" name="is_active" value="0">
    <label class="block"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account?->is_active ?? true))> Hesap aktif</label>
    <input type="hidden" name="vehicle_scope" value="selected">
    <label class="block rounded-xl bg-indigo-50 p-4 font-semibold"><input type="checkbox" name="vehicle_scope" value="all" x-model="all"> Tüm araçlar (aktif ve pasif)</label>
    <fieldset x-show="!all" :disabled="all" class="space-y-2">
        <legend class="font-bold">Görüntüleyebileceği plakalar</legend>
        <input type="search" x-model="search" placeholder="Plaka ara" class="w-full rounded-xl">
        <div class="grid max-h-72 gap-2 overflow-y-auto sm:grid-cols-2">
            @foreach($vehicles as $vehicle)
                <label class="rounded-lg border p-2" x-show="$el.textContent.replace(/\s/g,'').toLocaleLowerCase('tr').includes(search.replace(/\s/g,'').toLocaleLowerCase('tr'))">
                    <input type="checkbox" name="vehicle_ids[]" value="{{ $vehicle->id }}"
                        @checked(in_array($vehicle->id, old('vehicle_ids', $account?->vehicle_ids ?? [])))>
                    {{ $vehicle->plate }} · {{ $vehicle->is_active ? 'Aktif' : 'Pasif' }}
                </label>
            @endforeach
        </div>
    </fieldset>
    <button class="rounded-xl bg-indigo-600 px-6 py-3 font-bold text-white">Kaydet</button>
    <a class="ml-4" href="{{ route('company-users.index') }}">Vazgeç</a>
</form>
@endsection
