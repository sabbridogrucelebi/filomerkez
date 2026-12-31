<?php

namespace App\Models\Fleet;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleImage extends Model
{
    use \App\Models\Concerns\BelongsToCompany;

    /** Çekim sırası: aracın etrafında bir tur, sonra iç mekân ve ayrıntılar */
    public const TYPES = [
        'front' => 'Ön görünüm', 'front_left' => 'Sol ön çapraz', 'left_side' => 'Sol yan', 'rear_left' => 'Sol arka çapraz', 'rear' => 'Arka görünüm', 'rear_right' => 'Sağ arka çapraz', 'right_side' => 'Sağ yan', 'front_right' => 'Sağ ön çapraz',
        'dashboard' => 'Gösterge paneli', 'odometer' => 'Kilometre göstergesi', 'seats' => 'Ön koltuklar', 'cabin' => 'Yolcu bölümü', 'luggage' => 'Bagaj', 'engine' => 'Motor', 'wheel' => 'Lastik ve jant',
        'interior_1' => 'İç mekân 1', 'interior_2' => 'İç mekân 2', 'other' => 'Diğer',
    ];

    /** Rehberli çekimde istenen kareler */
    public const GUIDED = ['front', 'front_left', 'left_side', 'rear_left', 'rear', 'rear_right', 'right_side', 'front_right', 'dashboard', 'odometer', 'seats', 'cabin', 'luggage', 'engine', 'wheel'];

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'title',
        'file_path',
        'is_featured',
        'sort_order',
        'image_type',
        'upload_source',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function getImageTypeLabelAttribute(): string
    {
        return self::TYPES[$this->image_type] ?? ($this->title ?: 'Araç fotoğrafı');
    }

    /** Mobil uygulamanın eski sürümü türün adını, yenisi anahtarını gönderir */
    public static function typeKey(?string $type): string
    {
        return isset(self::TYPES[$type]) ? $type : (['Araç Ön Resmi' => 'front', 'Sağ Yan' => 'right_side', 'Sol Yan' => 'left_side', 'Arka' => 'rear', 'İç Resim 1' => 'interior_1', 'İç Resim 2' => 'interior_2', 'Göğüs' => 'dashboard'][$type] ?? 'other');
    }

    /** Listede kullanılan küçük kopya; henüz yoksa ilk istekte üretilir */
    public function thumbUrl(): string
    {
        $thumb = \App\Services\VehiclePhotos::thumbPath($this->file_path);

        return \Illuminate\Support\Facades\Storage::disk('public')->exists($thumb) ? asset("storage/{$thumb}") : route('vehicles.images.thumb', [$this->vehicle_id, $this->id]);
    }

    public function getUploadSourceLabelAttribute(): string
    {
        return match ($this->upload_source) {
            'driver_link' => 'Bağlantıyla',
            'panel' => 'Panelden',
            default => '-',
        };
    }
}