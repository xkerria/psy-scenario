<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prompt_test_cases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('category');
            $table->string('prompt_type');
            $table->json('input');
            $table->json('expected_behaviors');
            $table->boolean('is_regression')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prompt_test_cases');
    }
};
