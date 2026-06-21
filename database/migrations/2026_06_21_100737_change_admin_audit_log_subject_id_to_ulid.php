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
        Schema::table('admin_audit_logs', function (Blueprint $table) {
            $table->ulid('subject_id')->nullable()->change();
        });
    }

    /**
     * This migration intentionally does not restore the incompatible numeric type.
     */
    public function down(): void
    {
        //
    }
};
