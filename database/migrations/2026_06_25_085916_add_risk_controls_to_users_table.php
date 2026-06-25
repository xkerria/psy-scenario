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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('frozen_at')->nullable()->after('can_review_training_content')->index();
            $table->string('frozen_reason')->nullable()->after('frozen_at');
            $table->string('registration_device_hash', 64)->nullable()->after('referrer_host')->index();
            $table->string('registration_ip_hash', 64)->nullable()->after('registration_device_hash')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'frozen_at',
                'frozen_reason',
                'registration_device_hash',
                'registration_ip_hash',
            ]);
        });
    }
};
