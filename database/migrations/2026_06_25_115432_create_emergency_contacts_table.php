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
        Schema::create('emergency_contacts', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('region')->default('cn');
            $table->string('country');
            $table->string('province')->nullable();
            $table->string('city')->nullable();
            $table->string('name');
            $table->string('phone');
            $table->string('type');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('region');
            $table->index('province');
            $table->index('city');
            $table->index('type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('emergency_contacts');
    }
};
