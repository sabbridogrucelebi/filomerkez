<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrashItem extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected $casts = ['is_soft' => 'boolean', 'data' => 'array', 'related' => 'array'];

    protected $hidden = ['data', 'related'];

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function type(): array
    {
        return config('trash.types')[$this->model_type] ?? ['label' => 'Kayıt', 'icon' => 'file-folder', 'permission' => null];
    }
}
