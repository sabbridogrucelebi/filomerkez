<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Fleet\Vehicle;
use App\Models\Fleet\VehicleImage;
use App\Models\Fleet\VehiclePhotoLink;
use App\Services\VehiclePhotos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Rehberli fotoğraf çekimi: süreli bağlantılar (panel ve mobil) ile giriş gerektirmeyen çekim ekranı. */
class VehiclePhotoController extends Controller
{
    private const CLOSED = [
        'missing' => 'Bağlantı bulunamadı.', 'revoked' => 'Bu bağlantı iptal edilmiş.', 'expired' => 'Bu bağlantının süresi dolmuş.', 'full' => 'Bu bağlantının fotoğraf sınırı dolmuş.',
    ];

    // ---- Çekim ekranı (giriş gerekmez) ----

    public function show(string $token)
    {
        [$link, $vehicle, $state] = $this->link($token);
        if ($state !== 'active') {
            return response()->view('vehicles.photo-capture', ['closed' => self::CLOSED[$state].' Gönderen kişiden yenisini isteyin.'], $state === 'missing' ? 404 : 410);
        }

        return $this->capture($vehicle, route('photo-links.store', $token), $link->done ?? [], $link->note, $link->expires_at->format('d.m.Y H:i'));
    }

    public function store(Request $request, string $token)
    {
        [$link, $vehicle, $state] = $this->link($token);
        if ($state !== 'active') {
            return response()->json(['message' => self::CLOSED[$state]], $state === 'missing' ? 404 : 410);
        }
        $data = $this->validated($request);

        return DB::transaction(function () use ($request, $link, $vehicle, $data) {
            $link = VehiclePhotoLink::withoutGlobalScopes()->lockForUpdate()->find($link->id);
            if ($link->status() !== 'active') {
                return response()->json(['message' => self::CLOSED[$link->status()]], 410);
            }
            $image = VehiclePhotos::add($vehicle, $request->file('image'), $data['image_type'], 'driver_link');
            $link->update(['uploads_count' => $link->uploads_count + 1, 'done' => array_values(array_unique([...($link->done ?? []), $image->image_type]))]);

            return response()->json(['ok' => true], 201);
        });
    }

    /** Eski süresiz bağlantı: daha önce gönderilenler ve panelden "Şimdi çek" aynı ekranı açar */
    public function showVehicle(int $vehicle, string $token)
    {
        $vehicle = $this->byVehicleToken($vehicle, $token);
        $done = $vehicle->images()->where('created_at', '>=', now()->subHours(12))->whereIn('upload_source', ['driver_link'])->pluck('image_type')->unique()->values()->all();

        return $this->capture($vehicle, route('vehicles.public-images.store', ['vehicle' => $vehicle->id, 'token' => $token]), $done);
    }

    public function storeVehicle(Request $request, int $vehicle, string $token)
    {
        $vehicle = $this->byVehicleToken($vehicle, $token);
        $data = $this->validated($request);
        VehiclePhotos::add($vehicle, $request->file('image'), $data['image_type'], 'driver_link');

        return response()->json(['ok' => true], 201);
    }

    // ---- Bağlantılar (panel ve mobil) ----

    public function links(Request $request, int $vehicle)
    {
        return response()->json(['success' => true, 'data' => self::linkRows($this->vehicle($request, $vehicle))]);
    }

    public function createLink(Request $request, int $vehicle)
    {
        $vehicle = $this->vehicle($request, $vehicle);
        $data = $request->validate(['days' => 'required|integer|in:1,3,7,14,30', 'note' => 'nullable|string|max:160'], [], ['days' => 'geçerlilik süresi', 'note' => 'not']);
        $link = VehiclePhotoLink::issue($vehicle, (int) $data['days'], $data['note'] ?? null);
        $this->log($request, $vehicle, 'Fotoğraf Bağlantısı Oluşturuldu', "{$vehicle->plate} için {$data['days']} gün geçerli fotoğraf bağlantısı oluşturuldu.");

        return response()->json(['success' => true, 'message' => 'Bağlantı hazır.', 'data' => self::linkRows($vehicle), 'id' => $link->id], 201);
    }

    public function revokeLink(Request $request, int $vehicle, int $link)
    {
        $vehicle = $this->vehicle($request, $vehicle);
        VehiclePhotoLink::where('vehicle_id', $vehicle->id)->findOrFail($link)->update(['revoked_at' => now()]);
        $this->log($request, $vehicle, 'Fotoğraf Bağlantısı İptal Edildi', "{$vehicle->plate} için fotoğraf bağlantısı iptal edildi.");

        return response()->json(['success' => true, 'message' => 'Bağlantı iptal edildi. Yüklenen fotoğraflar duruyor.', 'data' => self::linkRows($vehicle)]);
    }

    /** Küçük görsel: eski fotoğraflarda ilk istekte üretilir */
    public function thumb(Request $request, int $vehicle, int $image)
    {
        $image = VehicleImage::where('vehicle_id', $vehicle)->where('company_id', $request->user()->company_id)->findOrFail($image);
        $path = VehiclePhotos::makeThumb($image->file_path) ?? $image->file_path;

        return redirect(asset("storage/{$path}"))->header('Cache-Control', 'private, max-age=86400');
    }

    public static function linkRows(Vehicle $vehicle): array
    {
        return VehiclePhotoLink::where('vehicle_id', $vehicle->id)->latest('id')->limit(8)->get()->map(fn ($link) => [
            'id' => $link->id, 'status' => $status = $link->status(), 'note' => $link->note, 'expires_at' => $link->expires_at->format('d.m.Y H:i'), 'uploads' => $link->uploads_count,
        ] + ($status === 'active' ? ['url' => $link->url(), 'message' => $link->setRelation('vehicle', $vehicle)->message()] : []))->all();
    }

    // ---- Ortak ----

    private function capture(Vehicle $vehicle, string $url, array $done, ?string $note = null, ?string $until = null)
    {
        return view('vehicles.photo-capture', [
            'closed' => null,
            'config' => [
                'plate' => $vehicle->plate, 'car' => trim("{$vehicle->brand} {$vehicle->model}") ?: 'Araç', 'type' => $vehicle->vehicle_type, 'shape' => self::shape((string) $vehicle->vehicle_type),
                'url' => $url, 'done' => $done, 'note' => $note, 'until' => $until, 'model' => asset('models/coco-ssd/model.json'), 'icons' => asset('assets/emoji'),
            ],
        ]);
    }

    /** Çizgi rehberinin araç biçimi */
    private static function shape(string $type): string
    {
        $type = Str::ascii(mb_strtolower($type));

        return match (true) {
            str_contains($type, 'otobus') => 'otobus', str_contains($type, 'midibus') => 'midibus', str_contains($type, 'binek'), str_contains($type, 'otomobil') => 'otomobil',
            str_contains($type, 'panelvan'), str_contains($type, 'kamyonet') => 'panelvan', default => 'minibus',
        };
    }

    private function validated(Request $request): array
    {
        return $request->validate(
            ['image_type' => 'required|string|in:'.implode(',', array_keys(VehicleImage::TYPES)), 'image' => VehiclePhotos::RULES],
            [], ['image_type' => 'fotoğraf türü', 'image' => 'fotoğraf'],
        );
    }

    /** @return array{0: ?VehiclePhotoLink, 1: ?Vehicle, 2: string} */
    private function link(string $token): array
    {
        $link = VehiclePhotoLink::findByToken($token);
        $vehicle = $link ? Vehicle::withoutGlobalScope('company')->find($link->vehicle_id) : null;

        return [$link, $vehicle, $vehicle ? $link->status() : 'missing'];
    }

    private function byVehicleToken(int $id, string $token): Vehicle
    {
        $vehicle = Vehicle::withoutGlobalScope('company')->findOrFail($id);
        abort_unless($vehicle->public_image_upload_token && hash_equals($vehicle->public_image_upload_token, $token), 404);

        return $vehicle;
    }

    private function vehicle(Request $request, int $id): Vehicle
    {
        abort_unless($request->user()->hasPermission('vehicles.edit') || $request->user()->hasPermission('vehicles.create'), 403, 'Bu işlem için yetkiniz yok.');

        return Vehicle::where('company_id', $request->user()->company_id)->findOrFail($id);
    }

    private function log(Request $request, Vehicle $vehicle, string $title, string $text): void
    {
        ActivityLog::create(['company_id' => $vehicle->company_id, 'user_id' => $request->user()->id, 'module' => 'vehicles', 'action' => 'updated', 'subject_type' => Vehicle::class, 'subject_id' => $vehicle->id, 'title' => $title, 'description' => $text, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
