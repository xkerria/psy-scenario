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
        Schema::create('llm_usage_ledgers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('provider');
            $table->string('model');
            $table->string('prompt_version')->nullable();
            $table->string('status')->index();
            $table->unsignedInteger('estimated_tokens');
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->unsignedInteger('charged_tokens');
            $table->timestamps();

            $table->index(['created_at', 'charged_tokens']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('llm_usage_ledgers');
    }
};
