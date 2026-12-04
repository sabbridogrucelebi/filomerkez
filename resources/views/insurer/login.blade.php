<x-guest-layout>
    <form class="space-y-6 text-white" method="POST" action="{{ route('insurer.authenticate') }}">
        @csrf
        <h1 class="text-3xl font-bold">Sigortacı girişi</h1>
        <label class="block">Kullanıcı adı
            <input name="username" value="{{ old('username') }}" autocomplete="username" required autofocus class="mt-2 w-full rounded-xl bg-slate-900">
        </label>
        <label class="block">Şifre
            <input name="password" type="password" autocomplete="current-password" required class="mt-2 w-full rounded-xl bg-slate-900">
        </label>
        <x-input-error :messages="$errors->all()" />
        <button class="w-full rounded-xl bg-indigo-600 p-3 font-bold">Panele giriş yap</button>
        <a class="block text-sm text-slate-300" href="{{ route('login') }}">Diğer giriş seçenekleri</a>
    </form>
</x-guest-layout>
