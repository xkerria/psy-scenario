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
            $table->unsignedSmallInteger('requests_per_minute')->default(60)->after('priority');
            $table->unsignedSmallInteger('max_concurrent_requests')->default(3)->after('requests_per_minute');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('llm_providers', function (Blueprint $table) {
            $table->dropColumn(['requests_per_minute', 'max_concurrent_requests']);
        });
    }
};
