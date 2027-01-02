<?php

namespace App\Models\Fleet;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Takip sisteminde araca yazılan şoför ve bizdeki karşılığı. */
class TakipDriverLink extends Model
{
    use BelongsToCompany;

    /** Şoförü değiştirilemeyen kayıtların nedeni. */
    public const PROBLEMS = [
        'unknown' => 'Personel listesinde bu adla kimse yok',
        'passive' => 'Personel pasif veya onay bekliyor',
        'ambiguous' => 'Aynı adla birden fazla personel var',
    ];

    protected $fillable = ['company_id', 'vehicle_id', 'driver_id', 'driver_name', 'status', 'applied_at'];

    protected $casts = ['applied_at' => 'datetime'];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
