<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckLicense
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return $next($request);
        }

        $user = auth()->user();

        // Super admin lisans kontrolünden muaf
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Sistem yalnızca Mehmet Çelebi Turizm'e ait; diğer firmaların girişi kapalı
        if ($user->belongsToClosedCompany()) {
            return $this->reject($request, 'Bu firmanın sisteme erişimi kapatılmıştır.');
        }

        // Customer portal kullanıcıları lisans kontrolünden muaf
        if ($user->isCustomerPortal()) {
            return $next($request);
        }

        $company = $user->company;

        if (!$company) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Firma kaydınız bulunamadı.',
                    'error' => 'company_not_found',
                ], 403);
            }
            abort(403, 'Firma kaydınız bulunamadı. Lütfen yöneticinizle iletişime geçin.');
        }

        if (!$company->is_active) {
            return $this->reject($request, 'Firmanız devre dışı bırakılmıştır.');
        }

        if (!$company->isLicenseActive()) {
            // API Talebi ise JSON dön
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Sisteme erişiminiz kapalı. Lütfen sistem yöneticinizle iletişime geçin.',
                    'error' => 'payment_required',
                ], 402);
            }

            // Lisans süresi dolmuşsa özel bir sayfaya yönlendir
            if (!$request->routeIs('license.expired') && !$request->routeIs('logout') && !$request->routeIs('profile.*')) {
                return redirect()->route('license.expired');
            }
        }

        return $next($request);
    }

    private function reject(Request $request, string $message): Response
    {
        // API istekleri session kullanmaz — sadece JSON yanıt dön
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'error' => 'company_inactive'], 403);
        }

        auth()->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
