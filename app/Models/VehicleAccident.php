<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\LogsActivity;
use App\Models\Fleet\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehicleAccident extends Model
{
    use BelongsToCompany, LogsActivity;

    protected $guarded = ['id'];

    public const KINDS = ['Kaza', 'Çizik / göçük', 'Cam', 'Mekanik hasar', 'Diğer'];

    public const FAULTS = ['Bizde', 'Karşı tarafta', 'Ortak', 'Belli değil'];

    public const STATUSES = ['Açık', 'Serviste', 'Kapandı'];

    protected $casts = ['happened_at' => 'date:Y-m-d', 'cost' => 'float', 'insurance_paid' => 'float'];

    public static function rules(): array
    {
        return [
            'happened_at' => 'required|date|before_or_equal:today',
            'kind' => 'required|in:'.implode(',', self::KINDS),
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'fault' => 'nullable|in:'.implode(',', self::FAULTS),
            'driver_id' => ['nullable', \Illuminate\Validation\Rule::exists('drivers', 'id')->where('company_id', auth()->user()->company_id)],
            'location' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:3000',
            'cost' => 'nullable|numeric|min:0|max:99999999',
            'insurance_paid' => 'nullable|numeric|min:0|max:99999999',
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:20480',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Fleet\Driver::class)->withTrashed();
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
