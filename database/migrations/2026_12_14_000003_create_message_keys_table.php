<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_keys', function (Blueprint $table) {
            $table->foreignId('aspiration_id')->primary()
                ->constrained('aspirations')->cascadeOnDelete();
            // VARBINARY (bukan BINARY) agar aman untuk 32 byte maupun 48 byte (padding).
            $table->binary('wrapped_key', 64);
            $table->binary('iv_wrap', 16, true);
            $table->binary('mac_wrap', 32, true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_keys');
    }
};
