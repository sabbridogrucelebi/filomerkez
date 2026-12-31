<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use Carbon\Carbon;
use Illuminate\Support\Str;

/** Bir aracın yakıt dökümü: Yakıt sekmesi, Excel ve PDF aynı hesabı kullanır. */
class VehicleFuels
{
    /**
     * Km farkı tüm kayıtlardan hesaplanır, süzgeç sonra uygulanır. Arama yapılınca ay seçimi düşer, bütün aylarda aranır.
     *
     * @param  array<string, mixed>  $query  fuel_month (YYYY-AA ya da "all"), fuel_start_date, fuel_end_date, fuel_station, fuel_search
     */
    public static function report(Vehicle $vehicle, array $query): array
    {
        $text = fn (string $key) => is_scalar($query[$key] ?? null) ? trim((string) $query[$key]) : '';
        $date = fn (string $key) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text($key), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $text($key) : null;
        $filters = [
            'month' => $text('fuel_month'), 'from' => $date('fuel_start_date'), 'to' => $date('fuel_end_date'),
            'station' => $text('fuel_station'), 'search' => $text('fuel_search'),
        ];

        $rows = Fuel::with('station')->where('vehicle_id', $vehicle->id)->orderBy('date')->orderBy('km')->orderBy('id')->get();
        $limit = (float) $vehicle->min_km_per_liter;
        $lastKm = null;
        foreach ($rows as $row) {
            $row->place = $row->station?->name ?? $row->station_name;
            $row->km_difference = $row->km && $lastKm && $row->km > $lastKm ? $row->km - $lastKm : null;
            $row->km_per_liter = $row->km_difference && $row->liters > 0 ? $row->km_difference / $row->liters : null;
            $row->is_low = self::isLow($row->km_per_liter, $limit);
            $lastKm = $row->km ?: $lastKm;
        }

        $sum = function ($part) {
            $measured = $part->whereNotNull('km_per_liter');

            return [
                'count' => $part->count(),
                'cost' => (float) $part->sum('total_cost'),
                'liters' => (float) $part->sum('liters'),
                'distance' => (float) $part->sum('km_difference'),
                'average' => $measured->sum('liters') > 0 ? $measured->sum('km_difference') / $measured->sum('liters') : null,
            ];
        };
        $byMonth = fn ($part) => $part->filter(fn ($r) => $r->date)->groupBy(fn ($r) => $r->date->format('Y-m'))->map($sum)->sortKeysDesc();
        $months = $byMonth($rows);

        $filtered = $filters['from'] || $filters['to'] || $filters['station'] !== '' || $filters['search'] !== '';
        if ($filtered || $filters['month'] === 'all') {
            $filters['month'] = null;
        } elseif (!$months->has($filters['month'])) {
            $filters['month'] = $months->keys()->first();
        }

        $lower = fn ($value) => mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], (string) $value));
        $shown = $rows->filter(function ($r) use ($filters, $lower) {
            $day = $r->date?->format('Y-m-d');

            return (!$filters['month'] || ($day && str_starts_with($day, $filters['month'])))
                && (!$filters['from'] || $day >= $filters['from'])
                && (!$filters['to'] || ($day && $day <= $filters['to']))
                && ($filters['station'] === '' || $r->place === $filters['station'])
                && ($filters['search'] === '' || str_contains($lower("{$r->place} {$r->fuel_type} {$r->notes} {$r->km} {$r->date?->format('d.m.Y')}"), $lower($filters['search'])));
        })->reverse()->values();

        return $sum($shown) + [
            'filters' => $filters,
            'filtered' => $filtered,
            'period' => self::period($filters, $filtered),
            'limit' => $limit > 0 ? $limit : null,
            'months' => $months,
            'shown_months' => $byMonth($shown),
            'stations' => $rows->pluck('place')->filter()->unique()->sort()->values(),
            'rows' => $shown,
            'all_time' => (float) $rows->sum('total_cost'),
            // İndirilen dosya ekranda görünen kayıtları içerir
            'export' => $filtered
                ? array_filter(['fuel_start_date' => $filters['from'], 'fuel_end_date' => $filters['to'], 'fuel_station' => $filters['station'], 'fuel_search' => $filters['search']], fn ($v) => $v !== null && $v !== '')
                : ['fuel_month' => $filters['month'] ?? 'all'],
        ];
    }

    public static function isLow(?float $rate, ?float $limit): bool
    {
        return $limit > 0 && $rate > 0 && $rate < $limit;
    }

    public static function monthName(string $month, string $format = 'F Y'): string
    {
        return Str::ucfirst(Carbon::parse($month . '-01')->locale('tr')->translatedFormat($format));
    }

    private static function period(array $f, bool $filtered): string
    {
        if (!$filtered) {
            return $f['month'] ? self::monthName($f['month']) : 'Tüm aylar';
        }
        $day = fn (string $date) => Carbon::parse($date)->format('d.m.Y');

        return implode(' · ', array_filter([
            $f['from'] && $f['to'] ? "{$day($f['from'])} – {$day($f['to'])}" : ($f['from'] ? "{$day($f['from'])} sonrası" : ($f['to'] ? "{$day($f['to'])} öncesi" : 'Tüm aylar')),
            $f['station'], $f['search'] !== '' ? "“{$f['search']}”" : null,
        ]));
    }
}
