<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use Illuminate\Support\Collection;

/** Süresi yaklaşan belgeler ve normalden fazla yakan araçlar. Liste, zil, bildirim ve mobil aynı kuralı kullanır. */
class VehicleAlerts
{
    public const KINDS = ['inspection' => 'Muayene', 'insurance' => 'Trafik sigortası', 'kasko' => 'Kasko'];

    /** Bildirim gönderilen kalan gün eşikleri. */
    public const NOTICE_DAYS = [3, 15, 30];

    /** Kendi ortalamasından bu oranda fazla yakan araç uyarılır. */
    private const FUEL_EXCESS = 0.25;

    /** Aktif araçların süreleri: [vehicle, kind, label, date, days], en acil olan üstte. */
    public static function deadlines(int $companyId, int $within = 30): Collection
    {
        return Vehicle::where('company_id', $companyId)->fleet()->where('is_active', true)->with(['alertDocuments', 'kaskoDocuments'])->get()
            ->flatMap(fn (Vehicle $vehicle) => collect(self::KINDS)->map(function ($label, $kind) use ($vehicle) {
                $date = $vehicle->alertDate($kind);

                return $date ? ['vehicle' => $vehicle, 'kind' => $kind, 'label' => $label, 'date' => $date, 'days' => (int) round(now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false))] : null;
            })->filter()->values())
            ->filter(fn ($row) => $row['days'] <= $within)->sortBy('days')->values();
    }

    /** Geçerli İMM poliçesi olan aktif araçlar: araç id => bitiş tarihi (girilmemişse null). */
    public static function imm(int $companyId): Collection
    {
        return Vehicle::where('company_id', $companyId)->fleet()->where('is_active', true)->with('immDocuments')->get()
            ->filter(fn (Vehicle $vehicle) => $vehicle->immDocuments->isNotEmpty())
            ->mapWithKeys(fn (Vehicle $vehicle) => [$vehicle->id => $vehicle->immDocuments->first()->end_date])
            ->filter(fn ($date) => ! $date || $date->gte(now()->startOfDay()));
    }

    /**
     * Son iki alımın tüketimini aracın kendi geçmişiyle (ya da elle girilen alt sınırla) karşılaştırır.
     *
     * @return Collection<int, array{rate: float, normal: float, percent: int, date: \Carbon\Carbon}> araç id => ölçüm
     */
    public static function fuel(int $companyId, ?int $vehicleId = null): Collection
    {
        $vehicles = Vehicle::where('company_id', $companyId)->where('is_active', true)->when($vehicleId, fn ($q) => $q->whereKey($vehicleId))->get(['id', 'min_km_per_liter'])->keyBy('id');

        return Fuel::where('company_id', $companyId)->whereIn('vehicle_id', $vehicles->keys())->where('km', '>', 0)->where('liters', '>', 0)
            ->whereDate('date', '>=', now()->subMonths(9)->toDateString())->orderBy('km')->orderBy('id')->get(['id', 'vehicle_id', 'date', 'km', 'liters'])
            ->groupBy('vehicle_id')
            ->map(function (Collection $rows, $id) use ($vehicles) {
                $measured = [];
                foreach ($rows->values() as $i => $row) {
                    $distance = $i ? $row->km - $rows->values()[$i - 1]->km : 0;
                    if ($distance > 0 && $distance < 5000) {
                        $measured[] = ['km' => $distance, 'liters' => (float) $row->liters, 'date' => $row->date];
                    }
                }
                $rate = fn (array $part) => array_sum(array_column($part, 'km')) / array_sum(array_column($part, 'liters'));
                $limit = (float) $vehicles[$id]->min_km_per_liter;
                if (count($measured) < ($limit > 0 ? 1 : 5)) {
                    return null;
                }
                // Depo yarım doldurulunca tek alım yanıltır; son ikisi birlikte ölçülür
                $recent = array_slice($measured, -2);
                $now = $rate($recent);
                $normal = $limit > 0 ? $limit : $rate(array_slice($measured, 0, -2));
                $excess = $normal / $now - 1;
                $date = end($recent)['date'];

                return $date->gte(now()->subDays(45)) && $excess > ($limit > 0 ? 0 : self::FUEL_EXCESS)
                    ? ['rate' => $now, 'normal' => $normal, 'percent' => (int) round($excess * 100), 'date' => $date] : null;
            })->filter();
    }
}
