<?php

namespace App\Http\Controllers;

use ZipArchive;
use App\Models\VehicleAccident;
use App\Models\VehicleTire;
use App\Services\VehicleAlerts;
use App\Services\VehicleEconomy;
use App\Services\VehicleListPdf;
use App\Models\Fuel;
use App\Models\Trip;
use App\Models\Document;
use App\Models\FuelStation;
use App\Models\TrafficPenalty;
use Illuminate\Http\Request;
use App\Exports\VehiclesExport;
use App\Models\Fleet\Vehicle;
use App\Models\VehicleMaintenance;
use App\Models\Fleet\VehicleImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\ArventoService;
use App\Models\VehicleTrackingSetting;
use App\Models\Fleet\Driver;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        // Güvenlik: Route middleware'de permission:vehicles.view kontrolü var
        // ama burada ikinci bir güvenlik halkası ekliyoruz (defense-in-depth)
        if (!auth()->user()->hasPermission('vehicles.view')) {
            abort(403, 'Bu sayfayı görüntüleme yetkiniz yok.');
        }

        // Filtre girdilerini whitelist ile temizle (XSS / SQLi karşıtı)
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type'   => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:active,passive,all'],
            'filter' => ['nullable', 'in:upcoming_inspection,upcoming_insurance,upcoming_kasko,upcoming_maintenance,has_imm,high_fuel,no_driver'],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $type   = trim((string) ($filters['type'] ?? ''));
        $status = $filters['status'] ?? 'all';
        $specialFilter = $filters['filter'] ?? null;

        // Muayene / Sigorta uyarıları: araç detayındaki "Kritik Takvim" ile aynı etkin tarih mantığı
        $companyId = auth()->user()->company_id;
        $deadlines = VehicleAlerts::deadlines($companyId)->groupBy('kind');
        $fuelAlerts = VehicleAlerts::fuel($companyId);
        $imm = VehicleAlerts::imm($companyId);
        $maintenanceIds = $specialFilter === 'upcoming_maintenance' ? Vehicle::maintenanceAlertIds() : [];
        $withoutDriver = fn ($q) => $q->where('is_active', true)->whereDoesntHave('drivers', fn ($d) => $d->where('is_active', true));

        $vehicles = Vehicle::withMaintenanceReadings()->fleet()
            ->with([
                'drivers' => fn ($q) => $q->where('is_active', true)->latest('id'),
            ])
            ->when($search !== '', function ($q) use ($search) {
                // like için % ve _ kaçırma
                $needle = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
                $q->where(function ($qq) use ($needle) {
                    $qq->whereRaw("REPLACE(plate, ' ', '') LIKE ?", [str_replace(' ', '', $needle)])
                       ->orWhere('brand', 'like', $needle)
                       ->orWhere('model', 'like', $needle)
                       ->orWhere('chassis_no', 'like', $needle)
                       ->orWhere('engine_no', 'like', $needle)
                       ->orWhereHas('drivers', fn ($d) => $d->where('is_active', true)->where('full_name', 'like', $needle));
                });
            })
            ->when($type !== '', fn ($q) => $q->where('vehicle_type', $type))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'passive', fn ($q) => $q->where('is_active', false))
            ->when(in_array($specialFilter, ['upcoming_inspection', 'upcoming_insurance', 'upcoming_kasko'], true), fn ($q) => $q->whereIn('id', ($deadlines[substr($specialFilter, 9)] ?? collect())->pluck('vehicle.id')))
            ->when($specialFilter === 'has_imm', fn ($q) => $q->whereIn('id', $imm->keys()))
            ->when($specialFilter === 'high_fuel', fn ($q) => $q->whereIn('id', $fuelAlerts->keys()))
            ->when($specialFilter === 'upcoming_maintenance', fn ($q) => $q->whereIn('id', $maintenanceIds))
            ->when($specialFilter === 'no_driver', $withoutDriver)
            ->orderByCPlateNumber()
            ->paginate(100)
            ->withQueryString();

        // KPI İstatistikleri
        $kpi = [
            'total' => Vehicle::fleet()->count(),
            'passive' => Vehicle::fleet()->where('is_active', false)->count(),
            'upcoming_inspection' => count($deadlines['inspection'] ?? []),
            'upcoming_insurance' => count($deadlines['insurance'] ?? []),
            'upcoming_kasko' => count($deadlines['kasko'] ?? []),
            'high_fuel' => $fuelAlerts->count(),
            'has_imm' => $imm->count(),
            'no_driver' => Vehicle::fleet()->where($withoutDriver)->count(),
            'types' => Vehicle::fleet()->whereNotNull('vehicle_type')->where('vehicle_type', '!=', '')
                ->selectRaw('vehicle_type, count(*) as count')->groupBy('vehicle_type')->orderByDesc('count')->pluck('count', 'vehicle_type')->toArray(),
        ];

        // Süzgeç açıkken aracın neden listede olduğu kartında yazar
        $reasons = match ($specialFilter) {
            'upcoming_inspection', 'upcoming_insurance', 'upcoming_kasko' => ($deadlines[substr($specialFilter, 9)] ?? collect())->mapWithKeys(fn ($row) => [$row['vehicle']->id => [
                ($row['days'] < 0 ? abs($row['days']).' gün geçti' : ($row['days'] === 0 ? 'Bugün bitiyor' : $row['days'].' gün kaldı')), $row['days'] < 0 ? 'is-bad' : 'is-warn',
            ]]),
            'has_imm' => $imm->map(function ($date) {
                $days = $date ? (int) round(now()->startOfDay()->diffInDays($date->copy()->startOfDay(), false)) : null;

                return $date ? [$days === 0 ? 'Bugün bitiyor' : "{$days} gün kaldı", $days <= 30 ? 'is-warn' : 'is-ok'] : ['Tarih yok', ''];
            }),
            'high_fuel' => $fuelAlerts->map(fn ($row) => ["%{$row['percent']} fazla", 'is-bad']),
            'upcoming_maintenance' => $vehicles->getCollection()->mapWithKeys(function ($vehicle) {
                $care = $vehicle->maintenance_status;
                $left = collect(['oil' => 'Yağ değişimi', 'lube' => 'Alt yağlama'])->map(fn ($label, $kind) => [$label, $care["{$kind}_remaining"]])
                    ->filter(fn ($row, $kind) => $row[1] !== null && $row[1] < Vehicle::MAINTENANCE_ALERT_KM[$kind])->sortBy(1)->first();

                return $left ? [$vehicle->id => [$left[0].' '.number_format(abs($left[1]), 0, ',', '.').($left[1] < 0 ? ' km geçti' : ' km kaldı'), $left[1] < 0 ? 'is-bad' : 'is-warn']] : [];
            }),
            default => [],
        };

        return view('vehicles.index', compact('vehicles', 'filters', 'kpi', 'reasons'));
    }

    /** Bütün araçların seçilen aydaki kazancı ve km maliyeti. */
    public function costs(Request $request, VehicleEconomy $economy)
    {
        abort_unless($request->user()->hasPermission('vehicles.view'), 403, 'Bu sayfayı görüntüleme yetkiniz yok.');
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = \Carbon\Carbon::parse(($request->input('month') ?: now()->format('Y-m')).'-01');

        $vehicles = Vehicle::fleet()->get(['id', 'plate'])->keyBy('id');
        $rows = collect($economy->monthly($request->user()->company_id, $vehicles->keys()->all(), $month, $month))
            ->map(fn ($months, $id) => [$vehicles[$id], reset($months)])
            ->filter(fn ($row) => $row[1]['income'] || $row[1]['cost'] || $row[1]['km'])->sortBy(fn ($row) => $row[1]['net'])->values();

        return view('vehicles.costs', ['month' => $month, 'rows' => $rows, 'total' => $economy::sum($rows->pluck(1)->all())]);
    }

    /**
     * Toplu araç ekleme için Excel şablonu indir.
     */
    public function downloadTemplate()
    {
        if (!auth()->user()->hasPermission('vehicles.create')) {
            abort(403, 'Bu işlemi yapma yetkiniz yok.');
        }

        return Excel::download(new \App\Exports\VehicleTemplateExport, 'arac_ekleme_sablonu.xlsx');
    }

    /**
     * Toplu araç ekleme Excel içe aktarımı.
     */
    public function import(Request $request)
    {
        if (!auth()->user()->hasPermission('vehicles.create')) {
            abort(403, 'Bu işlemi yapma yetkiniz yok.');
        }

        $request->validate([
            'excel_file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            Excel::import(new \App\Imports\VehiclesImport, $request->file('excel_file'));
            return redirect()->route('vehicles.index')->with('success', 'Toplu araç ekleme işlemi başarıyla tamamlandı.');
        } catch (\Exception $e) {
            return redirect()->route('vehicles.index')->with('error', 'Dosya yüklenirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    /**
     * Bir araca tek tıkla şoför atar. Driver modelindeki vehicle_id güncellenir.
     *
     * Güvenlik:
     *  - Route middleware: permission:vehicles.edit
     *  - Driver aynı firmada olmalı (BelongsToCompany global scope zaten
     *    garanti eder, yine de validation "exists" kuralı kullanılır).
     *  - Araç ve şoför company_id eşleşmesi ekstra kontrolle doğrulanır.
     */
    public function assignDriver(Request $request, Vehicle $vehicle)
    {
        if (!auth()->user()->hasPermission('vehicles.edit')) {
            abort(403, 'Bu işlemi yapma yetkiniz yok.');
        }

        $validated = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'keep_current' => ['nullable', 'boolean'],
        ]);

        $driver = Driver::findOrFail($validated['driver_id']);

        // Çifte kilit: Şoförün ve aracın aynı firmaya ait olduğunu doğrula.
        if ($driver->company_id !== $vehicle->company_id
            || $driver->company_id !== auth()->user()->company_id) {
            abort(403, 'Bu şoförü bu araca atama yetkiniz yok.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $driver, $vehicle) {
            if (!$request->boolean('keep_current')) {
                $vehicle->drivers()->where('is_active', true)->whereKeyNot($driver->id)->get()->each->moveToVehicle(null);
            }
            if ((int) $driver->vehicle_id !== (int) $vehicle->id) {
                $driver->moveToVehicle($vehicle->id);
            }
        });

        return back()
            ->with('success', $driver->full_name . ' isimli personel ' . $vehicle->plate . ' plakalı araca başarıyla atandı.');
    }

    public function exportExcel()
    {
        if (!auth()->user()->hasPermission('vehicles.view')) {
            abort(403, 'Bu işlemi yapma yetkiniz yok.');
        }
        $fileName = 'Araclar_' . now()->format('d-m-Y_H-i') . '.xlsx';

        // Aktivite Kaydı
        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'exported',
            'subject_type' => Vehicle::class,
            'title'        => 'Araç Listesi Dışa Aktarıldı',
            'description'  => 'Tüm araç listesi Excel formatında indirildi.',
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return Excel::download(new VehiclesExport(), $fileName);
    }

    public function exportPdf()
    {
        abort_unless(auth()->user()->hasPermission('vehicles.view'), 403, 'Bu işlemi yapma yetkiniz yok.');

        \App\Models\ActivityLog::create([
            'company_id' => auth()->user()->company_id,
            'user_id' => auth()->id(),
            'module' => 'vehicles',
            'action' => 'exported',
            'subject_type' => Vehicle::class,
            'title' => 'Araç Listesi Dışa Aktarıldı',
            'description' => 'Tüm araç listesi PDF formatında indirildi.',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return VehicleListPdf::make(auth()->user()->company_id)->download('Araclar_'.now()->format('d-m-Y_H-i').'.pdf');
    }

    public function show(Vehicle $vehicle)
    {
        // Sekmeler kendi modülünün yetkisine bağlı (mobil API ile aynı)
        $user = auth()->user();
        $tabs = array_keys(array_filter([
            'general' => true,
            'documents' => $user->hasPermission('documents.view'),
            'fuels' => $user->hasPermission('fuels.view'),
            'maintenances' => $user->hasPermission('maintenances.view'),
            'tires' => $user->hasPermission('maintenances.view'),
            'accidents' => $user->hasPermission('maintenances.view'),
            'penalties' => $user->hasPermission('penalties.view'),
            'economy' => $user->hasPermission('financials.view'),
            'reports' => $user->hasPermission('reports.view'),
            'images' => true,
        ]));
        $tab = in_array(request('tab'), $tabs, true) ? request('tab') : 'general';

        if ($tab === 'images' && !$vehicle->public_image_upload_token) {
            $vehicle->update(['public_image_upload_token' => Str::random(40)]);
        }

        $economy = null;
        if (in_array($tab, ['general', 'economy'], true) && $user->hasPermission('financials.view')) {
            $months = app(VehicleEconomy::class)->monthly($vehicle->company_id, [$vehicle->id], now()->startOfMonth()->subMonths(11), now())[$vehicle->id];
            $economy = ['months' => $months, 'total' => VehicleEconomy::sum($months)];
        }
        $fuelAlert = in_array($tab, ['general', 'fuels'], true) && $user->hasPermission('fuels.view') ? VehicleAlerts::fuel($vehicle->company_id, $vehicle->id)->first() : null;
        $tires = $tab === 'tires' ? VehicleTire::where('vehicle_id', $vehicle->id)->orderByRaw('removed_at is not null')->orderByDesc('installed_at')->get() : null;
        $accidents = $tab === 'accidents' ? VehicleAccident::with('driver:id,full_name')->where('vehicle_id', $vehicle->id)->orderByDesc('happened_at')->get() : null;
        $accidentDrivers = $tab === 'accidents' ? Driver::orderBy('full_name')->get(['id', 'full_name']) : null;

        $fuelData = $tab === 'fuels' ? $this->fuelTab($vehicle) : null;

        // Belge türü sıralama önceliği
        $docTypeOrder = [
            'Ruhsat' => 1,
            'Muayene' => 2,
            'Sigorta' => 3,
            'Kasko' => 4,
            'Egzoz' => 5,
            'Koltuk Sigortası' => 6,
            'İMM Poliçesi' => 7,
            'Vergi / Harç' => 8,
            'Diğer' => 9,
        ];

        $allVehicleDocuments = $vehicle->documents()->get();

        $activeVehicleDocuments = $allVehicleDocuments->filter(function ($doc) {
            return is_null($doc->archived_at)
                && (is_null($doc->end_date) || $doc->end_date->startOfDay()->gte(now()->startOfDay()));
        })->sortBy(function ($doc) use ($docTypeOrder) {
            return $docTypeOrder[$doc->document_type] ?? 99;
        })->values();

        $archivedVehicleDocuments = $allVehicleDocuments->filter(function ($doc) {
            return !is_null($doc->archived_at)
                || (!is_null($doc->end_date) && $doc->end_date->startOfDay()->lt(now()->startOfDay()));
        })->sortBy(function ($doc) use ($docTypeOrder) {
            return $docTypeOrder[$doc->document_type] ?? 99;
        })->values();

        $assignedDrivers = $vehicle->drivers()->where('is_active', true)->latest('id')->get();

        $vehicleMaintenances = VehicleMaintenance::query()
            ->where('vehicle_id', $vehicle->id)
            ->latest('service_date')
            ->latest('id')
            ->get();

        $vehiclePenalties = TrafficPenalty::query()
            ->where('vehicle_id', $vehicle->id)
            ->latest('penalty_date')
            ->latest('id')
            ->get();

        $vehicleImages = $vehicle->images()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get();

        // Raporlar Sekmesi Verisi: Ay Ay Müşteri Bazlı Puantaj (Çalışma)
        $reportsMonth = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) request('reports_month')) ? request('reports_month') : now()->format('Y-m');
        $reportsStartDate = \Carbon\Carbon::parse($reportsMonth . '-01')->startOfMonth();
        $reportsEndDate = $reportsStartDate->copy()->endOfMonth();

        $vehicleTrips = Trip::with(['serviceRoute.customer'])
            ->where(function ($q) use ($vehicle) {
                $q->where('vehicle_id', $vehicle->id)
                  ->orWhere('morning_vehicle_id', $vehicle->id)
                  ->orWhere('evening_vehicle_id', $vehicle->id);
            })
            ->whereBetween('trip_date', [$reportsStartDate, $reportsEndDate])
            ->get();

        $monthlyReports = [];
        $reportTotals = ['morning' => 0, 'evening' => 0, 'income' => 0];

        foreach ($vehicleTrips as $trip) {
            $route = $trip->serviceRoute;
            if (!$route) continue;
            $customer = $route->customer;
            $customerId = $customer ? $customer->id : 0;
            $customerName = $customer ? $customer->company_name : 'Diğer Seferler';

            if (!isset($monthlyReports[$customerId])) {
                $monthlyReports[$customerId] = [
                    'customer_name' => $customerName,
                    'morning_count' => 0,
                    'evening_count' => 0,
                    'total_price' => 0,
                ];
            }

            $didMorning = false;
            if ($trip->morning_vehicle_id == $vehicle->id) {
                $didMorning = true;
            } elseif ($trip->vehicle_id == $vehicle->id && !$trip->morning_vehicle_id && ($route->service_type == 'morning' || $route->service_type == 'both')) {
                $didMorning = true;
            }

            $didEvening = false;
            if ($trip->evening_vehicle_id == $vehicle->id) {
                $didEvening = true;
            } elseif ($trip->vehicle_id == $vehicle->id && !$trip->evening_vehicle_id && ($route->service_type == 'evening' || $route->service_type == 'both')) {
                $didEvening = true;
            }

            if ($didMorning) {
                $monthlyReports[$customerId]['morning_count']++;
                $reportTotals['morning']++;
            }
            if ($didEvening) {
                $monthlyReports[$customerId]['evening_count']++;
                $reportTotals['evening']++;
            }

            // Aracın asıl trip'i ise trip_price'ı da ekleyelim (ya da sabah/akşam fiyatını)
            if ($trip->vehicle_id == $vehicle->id) {
                $price = $trip->trip_price ?? 0;
                $monthlyReports[$customerId]['total_price'] += $price;
                $reportTotals['income'] += $price;
            }
        }

        $monthlyReports = collect($monthlyReports)->values();

        $allVehicleTrips = Trip::with(['morningDriver', 'eveningDriver', 'driver'])
            ->where('company_id', $vehicle->company_id)
            ->where(function ($q) use ($vehicle) {
                $q->where('vehicle_id', $vehicle->id)
                  ->orWhere('morning_vehicle_id', $vehicle->id)
                  ->orWhere('evening_vehicle_id', $vehicle->id);
            })->get();

        $historyMap = [];
        $defaultDriver = $vehicle->drivers->where('is_active', true)->first() ?? $vehicle->drivers->first();

        foreach ($allVehicleTrips as $trip) {
            $driversDrove = [];
            
            $mVehicleId = $trip->morning_vehicle_id ?? $trip->vehicle_id;
            $eVehicleId = $trip->evening_vehicle_id ?? $trip->vehicle_id;
            
            // Morning
            if ($mVehicleId == $vehicle->id) {
                $dId = $trip->morning_driver_id;
                $dModel = $trip->morningDriver;
                
                if (!$dId && $trip->driver_id) {
                    $isAmbiguous = $mVehicleId && $eVehicleId && ($mVehicleId != $eVehicleId);
                    if ($isAmbiguous) {
                        if ($trip->driver?->vehicle_id == $vehicle->id) {
                            $dId = $trip->driver_id;
                            $dModel = $trip->driver;
                        }
                    } else {
                        $dId = $trip->driver_id;
                        $dModel = $trip->driver;
                    }
                }
                
                if (!$dId) {
                    $dId = $defaultDriver?->id;
                    $dModel = $defaultDriver;
                }
                
                if ($dId) {
                    $driversDrove[] = ['id' => $dId, 'model' => $dModel];
                }
            }
            
            // Evening
            if ($eVehicleId == $vehicle->id) {
                $dId = $trip->evening_driver_id;
                $eModel = $trip->eveningDriver;
                
                if (!$dId && $trip->driver_id) {
                    $isAmbiguous = $mVehicleId && $eVehicleId && ($mVehicleId != $eVehicleId);
                    if ($isAmbiguous) {
                        if ($trip->driver?->vehicle_id == $vehicle->id) {
                            $dId = $trip->driver_id;
                            $eModel = $trip->driver;
                        }
                    } else {
                        $dId = $trip->driver_id;
                        $eModel = $trip->driver;
                    }
                }
                
                if (!$dId) {
                    $dId = $defaultDriver?->id;
                    $eModel = $defaultDriver;
                }
                
                if ($dId) {
                    $driversDrove[] = ['id' => $dId, 'model' => $eModel];
                }
            }
            
            $driversDrove = collect($driversDrove)->unique('id')->all();
            
            foreach ($driversDrove as $d) {
                $dId = $d['id'];
                if (!$dId) continue;
                if (!isset($historyMap[$dId])) {
                    $historyMap[$dId] = ['driver' => $d['model'], 'start' => $trip->trip_date, 'end' => $trip->trip_date, 'count' => 0];
                }
                $historyMap[$dId]['count']++;
                if ($trip->trip_date < $historyMap[$dId]['start']) $historyMap[$dId]['start'] = $trip->trip_date;
                if ($trip->trip_date > $historyMap[$dId]['end']) $historyMap[$dId]['end'] = $trip->trip_date;
            }
        }
        $driverHistory = collect($historyMap)->sortByDesc('end')->values();

        $currentKm = $vehicle->latestKm();
        $availableDrivers = $tab === 'general' && $user->hasPermission('vehicles.edit') ? $this->assignableDrivers() : collect();

        $publicImageUploadUrl = $tab === 'images' ? route('vehicles.public-images.form', [
            'vehicle' => $vehicle->id,
            'token' => $vehicle->public_image_upload_token,
        ]) : null;

        return view('vehicles.show', compact(
            'vehicle',
            'economy',
            'fuelAlert',
            'tires',
            'accidents',
            'accidentDrivers',
            'tab',
            'tabs',
            'fuelData',
            'availableDrivers',
            'activeVehicleDocuments',
            'archivedVehicleDocuments',
            'assignedDrivers',
            'currentKm',
            'vehicleMaintenances',
            'vehiclePenalties',
            'vehicleImages',
            'publicImageUploadUrl',
            'reportsMonth',
            'monthlyReports',
            'reportTotals',
            'driverHistory'
        ));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('vehicles.create')) {
            abort(403, 'Araç ekleme yetkiniz bulunmuyor.');
        }

        $company = auth()->user()->company;
        if ($company->hasPackageQuota() && !is_null($company->max_vehicles) && $company->vehicles()->count() >= $company->max_vehicles) {
            return redirect()->route('vehicles.index')->with('error', 'Lisans paketinize ait maksimum araç kotasına (' . $company->max_vehicles . ' Araç) ulaştınız. Yeni araç ekleyebilmek için lütfen sistem yöneticisi ile iletişime geçerek lisansınızı yükseltin.');
        }

        return view('vehicles.create');
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.create'), 403);

        $company = auth()->user()->company;
        if ($company->hasPackageQuota() && !is_null($company->max_vehicles) && $company->vehicles()->count() >= $company->max_vehicles) {
            return redirect()->back()->with('error', 'Lisans paketinize ait maksimum araç kotasına (' . $company->max_vehicles . ' Araç) ulaştınız. Yeni araç ekleyebilmek için lütfen sistem yöneticisi ile iletişime geçerek lisansınızı yükseltin.')->withInput();
        }

        $data = $request->validate($this->vehicleRules());

        if (($data['color'] ?? null) !== 'Diğer') {
            $data['other_color'] = null;
        }

        $data['company_id'] = auth()->user()->company_id;
        $data['is_active'] = $request->boolean('is_active');
        $data['public_image_upload_token'] = Str::random(40);

        $vehicle = Vehicle::create($data);

        // Aktivite Kaydı
        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'created',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Yeni Araç Eklendi',
            'description'  => "{$vehicle->plate} plakalı yeni araç sisteme tanımlandı.",
            'new_values'   => $data,
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('success', 'Araç eklendi. Şimdi belgelerini ve fotoğraflarını yükleyebilirsiniz.');
    }

    public function edit(Vehicle $vehicle)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.edit'), 403);
        return view('vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.edit'), 403);

        $data = $request->validate($this->vehicleRules($vehicle));

        if (($data['color'] ?? null) !== 'Diğer') {
            $data['other_color'] = null;
        }

        $data['is_active'] = $request->boolean('is_active');

        if (!$vehicle->public_image_upload_token) {
            $data['public_image_upload_token'] = Str::random(40);
        }

        $oldData = $vehicle->toArray();
        $vehicle->update($data);

        // Aktivite Kaydı
        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'updated',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Araç Güncellendi',
            'description'  => "{$vehicle->plate} plakalı araç bilgileri güncellendi.",
            'old_values'   => $oldData,
            'new_values'   => $data,
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', $vehicle)
            ->with('success', 'Araç bilgileri güncellendi.');
    }

    public function uploadImage(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'title' => 'nullable|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:20480',
            'is_featured' => 'nullable|boolean',
            'image_type' => 'nullable|string|max:50',
        ]);

        $path = $request->file('image')->store('vehicle-images', 'public');

        $isFeatured = $request->boolean('is_featured');

        if ($isFeatured || $vehicle->images()->count() === 0) {
            $vehicle->images()->update(['is_featured' => false]);
            $isFeatured = true;
        }

        $imageType = $data['image_type'] ?? 'other';

        $image = $vehicle->images()->create([
            'title' => $data['title'] ?? $this->resolveImageTypeLabel($imageType),
            'file_path' => $path,
            'is_featured' => $isFeatured,
            'sort_order' => 0,
            'image_type' => $imageType,
            'upload_source' => 'panel',
        ]);

        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'image_uploaded',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Araç Resmi Yüklendi',
            'description'  => "{$vehicle->plate} plakalı araca yeni bir resim eklendi.",
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'images'])
            ->with('success', 'Araç resmi başarıyla yüklendi.');
    }

    public function publicImageUploadForm(Vehicle $vehicle, string $token)
    {
        abort_unless($vehicle->public_image_upload_token && hash_equals($vehicle->public_image_upload_token, $token), 404);

        $imageTypeOptions = $this->imageTypeOptions();

        return view('vehicles.public-upload', compact('vehicle', 'token', 'imageTypeOptions'));
    }

    public function publicImageUploadStore(Request $request, Vehicle $vehicle, string $token)
    {
        abort_unless($vehicle->public_image_upload_token && hash_equals($vehicle->public_image_upload_token, $token), 404);

        $data = $request->validate([
            'image_type' => 'required|string|in:front,right_side,left_side,rear,interior_1,interior_2,dashboard,other',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:20480',
        ]);

        $path = $request->file('image')->store('vehicle-images', 'public');

        $imageType = $data['image_type'];
        $typeLabel = $this->resolveImageTypeLabel($imageType);

        $existingCount = $vehicle->images()
            ->where('image_type', $imageType)
            ->count();

        $title = $typeLabel;
        if ($existingCount > 0 && $imageType === 'other') {
            $title .= ' #' . ($existingCount + 1);
        }

        $isFeatured = $vehicle->images()->count() === 0;

        if ($isFeatured) {
            $vehicle->images()->update(['is_featured' => false]);
        }

        $vehicle->images()->create([
            'company_id' => $vehicle->company_id,
            'title' => $title,
            'file_path' => $path,
            'is_featured' => $isFeatured,
            'sort_order' => 0,
            'image_type' => $imageType,
            'upload_source' => 'driver_link',
        ]);

        return redirect()
            ->route('vehicles.public-images.form', ['vehicle' => $vehicle->id, 'token' => $token])
            ->with('success', $typeLabel . ' başarıyla yüklendi.');
    }

    public function adminFastPhotoUpload()
    {
        if (!auth()->user()->hasPermission('vehicles.view')) {
            abort(403);
        }

        $vehicles = Vehicle::fleet()->where('is_active', true)->orderByCPlateNumber()->get();
        $vehicles->whereNull('public_image_upload_token')->each(fn ($v) => $v->update(['public_image_upload_token' => Str::random(40)]));

        return view('vehicles.admin-fast-upload-select', compact('vehicles'));
    }

    public function setFeaturedImage(Vehicle $vehicle, VehicleImage $image)
    {
        if ($image->vehicle_id !== $vehicle->id) {
            abort(404);
        }

        $vehicle->images()->update(['is_featured' => false]);
        $image->update(['is_featured' => true]);

        return redirect()
            ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'images'])
            ->with('success', 'Vitrin resmi güncellendi.');
    }

    public function deleteImage(Vehicle $vehicle, VehicleImage $image)
    {
        if ((int) $image->vehicle_id !== (int) $vehicle->id) {
            abort(404);
        }

        $wasFeatured = $image->is_featured;

        $image->delete();

        if ($wasFeatured) {
            $nextImage = $vehicle->images()->first();
            if ($nextImage) {
                $nextImage->update(['is_featured' => true]);
            }
        }

        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'image_deleted',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Araç Resmi Silindi',
            'description'  => "{$vehicle->plate} plakalı aracın bir resmi silindi.",
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'images'])
            ->with('success', 'Araç resmi silindi.');
    }

    public function uploadDocument(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate([
            'document_name' => 'required|string|max:255',
            'document_type' => 'required|string|max:255',
            'issuer_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx|max:20480',
            'notes' => 'nullable|string',
        ]);

        $filePath = null;

        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('vehicle-documents', 'public');
        }

        $vehicle->documents()
            ->whereNull('archived_at')
            ->where('document_type', $data['document_type'])
            ->update(['archived_at' => now()]);

        $vehicle->documents()->create([
            'company_id' => auth()->user()->company_id,
            'document_name' => $data['document_name'],
            'document_type' => $data['document_type'],
            'issuer_name' => $data['issuer_name'] ?? null,
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'archived_at' => null,
            'file_path' => $filePath,
            'notes' => $data['notes'] ?? null,
        ]);

        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'document_uploaded',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Araç Belgesi Eklendi',
            'description'  => "{$vehicle->plate} plakalı araca '{$data['document_name']}' belgesi eklendi.",
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents'])
            ->with('success', 'Belge başarıyla kaydedildi.');
    }

    public function deleteDocument(Vehicle $vehicle, Document $document)
    {
        if ((int) $document->documentable_id !== (int) $vehicle->id || $document->documentable_type !== Vehicle::class) {
            abort(404);
        }

        $document->delete();

        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'document_deleted',
            'subject_type' => Vehicle::class,
            'subject_id'   => $vehicle->id,
            'title'        => 'Araç Belgesi Silindi',
            'description'  => "{$vehicle->plate} plakalı aracın bir belgesi silindi.",
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()
            ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents'])
            ->with('success', 'Araç belgesi silindi.');
    }

    public function downloadDocumentsZip(Vehicle $vehicle)
    {
        $documents = $vehicle->documents()->whereNotNull('file_path')->get();

        $validDocs = $documents->filter(function ($doc) {
            return !empty($doc->file_path) && Storage::disk('public')->exists($doc->file_path);
        });

        if ($validDocs->isEmpty()) {
            return redirect()
                ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents'])
                ->with('error', 'İndirilecek belge dosyası bulunamadı. Lütfen önce belgelere dosya yükleyin.');
        }

        $safePlate = \Illuminate\Support\Str::slug($vehicle->plate, '');
        $todayDate = now()->format('d-m-Y');
        $zipFileName = $safePlate . '_' . $todayDate . '_Arac_Evraklari.zip';
        $zipPath = storage_path('app/temp_' . time() . '_' . $zipFileName);

        $zip = new \ZipArchive();

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return redirect()
                ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents'])
                ->with('error', 'ZIP dosyası oluşturulamadı. Sunucu izinlerini kontrol edin.');
        }

        $filesAdded = 0;
        foreach ($validDocs as $document) {
            $absolutePath = Storage::disk('public')->path($document->file_path);
            
            if (file_exists($absolutePath)) {
                $extension = pathinfo($absolutePath, PATHINFO_EXTENSION);
                if (empty($extension)) {
                    $extension = 'pdf'; // Fallback extension
                }

                $folder = (!is_null($document->archived_at) || (!is_null($document->end_date) && $document->end_date->isPast()))
                    ? 'Arsiv_Belgeler'
                    : 'Aktif_Belgeler';

                $safeName = \Illuminate\Support\Str::slug($document->document_name ?: 'Belge');
                $safeType = \Illuminate\Support\Str::slug($document->document_type ?: 'Dosya');

                $fileNameInZip = $folder . '/' . $safeName . '_' . $safeType . '.' . $extension;

                $zip->addFile($absolutePath, $fileNameInZip);
                $filesAdded++;
            }
        }

        if ($filesAdded === 0) {
            $zip->close();
            @unlink($zipPath);
            return redirect()
                ->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'documents'])
                ->with('error', 'Belgelerin fiziksel dosyaları sunucuda bulunamadı.');
        }

        $zip->close();

        return response()->download($zipPath, $zipFileName, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="' . $zipFileName . '"'
        ])->deleteFileAfterSend(true);
    }

    public function destroy(Vehicle $vehicle)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.delete'), 403);

        $plate = $vehicle->plate;

        // Kayıt geri alınabilir biçimde silinir; fotoğraf ve belge dosyaları bu yüzden diskte kalır
        $vehicle->drivers()->get()->each->moveToVehicle(null);
        $vehicle->delete();

        // Aktivite Kaydı
        \App\Models\ActivityLog::create([
            'company_id'   => auth()->user()->company_id,
            'user_id'      => auth()->id(),
            'module'       => 'vehicles',
            'action'       => 'deleted',
            'subject_type' => Vehicle::class,
            'title'        => 'Araç Silindi',
            'description'  => "{$plate} plakalı araç listeden kaldırıldı.",
            'ip_address'   => request()->ip(),
            'user_agent'   => request()->userAgent(),
        ]);

        return redirect()->route('vehicles.index')->with('success', $plate . ' plakalı araç silindi.');
    }

    private function assignableDrivers()
    {
        return Driver::where('is_active', true)->with('vehicle:id,plate')->orderBy('full_name')
            ->get(['id', 'full_name', 'phone', 'vehicle_id']);
    }

    /** Yakıt sekmesi: km farkı tüm kayıtlardan hesaplanır, süzgeç sonra uygulanır. */
    private function fuelTab(Vehicle $vehicle): array
    {
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request($key)) ? request($key) : null;
        $filters = [
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) request('fuel_month')) ? request('fuel_month') : null,
            'from' => $date('fuel_start_date'),
            'to' => $date('fuel_end_date'),
            'station' => trim((string) request('fuel_station')),
            'search' => trim((string) request('fuel_search')),
        ];

        $rows = Fuel::with('station')->where('vehicle_id', $vehicle->id)->orderBy('date')->orderBy('km')->orderBy('id')->get();
        $lastKm = null;
        foreach ($rows as $row) {
            $row->place = $row->station?->name ?? $row->station_name;
            $row->km_difference = $row->km && $lastKm && $row->km > $lastKm ? $row->km - $lastKm : null;
            $row->km_per_liter = $row->km_difference && $row->liters > 0 ? $row->km_difference / $row->liters : null;
            $lastKm = $row->km ?: $lastKm;
        }

        $months = $rows->filter(fn ($r) => $r->date)->groupBy(fn ($r) => $r->date->format('Y-m'))->keys()->sortDesc()->values();
        if ($filters['from'] || $filters['to']) {
            $filters['month'] = null;
        } elseif (!$months->contains($filters['month'])) {
            $filters['month'] = $months->first();
        }

        $lower = fn ($text) => mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], (string) $text));
        $shown = $rows->filter(function ($r) use ($filters, $lower) {
            $day = $r->date?->format('Y-m-d');

            return (!$filters['month'] || ($day && str_starts_with($day, $filters['month'])))
                && (!$filters['from'] || $day >= $filters['from'])
                && (!$filters['to'] || ($day && $day <= $filters['to']))
                && (!$filters['station'] || $r->place === $filters['station'])
                && (!$filters['search'] || str_contains($lower("{$r->place} {$r->fuel_type} {$r->notes} {$r->km}"), $lower($filters['search'])));
        })->reverse()->values();

        $measured = $shown->whereNotNull('km_per_liter');

        return [
            'filters' => $filters,
            'months' => $months,
            'stations' => $rows->pluck('place')->filter()->unique()->sort()->values(),
            'rows' => $shown,
            'cost' => (float) $shown->sum('total_cost'),
            'liters' => (float) $shown->sum('liters'),
            'distance' => (float) $shown->sum('km_difference'),
            'average' => $measured->sum('liters') > 0 ? $measured->sum('km_difference') / $measured->sum('liters') : null,
            'all_time' => (float) $rows->sum('total_cost'),
            'export' => [
                'vehicle_id' => $vehicle->id,
                'fuel_start_date' => $filters['month'] ? $filters['month'] . '-01' : $filters['from'],
                'fuel_end_date' => $filters['month'] ? \Carbon\Carbon::parse($filters['month'] . '-01')->endOfMonth()->format('Y-m-d') : $filters['to'],
            ],
        ];
    }

    private function vehicleRules(?Vehicle $vehicle = null): array
    {
        return [
            'plate' => Vehicle::plateRules($vehicle?->id),
            'device_imei' => 'nullable|string|max:20',
            'brand' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'vehicle_type' => 'nullable|string|max:100',
            'vehicle_package' => 'nullable|string|max:100',
            'model_year' => 'nullable|integer|min:1900|max:2100',
            'registration_date' => 'nullable|date',
            'seat_count' => 'nullable|integer|min:1',
            'gear_type' => 'nullable|string|max:50',
            'fuel_type' => 'nullable|string|max:50',
            'color' => 'nullable|string|max:50',
            'other_color' => 'nullable|string|max:100',
            'engine_no' => 'nullable|string|max:100',
            'chassis_no' => 'nullable|string|max:100',
            'license_serial_no' => 'nullable|string|max:100',
            'license_owner' => 'nullable|string|max:255',
            'owner_tax_or_tc_no' => 'nullable|string|max:50',
            'inspection_date' => 'nullable|date',
            'exhaust_date' => 'nullable|date',
            'insurance_end_date' => 'nullable|date',
            'kasko_end_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'current_km' => 'nullable|integer|min:0',
            'status' => 'nullable|string|max:50',
        ];
    }

    protected function imageTypeOptions(): array
    {
        return [
            'front' => 'Araç Ön Resmi',
            'right_side' => 'Sağ Yan',
            'left_side' => 'Sol Yan',
            'rear' => 'Arka',
            'interior_1' => 'İç Resim 1',
            'interior_2' => 'İç Resim 2',
            'dashboard' => 'Göğüs',
            'other' => 'Diğer Resimler',
        ];
    }

    protected function resolveImageTypeLabel(?string $type): string
    {
        return $this->imageTypeOptions()[$type] ?? 'Araç Görseli';
    }

    public function bulkDelete(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.delete'), 403);

        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:vehicles,id',
        ]);

        $vehicles = Vehicle::whereIn('id', $request->ids)->where('company_id', auth()->user()->company_id)->get();
        foreach ($vehicles as $vehicle) {
            $vehicle->drivers()->get()->each->moveToVehicle(null);
            $vehicle->delete();
        }
        $deleted = $vehicles->count();

        return redirect()
            ->route('vehicles.index')
            ->with('success', $deleted . ' adet araç başarıyla silindi.');
    }
}
