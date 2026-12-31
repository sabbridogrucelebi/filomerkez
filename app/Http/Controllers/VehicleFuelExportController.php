<?php

namespace App\Http\Controllers;

use App\Exports\VehicleFuelExport;
use App\Models\ActivityLog;
use App\Models\Fleet\Vehicle;
use App\Services\VehicleFuels;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Araç yakıt raporu: Excel ya da PDF (web ve mobil aynı dosyayı indirir). */
class VehicleFuelExportController extends Controller
{
    public function __invoke(Request $request, int $id, string $format)
    {
        $user = $request->user();
        abort_unless($user->hasPermission('fuels.view') && $user->hasPermission('reports.view'), 403, 'Bu raporu indirme yetkiniz yok.');
        $vehicle = Vehicle::where('company_id', $user->company_id)->findOrFail($id);
        $report = VehicleFuels::report($vehicle, $request->query());

        ActivityLog::create([
            'company_id' => $user->company_id, 'user_id' => $user->id, 'module' => 'fuels', 'action' => 'exported', 'subject_type' => Vehicle::class, 'subject_id' => $vehicle->id,
            'title' => 'Yakıt Raporu İndirildi', 'description' => "{$vehicle->plate} · {$report['period']} · " . ($format === 'pdf' ? 'PDF' : 'Excel'),
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);

        $name = Str::limit(trim(preg_replace('/[^\pL\pN .\-–]+/u', ' ', "{$vehicle->plate} Yakıt Raporu - {$report['period']}")), 110, '');
        if ($format === 'excel') {
            return Excel::download(new VehicleFuelExport($vehicle, $report), "{$name}.xlsx");
        }

        ini_set('memory_limit', '512M');

        return Pdf::loadView('vehicles.fuel-pdf', ['vehicle' => $vehicle, 'r' => $report])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->download("{$name}.pdf");
    }
}
