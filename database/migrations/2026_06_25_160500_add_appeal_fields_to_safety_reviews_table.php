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
        Schema::table('safety_reviews', static function (Blueprint $table): void {
            $table->timestamp('appealed_at')->nullable()->after('reviewed_at');
            $table->text('appeal_reason')->nullable()->after('appealed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('safety_reviews', static function (Blueprint $table): void {
            $table->dropColumn(['appealed_at', 'appeal_reason']);
        });
    }
};
