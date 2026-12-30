<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use App\Models\VehicleMaintenance;
use App\Services\TelegramFleetMeasurements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Çelebi Takip (araç takip) bağlantısı; yalnızca okur.
 * Kimlik doğrulama: X-Takip-Anahtari başlığı (config/takip.php).
 *
 *  GET /api/entegrasyon/takip/araclar → plaka, güncel km, son yakıt, km/L ve alt sınırı, muayene, sigorta, kasko, bakım
 */
class TakipVehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $hash = (string) config('takip.anahtar_ozeti');
        $companyId = (int) config('maas.firma_id');
        if ($hash === '' || $companyId <= 0) {
            return response()->json(['success' => false, 'message' => 'Takip bağlantısı kapalı.'], 503);
        }
        if (! hash_equals($hash, hash('sha256', (string) $request->header('X-Takip-Anahtari', '')))) {
            return response()->json(['success' => false, 'message' => 'Geçersiz anahtar.'], 401);
        }

        $today = Carbon::today(config('app.timezone'));
        $vehicles = Vehicle::withoutGlobalScope('company')
            ->where('company_id', $companyId)->where('is_active', true)
            ->with(['alertDocuments', 'kaskoDocuments', 'maintenanceSetting'])
            ->orderBy('plate')->get()
            ->map(fn (Vehicle $vehicle) => $this->card($vehicle, $today));

        return response()->json(['success' => true, 'data' => ['vehicles' => $vehicles->values()]]);
    }

    private function card(Vehicle $vehicle, Carbon $today): array
    {
        $fuels = fn () => Fuel::withoutGlobalScope('company')->where('vehicle_id', $vehicle->id);
        $topFuel = $fuels()->orderByDesc('km')->first(['km', 'date']);
        $topService = VehicleMaintenance::withoutGlobalScope('company')->where('vehicle_id', $vehicle->id)
            ->orderByDesc('km')->first(['km', 'service_date']);
        $km = max((int) $vehicle->current_km, (int) $topFuel?->km, (int) $topService?->km);
        $kmDate = match (true) {
            $km > 0 && (int) $topFuel?->km === $km => $topFuel->date,
            $km > 0 && (int) $topService?->km === $km => $topService->service_date,
            default => null,
        };

        $last = $fuels()->orderByDesc('date')->orderByDesc('id')->first();
        // Araç sayfasındaki km/L ile aynı hesap: bir önceki km kaydından bu yana yol / alınan litre.
        $previousKm = $last && $last->km > 0 ? (int) $fuels()->where('km', '>', 0)->where('km', '<', $last->km)->max('km') : 0;
        $perLiter = $previousKm > 0 && $last->liters > 0 ? round(($last->km - $previousKm) / (float) $last->liters, 2) : null;

        return [
            'plate' => $vehicle->plate,
            'km' => $km > 0 ? $km : null,
            'km_date' => $kmDate?->toDateString(),
            'fuel' => $last ? [
                'date' => $last->date?->toDateString(),
                'liters' => (float) $last->liters,
                'km_per_liter' => $perLiter,
            ] : null,
            // Yakıt Oran Belirleme sayfasındaki alt sınır; girilmemişse null.
            'min_km_per_liter' => $vehicle->min_km_per_liter > 0 ? (float) $vehicle->min_km_per_liter : null,
            'inspection' => $vehicle->alertDate('inspection')?->toDateString(),
            'insurance' => $vehicle->alertDate('insurance')?->toDateString(),
            'kasko' => $vehicle->kaskoExpiryDate()?->toDateString(),
            'maintenance' => collect(TelegramFleetMeasurements::maintenance($vehicle, $today))
                ->map(fn (array $plan) => [
                    'type' => $plan['type'],
                    'remaining_km' => $plan['remaining_km'],
                    'date' => $plan['date']?->toDateString(),
                ])->values(),
        ];
    }
}
