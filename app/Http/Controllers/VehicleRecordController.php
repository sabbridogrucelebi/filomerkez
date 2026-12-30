<?php

namespace App\Http\Controllers;

use App\Models\Fleet\Vehicle;
use App\Models\VehicleAccident;
use App\Models\VehicleTire;
use Illuminate\Http\Request;

/** Araç lastik ve hasar kayıtları. Aynı işlemleri web formu ve mobil uygulama (JSON) kullanır. */
class VehicleRecordController extends Controller
{
    private const TYPES = ['tires' => [VehicleTire::class, 'Lastik kaydı'], 'accidents' => [VehicleAccident::class, 'Hasar kaydı']];

    public function index(Request $request, int $vehicle, string $type)
    {
        $this->allow($request, 'view');
        $vehicle = $this->vehicle($request, $vehicle);
        $km = $vehicle->latestKm();
        $rows = $type === 'tires'
            ? VehicleTire::where('vehicle_id', $vehicle->id)->orderByRaw('removed_at is not null')->orderByDesc('installed_at')->get()->map(fn ($t) => $t->toArray() + ['remaining_km' => $t->remainingKm($km)])
            : VehicleAccident::with('driver:id,full_name')->where('vehicle_id', $vehicle->id)->orderByDesc('happened_at')->get()->map(fn ($a) => $a->toArray() + ['file_url' => $a->file_path ? asset('storage/'.$a->file_path) : null]);

        return response()->json(['success' => true, 'data' => [
            'rows' => $rows,
            'options' => $type === 'tires' ? ['season' => VehicleTire::SEASONS, 'position' => VehicleTire::POSITIONS] : ['kind' => VehicleAccident::KINDS, 'status' => VehicleAccident::STATUSES, 'fault' => VehicleAccident::FAULTS],
            'current_km' => $km,
        ]]);
    }

    public function store(Request $request, int $vehicle, string $type)
    {
        $this->allow($request, 'create');
        $vehicle = $this->vehicle($request, $vehicle);
        [$model, $label] = self::TYPES[$type];
        $record = $model::create($this->data($request, $model) + ['company_id' => $vehicle->company_id, 'vehicle_id' => $vehicle->id]);

        return $this->done($request, $vehicle, $type, "{$label} eklendi.", $record, 201);
    }

    public function update(Request $request, int $vehicle, string $type, int $record)
    {
        $this->allow($request, 'edit');
        $vehicle = $this->vehicle($request, $vehicle);
        [$model, $label] = self::TYPES[$type];
        $record = $model::where('vehicle_id', $vehicle->id)->findOrFail($record);
        $record->update($this->data($request, $model));

        return $this->done($request, $vehicle, $type, "{$label} güncellendi.", $record);
    }

    public function destroy(Request $request, int $vehicle, string $type, int $record)
    {
        $this->allow($request, 'delete');
        $vehicle = $this->vehicle($request, $vehicle);
        [$model, $label] = self::TYPES[$type];
        $model::where('vehicle_id', $vehicle->id)->findOrFail($record)->delete();

        return $this->done($request, $vehicle, $type, "{$label} geri dönüşüm kutusuna taşındı.");
    }

    private function data(Request $request, string $model): array
    {
        $data = $request->validate($model::rules(), [], [
            'season' => 'mevsim', 'position' => 'yer', 'quantity' => 'adet', 'brand' => 'marka', 'size' => 'ebat', 'price' => 'tutar', 'installed_at' => 'takılma tarihi', 'installed_km' => 'takıldığı km',
            'lifetime_km' => 'beklenen ömür', 'removed_at' => 'sökülme tarihi', 'removed_km' => 'söküldüğü km', 'notes' => 'not', 'happened_at' => 'tarih', 'kind' => 'tür', 'status' => 'durum', 'fault' => 'kusur',
            'driver_id' => 'şoför', 'location' => 'yer', 'description' => 'açıklama', 'cost' => 'masraf', 'insurance_paid' => 'sigortanın ödediği', 'file' => 'dosya',
        ]);
        unset($data['file']);
        if ($request->hasFile('file')) {
            $data['file_path'] = $request->file('file')->store('vehicle-accidents', 'public');
        }

        return $data;
    }

    private function allow(Request $request, string $action): void
    {
        abort_unless($request->user()->hasPermission("maintenances.{$action}"), 403, 'Bu işlem için yetkiniz yok.');
    }

    private function vehicle(Request $request, int $id): Vehicle
    {
        return Vehicle::where('company_id', $request->user()->company_id)->findOrFail($id);
    }

    private function done(Request $request, Vehicle $vehicle, string $type, string $message, $record = null, int $status = 200)
    {
        return $request->expectsJson()
            ? response()->json(['success' => true, 'message' => $message, 'data' => $record], $status)
            : redirect()->route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => $type])->with('success', $message);
    }
}
