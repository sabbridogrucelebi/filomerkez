<?php

namespace App\Services;

use App\Http\Controllers\TripController;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Fleet\Driver;
use App\Models\Fleet\Vehicle;
use App\Models\Fuel;
use App\Models\FuelStation;
use App\Models\Payroll;
use App\Models\PayrollLock;
use App\Models\TrafficPenalty;
use App\Models\Trip;
use App\Models\User;
use App\Models\VehicleMaintenance;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Ana sayfadaki iş paneli: yapılacaklar, bugün girilenler ve ayın parası.
 * Web ana sayfası ile mobil ana ekran aynı veriyi kullanır; kişi yalnız yetkili olduğu bölümü görür.
 */
class WorkPanelService
{
    private const MAINTENANCE_LIMIT_KM = 500;

    private const DOCUMENT_LIMIT_DAYS = 30;

    public function build(User $user): array
    {
        $tasks = $this->tasks($user);

        return [
            'tasks' => $tasks->all(),
            'late_count' => $tasks->where('level', 'late')->count(),
            'soon_count' => $tasks->where('level', 'soon')->count(),
            'check_count' => $tasks->where('level', 'check')->count(),
            'today' => $this->today($user),
            'money' => $this->money($user),
            'station_debts' => $this->stationDebts($user),
            'recent' => $this->recent($user),
        ];
    }

    private function tasks(User $user): Collection
    {
        $tasks = collect();
        if ($user->hasPermission('vehicles.view')) {
            $tasks = $tasks->concat($this->documentTasks($user, Vehicle::class));
        }
        if ($user->hasPermission('drivers.view')) {
            $tasks = $tasks->concat($this->documentTasks($user, Driver::class));
        }
        if ($user->hasPermission('maintenances.view')) {
            $tasks = $tasks->concat($this->maintenanceTasks($user));
        }
        if ($user->hasPermission('trips.view')) {
            $tasks = $tasks->concat($this->tripTasks($user));
        }
        if ($user->hasPermission('penalties.view')) {
            $tasks = $tasks->concat($this->penaltyTasks($user));
        }
        if ($user->hasPermission('fuels.view')) {
            $tasks = $tasks->concat($this->fuelTasks($user));
        }
        if ($user->hasPermission('payrolls.view')) {
            $tasks = $tasks->concat($this->payrollTasks($user));
        }

        // Önce gecikenler, sonra yaklaşanlar, en altta yakıt kontrolleri; her grupta en acil olan üstte
        $rank = ['late' => 0, 'soon' => 1, 'check' => 2];

        return $tasks->sort(fn ($a, $b) => [$rank[$a['level']], $a['order'], $a['title']] <=> [$rank[$b['level']], $b['order'], $b['title']])->values();
    }

    /** Aynı belge yenilendiyse yalnız en güncel olanı sayılır. */
    private function documentTasks(User $user, string $type): Collection
    {
        $isVehicle = $type === Vehicle::class;

        return Document::query()
            ->where('company_id', $user->company_id)
            ->where('documentable_type', $type)
            ->whereNull('archived_at')
            ->whereNotNull('end_date')
            ->with('documentable')
            ->orderByDesc('end_date')
            ->get()
            ->filter(fn ($doc) => $doc->documentable && $doc->documentable->is_active)
            ->unique(fn ($doc) => $doc->documentable_id.'_'.($doc->document_type ?: $doc->document_name))
            ->map(function ($doc) use ($isVehicle) {
                $end = Carbon::parse($doc->end_date)->startOfDay();
                $days = (int) round(now()->startOfDay()->diffInDays($end, false));
                if ($days > self::DOCUMENT_LIMIT_DAYS) {
                    return null;
                }
                $owner = $doc->documentable;

                return [
                    'key' => 'belge-'.$doc->id,
                    'kind' => 'belge',
                    'level' => $days < 0 ? 'late' : 'soon',
                    'order' => $days,
                    'title' => ($isVehicle ? $owner->plate : $owner->full_name).' · '.($doc->document_type ?: $doc->document_name),
                    'text' => ($days < 0 ? 'Bitti: ' : 'Bitiyor: ').$end->format('d.m.Y'),
                    'badge' => $days < 0 ? abs($days).' gün geçti' : ($days === 0 ? 'Bugün' : $days.' gün'),
                    'action' => 'Belgeyi yenile',
                    'url' => $isVehicle
                        ? route('vehicles.show', ['vehicle' => $owner->id, 'tab' => 'documents'])
                        : route('drivers.show', ['driver' => $owner->id, 'tab' => 'documents']),
                    'target' => $isVehicle
                        ? ['tab' => 'VehiclesTab', 'screen' => 'VehicleDocuments', 'params' => ['vehicleId' => $owner->id, 'vehicle' => ['id' => $owner->id, 'plate' => $owner->plate]]]
                        : ['tab' => 'MenuTab', 'screen' => 'PersonnelDetail', 'params' => ['id' => $owner->id]],
                ];
            })
            ->filter()
            ->values();
    }

    private function maintenanceTasks(User $user): Collection
    {
        $tasks = collect();
        $vehicles = Vehicle::withMaintenanceReadings()
            ->whereHas('maintenanceSetting')
            ->where('company_id', $user->company_id)
            ->where('is_active', true)
            ->get();

        foreach ($vehicles as $vehicle) {
            $status = $vehicle->maintenance_status;
            foreach (['oil' => ['Yağ bakımı', 'YAĞ BAKIMI'], 'lube' => ['Alt yağlama', 'ALT YAĞLAMA']] as $key => [$label, $type]) {
                $left = $status["{$key}_remaining"] ?? null;
                if (empty($status["has_{$key}_setting"]) || $left === null || $left > self::MAINTENANCE_LIMIT_KM) {
                    continue;
                }
                $km = number_format(abs($left), 0, ',', '.').' km';
                $tasks->push([
                    'key' => "bakim-{$vehicle->id}-{$key}",
                    'kind' => 'bakim',
                    'level' => $left < 0 ? 'late' : 'soon',
                    // Kilometreyi güne çevirip belgelerle aynı sırada gösterir (araç günde yaklaşık 200 km yapar)
                    'order' => (int) round($left / 200),
                    'title' => $vehicle->plate.' · '.$label,
                    'text' => 'Araç '.number_format((int) $status['current_km'], 0, ',', '.').' km\'de',
                    'badge' => $left < 0 ? $km.' geçti' : $km.' kaldı',
                    'action' => 'Bakım gir',
                    'url' => $user->hasPermission('maintenances.create')
                        ? route('maintenances.create', ['vehicle_id' => $vehicle->id, 'type' => $type])
                        : route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'maintenances']),
                    'target' => ['tab' => 'VehiclesTab', 'screen' => 'VehicleMaintenances', 'params' => ['vehicleId' => $vehicle->id, 'vehicle' => ['id' => $vehicle->id, 'plate' => $vehicle->plate]]],
                ]);
            }
        }

        return $tasks;
    }

    /**
     * Müşterinin son puantaj gününden düne kadar geçen, girilmemiş iş günleri.
     * 60 günden uzun süredir hiç kaydı olmayan müşteri (tatildeki okul gibi) çalışmıyor sayılır.
     */
    private function tripTasks(User $user): Collection
    {
        $last = Trip::query()
            ->join('customer_service_routes as r', 'r.id', '=', 'trips.service_route_id')
            ->where('trips.company_id', $user->company_id)
            ->where('r.is_active', true)
            ->whereNull('r.deleted_at')
            ->whereDate('trips.trip_date', '<=', now()->toDateString())
            ->groupBy('r.customer_id')
            ->selectRaw('r.customer_id as customer_id, max(trips.trip_date) as last_day')
            ->toBase()->get()->pluck('last_day', 'customer_id');

        $holidays = TripController::getHolidayMap(now()->year) + TripController::getHolidayMap(now()->year - 1);

        return Customer::where('company_id', $user->company_id)
            ->where('is_active', true)
            ->whereIn('id', $last->keys())
            ->get(['id', 'company_name'])
            ->map(function ($customer) use ($last, $holidays) {
                $lastDay = Carbon::parse($last[$customer->id])->startOfDay();
                if ($lastDay->lt(now()->subDays(60))) {
                    return null;
                }
                $missing = 0;
                for ($day = $lastDay->copy()->addDay(); $day->lt(now()->startOfDay()); $day->addDay()) {
                    if (! $day->isWeekend() && ! isset($holidays[$day->toDateString()])) {
                        $missing++;
                    }
                }
                if ($missing === 0) {
                    return null;
                }
                $first = $lastDay->copy()->addDay();

                return [
                    'key' => 'puantaj-'.$customer->id,
                    'kind' => 'puantaj',
                    'level' => $missing > 3 ? 'late' : 'soon',
                    'order' => -$missing,
                    'title' => $customer->company_name.' · Puantaj',
                    'text' => 'Son giriş: '.$lastDay->format('d.m.Y'),
                    'badge' => $missing.' iş günü boş',
                    'action' => 'Puantajı aç',
                    'url' => route('trips.index', ['customer_id' => $customer->id, 'month' => $first->month, 'year' => $first->year]),
                    'target' => ['tab' => 'MenuTab', 'screen' => 'Trips', 'params' => ['customer_id' => $customer->id, 'month' => $first->month, 'year' => $first->year]],
                ];
            })
            ->filter()
            ->values();
    }

    private function penaltyTasks(User $user): Collection
    {
        return TrafficPenalty::with('vehicle')
            ->where('company_id', $user->company_id)
            ->where('payment_status', '!=', 'paid')
            ->get()
            ->map(function ($penalty) {
                $deadline = Carbon::parse($penalty->penalty_date)->addMonth()->startOfDay();
                $days = (int) round(now()->startOfDay()->diffInDays($deadline, false));

                return [
                    'key' => 'ceza-'.$penalty->id,
                    'kind' => 'ceza',
                    'level' => $days < 0 ? 'late' : 'soon',
                    'order' => $days,
                    'title' => ($penalty->vehicle?->plate ?? 'Araç').' · Trafik cezası',
                    'text' => number_format((float) $penalty->penalty_amount, 2, ',', '.').' ₺, ödenmedi',
                    'badge' => $days < 0 ? 'İndirim bitti' : 'İndirime '.$days.' gün',
                    'action' => 'Cezayı aç',
                    'url' => route('traffic-penalties.edit', $penalty),
                    'target' => ['tab' => 'MenuTab', 'screen' => 'Penalties', 'params' => (object) []],
                ];
            });
    }

    /** Son 30 günde araç için belirlenen km/litre sınırının dışına çıkan son yakıt fişi. */
    private function fuelTasks(User $user): Collection
    {
        return Vehicle::where('company_id', $user->company_id)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNotNull('min_km_per_liter')->orWhereNotNull('max_km_per_liter'))
            ->with(['fuels' => fn ($q) => $q->orderByDesc('id')->limit(2)])
            ->get()
            ->map(function ($vehicle) use ($user) {
                [$new, $old] = [$vehicle->fuels[0] ?? null, $vehicle->fuels[1] ?? null];
                if (! $old || ! $new->km || ! $old->km || $new->km <= $old->km || $new->liters <= 0
                    || Carbon::parse($new->date)->lt(now()->subDays(30))) {
                    return null;
                }
                $rate = round(($new->km - $old->km) / $new->liters, 2);
                $low = $vehicle->min_km_per_liter && $rate < $vehicle->min_km_per_liter;
                if (! $low && ! ($vehicle->max_km_per_liter && $rate > $vehicle->max_km_per_liter)) {
                    return null;
                }
                $limit = (float) ($low ? $vehicle->min_km_per_liter : $vehicle->max_km_per_liter);
                $off = max(1, (int) round(abs($rate - $limit) / $limit * 100));
                $show = fn ($n) => str_replace('.', ',', (string) round($n, 2));

                return [
                    'key' => 'yakit-'.$new->id,
                    'kind' => 'yakit',
                    'level' => 'check',
                    'order' => -$off,
                    'title' => $vehicle->plate.' · '.($low ? 'Fazla yakıt' : 'Yakıt fişi şüpheli'),
                    'text' => Carbon::parse($new->date)->format('d.m.Y').' fişi: litrede '.$show($rate).' km, '.($low ? 'alt' : 'üst').' sınır '.$show($limit),
                    'badge' => '%'.$off.' sapma',
                    'action' => 'Fişi aç',
                    'url' => $user->hasPermission('fuels.edit') ? route('fuels.edit', $new->id) : route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'fuels']),
                    'target' => ['tab' => 'VehiclesTab', 'screen' => 'VehicleFuels', 'params' => ['vehicleId' => $vehicle->id, 'vehicle' => ['id' => $vehicle->id, 'plate' => $vehicle->plate]]],
                ];
            })
            ->filter()
            ->values();
    }

    private function payrollTasks(User $user): Collection
    {
        $month = now()->startOfMonth()->subMonth();
        if (now()->day < 5 || ! $user->isCompanyAdmin()
            || PayrollLock::where('company_id', $user->company_id)->where('period', $month->format('Y-m'))->value('is_locked')) {
            return collect();
        }

        return collect([[
            'key' => 'maas-'.$month->format('Y-m'),
            'kind' => 'maas',
            'level' => 'late',
            'order' => -(now()->day - 4),
            'title' => $month->locale('tr')->translatedFormat('F').' maaşları kapatılmadı',
            'text' => 'Kontrol edip dönemi kilitleyin',
            'badge' => (now()->day - 4).' gün geçti',
            'action' => 'Maaşları aç',
            'url' => route('payrolls.index', ['period' => $month->format('Y-m')]),
            'target' => ['tab' => 'MenuTab', 'screen' => 'Payrolls', 'params' => (object) []],
        ]]);
    }

    private function today(User $user): array
    {
        $day = now()->toDateString();
        $rows = [];
        if ($user->hasPermission('trips.view')) {
            $rows[] = ['label' => 'Puantaj', 'value' => Trip::where('company_id', $user->company_id)->whereDate('trip_date', $day)->count().' sefer', 'url' => route('trips.index')];
        }
        if ($user->hasPermission('fuels.view')) {
            $fuel = Fuel::where('company_id', $user->company_id)->whereDate('date', $day)->selectRaw('count(*) as n, coalesce(sum(liters), 0) as l')->toBase()->first();
            $rows[] = ['label' => 'Yakıt', 'value' => $fuel->n.' fiş'.($fuel->n ? ', '.number_format((float) $fuel->l, 0, ',', '.').' litre' : ''), 'url' => route('fuels.index')];
        }
        if ($user->hasPermission('maintenances.view')) {
            $rows[] = ['label' => 'Bakım', 'value' => VehicleMaintenance::where('company_id', $user->company_id)->whereDate('service_date', $day)->count().' kayıt', 'url' => route('maintenances.index')];
        }

        return $rows;
    }

    /** Raporlar sayfasıyla aynı hesap: sefer geliri; yakıt, maaş, bakım ve ceza gideri. */
    private function money(User $user): ?array
    {
        if (! $user->hasPermission('reports.view')) {
            return null;
        }
        $from = now()->startOfMonth()->subMonths(5)->toDateString();
        $to = now()->endOfMonth()->toDateString();
        $sum = fn ($model, $date, $amount) => $model::where('company_id', $user->company_id)
            ->whereBetween($date, [$from, $to])
            ->selectRaw("substr({$date}, 1, 7) as ay, sum({$amount}) as toplam")
            ->groupByRaw("substr({$date}, 1, 7)")->toBase()->pluck('toplam', 'ay');

        $income = $sum(Trip::class, 'trip_date', 'trip_price');
        $costs = [
            'Yakıt' => $sum(Fuel::class, 'date', 'total_cost'),
            'Maaş' => Payroll::where('company_id', $user->company_id)->where('period_month', '>=', substr($from, 0, 7))
                ->selectRaw('period_month as ay, sum(net_salary) as toplam')->groupBy('period_month')->toBase()->pluck('toplam', 'ay'),
            'Bakım' => $sum(VehicleMaintenance::class, 'service_date', 'amount'),
            'Ceza' => $sum(TrafficPenalty::class, 'penalty_date', 'penalty_amount'),
        ];

        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->startOfMonth()->subMonths($i);
            $key = $month->format('Y-m');
            $months[] = [
                'label' => $month->locale('tr')->translatedFormat('M'),
                'name' => $month->locale('tr')->translatedFormat('F Y'),
                'income' => (float) ($income[$key] ?? 0),
                'cost' => (float) collect($costs)->sum(fn ($c) => (float) ($c[$key] ?? 0)),
            ];
        }

        $key = now()->format('Y-m');
        $lastTrip = Trip::where('company_id', $user->company_id)->whereDate('trip_date', '<=', now()->toDateString())->max('trip_date');
        $notes = [];
        if ($lastTrip && Carbon::parse($lastTrip)->lt(now()->startOfDay()->subDays(3))) {
            $notes[] = 'Puantaj '.Carbon::parse($lastTrip)->locale('tr')->translatedFormat('j F').' gününde kaldı; bu ayın geliri eksik görünür.';
        }
        if (empty($costs['Maaş'][$key])) {
            $notes[] = 'Bu ayın maaşları henüz gidere girmedi.';
        }

        return [
            'month' => now()->locale('tr')->translatedFormat('F Y'),
            'income' => end($months)['income'],
            'cost' => end($months)['cost'],
            'cost_items' => collect($costs)->map(fn ($c, $label) => ['label' => $label, 'amount' => (float) ($c[$key] ?? 0)])->values()->all(),
            'months' => $months,
            'notes' => $notes,
        ];
    }

    private function stationDebts(User $user): array
    {
        if (! $user->hasPermission('fuel_stations.view')) {
            return [];
        }
        $pricing = app(FuelPricingService::class);

        return FuelStation::where('company_id', $user->company_id)->with(['fuels', 'payments'])->get()
            ->map(fn ($station) => [
                'name' => $station->name,
                'debt' => round((float) $pricing->summarizeFuels($station->fuels, $station)['net_total'] - (float) $station->payments->sum('amount'), 2),
                'url' => route('fuel-stations.statement', $station),
            ])
            ->filter(fn ($row) => $row['debt'] >= 1)
            ->sortByDesc('debt')->values()->all();
    }

    private function recent(User $user): array
    {
        if (! $user->hasPermission('logs.view')) {
            return [];
        }

        return ActivityLog::with('user:id,name')
            ->where('company_id', $user->company_id)
            ->whereNotIn('module', ['auth', 'Auth'])
            ->orderByDesc('created_at')->take(5)->get()
            ->map(fn ($log) => ['title' => $log->title, 'who' => $log->user?->name ?? 'Sistem', 'when' => $log->created_at?->locale('tr')->diffForHumans()])
            ->all();
    }
}
