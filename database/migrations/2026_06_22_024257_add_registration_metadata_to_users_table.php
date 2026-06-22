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
            $table->string('registration_source')->default('public')->after('invited_at')->index();
            $table->string('terms_version')->nullable()->after('registration_source');
            $table->string('privacy_version')->nullable()->after('terms_version');
            $table->timestamp('consented_at')->nullable()->after('privacy_version');
            $table->string('utm_source')->nullable()->after('consented_at')->index();
            $table->string('utm_medium')->nullable()->after('utm_source');
            $table->string('utm_campaign')->nullable()->after('utm_medium');
            $table->string('utm_content')->nullable()->after('utm_campaign');
            $table->string('utm_term')->nullable()->after('utm_content');
            $table->string('referrer_host')->nullable()->after('utm_term');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'registration_source',
                'terms_version',
                'privacy_version',
                'consented_at',
                'utm_source',
                'utm_medium',
                'utm_campaign',
                'utm_content',
                'utm_term',
                'referrer_host',
            ]);
        });
    }
};
