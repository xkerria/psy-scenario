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
        Schema::create('training_rounds', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('training_session_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('round_number');
            $table->string('status')->default('processing')->index();
            $table->text('user_message');
            $table->text('roleplay_response')->nullable();
            $table->json('coach_feedback')->nullable();
            $table->string('feedback_provider')->nullable();
            $table->string('feedback_model')->nullable();
            $table->string('prompt_version')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['training_session_id', 'round_number']);
            $table->index(['training_session_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_rounds');
    }
};
