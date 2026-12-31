<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Fleet\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\MaintenancesExport;
use App\Models\VehicleMaintenance;
use App\Models\VehicleMaintenanceSetting;
use Maatwebsite\Excel\Facades\Excel;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        $query = $this->filteredQuery($request);

        // Özetler tüm kayıtlardan, liste sayfa sayfa gelir
        $all = $query->clone()->without(['vehicle', 'creator'])->setEagerLoads([])->get(['id', 'amount', 'service_date', 'next_service_date']);
        $maintenances = $query->paginate(50)->withQueryString();

        $vehicles = Vehicle::orderBy('plate')->get();

        $totalMaintenances = $all->count();
        $totalAmount = (float) $all->sum('amount');

        $thisMonthMaintenances = $all->filter(function ($item) {
            return optional($item->service_date)?->format('Y-m') === now()->format('Y-m');
        })->count();

        $upcomingMaintenances = $all->filter(function ($item) {
            return !is_null($item->next_service_date)
                && optional($item->next_service_date)->startOfDay()->gte(now()->startOfDay());
        })->count();

        $maintenanceTypes = VehicleMaintenance::query()
            ->whereNotNull('maintenance_type')
            ->where('maintenance_type', '!=', '')
            ->select('maintenance_type')
            ->distinct()
            ->orderBy('maintenance_type')
            ->pluck('maintenance_type');

        return view('maintenances.index', compact(
            'maintenances',
            'vehicles',
            'totalMaintenances',
            'totalAmount',
            'thisMonthMaintenances',
            'upcomingMaintenances',
            'maintenanceTypes'
        ));
    }

    public function exportExcel(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        $fileName = 'Bakim_Raporu_' . now()->format('d-m-Y_H-i') . '.xlsx';

        return Excel::download(new MaintenancesExport($request->all()), $fileName);
    }

    /**
     * Toplu bakım ekleme için Excel şablonu indir.
     */
    public function downloadImportTemplate()
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        return Excel::download(new \App\Exports\MaintenanceTemplateExport, 'bakim_ekleme_sablonu.xlsx');
    }

    /**
     * Toplu bakım ekleme Excel içe aktarımı.
     */
    public function importMaintenances(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        $request->validate([
            'excel_file' => ['required', 'file', 'max:10240'],
        ]);

        try {
            Excel::import(new \App\Imports\MaintenancesImport, $request->file('excel_file'));
            return back()->with('success', 'Toplu bakım ekleme işlemi başarıyla tamamlandı.');
        } catch (\Exception $e) {
            return back()->with('error', 'Dosya yüklenirken bir hata oluştu: ' . $e->getMessage());
        }
    }

    public function exportPdf(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        $maintenances = $this->filteredQuery($request)->get();

        $filters = [
            'search' => $request->search,
            'vehicle_id' => $request->vehicle_id,
            'maintenance_type' => $request->maintenance_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ];

        ini_set('memory_limit', '512M'); // bin satırlık dökümde varsayılan sınır yetmiyor
        $pdf = Pdf::loadView('maintenances.pdf', [
            'maintenances' => $maintenances,
            'filters' => $filters,
            'generatedAt' => now(),
            'totalAmount' => (float) $maintenances->sum('amount'),
        ])->setPaper('a4', 'landscape');

        $fileName = 'Bakim_Raporu_' . now()->format('d-m-Y_H-i') . '.pdf';

        return $pdf->download($fileName);
    }

    protected function filteredQuery(Request $request)
    {
        $query = VehicleMaintenance::with(['vehicle', 'creator'])
            ->latest('service_date')
            ->latest('id');

        if ($request->filled('vehicle_id')) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->filled('maintenance_type')) {
            $query->where('maintenance_type', $request->maintenance_type);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('service_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('service_date', '<=', $request->end_date);
        }

        if (!$request->filled('start_date') && !$request->filled('end_date')) {
            $query->whereDate('service_date', '<=', now()->toDateString());
        }

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('service_name', 'like', '%' . $search . '%')
                    ->orWhere('maintenance_type', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhereHas('vehicle', function ($vehicleQuery) use ($search) {
                        $vehicleQuery->plateContains($search)
                            ->orWhere('brand', 'like', '%' . $search . '%')
                            ->orWhere('model', 'like', '%' . $search . '%');
                    });
            });
        }

        return $query;
    }

    /** Ustalar. Araçların km aralıkları Araçlar > Bakım Planları sayfasındadır. */
    public function settings()
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        $mechanics = \App\Models\Mechanic::where('company_id', auth()->user()->company_id)
            ->orderBy('name')
            ->get();

        return view('maintenances.settings', compact('mechanics'));
    }

    /** Araç başına yağ bakımı ve alt yağlama km aralığı. */
    public function plans()
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        return view('vehicles.plans', [
            'vehicles' => Vehicle::withMaintenanceReadings()->fleet()->orderByDesc('is_active')->orderByCPlateNumber()->get(),
            'canEdit' => auth()->user()->hasPermission('maintenances.edit'),
        ]);
    }

    public function savePlans(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.edit'), 403);

        $data = $request->validate([
            'plans' => ['required', 'array'],
            'plans.*.oil' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'plans.*.lube' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [], ['plans.*.oil' => 'yağ bakımı aralığı', 'plans.*.lube' => 'alt yağlama aralığı']);

        foreach (Vehicle::with('maintenanceSetting')->whereKey(array_keys($data['plans']))->get() as $vehicle) {
            $plan = $data['plans'][$vehicle->id];
            $values = ['oil_change_interval_km' => ($plan['oil'] ?? null) ?: null, 'under_lubrication_interval_km' => ($plan['lube'] ?? null) ?: null];
            if ($vehicle->maintenanceSetting || array_filter($values)) {
                VehicleMaintenanceSetting::updateOrCreate(['company_id' => $vehicle->company_id, 'vehicle_id' => $vehicle->id], $values);
            }
        }

        return redirect()->route('vehicles.plans')->with('success', 'Bakım planları kaydedildi.');
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.create'), 403);

        $vehicles = Vehicle::with('maintenanceSetting')
            ->orderBy('plate')
            ->get();

        $maintenanceTypes = collect([
            'YAĞ BAKIMI',
            'ALT YAĞLAMA',
            'LASTİK BAKIMI',
            'AKÜ BAKIMI',
            'AĞIR BAKIM',
            'ANTFRİZ BAKIMI',
            'DİĞER BAKIMLAR',
        ]);

        $masters = \App\Models\Mechanic::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        $titleSuggestions = VehicleMaintenance::query()
            ->whereNotNull('title')
            ->where('title', '!=', '')
            ->select('title')
            ->distinct()
            ->orderBy('title')
            ->pluck('title');

        $noteSuggestions = VehicleMaintenance::query()
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->select('description')
            ->distinct()
            ->orderBy('description')
            ->pluck('description');

        $selectedVehicleId = $request->get('vehicle_id');

        $maintenanceSettings = $vehicles->mapWithKeys(function ($vehicle) {
            return [
                $vehicle->id => [
                    'oil_change_interval_km' => optional($vehicle->maintenanceSetting)->oil_change_interval_km,
                    'under_lubrication_interval_km' => optional($vehicle->maintenanceSetting)->under_lubrication_interval_km,
                ],
            ];
        });

        return view('maintenances.create', compact(
            'vehicles',
            'maintenanceTypes',
            'masters',
            'titleSuggestions',
            'noteSuggestions',
            'selectedVehicleId',
            'maintenanceSettings'
        ));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.create'), 403);

        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_date' => ['required', 'date'],
            'maintenance_type' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'km' => ['nullable', 'integer', 'min:0'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'service_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $toUpper = function (?string $value): ?string {
            if ($value === null) {
                return null;
            }

            $value = trim($value);

            if ($value === '') {
                return null;
            }

            return mb_strtoupper($value, 'UTF-8');
        };

        $maintenanceType = $toUpper($data['maintenance_type']);
        $nextServiceKm = $this->calculateNextServiceKm(
            (int) $data['vehicle_id'],
            $maintenanceType,
            $data['km'] ?? null
        );

        $vehicle = \App\Models\Fleet\Vehicle::find($data['vehicle_id']);

        VehicleMaintenance::create([
            'company_id' => $vehicle ? $vehicle->company_id : auth()->user()->company_id,
            'vehicle_id' => $data['vehicle_id'],
            'created_by' => auth()->id(),
            'service_date' => $data['service_date'],
            'maintenance_type' => $maintenanceType,
            'title' => $toUpper($data['title']),
            'km' => $data['km'] ?? null,
            'amount' => isset($data['amount']) && $data['amount'] !== null && $data['amount'] !== ''
                ? $data['amount']
                : 0,
            'service_name' => $toUpper($data['service_name'] ?? null),
            'description' => $toUpper($data['description'] ?? null),
            'status' => 'completed',
            'next_service_km' => $nextServiceKm,
        ]);

        return $this->after($request, (int) $data['vehicle_id'])->with('success', 'Bakım kaydı başarıyla eklendi.');
    }

    public function show(VehicleMaintenance $maintenance)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.view'), 403);

        return redirect()->route('maintenances.index');
    }

    public function edit(VehicleMaintenance $maintenance)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.edit'), 403);

        $vehicles = Vehicle::with('maintenanceSetting')
            ->orderBy('plate')
            ->get();

        $maintenanceTypes = collect([
            'YAĞ BAKIMI',
            'ALT YAĞLAMA',
            'LASTİK BAKIMI',
            'AKÜ BAKIMI',
            'AĞIR BAKIM',
            'ANTFRİZ BAKIMI',
            'DİĞER BAKIMLAR',
        ]);

        $masters = \App\Models\Mechanic::where('company_id', auth()->user()->company_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        $titleSuggestions = VehicleMaintenance::query()
            ->whereNotNull('title')
            ->where('title', '!=', '')
            ->select('title')
            ->distinct()
            ->orderBy('title')
            ->pluck('title');

        $noteSuggestions = VehicleMaintenance::query()
            ->whereNotNull('description')
            ->where('description', '!=', '')
            ->select('description')
            ->distinct()
            ->orderBy('description')
            ->pluck('description');

        $maintenanceSettings = $vehicles->mapWithKeys(function ($vehicle) {
            return [
                $vehicle->id => [
                    'oil_change_interval_km' => optional($vehicle->maintenanceSetting)->oil_change_interval_km,
                    'under_lubrication_interval_km' => optional($vehicle->maintenanceSetting)->under_lubrication_interval_km,
                ],
            ];
        });

        return view('maintenances.edit', compact(
            'maintenance',
            'vehicles',
            'maintenanceTypes',
            'masters',
            'titleSuggestions',
            'noteSuggestions',
            'maintenanceSettings'
        ));
    }

    public function update(Request $request, VehicleMaintenance $maintenance)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.edit'), 403);

        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_date' => ['required', 'date'],
            'maintenance_type' => ['required', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'km' => ['nullable', 'integer', 'min:0'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'service_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $toUpper = function (?string $value): ?string {
            if ($value === null) {
                return null;
            }

            $value = trim($value);

            if ($value === '') {
                return null;
            }

            return mb_strtoupper($value, 'UTF-8');
        };

        $maintenanceType = $toUpper($data['maintenance_type']);
        $nextServiceKm = $this->calculateNextServiceKm(
            (int) $data['vehicle_id'],
            $maintenanceType,
            $data['km'] ?? null
        );

        $vehicle = \App\Models\Fleet\Vehicle::find($data['vehicle_id']);

        $maintenance->update([
            'company_id' => $vehicle ? $vehicle->company_id : $maintenance->company_id,
            'vehicle_id' => $data['vehicle_id'],
            'service_date' => $data['service_date'],
            'maintenance_type' => $maintenanceType,
            'title' => $toUpper($data['title']),
            'km' => $data['km'] ?? null,
            'amount' => isset($data['amount']) && $data['amount'] !== null && $data['amount'] !== ''
                ? $data['amount']
                : 0,
            'service_name' => $toUpper($data['service_name'] ?? null),
            'description' => $toUpper($data['description'] ?? null),
            'next_service_km' => $nextServiceKm,
        ]);

        return $this->after($request, (int) $data['vehicle_id'])->with('success', 'Bakım kaydı başarıyla güncellendi.');
    }

    /** Araç sayfasındaki Bakım sekmesinden gelindiyse aynı araca dönülür */
    private function after(Request $request, int $vehicleId)
    {
        return $request->input('back') === 'vehicle' && $request->user()->hasPermission('vehicles.view')
            ? redirect()->route('vehicles.show', ['vehicle' => $vehicleId, 'tab' => 'maintenances'])
            : redirect()->route('maintenances.index');
    }

    public function destroy(VehicleMaintenance $maintenance)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.delete'), 403);

        $maintenance->delete();

        return redirect()
            ->route('maintenances.index')
            ->with('success', 'Bakım kaydı başarıyla silindi.');
    }

    /**
     * Seçilen bakım kayıtlarını toplu sil.
     */
    public function bulkDelete(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('maintenances.delete'), 403);

        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:vehicle_maintenances,id',
        ]);

        $records = VehicleMaintenance::whereIn('id', $request->ids)->get();
        $records->each->delete();
        $deleted = $records->count();

        return redirect()
            ->route('maintenances.index')
            ->with('success', $deleted . ' adet bakım kaydı başarıyla silindi.');
    }

    protected function calculateNextServiceKm(int $vehicleId, ?string $maintenanceType, $km): ?int
    {
        if (empty($vehicleId) || is_null($km) || $km === '') {
            return null;
        }

        $vehicle = Vehicle::with('maintenanceSetting')->find($vehicleId);

        if (!$vehicle || !$vehicle->maintenanceSetting) {
            return null;
        }

        $type = mb_strtoupper(trim((string) $maintenanceType), 'UTF-8');
        $currentKm = (int) $km;

        if ($type === 'YAĞ BAKIMI') {
            $interval = (int) ($vehicle->maintenanceSetting->oil_change_interval_km ?? 0);

            return $interval > 0 ? $currentKm + $interval : null;
        }

        if ($type === 'ALT YAĞLAMA') {
            $interval = (int) ($vehicle->maintenanceSetting->under_lubrication_interval_km ?? 0);

            return $interval > 0 ? $currentKm + $interval : null;
        }

        return null;
    }

    public function storeMechanic(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.view'), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        \App\Models\Mechanic::create([
            'company_id' => auth()->user()->company_id,
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Usta başarıyla eklendi.');
    }

    public function updateMechanic(Request $request, \App\Models\Mechanic $mechanic)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.view'), 403);
        
        if ($mechanic->company_id !== auth()->user()->company_id) abort(403);

        $oldName = $mechanic->name;
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);
        
        $mechanic->update(['name' => $validated['name']]);
        
        if ($oldName !== $validated['name']) {
            \App\Models\VehicleMaintenance::where('company_id', auth()->user()->company_id)
                ->where('service_name', $oldName)
                ->update(['service_name' => $validated['name']]);
        }
        
        return back()->with('success', 'Usta güncellendi ve geçmiş kayıtlara yansıtıldı.');
    }

    public function toggleMechanic(\App\Models\Mechanic $mechanic)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.view'), 403);
        if ($mechanic->company_id !== auth()->user()->company_id) abort(403);

        $mechanic->update(['is_active' => !$mechanic->is_active]);

        return back()->with('success', 'Usta durumu güncellendi.');
    }

    public function destroyMechanic(\App\Models\Mechanic $mechanic)
    {
        abort_unless(auth()->user()->hasPermission('vehicles.view'), 403);
        if ($mechanic->company_id !== auth()->user()->company_id) abort(403);

        $mechanic->delete();

        return back()->with('success', 'Usta başarıyla silindi.');
    }
}
