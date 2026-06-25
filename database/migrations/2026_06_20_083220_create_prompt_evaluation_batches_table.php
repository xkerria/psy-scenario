<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_evaluation_batches', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('prompt_template_id')->constrained()->cascadeOnDelete();
            $table->string('mode');
            $table->string('scope');
            $table->string('status');
            $table->unsignedInteger('total_cases');
            $table->unsignedInteger('completed_cases')->default(0);
            $table->unsignedInteger('passed_cases')->default(0);
            $table->unsignedInteger('failed_cases')->default(0);
            $table->unsignedInteger('error_cases')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['prompt_template_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_evaluation_batches');
    }
};
