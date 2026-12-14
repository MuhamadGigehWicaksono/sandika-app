<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrity_checks', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_intact');
            $table->unsignedInteger('total_aspirations')->default(0);
            $table->unsignedInteger('total_images')->default(0);
            $table->dateTime('checked_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integrity_checks');
    }
};
