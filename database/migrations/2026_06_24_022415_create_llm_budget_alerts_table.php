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
        Schema::create('llm_budget_alerts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('scope');
            $table->date('period_start');
            $table->unsignedTinyInteger('threshold_percent');
            $table->unsignedBigInteger('budget_tokens');
            $table->unsignedBigInteger('used_tokens');
            $table->decimal('estimated_cost', total: 12, places: 6)->default(0);
            $table->timestamp('triggered_at')->nullable();
            $table->timestamps();

            $table->unique(['scope', 'period_start', 'threshold_percent']);
            $table->index(['period_start', 'scope']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('llm_budget_alerts');
    }
};
