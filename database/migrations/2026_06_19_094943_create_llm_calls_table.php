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
        Schema::create('llm_calls', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_session_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignUlid('llm_provider_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('provider');
            $table->string('model');
            $table->string('status')->index();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->string('error_type')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('llm_calls');
    }
};
