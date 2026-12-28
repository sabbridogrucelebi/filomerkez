<?php

namespace App\Http\Controllers\Auth;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\LoginGuard;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginGuard $guard): RedirectResponse
    {
        $request->authenticate($guard);

        $request->session()->regenerate();

        $user = Auth::user();

        // Super Admin → Super Admin Paneli
        if ($user && $user->isSuperAdmin()) {
            return redirect()->route('super-admin.companies.index');
        }

        // Müşteri Portalı
        if ($user && $user->isCustomerPortal()) {
            return redirect()->route('customer.portal.dashboard');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}