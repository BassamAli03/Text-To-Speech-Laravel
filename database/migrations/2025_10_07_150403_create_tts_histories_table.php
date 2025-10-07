<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tts_histories', function (Blueprint $table) {
            $table->id();
            $table->text('input_text');
            $table->text('translated_text');
            $table->string('language', 10);
            $table->string('audio_url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tts_histories');
    }
};
