<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aspiration_id')->constrained('aspirations')->cascadeOnDelete();
            $table->binary('reporter_tag', 32, true);
            $table->string('reason', 100)->default('Dilaporkan pengguna');
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['aspiration_id', 'reporter_tag']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
