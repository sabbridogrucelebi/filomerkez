<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sunucu her yayında bu dosyayı çalıştırır; tablo varsa dokunulmaz
        if (Schema::hasTable('vehicle_photo_links')) {
            return;
        }
        Schema::create('vehicle_photo_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->char('token_hash', 64)->unique();
            $table->text('token');
            $table->string('note', 160)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedSmallInteger('max_uploads')->default(60);
            $table->unsignedSmallInteger('uploads_count')->default(0);
            $table->json('done')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_photo_links');
    }
};
