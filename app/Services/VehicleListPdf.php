<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;

/** Araç listesinin PDF dökümü (web ve mobil ortak). Tarihler Excel dökümüyle aynı mantıkla belgeden okunur. */
class VehicleListPdf
{
    public static function make(int $companyId): \Barryvdh\DomPDF\PDF
    {
        ini_set('memory_limit', '512M');
        $vehicles = Vehicle::withMaintenanceReadings()->fleet()->where('vehicles.company_id', $companyId)
            ->with(['documents', 'drivers' => fn ($q) => $q->where('is_active', true)->latest('id')])
            ->orderByCPlateNumber()->get();

        $rows = $vehicles->map(function (Vehicle $vehicle) {
            $end = fn (string $type, $fallback) => $vehicle->documents->where('document_type', $type)->sortByDesc(fn ($d) => $d->end_date ?? $d->created_at)->first()?->end_date ?? $fallback;

            return [$vehicle, [
                $end('Muayene', $vehicle->inspection_date), $end('Sigorta', $vehicle->insurance_end_date), $end('Kasko', $vehicle->kasko_end_date),
            ]];
        });

        return Pdf::loadView('vehicles.pdf', ['rows' => $rows])->setPaper('a4', 'landscape');
    }
}
