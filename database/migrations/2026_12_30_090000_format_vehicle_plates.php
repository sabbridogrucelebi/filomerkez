<?php

use App\Models\Fleet\Vehicle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Kayıtlı plakaları "42 C 0149" biçimine getirir; başka hiçbir bilgiye dokunmaz. */
    public function up(): void
    {
        foreach (DB::table('vehicles')->whereNotNull('plate')->pluck('plate', 'id') as $id => $plate) {
            $formatted = Vehicle::formatPlate($plate);
            if ($formatted === $plate) {
                continue;
            }
            try {
                DB::table('vehicles')->where('id', $id)->update(['plate' => $formatted]);
            } catch (UniqueConstraintViolationException) {
                // Aynı plaka zaten doğru biçimde kayıtlı: eski kayıt olduğu gibi kalır
            }
        }
    }

    public function down(): void {}
};
