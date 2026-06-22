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
            $table->foreignUlid('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignUlid('training_session_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('operation')->default('unknown')->after('training_session_id')->index();
            $table->string('reservation_key')->nullable()->after('operation')->unique();
            $table->string('ip_address_hash', 64)->nullable()->after('reservation_key')->index();
            $table->unsignedInteger('reserved_tokens')->default(0)->after('estimated_tokens');

            $table->index(['user_id', 'created_at']);
            $table->index(['provider', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('llm_usage_ledgers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['training_session_id']);
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['provider', 'created_at']);
            $table->dropUnique(['reservation_key']);
            $table->dropIndex(['operation']);
            $table->dropIndex(['ip_address_hash']);
            $table->dropColumn([
                'user_id',
                'training_session_id',
                'operation',
                'reservation_key',
                'ip_address_hash',
                'reserved_tokens',
            ]);
        });
    }
};
