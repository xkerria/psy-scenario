<?php

use App\LlmOperation;
use App\Models\LlmBudgetAlert;
use App\Models\LlmUsageLedger;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators can view llm usage analytics', function (): void {
    $this->withoutVite();
    $administrator = User::factory()->administrator()->create();
    $learner = User::factory()->create([
        'name' => 'Learner One',
        'email' => 'learner@example.com',
    ]);
    LlmUsageLedger::factory()->create([
        'user_id' => $learner->id,
        'operation' => LlmOperation::TrainingRound->value,
        'provider' => 'openai',
        'model' => 'gpt-test',
        'status' => LlmUsageLedger::STATUS_SUCCEEDED,
        'charged_tokens' => 120,
        'estimated_cost' => 0.001200,
        'created_at' => now(),
    ]);
    LlmUsageLedger::factory()->create([
        'operation' => LlmOperation::TrainingSafety->value,
        'provider' => 'anthropic',
        'model' => 'safety-test',
        'status' => LlmUsageLedger::STATUS_FALLBACK,
        'charged_tokens' => 30,
        'estimated_cost' => 0.000300,
        'fallback_type' => LlmUsageLedger::FALLBACK_KEYWORDS,
        'created_at' => now(),
    ]);
    LlmBudgetAlert::factory()->create([
        'scope' => LlmBudgetAlert::SCOPE_DAILY,
        'threshold_percent' => 50,
        'budget_tokens' => 200,
        'used_tokens' => 150,
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.llm-usage.index', [
            'provider' => 'openai',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/llm-usage/Index')
            ->where('filters.provider', 'openai')
            ->where('summary.calls', 1)
            ->where('summary.tokens', 120)
            ->has('daily', 1)
            ->has('users', 1)
            ->has('models', 1)
            ->has('operations', 1)
            ->has('alerts', 1)
            ->has('recentCalls', 1)
            ->where('recentCalls.0.user.email', 'learner@example.com')
            ->where('recentCalls.0.operation_label', LlmOperation::TrainingRound->label())
            ->has('options.providers')
            ->has('options.models')
            ->has('options.operations')
            ->has('options.statuses')
            ->has('options.users'),
        );
});
