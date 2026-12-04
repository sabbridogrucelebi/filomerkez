<?php

namespace App\Http\Controllers;

use App\Services\InsurerAccounts;
use Illuminate\Http\Request;

class InsurerAccountController extends Controller
{
    public function form(Request $request, InsurerAccounts $accounts, ?int $id = null)
    {
        $account = $id ? $accounts->accounts($request)->findOrFail($id) : null;
        return view('insurer.account', ['account' => $account, 'vehicles' => $accounts->options($request)]);
    }

    public function save(Request $request, InsurerAccounts $accounts, ?int $id = null)
    {
        $accounts->save($request, $id);
        return redirect()->route('company-users.index')->with('success', 'Sigortacı hesabı kaydedildi.');
    }

    public function destroy(Request $request, InsurerAccounts $accounts, int $id)
    {
        $accounts->accounts($request)->findOrFail($id)->delete();
        return redirect()->route('company-users.index')->with('success', 'Sigortacı hesabı silindi.');
    }
}
