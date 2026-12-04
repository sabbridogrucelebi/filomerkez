<?php

namespace App\Http\Controllers;

use App\Services\InsurerPortfolio;
use App\Models\InsurerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class InsurerPortalController extends Controller
{
    public function login(Request $request)
    {
        return $request->session()->has('insurer.id')
            ? redirect()->route('insurer.home') : view('insurer.login');
    }

    public function authenticate(Request $request)
    {
        $data = $request->validate(['username' => 'required|string|max:100', 'password' => 'required|string|max:255']);
        $account = InsurerAccount::where('username', $data['username'])->first();
        if (!$account?->is_active || !Hash::check($data['password'], $account->password)) {
            throw ValidationException::withMessages(['username' => 'Kullanıcı adı veya şifre hatalı.']);
        }
        $request->session()->regenerate();
        $request->session()->put('insurer', ['id' => $account->id, 'version' => $account->session_version]);
        return redirect()->route('insurer.home');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('insurer');
        $request->session()->regenerate(true);
        return redirect()->route('insurer.login');
    }

    public function index(Request $request, InsurerPortfolio $portfolio)
    {
        return response()->view('insurer.home', $portfolio->dashboard($request->attributes->get('insurer')))
            ->header('Cache-Control', 'private, no-store');
    }

    public function file(Request $request, InsurerPortfolio $portfolio, int $vehicle, int $document)
    {
        return $portfolio->file($request->attributes->get('insurer'), $vehicle, $document, $request->boolean('download'));
    }
}
