<?php

namespace App\Services;

use App\Models\DriverVehicleAssignment;
use App\Models\Expense;
use App\Models\Fleet\Driver;
use App\Models\Fuel;
use App\Models\Payroll;
use App\Models\TrafficPenalty;
use App\Models\Trip;
use App\Models\VehicleAccident;
use App\Models\VehicleMaintenance;
use App\Models\VehicleTire;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Araç başına aylık kazanç ve km maliyeti. Web ve mobil aynı hesabı kullanır.
 * Maaş, şoförün o ay hangi araçta kaç gün zimmetli olduğuna göre bölünür.
 */
class VehicleEconomy
{
    public const COSTS = ['fuel' => 'Yakıt', 'salary' => 'Şoför maaşı', 'maintenance' => 'Bakım', 'tires' => 'Lastik', 'accidents' => 'Hasar', 'penalties' => 'Ceza', 'other' => 'Diğer gider'];

    /** Bir ayda bundan fazla km, yanlış girilmiş km sayılır. */
    private const MAX_MONTHLY_KM = 30000;

    /**
     * @param  array<int>  $vehicleIds
     * @return array<int, array<string, array>> [araç][Y-m] => tutarlar
     */
    public function monthly(int $companyId, array $vehicleIds, Carbon $from, Carbon $to): array
    {
        [$from, $to] = [$from->copy()->startOfMonth(), $to->copy()->endOfMonth()];
        $months = [];
        for ($month = $from->copy(); $month->lte($to); $month->addMonth()) {
            $months[] = $month->format('Y-m');
        }
        $empty = ['income' => 0.0] + array_fill_keys(array_keys(self::COSTS), 0.0) + ['km' => null];
        $result = array_fill_keys($vehicleIds, array_fill_keys($months, $empty));

        $add = function (string $key, Collection $rows, string $date, callable $amount) use (&$result) {
            foreach ($rows as $row) {
                $month = substr((string) $row->getRawOriginal($date), 0, 7);
                if (isset($result[$row->vehicle_id][$month])) {
                    $result[$row->vehicle_id][$month][$key] += (float) $amount($row);
                }
            }
        };
        $between = fn (string $model, string $date) => $model::where('company_id', $companyId)->whereIn('vehicle_id', $vehicleIds)
            ->whereDate($date, '>=', $from->toDateString())->whereDate($date, '<=', $to->toDateString())->get();

        $add('income', $between(Trip::class, 'trip_date'), 'trip_date', fn ($r) => $r->trip_price);
        $add('fuel', $between(Fuel::class, 'date'), 'date', fn ($r) => $r->total_cost);
        $add('maintenance', $between(VehicleMaintenance::class, 'service_date'), 'service_date', fn ($r) => $r->amount);
        $add('penalties', $between(TrafficPenalty::class, 'penalty_date'), 'penalty_date', fn ($r) => $r->payment_status === 'paid' ? $r->paid_amount : $r->calculated_payable_amount);
        $add('tires', $between(VehicleTire::class, 'installed_at'), 'installed_at', fn ($r) => $r->price);
        $add('accidents', $between(VehicleAccident::class, 'happened_at'), 'happened_at', fn ($r) => max(0, $r->cost - $r->insurance_paid));
        $add('other', $between(Expense::class, 'date'), 'date', fn ($r) => $r->amount);
        $this->addSalaries($result, $companyId, $months);
        $this->addDistances($result, $companyId, $vehicleIds, $to);

        foreach ($result as &$vehicle) {
            foreach ($vehicle as &$row) {
                $row = self::finish($row);
            }
        }

        return $result;
    }

    /** Birkaç ayı tek satırda toplar. */
    public static function sum(array $rows): array
    {
        $total = [];
        foreach (['income', ...array_keys(self::COSTS)] as $key) {
            $total[$key] = array_sum(array_column($rows, $key));
        }
        $kms = array_filter(array_column($rows, 'km'), fn ($km) => $km !== null);
        // Km'si bilinmeyen ayların gideri km maliyetini şişirmesin
        $measured = array_sum(array_map(fn ($row) => $row['km'] ? $row['cost'] : 0, $rows));

        return ['per_km' => array_sum($kms) > 0 ? $measured / array_sum($kms) : null] + self::finish($total + ['km' => $kms ? array_sum($kms) : null]);
    }

    private static function finish(array $row): array
    {
        $row['cost'] = array_sum(array_intersect_key($row, self::COSTS));
        $row['net'] = $row['income'] - $row['cost'];
        $row['per_km'] = $row['km'] ? $row['cost'] / $row['km'] : null;

        return $row;
    }

    private function addSalaries(array &$result, int $companyId, array $months): void
    {
        $payrolls = Payroll::where('company_id', $companyId)->whereIn('period_month', $months)->get();
        if ($payrolls->isEmpty()) {
            return;
        }
        $assignments = DriverVehicleAssignment::where('company_id', $companyId)->whereIn('driver_id', $payrolls->pluck('driver_id'))->get()->groupBy('driver_id');
        $current = Driver::withTrashed()->whereIn('id', $payrolls->pluck('driver_id'))->pluck('vehicle_id', 'id');

        foreach ($payrolls as $payroll) {
            $start = Carbon::parse($payroll->period_month.'-01');
            $end = $start->copy()->endOfMonth()->startOfDay();
            $days = [];
            foreach ($assignments[$payroll->driver_id] ?? [] as $assignment) {
                $first = $assignment->assigned_at->max($start);
                $last = ($assignment->unassigned_at ?? $end)->min($end);
                if ($first->lte($last)) {
                    $days[$assignment->vehicle_id] = ($days[$assignment->vehicle_id] ?? 0) + (int) $first->diffInDays($last) + 1;
                }
            }
            if (! $days && ! empty($current[$payroll->driver_id])) {
                $days = [$current[$payroll->driver_id] => 1];
            }
            foreach ($days as $vehicleId => $count) {
                if (isset($result[$vehicleId][$payroll->period_month])) {
                    $result[$vehicleId][$payroll->period_month]['salary'] += (float) $payroll->net_salary * $count / array_sum($days);
                }
            }
        }
    }

    /** Aylık km: ay sonundaki sayaç ile önceki ayın son sayacı arasındaki fark (yakıt ve bakım kayıtlarından). */
    private function addDistances(array &$result, int $companyId, array $vehicleIds, Carbon $to): void
    {
        $read = fn (string $model, string $date) => $model::where('company_id', $companyId)->whereIn('vehicle_id', $vehicleIds)->where('km', '>', 0)
            ->whereDate($date, '<=', $to->toDateString())->toBase()->get(['vehicle_id', $date.' as day', 'km']);
        $readings = $read(Fuel::class, 'date')->concat($read(VehicleMaintenance::class, 'service_date'))->filter(fn ($r) => $r->day)->sortBy('day')->groupBy('vehicle_id');

        foreach ($readings as $vehicleId => $rows) {
            $last = null;
            foreach ($rows->groupBy(fn ($r) => substr($r->day, 0, 7)) as $month => $inMonth) {
                $high = (int) $inMonth->max('km');
                $distance = $high - ($last ?? (int) $inMonth->min('km'));
                if ($distance > 0 && $distance <= self::MAX_MONTHLY_KM && isset($result[$vehicleId][$month])) {
                    $result[$vehicleId][$month]['km'] = $distance;
                }
                $last = $high;
            }
        }
    }
}
