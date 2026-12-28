<x-guest-layout>
    <div x-data="{ loginType: 'staff', showPassword: false }" class="space-y-8">
        <div class="text-center lg:text-left">
            <h2 class="text-3xl font-black tracking-tight text-white">Hoş Geldiniz</h2>
            <p class="mt-3 text-sm font-medium text-slate-400">
                Sisteme erişmek için lütfen kimlik bilgilerinizi girin.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 rounded-2xl bg-white/5 p-1.5 border border-white/5">
            <button type="button"
                    @click="loginType = 'staff'"
                    :class="loginType === 'staff'
                        ? 'bg-white/10 text-white border-white/10 shadow-xl'
                        : 'text-slate-500 border-transparent'"
                    class="rounded-xl px-4 py-3 text-xs font-black uppercase tracking-widest border transition-all duration-300">
                PERSONEL
            </button>

            <button type="button"
                    @click="loginType = 'customer'"
                    :class="loginType === 'customer'
                        ? 'bg-white/10 text-white border-white/10 shadow-xl'
                        : 'text-slate-500 border-transparent'"
                    class="rounded-xl px-4 py-3 text-xs font-black uppercase tracking-widest border transition-all duration-300">
                MÜŞTERİ
            </button>
        </div>

        <a href="{{ route('insurer.login') }}" class="block text-center text-sm font-semibold text-[#8cc4ff]">Sigortacı girişi</a>
        <x-auth-session-status class="mb-2" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="login_type" value="staff" x-model="loginType">

            @if ($errors->any())
                <div class="rounded-xl bg-rose-500/10 border border-rose-500/20 p-4 mb-4">
                    <ul class="list-disc list-inside text-xs text-rose-400">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="space-y-2">
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1" x-text="loginType === 'customer' ? 'Kullanıcı Adı' : 'E-Posta Adresi'">E-Posta Adresi</label>
                <input id="login"
                       name="login"
                       type="text"
                       value="{{ old('login') }}"
                       :placeholder="loginType === 'customer' ? 'Kullanıcı adınız...' : 'E-posta adresiniz...'"
                       required
                       autofocus
                       class="block w-full rounded-[20px] bg-white/5 border border-white/10 px-6 py-4 text-sm text-white placeholder:text-slate-600 outline-none focus:border-[#4aa3ff] focus:ring-4 focus:ring-[#4aa3ff]/20 transition-all">
                <x-input-error :messages="$errors->get('login')" class="mt-2" />
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between px-1">
                    <label for="password" class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">Şifre</label>
                    @if (Route::has('password.request'))
                        <a class="text-[10px] font-bold text-[#8cc4ff] hover:text-white uppercase tracking-widest" href="{{ route('password.request') }}">
                            Şifremi Unuttum
                        </a>
                    @endif
                </div>
                <div class="relative">
                <input id="password"
                       name="password"
                       type="password"
                       :type="showPassword ? 'text' : 'password'"
                       required
                       autocomplete="current-password"
                       placeholder="••••••••"
                       class="block w-full rounded-[20px] bg-white/5 border border-white/10 pl-6 pr-20 py-4 text-sm text-white placeholder:text-slate-600 outline-none focus:border-[#4aa3ff] focus:ring-4 focus:ring-[#4aa3ff]/20 transition-all">
                <button type="button" @click="showPassword = !showPassword" x-text="showPassword ? 'Gizle' : 'Göster'"
                        class="absolute inset-y-0 right-0 px-5 text-xs font-bold text-[#8cc4ff] hover:text-white">Göster</button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="flex items-center gap-3 px-1">
                <input id="remember"
                       type="checkbox"
                       name="remember"
                       class="h-5 w-5 rounded border-white/10 bg-white/5 text-indigo-600 focus:ring-offset-0 focus:ring-indigo-500">
                <label for="remember" class="text-xs font-bold text-slate-400">Beni hatırla</label>
            </div>

            <button type="submit"
                    class="group relative inline-flex w-full items-center justify-center rounded-[24px] bg-gradient-to-r from-[#0E56A4] to-[#2b8cff] py-4 text-sm font-black text-white shadow-2xl shadow-[#0E56A4]/40 transition-all hover:brightness-110 hover:-translate-y-0.5 active:scale-[0.98] overflow-hidden">
                GİRİŞ YAP
            </button>
        </form>
    </div>
</x-guest-layout>
