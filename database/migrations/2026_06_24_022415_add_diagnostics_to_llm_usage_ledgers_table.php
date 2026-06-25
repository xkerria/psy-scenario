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
        Schema::table('llm_usage_ledgers', function (Blueprint $table) {
            $table->foreignUlid('llm_provider_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->nullOnDelete();
            $table->foreignUlid('training_round_id')
                ->nullable()
                ->after('training_session_id')
                ->constrained()
                ->nullOnDelete();
            $table->unsignedInteger('duration_ms')->nullable()->after('charged_tokens');
            $table->unsignedSmallInteger('attempt')->default(1)->after('duration_ms');
            $table->string('error_type')->nullable()->after('attempt');
            $table->unsignedSmallInteger('http_status')->nullable()->after('error_type');
            $table->string('fallback_type')->nullable()->after('http_status');
            $table->string('fallback_reason')->nullable()->after('fallback_type');
            $table->decimal('input_token_price_per_million', total: 12, places: 6)->nullable()->after('fallback_reason');
            $table->decimal('output_token_price_per_million', total: 12, places: 6)->nullable()->after('input_token_price_per_million');
            $table->string('pricing_currency', 8)->default('USD')->after('output_token_price_per_million');
            $table->decimal('estimated_cost', total: 12, places: 6)->default(0)->after('pricing_currency');

            $table->index(['operation', 'created_at']);
            $table->index(['model', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['training_round_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('llm_usage_ledgers', function (Blueprint $table) {
            $table->dropForeign(['llm_provider_id']);
            $table->dropForeign(['training_round_id']);
            $table->dropIndex(['operation', 'created_at']);
            $table->dropIndex(['model', 'created_at']);
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['training_round_id', 'created_at']);
            $table->dropColumn([
                'llm_provider_id',
                'training_round_id',
                'duration_ms',
                'attempt',
                'error_type',
                'http_status',
                'fallback_type',
                'fallback_reason',
                'input_token_price_per_million',
                'output_token_price_per_million',
                'pricing_currency',
                'estimated_cost',
            ]);
        });
    }
};
