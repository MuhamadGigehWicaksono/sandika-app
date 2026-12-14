<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aspiration_images', function (Blueprint $table) {
            $table->foreignId('aspiration_id')->primary()
                ->constrained('aspirations')->cascadeOnDelete();
            $table->string('path', 120);
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->binary('iv', 16, true);
            $table->binary('mac', 32, true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aspiration_images');
    }
};
