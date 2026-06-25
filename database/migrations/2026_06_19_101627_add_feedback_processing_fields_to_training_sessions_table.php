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
            $table->timestamp('feedback_started_at')->nullable()->after('prompt_version');
            $table->timestamp('feedback_generated_at')->nullable()->after('feedback_started_at');
            $table->text('feedback_error')->nullable()->after('feedback_generated_at');
            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('training_sessions', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropColumn([
                'feedback_started_at',
                'feedback_generated_at',
                'feedback_error',
            ]);
        });
    }
};
