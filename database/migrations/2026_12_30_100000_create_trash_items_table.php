<?php

use App\Models\Permission;
use App\Services\Trash;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trash_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('title');
            $table->boolean('is_soft')->default(false);  // kayıt tablosunda duruyor, yalnız gizli
            $table->longText('data');                     // kaydın silinmeden önceki hali
            $table->longText('related')->nullable();      // onunla birlikte silinen kayıtlar
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->index(['model_type', 'model_id']);
        });

        Permission::firstOrCreate(['key' => 'trash.view'], ['label' => 'Geri Dönüşüm Kutusu']);

        // Bugüne kadar gizlenerek silinmiş kayıtlar da kutuda görünsün
        foreach (config('trash.types') as $class => $type) {
            $table = (new $class)->getTable();
            if (! Schema::hasTable($table) || ! Schema::hasColumns($table, ['deleted_at', 'company_id'])) {
                continue;
            }
            DB::table($table)->whereNotNull('deleted_at')->orderBy('id')->each(function ($row) use ($class) {
                $model = (new $class)->newFromBuilder((array) $row);
                DB::table('trash_items')->insert([
                    'company_id' => $row->company_id, 'model_type' => $class, 'model_id' => $row->id,
                    'title' => Trash::title($model), 'is_soft' => true, 'data' => json_encode((array) $row, JSON_UNESCAPED_UNICODE),
                    'created_at' => $row->deleted_at, 'updated_at' => $row->deleted_at,
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trash_items');
        Permission::where('key', 'trash.view')->delete();
    }
};
