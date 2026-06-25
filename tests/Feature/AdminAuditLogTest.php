<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\AdminAuditLog;
use App\Models\LlmProvider;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptTemplate;
use App\Models\TrainingSession;
use App\Models\User;

test('viewing learner training data creates a subject-linked audit record', function () {
    $this->withoutVite();
    $administrator = User::factory()->administrator()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    $trainingSession = TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'audit-test-token'),
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);

    $this->actingAs($administrator)
        ->get(route('admin.training-sessions.show', $trainingSession))
        ->assertOk();

    $audit = AdminAuditLog::query()->sole();

    expect($audit->user_id)->toBe($administrator->id)
        ->and($audit->action)->toBe('admin.training_session.viewed')
        ->and($audit->subject_type)->toBe($trainingSession->getMorphClass())
        ->and($audit->subject_id)->toBe($trainingSession->id)
        ->and($audit->metadata)->toBe(['response_status' => 200]);
});

test('activating a prompt template creates an audit record', function () {
    $administrator = User::factory()->administrator()->create();
    $template = PromptTemplate::factory()->create();
    PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $template->id,
        'mode' => PromptEvaluationBatch::MODE_LIVE,
        'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        'status' => PromptEvaluationBatch::STATUS_COMPLETED,
        'total_cases' => 1,
        'completed_cases' => 1,
        'passed_cases' => 1,
    ]);

    $this->actingAs($administrator)
        ->post(route('admin.prompt-templates.activate', $template))
        ->assertRedirect();

    $audit = AdminAuditLog::query()
        ->where('action', 'admin.prompt_template.activated')
        ->sole();

    expect($audit->user_id)->toBe($administrator->id)
        ->and($audit->subject_id)->toBe($template->id)
        ->and($audit->metadata['response_status'])->toBe(302);
});

test('updating an llm credential records only that the key changed', function () {
    $administrator = User::factory()->administrator()->create();
    app(EnsureDefaultLlmProviders::class)();
    $provider = LlmProvider::query()
        ->where('provider', LlmProvider::PROVIDER_OPENAI)
        ->firstOrFail();

    $this->actingAs($administrator)
        ->patch(route('llm-providers.update', $provider), [
            'name' => $provider->name,
            'base_url' => $provider->base_url,
            'api_key' => 'audit-secret-key',
            'supported_models' => $provider->supported_models,
            'default_model' => $provider->default_model,
            'is_enabled' => true,
            'is_default' => false,
            'priority' => $provider->priority,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $audit = AdminAuditLog::query()
        ->where('action', 'admin.llm_provider.updated')
        ->sole();

    expect($audit->subject_id)->toBe($provider->id)
        ->and($audit->metadata)->toBe([
            'api_key_changed' => true,
            'response_status' => 302,
        ])
        ->and(json_encode($audit->metadata))->not->toContain('audit-secret-key');
});

test('failed backend requests do not create successful audit records', function () {
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->patch(route('training-settings.update'), ['max_rounds' => 999])
        ->assertSessionHasErrors('max_rounds');

    expect(AdminAuditLog::query()->count())->toBe(0);
});
