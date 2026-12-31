<?php

namespace App\Services;

use App\Models\Fleet\Vehicle;
use App\Models\Fleet\VehicleImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Araç fotoğraflarını kaydeder: panel, şoför bağlantısı ve mobil aynı yolu kullanır.
 * Yeni fotoğraf en çok 2000 piksel WebP olur (konum bilgisi temizlenir, yönü düzeltilir), yanına küçük kopyası konur.
 * Eski fotoğrafların aslına dokunulmaz; yalnız küçük kopyaları ilk görüntülemede üretilir.
 */
class VehiclePhotos
{
    public const RULES = 'required|image|mimes:jpg,jpeg,png,webp|max:20480|dimensions:max_width=12000,max_height=12000';

    private const LARGE = 2000;
    private const THUMB = 520;

    public static function add(Vehicle $vehicle, UploadedFile $file, ?string $type, string $source, ?string $title = null, bool $featured = false): VehicleImage
    {
        $type = VehicleImage::typeKey($type);
        $path = self::store($file);
        $cover = $vehicle->images()->where('is_featured', true)->first();
        // Kapak yoksa ilk fotoğraf kapak olur; bağlantıyla gelen kapağın yerini yine bağlantıyla gelen ön görünüm alabilir
        $featured = $featured || ! $cover || ($type === 'front' && $source === 'driver_link' && $cover->upload_source === 'driver_link' && $cover->image_type !== 'front');
        if ($featured) {
            $vehicle->images()->update(['is_featured' => false]);
        }

        return $vehicle->images()->create([
            'company_id' => $vehicle->company_id, 'title' => $title ?: VehicleImage::TYPES[$type], 'file_path' => $path,
            'is_featured' => $featured, 'sort_order' => 0, 'image_type' => $type, 'upload_source' => $source,
        ]);
    }

    public static function thumbPath(string $path): string
    {
        return 'vehicle-images/kucuk/'.pathinfo($path, PATHINFO_FILENAME).'.webp';
    }

    /** Küçük kopyayı yoksa üretir; üretilemezse null */
    public static function makeThumb(string $path): ?string
    {
        $disk = Storage::disk('public');
        $thumb = self::thumbPath($path);
        if ($disk->exists($thumb)) {
            return $thumb;
        }
        if (! self::supported() || ! $disk->exists($path)) {
            return null;
        }
        ini_set('memory_limit', '512M');
        $image = self::load($disk->path($path));

        return $image && $disk->put($thumb, self::encode($image, self::THUMB, 78)) ? $thumb : null;
    }

    private static function store(UploadedFile $file): string
    {
        ini_set('memory_limit', '512M');
        $image = self::supported() ? self::load($file->getRealPath()) : null;
        if (! $image) {
            return $file->store('vehicle-images', 'public');
        }
        $path = 'vehicle-images/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, self::encode($image, self::LARGE, 84));
        Storage::disk('public')->put(self::thumbPath($path), self::encode($image, self::THUMB, 78));

        return $path;
    }

    private static function supported(): bool
    {
        return function_exists('imagewebp') && (imagetypes() & IMG_WEBP) && (imagetypes() & IMG_JPG);
    }

    private static function load(string $file): ?GdImage
    {
        $image = @imagecreatefromstring((string) file_get_contents($file));
        if (! $image) {
            return null;
        }
        $turn = function_exists('exif_read_data') ? [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($file) ?: [])['Orientation'] ?? 1] ?? 0 : 0;

        return $turn ? (imagerotate($image, $turn, 0) ?: $image) : $image;
    }

    private static function encode(GdImage $image, int $max, int $quality): string
    {
        [$w, $h] = [imagesx($image), imagesy($image)];
        $scale = min(1, $max / max($w, $h));
        [$tw, $th] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];
        $target = imagecreatetruecolor($tw, $th);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $image, 0, 0, 0, 0, $tw, $th, $w, $h);
        ob_start();
        imagewebp($target, null, $quality);

        return (string) ob_get_clean();
    }
}
