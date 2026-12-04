<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('insurer_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('username', 100)->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->boolean('all_vehicles')->default(false);
            $table->json('vehicle_ids')->nullable();
            $table->string('session_version', 64);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insurer_accounts');
    }
};
