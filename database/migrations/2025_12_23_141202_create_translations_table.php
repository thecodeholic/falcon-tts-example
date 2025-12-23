<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_language', 10)->default('auto');
            $table->string('target_language', 10);
            $table->text('original_text')->nullable();
            $table->text('translated_text')->nullable();
            $table->string('original_audio_path')->nullable();
            $table->string('translated_audio_path')->nullable();
            $table->integer('processing_time')->nullable()->comment('Processing time in milliseconds');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
