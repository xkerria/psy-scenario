<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->where('is_admin', true)
            ->update(['registration_source' => 'administrator']);

        DB::table('users')
            ->where('is_admin', false)
            ->whereNotNull('invited_by_user_id')
            ->update(['registration_source' => 'invited']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->update(['registration_source' => 'public']);
    }
};
