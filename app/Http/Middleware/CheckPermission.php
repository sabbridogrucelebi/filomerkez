<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!auth()->check()) {
            abort(403, 'Bu alana erişim yetkin yok.');
        }

        $user = auth()->user();

        if (!$user->hasPermission($permission)) {
            // Ana sayfa yetkisi olmayan kişi (ör. sigortacı) girişten sonra hata yerine kendi ilk sayfasını görsün
            if ($permission === 'dashboard.view' && $request->isMethod('get') && !$request->expectsJson()) {
                $first = collect(config('navigation.items'))->first(fn ($item) => isset($item['route'])
                    && !in_array($item['route'], ['dashboard', 'backups.index'], true) && $user->hasPermission($item['permission']));
                if ($first) {
                    return redirect()->route($first['route']);
                }
            }
            abort(403, 'Bu sayfayı görüntüleme yetkin bulunmuyor.');
        }

        // Gözlemci (Viewer) kontrolü: Sadece GET (görüntüleme) isteklerine izin ver
        if ($user->role === 'viewer' && !$request->isMethod('get')) {
            abort(403, 'Gözlemci yetkisiyle bu işlemi yapamazsınız. Sadece görüntüleme yetkiniz var.');
        }

        if (!$this->canWrite($request, $permission)) {
            abort(403, 'Bu işlem için yetkiniz bulunmuyor.');
        }

        return $next($request);
    }

    /**
     * Rota yalnızca "görme" yetkisiyle korunuyorsa kayıt ekleme, değiştirme ve silme için
     * modülün ilgili yetkisi de aranır (modülde böyle bir yetki tanımlıysa).
     */
    private function canWrite(Request $request, string $permission): bool
    {
        if (!str_ends_with($permission, '.view') || $request->isMethodSafe()) {
            return true;
        }

        $user = auth()->user();
        if ($user->isSuperAdmin() || $user->isCompanyAdmin()) {
            return true;
        }

        $module = substr($permission, 0, -5);
        $needed = match ($request->method()) {
            'DELETE' => ["{$module}.delete"],
            'POST' => ["{$module}.create", "{$module}.edit"],
            default => ["{$module}.edit"],
        };
        $defined = Permission::whereIn('key', $needed)->pluck('key');

        return $defined->isEmpty() || $defined->contains(fn ($key) => $user->hasPermission($key));
    }
}