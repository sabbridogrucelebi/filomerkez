<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_tires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('season', 20);
            $table->string('position', 20);
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->string('brand', 100)->nullable();
            $table->string('size', 50)->nullable();
            $table->date('installed_at');
            $table->unsignedInteger('installed_km')->nullable();
            $table->unsignedInteger('lifetime_km')->nullable();
            $table->date('removed_at')->nullable();
            $table->unsignedInteger('removed_km')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('vehicle_accidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->date('happened_at');
            $table->string('kind', 30);
            $table->string('fault', 20)->nullable();
            $table->string('status', 20);
            $table->string('location')->nullable();
            $table->text('description')->nullable();
            $table->decimal('cost', 12, 2)->nullable();
            $table->decimal('insurance_paid', 12, 2)->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        // Süre bildiriminin aynı eşik için ikinci kez gitmesini önler
        Schema::create('vehicle_expiry_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->date('end_date');
            $table->unsignedSmallInteger('days');
            $table->timestamp('created_at')->nullable();
            $table->unique(['vehicle_id', 'kind', 'end_date', 'days'], 'vehicle_expiry_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_expiry_notices');
        Schema::dropIfExists('vehicle_accidents');
        Schema::dropIfExists('vehicle_tires');
    }
};
