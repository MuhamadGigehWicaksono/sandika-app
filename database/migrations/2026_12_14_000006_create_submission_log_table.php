<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submission_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->dateTime('hour_bucket');
            $table->unsignedInteger('count')->default(1);

            $table->unique(['user_id', 'hour_bucket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submission_log');
    }
};
