<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use App\Models\VehicleMaintenance;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Bir aracın bakım dökümü: Bakım sekmesi, Excel, PDF ve mobil aynı hesabı kullanır. */
class VehicleCare
{
    public const KINDS = ['oil' => ['YAĞ BAKIMI', 'Yağ değişimi'], 'lube' => ['ALT YAĞLAMA', 'Alt yağlama']];

    /** @param array<string, mixed> $query care_type, care_start_date, care_end_date, care_search */
    public static function report(Vehicle $vehicle, array $query): array
    {
        $text = fn (string $key) => is_scalar($query[$key] ?? null) ? trim((string) $query[$key]) : '';
        $date = fn (string $key) => preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $text($key), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $text($key) : null;
        $filters = ['type' => $text('care_type'), 'from' => $date('care_start_date'), 'to' => $date('care_end_date'), 'search' => $text('care_search')];

        $rows = VehicleMaintenance::where('vehicle_id', $vehicle->id)->latest('service_date')->latest('id')->get();
        $status = self::status($vehicle, $rows);
        $seen = [];
        foreach ($rows as $row) {
            $type = trim((string) $row->maintenance_type) ?: 'DİĞER BAKIMLAR';
            $row->kind = $type;
            $row->kind_name = self::sentence($type);
            // Sonraki bakım yalnız o türün en yeni kaydında geçerlidir; yağ ve alt yağlamada güncel plan esas alınır
            $isLatest = !isset($seen[$type]);
            $seen[$type] = true;
            $plan = collect($status)->first(fn ($s) => $s['last']?->is($row));
            $row->next_km = $isLatest ? ($plan['next_km'] ?? null ?: $row->next_service_km) : null;
            $row->next_date = $isLatest ? $row->next_service_date : null;
            $row->is_late = ($row->next_km && $row->next_km < $vehicle->latestKm()) || ($row->next_date && $row->next_date->lt(today()));
        }

        $lower = fn ($value) => mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], (string) $value));
        $shown = $rows->filter(function ($r) use ($filters, $lower) {
            $day = $r->service_date?->format('Y-m-d');

            return ($filters['type'] === '' || $r->kind === $filters['type'])
                && (!$filters['from'] || $day >= $filters['from'])
                && (!$filters['to'] || ($day && $day <= $filters['to']))
                && ($filters['search'] === '' || str_contains($lower("{$r->title} {$r->kind} {$r->service_name} {$r->description} {$r->km} {$r->service_date?->format('d.m.Y')}"), $lower($filters['search'])));
        })->values();

        $year = fn (int $y) => (float) $rows->filter(fn ($r) => $r->service_date?->year === $y)->sum('amount');
        $day = fn (string $date) => Carbon::parse($date)->format('d.m.Y');

        return [
            'filters' => $filters,
            'filtered' => array_filter($filters, fn ($v) => $v !== null && $v !== '') !== [],
            'period' => implode(' · ', array_filter([
                $filters['from'] && $filters['to'] ? "{$day($filters['from'])} – {$day($filters['to'])}" : ($filters['from'] ? "{$day($filters['from'])} sonrası" : ($filters['to'] ? "{$day($filters['to'])} öncesi" : 'Tüm bakımlar')),
                $filters['type'] !== '' ? self::sentence($filters['type']) : null, $filters['search'] !== '' ? "“{$filters['search']}”" : null,
            ])),
            'status' => $status,
            'current_km' => $vehicle->latestKm(),
            'rows' => $shown,
            'count' => $shown->count(),
            'cost' => (float) $shown->sum('amount'),
            'types' => $rows->countBy('kind')->sortDesc(),
            'all_count' => $rows->count(),
            'all_time' => (float) $rows->sum('amount'),
            'this_year' => $year(now()->year),
            'last_year' => $year(now()->year - 1),
            'latest' => $rows->first(),
            'export' => array_filter(['care_type' => $filters['type'], 'care_start_date' => $filters['from'], 'care_end_date' => $filters['to'], 'care_search' => $filters['search']], fn ($v) => $v !== null && $v !== ''),
        ];
    }

    /**
     * Yağ değişimi ve alt yağlamanın durumu.
     * Hiç kaydı olmayan bakımda "kalan" gösterilmez: ne zaman yapıldığı bilinmiyor.
     */
    public static function status(Vehicle $vehicle, ?Collection $rows = null): array
    {
        $rows ??= VehicleMaintenance::where('vehicle_id', $vehicle->id)->latest('service_date')->latest('id')->get();
        $care = $vehicle->maintenance_status;
        $result = [];
        foreach (self::KINDS as $kind => [$type, $label]) {
            $last = $rows->first(fn ($r) => $r->maintenance_type === $type && $r->status === 'completed');
            $rest = $last?->km > 0 ? $care["{$kind}_remaining"] : null;
            $result[$kind] = [
                'label' => $label,
                'type' => $type,
                'last' => $last,
                'planned' => (bool) $care["has_{$kind}_setting"],
                'remaining' => $rest,
                'percent' => $rest === null ? 0 : round((float) $care["{$kind}_percent"], 1),
                'next_km' => $rest === null ? null : (int) $care['current_km'] + (int) $rest,
                'tone' => $rest === null ? '' : ($rest < 0 ? 'is-bad' : ($rest < Vehicle::MAINTENANCE_ALERT_KM[$kind] ? 'is-warn' : 'is-ok')),
            ];
        }

        return $result;
    }

    /** "YAĞ BAKIMI" → "Yağ bakımı" */
    public static function sentence(string $text): string
    {
        $lower = mb_strtolower(strtr($text, ['I' => 'ı', 'İ' => 'i']));

        return (str_starts_with($lower, 'i') ? 'İ' : mb_strtoupper(mb_substr($lower, 0, 1))) . mb_substr($lower, 1);
    }

    public static function icon(string $type): string
    {
        $plain = Str::ascii(mb_strtolower($type));

        return match (true) {
            str_contains($plain, 'alt yag') => 'wrench',
            str_contains($plain, 'yag') => 'oil-drum-3d',
            str_contains($plain, 'lastik') => 'lastik',
            default => 'hammer-and-wrench',
        };
    }
}
