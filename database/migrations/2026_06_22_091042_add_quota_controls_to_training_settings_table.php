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
        Schema::table('training_settings', function (Blueprint $table) {
            $table->string('llm_mode')->default('live')->after('max_rounds');
            $table->unsignedSmallInteger('user_session_hourly_limit')->default(3)->after('llm_mode');
            $table->unsignedSmallInteger('user_session_daily_limit')->default(3)->after('user_session_hourly_limit');
            $table->unsignedInteger('user_session_monthly_limit')->default(30)->after('user_session_daily_limit');
            $table->unsignedInteger('user_daily_token_limit')->default(50000)->after('user_session_monthly_limit');
            $table->unsignedInteger('user_monthly_token_limit')->default(500000)->after('user_daily_token_limit');
            $table->unsignedInteger('ip_hourly_request_limit')->default(20)->after('user_monthly_token_limit');
            $table->unsignedSmallInteger('max_processing_sessions_per_user')->default(2)->after('ip_hourly_request_limit');
            $table->unsignedBigInteger('site_daily_token_budget')->default(100000)->after('max_processing_sessions_per_user');
            $table->unsignedBigInteger('site_monthly_token_budget')->default(1000000)->after('site_daily_token_budget');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_settings', function (Blueprint $table) {
            $table->dropColumn([
                'llm_mode',
                'user_session_hourly_limit',
                'user_session_daily_limit',
                'user_session_monthly_limit',
                'user_daily_token_limit',
                'user_monthly_token_limit',
                'ip_hourly_request_limit',
                'max_processing_sessions_per_user',
                'site_daily_token_budget',
                'site_monthly_token_budget',
            ]);
        });
    }
};
