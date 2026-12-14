<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspirations', function (Blueprint $table) {
            $table->id();
            $table->binary('uuid', 16, true)->unique();       // BINARY(16)
            $table->string('alias', 40);
            $table->binary('owner_tag', 32, true)->index();   // HMAC-SHA256
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->binary('ciphertext')->nullable();
            $table->binary('iv', 16, true)->nullable();
            $table->binary('mac', 32, true)->nullable();
            $table->enum('status', ['diterima', 'diproses', 'selesai'])->default('diterima')->index();
            $table->enum('moderation_status', ['lolos', 'ditandai'])->default('lolos');
            $table->string('moderation_reason', 100)->nullable();
            $table->boolean('is_view_once')->default(false);
            $table->boolean('is_opened')->default(false);
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('created_at')->useCurrent();     // tanpa updated_at

            $table->index(['moderation_status', 'created_at']);
        });

        // BLOB bawaan hanya 64 KB; naikkan ke MEDIUMBLOB (16 MB) di MySQL/MariaDB.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'])) {
            DB::statement('ALTER TABLE aspirations MODIFY ciphertext MEDIUMBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aspirations');
    }
};
