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
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->json('goal_options')->nullable()->after('goal');
            $table->text('opening_message')->nullable()->after('goal_options');
            $table->unsignedSmallInteger('max_rounds')->default(5)->after('opening_message');
            $table->unsignedSmallInteger('completed_rounds')->default(0)->after('max_rounds');
            $table->string('end_reason')->nullable()->after('completed_rounds');
            $table->timestamp('report_started_at')->nullable()->after('feedback_generated_at');
            $table->timestamp('report_generated_at')->nullable()->after('report_started_at');
            $table->index(['status', 'updated_at']);
        });

        Schema::table('training_sessions', function (Blueprint $table) {
            $table->string('concern')->nullable()->change();
            $table->string('goal')->nullable()->change();
            $table->text('original_response')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->dropIndex(['status', 'updated_at']);
            $table->dropColumn([
                'goal_options',
                'opening_message',
                'max_rounds',
                'completed_rounds',
                'end_reason',
                'report_started_at',
                'report_generated_at',
            ]);
        });

        Schema::table('training_sessions', function (Blueprint $table) {
            $table->string('concern')->nullable(false)->change();
            $table->string('goal')->nullable(false)->change();
            $table->text('original_response')->nullable(false)->change();
        });
    }
};
