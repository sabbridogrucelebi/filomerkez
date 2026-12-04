<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\InsurerAccounts;
use Illuminate\Http\Request;

class InsurerAccountApiController extends BaseApiController
{
    public function index(Request $request, InsurerAccounts $accounts)
    {
        return $this->successResponse($accounts->accounts($request)->get());
    }

    public function options(Request $request, InsurerAccounts $accounts)
    {
        return $this->successResponse($accounts->options($request));
    }

    public function store(Request $request, InsurerAccounts $accounts)
    {
        return $this->successResponse($accounts->save($request), 'Sigortacı hesabı oluşturuldu.', 201);
    }

    public function update(Request $request, InsurerAccounts $accounts, int $id)
    {
        return $this->successResponse($accounts->save($request, $id), 'Sigortacı hesabı güncellendi.');
    }

    public function destroy(Request $request, InsurerAccounts $accounts, int $id)
    {
        $accounts->accounts($request)->findOrFail($id)->delete();
        return $this->successResponse(null, 'Sigortacı hesabı silindi.');
    }
}
