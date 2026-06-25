<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompt_evaluation_runs', function (Blueprint $table) {
            $table->foreignUlid('prompt_template_id')
                ->nullable()
                ->after('prompt_test_case_id')
                ->constrained()
                ->nullOnDelete();
            $table->foreignUlid('prompt_evaluation_batch_id')
                ->nullable()
                ->after('prompt_template_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('prompt_evaluation_runs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prompt_evaluation_batch_id');
            $table->dropConstrainedForeignId('prompt_template_id');
        });
    }
};
