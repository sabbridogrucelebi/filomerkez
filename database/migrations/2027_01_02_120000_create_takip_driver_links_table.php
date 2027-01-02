<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Takip sisteminde araca yazılan şoförün son görülen hali; yalnız değişince işlem yapılsın diye tutulur. */
    public function up(): void
    {
        // Sunucu her yayında bu dosyayı çalıştırır; tablo varsa dokunulmaz
        if (Schema::hasTable('takip_driver_links')) {
            return;
        }
        Schema::create('takip_driver_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('driver_id')->nullable();
            $table->string('driver_name', 80)->nullable();
            $table->string('status', 20);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('takip_driver_links');
    }
};
