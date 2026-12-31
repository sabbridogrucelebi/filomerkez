<?php

namespace App\Http\Controllers;

use App\Exports\VehicleCareExport;
use App\Exports\VehicleFuelExport;
use App\Exports\VehicleSheetExport;
use App\Models\ActivityLog;
use App\Models\Fleet\Vehicle;
use App\Services\VehicleCare;
use App\Services\VehicleFuels;
use App\Services\VehicleSections;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/** Araç sayfasındaki sekmelerin kurumsal raporu: Excel ya da PDF (web ve mobil aynı dosyayı indirir). */
class VehicleReportController extends Controller
{
    /** Bölüm: [rapor adı, gereken yetkiler] */
    public const SECTIONS = [
        'fuels' => ['Yakıt Raporu', ['fuels.view', 'reports.view']],
        'maintenances' => ['Bakım Raporu', ['maintenances.view']],
        'tires' => ['Lastik Raporu', ['maintenances.view']],
        'accidents' => ['Hasar Raporu', ['maintenances.view']],
        'penalties' => ['Ceza Raporu', ['penalties.view']],
        'economy' => ['Kazanç Raporu', ['financials.view']],
        'reports' => ['Sefer Raporu', ['reports.view']],
    ];

    public function __invoke(Request $request, int $id, string $section, string $format)
    {
        [$title, $permissions] = self::SECTIONS[$section];
        $user = $request->user();
        foreach ($permissions as $permission) {
            abort_unless($user->hasPermission($permission), 403, 'Bu raporu indirme yetkiniz yok.');
        }
        $vehicle = Vehicle::where('company_id', $user->company_id)->findOrFail($id);
        [$report, $export, $view] = match ($section) {
            'fuels' => [VehicleFuels::report($vehicle, $request->query()), VehicleFuelExport::class, 'vehicles.fuel-pdf'],
            'maintenances' => [VehicleCare::report($vehicle, $request->query()), VehicleCareExport::class, 'vehicles.care-pdf'],
            default => [VehicleSections::{$section}($vehicle, $request->query(), $user), VehicleSheetExport::class, 'vehicles.sheet-pdf'],
        };

        ActivityLog::create([
            'company_id' => $user->company_id, 'user_id' => $user->id, 'module' => $section, 'action' => 'exported', 'subject_type' => Vehicle::class, 'subject_id' => $vehicle->id,
            'title' => "{$title} İndirildi", 'description' => "{$vehicle->plate} · {$report['period']} · " . ($format === 'pdf' ? 'PDF' : 'Excel'),
            'ip_address' => $request->ip(), 'user_agent' => $request->userAgent(),
        ]);

        $name = Str::limit(trim(preg_replace('/[^\pL\pN .\-–]+/u', ' ', "{$vehicle->plate} {$title} - {$report['period']}")), 110, '');
        if ($format === 'excel') {
            return Excel::download(new $export($vehicle, $report), "{$name}.xlsx");
        }

        ini_set('memory_limit', '512M');

        return Pdf::loadView($view, ['vehicle' => $vehicle, 'r' => $report])->setPaper('a4')->setOption('isFontSubsettingEnabled', true)->download("{$name}.pdf");
    }
}
