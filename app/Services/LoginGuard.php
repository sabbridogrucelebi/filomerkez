<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Web ve mobil girişin ortak koruması:
 * hesap başına 5, IP başına 20 hatalı denemeden sonra 15 dakika bekleme; her giriş işlem kayıtlarına yazılır.
 */
class LoginGuard
{
    public const ACCOUNT_MAX = 5;
    public const IP_MAX = 20; // ofiste herkes aynı IP'den bağlanır
    private const DECAY = 900;

    /** Beklemek gerekiyorsa kullanıcıya gösterilecek ileti. */
    public function blockedMessage(Request $request, ?User $user): ?string
    {
        $seconds = 0;
        if (RateLimiter::tooManyAttempts($this->ipKey($request), self::IP_MAX)) {
            $seconds = RateLimiter::availableIn($this->ipKey($request));
        }
        if ($user && RateLimiter::tooManyAttempts($this->accountKey($user), self::ACCOUNT_MAX)) {
            $seconds = max($seconds, RateLimiter::availableIn($this->accountKey($user)));
        }

        return $seconds > 0
            ? 'Çok fazla hatalı deneme yapıldı. Güvenliğiniz için ' . (int) ceil($seconds / 60) . ' dakika sonra tekrar deneyin.'
            : null;
    }

    public function passwordMatches(?User $user, string $password): bool
    {
        // Hesap yoksa da aynı süre harcanır; yanıt süresinden hesabın varlığı anlaşılmaz
        static $dummy;

        return Hash::check($password, $user?->password ?? ($dummy ??= Hash::make(Str::random(32)))) && $user !== null;
    }

    public function failed(Request $request, ?User $user): void
    {
        RateLimiter::hit($this->ipKey($request), self::DECAY);
        if ($user) {
            RateLimiter::hit($this->accountKey($user), self::DECAY);
            $this->log($request, $user, 'login_failed', 'Hatalı giriş denemesi');
        }
    }

    public function succeeded(Request $request, User $user): void
    {
        RateLimiter::clear($this->accountKey($user));
        $this->log($request, $user, 'login', 'Sisteme giriş yapıldı');
    }

    private function log(Request $request, User $user, string $action, string $title): void
    {
        try {
            ActivityLog::create([
                'company_id' => $user->company_id,
                'user_id' => $user->id,
                'module' => 'auth',
                'action' => $action,
                'title' => $title,
                'description' => $user->name . ' · ' . ($request->is('api/*') ? 'Mobil uygulama' : 'Web'),
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 180, ''),
            ]);
        } catch (Throwable $e) {
            report($e); // kayıt yazılamadı diye kimse dışarıda kalmasın
        }
    }

    private function ipKey(Request $request): string
    {
        return 'login-ip:' . $request->ip();
    }

    private function accountKey(User $user): string
    {
        return 'login-account:' . $user->id;
    }
}
