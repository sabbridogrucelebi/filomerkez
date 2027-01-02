<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use App\Models\VehicleMaintenance;
use App\Services\TakipDriverSync;
use App\Services\TelegramFleetMeasurements;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Çelebi Takip (araç takip) bağlantısı. Araç bilgisi okunur, araca yazılan şoför buraya gelir.
 * Kimlik doğrulama: X-Takip-Anahtari başlığı (config/takip.php).
 *
 *  GET /api/entegrasyon/takip/araclar → plaka, güncel km, son yakıt, km/L ve alt sınırı, muayene, sigorta, kasko, bakım
 *  POST /api/entegrasyon/takip/soforler → takipte araca yazılan şoförler; değişen aracın şoförü burada da değişir
 */
class TakipVehicleController extends Controller
{
    /** Anahtarı doğrular; hata varsa yanıtı döndürür. */
    private function guard(Request $request): ?JsonResponse
    {
        $hash = (string) config('takip.anahtar_ozeti');
        if ($hash === '' || (int) config('maas.firma_id') <= 0) {
            return response()->json(['success' => false, 'message' => 'Takip bağlantısı kapalı.'], 503);
        }
        if (! hash_equals($hash, hash('sha256', (string) $request->header('X-Takip-Anahtari', '')))) {
            return response()->json(['success' => false, 'message' => 'Geçersiz anahtar.'], 401);
        }

        return null;
    }

    public function drivers(Request $request, TakipDriverSync $sync): JsonResponse
    {
        if ($denied = $this->guard($request)) {
            return $denied;
        }
        $rows = $request->validate([
            'vehicles' => ['required', 'array', 'max:500'],
            'vehicles.*.plate' => ['required', 'string', 'max:20'],
            'vehicles.*.driver' => ['nullable', 'string', 'max:80'],
            'vehicles.*.phone' => ['nullable', 'string', 'max:30'],
            'vehicles.*.since' => ['nullable', 'date'],
        ])['vehicles'];

        // Üst üste gelen iki gönderim aynı şoförü iki kez taşımasın
        $result = Cache::lock('takip-soforler', 60)->get(fn () => $sync->apply((int) config('maas.firma_id'), $rows));

        return $result === false
            ? response()->json(['success' => false, 'message' => 'Önceki gönderim sürüyor.'], 409)
            : response()->json(['success' => true, 'data' => $result]);
    }

    public function index(Request $request): JsonResponse
    {
        if ($denied = $this->guard($request)) {
            return $denied;
        }
        $companyId = (int) config('maas.firma_id');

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
