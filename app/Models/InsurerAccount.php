<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Fleet\Vehicle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InsurerAccount extends Model
{
    use BelongsToCompany;

    protected $fillable = ['name', 'username', 'password', 'company_id', 'is_active', 'all_vehicles', 'vehicle_ids', 'session_version'];
    protected $hidden = ['password', 'session_version'];
    protected $casts = ['all_vehicles' => 'boolean', 'is_active' => 'boolean', 'vehicle_ids' => 'array', 'password' => 'hashed'];

    public function vehicles(): Builder
    {
        return Vehicle::where('company_id', $this->company_id)
            ->when(!$this->all_vehicles, fn ($query) => $query->whereIntegerInRaw('id', $this->vehicle_ids ?? []));
    }
}
