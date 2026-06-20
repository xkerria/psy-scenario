<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_evaluation_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('prompt_test_case_id')->constrained()->cascadeOnDelete();
            $table->string('prompt_version');
            $table->string('provider');
            $table->string('model');
            $table->string('status');
            $table->unsignedInteger('duration_ms')->nullable();
            $table->json('output')->nullable();
            $table->json('validation_results')->nullable();
            $table->unsignedInteger('run_index')->default(0);
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_evaluation_runs');
    }
};
