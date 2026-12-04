<?php

namespace App\Http\Middleware;

use App\Enums\CompanyStatus;
use App\Models\InsurerAccount;
use Closure;
use Illuminate\Http\Request;

class InsurerSession
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->session()->get('insurer.id');
        $account = $id ? InsurerAccount::with('company')->find($id) : null;
        if (!$account?->is_active || !hash_equals($account->session_version, (string) $request->session()->get('insurer.version'))) {
            $request->session()->forget('insurer');
            return $request->expectsJson() ? response()->json(['message' => 'Tekrar giriş yapın.'], 401) : redirect()->route('insurer.login');
        }
        abort_unless($account->company?->is_active && $account->company->status !== CompanyStatus::Suspended && $account->company->isLicenseActive(), 403);
        $request->attributes->set('insurer', $account);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
