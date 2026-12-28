<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Yedek, geri yükleme ve sistem bakımı gibi işlemler yalnızca firma yöneticisine açıktır. */
class EnsureCompanyAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->isSuperAdmin() || ($user->isCompanyAdmin() && !$user->isCustomerPortal())), 403, 'Bu alan yalnızca firma yöneticisine açıktır.');

        return $next($request);
    }
}
