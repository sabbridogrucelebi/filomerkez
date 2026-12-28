<x-guest-layout>
    <div class="space-y-6">
        <div class="text-center lg:text-left">
            <h2 class="text-3xl font-black tracking-tight text-white">Şifremi Unuttum</h2>
            <p class="mt-3 text-sm font-medium text-slate-400">
                E-posta adresinizi yazın, size yeni şifre belirleme bağlantısı gönderelim.
            </p>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-400/30 bg-emerald-500/10 p-4 text-sm text-emerald-300" role="status">{{ __(session('status')) }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
            @csrf
            <div class="space-y-2">
                <label for="email" class="ml-1 text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">E-Posta Adresi</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       placeholder="E-posta adresiniz..."
                       class="block w-full rounded-[20px] border border-white/10 bg-white/5 px-6 py-4 text-sm text-white outline-none transition-all focus:border-[#4aa3ff] focus:ring-4 focus:ring-[#4aa3ff]/20">
                @error('email')
                    <p class="ml-1 text-sm text-rose-300" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-[24px] bg-gradient-to-r from-[#0E56A4] to-[#2b8cff] py-4 text-sm font-black text-white shadow-2xl shadow-[#0E56A4]/40 transition-all hover:-translate-y-0.5 hover:brightness-110 active:scale-[0.98]">
                BAĞLANTI GÖNDER
            </button>
        </form>

        <a href="{{ route('login') }}" class="block text-center text-sm font-semibold text-[#8cc4ff] hover:text-white">Girişe dön</a>
    </div>
</x-guest-layout>
