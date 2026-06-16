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
        Schema::create('training_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->ulid('visitor_id')->index();
            $table->foreignUlid('training_topic_id')->constrained()->restrictOnDelete();
            $table->foreignUlid('training_scenario_id')->constrained()->restrictOnDelete();
            $table->string('delete_token_hash', 64);
            $table->string('status')->default('feedback_ready')->index();
            $table->string('concern');
            $table->string('goal');
            $table->text('original_response');
            $table->text('rewritten_response')->nullable();
            $table->string('safety_level')->default('normal')->index();
            $table->json('feedback')->nullable();
            $table->json('report')->nullable();
            $table->string('feedback_provider')->default('fake');
            $table->string('feedback_model')->default('fake-v1');
            $table->string('prompt_version')->default('dorm-feedback-v1');
            $table->timestamp('completed_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('training_sessions');
    }
};
