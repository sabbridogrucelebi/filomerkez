<?php

namespace App\Http\Controllers;

use App\Exports\PersonnelExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PersonnelExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $companyId = $request->user()->company_id;
        abort_unless($companyId, 403);

        return Excel::download(new PersonnelExport($companyId), 'Personel_Listesi_'.now()->format('Y-m-d').'.xlsx', null, [
            'Cache-Control' => 'no-store',
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->setPrivate();
    }
}
