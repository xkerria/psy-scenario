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
        Schema::table('llm_providers', function (Blueprint $table) {
            $table->decimal('input_token_price_per_million', total: 12, places: 6)
                ->nullable()
                ->after('max_concurrent_requests');
            $table->decimal('output_token_price_per_million', total: 12, places: 6)
                ->nullable()
                ->after('input_token_price_per_million');
            $table->string('pricing_currency', 8)->default('USD')->after('output_token_price_per_million');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('llm_providers', function (Blueprint $table) {
            $table->dropColumn([
                'input_token_price_per_million',
                'output_token_price_per_million',
                'pricing_currency',
            ]);
        });
    }
};
