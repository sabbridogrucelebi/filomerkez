<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Fleet\Driver;
use App\Models\Fleet\TakipDriverLink;
use App\Models\Fleet\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Takip sisteminde araca yazılan şoförü burada da araca geçirir.
 *
 * Yalnız takipteki ad değişince işlem yapılır; arada buradan veya maaş sisteminden yapılan atama geri alınmaz.
 * Adı personelde bulunamayan kayıt atlanır ve sonraki gönderimde yeniden denenir; tahminle atama yapılmaz.
 */
class TakipDriverSync
{
    /** @param array<int, array{plate:string, driver:?string, phone:?string, since:?string}> $rows */
    public function apply(int $companyId, array $rows): array
    {
        $vehicles = Vehicle::withoutGlobalScope('company')->where('company_id', $companyId)->get(['id', 'company_id', 'plate'])
            ->keyBy(fn ($v) => self::plateKey((string) $v->plate));
        $drivers = Driver::withoutGlobalScope('company')->where('company_id', $companyId)->get();
        $links = TakipDriverLink::withoutGlobalScope('company')->where('company_id', $companyId)->get()->keyBy('vehicle_id');

        $rows = collect($rows)->map(function ($row) use ($vehicles) {
            $name = trim(preg_replace('/\s+/u', ' ', (string) ($row['driver'] ?? '')));

            return [
                'vehicle' => $vehicles[self::plateKey($row['plate'])] ?? null,
                'name' => in_array(self::fold($name), ['', '-', '—', 'BILINMIYOR', 'ATANMAMIS'], true) ? null : $name,
                'phone' => self::phone($row['phone'] ?? null),
                'since' => ! empty($row['since']) ? strtotime($row['since']) : 0,
            ];
        })->filter(fn ($row) => $row['vehicle'])->sortBy('since')->values();

        // Takipte aynı ad iki araçta kalmışsa şoför en son yazıldığı araçtadır
        $latest = $rows->filter(fn ($row) => $row['name'])->mapWithKeys(fn ($row) => [self::fold($row['name']) => $row['vehicle']->id]);

        $changed = [];
        foreach ($rows as $row) {
            $vehicle = $row['vehicle'];
            $link = $links[$vehicle->id] ?? null;
            $same = $link && self::fold((string) $link->driver_name) === self::fold((string) $row['name']);
            // Adı başka araca da yazılan şoför oradadır; oradan ayrılınca bu araca geri döner
            $here = ! $row['name'] || $latest[self::fold($row['name'])] === $vehicle->id;
            if ($same && $link->status === 'ok' && $here) {
                continue;
            }

            [$driver, $status] = $this->target($row, $latest, $drivers);
            if ($same && $link->status === $status && $status !== 'ok') {
                continue;
            }

            $text = DB::transaction(function () use ($vehicle, $row, $link, $driver, $status, $companyId, $drivers) {
                $text = $status === 'ok' ? $this->move($vehicle, $row['name'], $driver, $link, $drivers) : null;
                TakipDriverLink::withoutGlobalScope('company')->updateOrCreate(['vehicle_id' => $vehicle->id], [
                    'company_id' => $companyId,
                    'driver_id' => $driver?->id,
                    'driver_name' => $row['name'],
                    'status' => $status,
                    'applied_at' => $text ? now() : $link?->applied_at,
                ]);

                return $text;
            });
            if ($text) {
                $changed[] = $text;
            }
        }

        return ['changed' => $changed, 'problems' => self::problems($companyId)->count(), 'matched' => $rows->count()];
    }

    /** Takipte adı yazan ama buraya geçirilemeyen araçlar. */
    public static function problems(int $companyId): Collection
    {
        return TakipDriverLink::withoutGlobalScope('company')->where('company_id', $companyId)
            ->whereIn('status', array_keys(TakipDriverLink::PROBLEMS))
            ->whereHas('vehicle', fn ($q) => $q->where('is_active', true))->with('vehicle:id,plate')->get()
            ->map(fn ($link) => [
                'vehicle_id' => $link->vehicle_id,
                'plate' => $link->vehicle->plate,
                'driver' => $link->driver_name,
                'reason' => TakipDriverLink::PROBLEMS[$link->status],
            ])->sortBy('plate')->values();
    }

    /** @return array{0:?Driver, 1:string} */
    private function target(array $row, Collection $latest, Collection $drivers): array
    {
        if (! $row['name']) {
            return [null, 'ok'];
        }
        $key = self::fold($row['name']);
        if ($latest[$key] !== $row['vehicle']->id) {
            return [null, 'elsewhere'];
        }

        $found = $drivers->filter(fn ($d) => self::fold($d->full_name) === $key);
        if ($found->isEmpty() && $row['phone']) {
            // İkinci adı yazılmamış kişi, telefonu da aynıysa odur
            $words = explode(' ', $key);
            $found = $drivers->filter(function ($d) use ($words, $row) {
                $own = explode(' ', self::fold($d->full_name));

                return self::phone($d->phone) === $row['phone'] && (! array_diff($words, $own) || ! array_diff($own, $words));
            });
        }
        $ready = $found->filter(fn ($d) => $d->is_active && $d->approval_status !== 'pending');
        if ($ready->count() > 1 && $row['phone']) {
            $ready = $ready->filter(fn ($d) => self::phone($d->phone) === $row['phone']);
            if ($ready->isEmpty()) {
                return [null, 'ambiguous'];
            }
        }

        return match (true) {
            $ready->count() === 1 => [$ready->first(), 'ok'],
            $ready->count() > 1 => [null, 'ambiguous'],
            $found->isNotEmpty() => [null, 'passive'],
            default => [null, 'unknown'],
        };
    }

    /** Değişiklik yapıldıysa ne yapıldığını yazar, yapılmadıysa null döner. */
    private function move(Vehicle $vehicle, ?string $name, ?Driver $driver, ?TakipDriverLink $link, Collection $drivers): ?string
    {
        $onVehicle = $drivers->filter(fn ($d) => $d->is_active && (int) $d->vehicle_id === (int) $vehicle->id);

        if (! $name) {
            // Takipte ad hiç yazılmamışsa dokunulmaz; sonradan kaldırılmışsa yalnız takipten gelen şoför araçtan iner
            $leaving = $link?->driver_id ? $onVehicle->where('id', $link->driver_id) : collect();
        } elseif (! $link && $onVehicle->contains('id', $driver->id)) {
            return null; // İlk karşılaştırmada zaten bu araçta; varsa ikinci şoför de kalır
        } else {
            $leaving = $onVehicle->where('id', '!=', $driver->id);
        }

        $leaving->each(fn ($d) => $d->moveToVehicle(null));
        $arrives = $driver && (int) $driver->vehicle_id !== (int) $vehicle->id;
        if ($arrives) {
            $driver->moveToVehicle($vehicle->id, 'Takip sisteminden');
        }
        if (! $arrives && $leaving->isEmpty()) {
            return null;
        }

        $old = $leaving->pluck('full_name')->implode(', ');
        $text = "{$vehicle->plate}: ".($old ?: 'şoför yoktu').' → '.($driver?->full_name ?? 'şoför yok');
        ActivityLog::create([
            'company_id' => $vehicle->company_id,
            'module' => 'vehicles',
            'action' => 'updated',
            'subject_type' => Vehicle::class,
            'subject_id' => $vehicle->id,
            'title' => 'Şoför takip sisteminden değişti',
            'description' => $text,
            'old_values' => ['driver' => $old ?: null],
            'new_values' => ['driver' => $driver?->full_name],
        ]);

        return $text;
    }

    /** Büyük küçük harf ve Türkçe harf farkı eşleşmeyi bozmaz. */
    public static function fold(string $text): string
    {
        $text = mb_strtoupper(strtr($text, ['i' => 'I', 'ı' => 'I']));
        $text = strtr($text, ['İ' => 'I', 'Ş' => 'S', 'Ğ' => 'G', 'Ü' => 'U', 'Ö' => 'O', 'Ç' => 'C', 'Â' => 'A', 'Î' => 'I', 'Û' => 'U']);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private static function plateKey(string $plate): string
    {
        return preg_replace('/[^0-9A-Z]/', '', self::fold($plate));
    }

    private static function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
    }
}
