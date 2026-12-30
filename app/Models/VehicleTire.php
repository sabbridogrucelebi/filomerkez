<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsActivity;
use App\Models\Fleet\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleTire extends Model
{
    use BelongsToCompany, LogsActivity;

    protected $guarded = ['id'];

    public const SEASONS = ['Yaz', 'Kış', '4 mevsim'];

    public const POSITIONS = ['Ön', 'Arka', 'Hepsi', 'Yedek'];

    protected $casts = ['installed_at' => 'date:Y-m-d', 'removed_at' => 'date:Y-m-d', 'price' => 'float'];

    public static function rules(): array
    {
        return [
            'season' => 'required|in:'.implode(',', self::SEASONS),
            'position' => 'required|in:'.implode(',', self::POSITIONS),
            'quantity' => 'required|integer|min:1|max:20',
            'brand' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:50',
            'installed_at' => 'required|date',
            'installed_km' => 'nullable|integer|min:0|max:4000000',
            'lifetime_km' => 'nullable|integer|min:0|max:1000000',
            'removed_at' => 'nullable|date|after_or_equal:installed_at',
            'removed_km' => 'nullable|integer|min:0|max:4000000'.(request()->filled('installed_km') ? '|gte:installed_km' : ''),
            'price' => 'nullable|numeric|min:0|max:99999999',
            'notes' => 'nullable|string|max:2000',
        ];
    }

    /** Takılı lastiğin kalan ömrü (km); ömür ya da km girilmemişse null. */
    public function remainingKm(int $currentKm): ?int
    {
        return $this->lifetime_km && $this->installed_km && ! $this->removed_at && $currentKm
            ? $this->lifetime_km - max(0, $currentKm - $this->installed_km) : null;
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
