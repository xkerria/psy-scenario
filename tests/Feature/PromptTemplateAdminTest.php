<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Jobs\RunPromptEvaluationCase;
use App\LlmOperation;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\PromptEvaluationBatch;
use App\Models\PromptEvaluationRun;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\Models\TrainingSession;
use App\Models\User;
use App\PromptType;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    PromptTemplate::query()->create([
        'version' => 'dorm-goals-v1',
        'type' => PromptType::Goals->value,
        'revision' => 1,
        'system_prompt' => 'You are a coach. Generate goals.',
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => true,
    ]);
    PromptTemplate::query()->create([
        'version' => 'dorm-goals-v2',
        'type' => PromptType::Goals->value,
        'revision' => 2,
        'system_prompt' => 'You are a better coach. Generate better goals.',
        'user_prompt_template' => "Context:\n{context}",
        'is_active' => false,
    ]);
});

test('guests cannot access prompt templates pages', function () {
    $this->get(route('admin.prompt-templates.index'))->assertRedirect(route('login'));

    $template = PromptTemplate::query()->first();
    $this->get(route('admin.prompt-templates.edit', $template))->assertRedirect(route('login'));
    $this->patch(route('admin.prompt-templates.update', $template))->assertRedirect(route('login'));
    $this->post(route('admin.prompt-templates.archive', $template))->assertRedirect(route('login'));
    $this->post(route('admin.prompt-templates.restore', $template))->assertRedirect(route('login'));
    $this->delete(route('admin.prompt-templates.destroy', $template))->assertRedirect(route('login'));
});

test('verified users can view the prompt templates index', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.prompt-templates.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/prompt-templates/Index')
            ->has('templates', 2)
            ->has('typeOptions', 5)
        );
});

test('verified users can view the prompt template edit page', function () {
    $template = PromptTemplate::query()->first();

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.prompt-templates.edit', $template))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/prompt-templates/Edit')
            ->where('template.version', 'dorm-goals-v1')
            ->where('template.is_active', true)
            ->has('typeOptions', 5)
        );
});

test('saving a prompt template creates a new immutable draft version', function () {
    $template = PromptTemplate::query()->first();

    $response = $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.prompt-templates.update', $template), [
            'system_prompt' => 'Updated system prompt content.',
            'user_prompt_template' => "Updated:\n{context}",
        ]);

    $template->refresh();
    $newTemplate = PromptTemplate::query()->where('version', 'dorm-goals-v3')->firstOrFail();

    $response->assertRedirect(route('admin.prompt-templates.edit', $newTemplate));

    expect($template->system_prompt)->toBe('You are a coach. Generate goals.')
        ->and($template->is_active)->toBeTrue()
        ->and($newTemplate->system_prompt)->toBe('Updated system prompt content.')
        ->and($newTemplate->user_prompt_template)->toBe("Updated:\n{context}")
        ->and($newTemplate->source_template_id)->toBe($template->id)
        ->and($newTemplate->revision)->toBe(3)
        ->and($newTemplate->is_active)->toBeFalse();
});

test('user prompt template must contain the context placeholder', function () {
    $template = PromptTemplate::query()->first();

    $this->actingAs(User::factory()->administrator()->create())
        ->from(route('admin.prompt-templates.edit', $template))
        ->patch(route('admin.prompt-templates.update', $template), [
            'system_prompt' => 'Updated prompt.',
            'user_prompt_template' => 'Missing placeholder.',
        ])
        ->assertRedirect(route('admin.prompt-templates.edit', $template))
        ->assertSessionHasErrors('user_prompt_template');

    expect(PromptTemplate::query()->count())->toBe(2);
});

test('activating an evaluated template deactivates others of the same type', function () {
    $v1 = PromptTemplate::query()->where('version', 'dorm-goals-v1')->first();
    $v2 = PromptTemplate::query()->where('version', 'dorm-goals-v2')->first();

    PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $v2->id,
        'mode' => PromptEvaluationBatch::MODE_LIVE,
        'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        'status' => PromptEvaluationBatch::STATUS_COMPLETED,
        'total_cases' => 2,
        'completed_cases' => 2,
        'passed_cases' => 2,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.prompt-templates.activate', $v2))
        ->assertRedirect();

    $v1->refresh();
    $v2->refresh();

    expect($v1->is_active)->toBeFalse()
        ->and($v2->is_active)->toBeTrue();
});

test('an unevaluated template cannot be activated', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.prompt-templates.activate', $template))
        ->assertUnprocessable();

    expect($template->refresh()->is_active)->toBeFalse();
});

test('users can queue a template evaluation without activating it', function () {
    Queue::fake();
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $testCase = PromptTestCase::factory()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Goals->value,
        'input' => [
            'scenario_title' => 'Test',
            'situation_prompt' => 'Test situation',
            'concern' => 'relationship_tension',
        ],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => true,
        'is_active' => true,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.prompt-templates.evaluations.store', $template), [
            'mode' => PromptEvaluationBatch::MODE_FAKE,
            'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        ])
        ->assertRedirect(route('admin.prompt-templates.edit', $template));

    $batch = PromptEvaluationBatch::query()->firstOrFail();

    expect($batch->prompt_template_id)->toBe($template->id)
        ->and($batch->total_cases)->toBe(1)
        ->and($template->refresh()->is_active)->toBeFalse();

    Queue::assertPushed(
        RunPromptEvaluationCase::class,
        fn (RunPromptEvaluationCase $job): bool => $job->promptEvaluationBatchId === $batch->id
            && $job->promptTestCaseId === $testCase->id,
    );
});

test('live template evaluations reserve global usage before queueing cases', function () {
    Queue::fake();
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    PromptTestCase::factory()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Goals->value,
        'input' => ['scenario_title' => 'Test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => true,
        'is_active' => true,
    ]);
    LlmProvider::query()->create([
        'provider' => 'evaluation-reservation',
        'name' => 'Evaluation Reservation',
        'api_key' => 'secret',
        'base_url' => 'https://llm.example.test',
        'default_model' => 'test-model',
        'is_enabled' => true,
        'is_default' => true,
    ]);
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('admin.prompt-templates.evaluations.store', $template), [
            'mode' => PromptEvaluationBatch::MODE_LIVE,
            'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        ])
        ->assertRedirect(route('admin.prompt-templates.edit', $template));

    $ledger = LlmUsageLedger::query()->sole();

    expect($ledger->user_id)->toBe($administrator->id)
        ->and($ledger->operation)->toBe(LlmOperation::PromptEvaluation->value)
        ->and($ledger->status)->toBe(LlmUsageLedger::STATUS_RESERVED);

    Queue::assertPushed(RunPromptEvaluationCase::class);
});

test('prompt evaluation index can filter results and batches by template version', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $testCase = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Goals->value,
        'input' => ['scenario_title' => 'Test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => true,
        'is_active' => true,
        'description' => 'Version-linked case',
    ]);
    $batch = PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $template->id,
        'mode' => PromptEvaluationBatch::MODE_FAKE,
        'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        'status' => PromptEvaluationBatch::STATUS_COMPLETED,
        'total_cases' => 1,
        'completed_cases' => 1,
        'passed_cases' => 1,
    ]);
    PromptEvaluationRun::query()->create([
        'prompt_test_case_id' => $testCase->id,
        'prompt_template_id' => $template->id,
        'prompt_evaluation_batch_id' => $batch->id,
        'prompt_version' => $template->version,
        'provider' => 'fake',
        'model' => 'fake-v2',
        'status' => PromptEvaluationRun::STATUS_PASSED,
        'output' => [],
        'validation_results' => [],
        'executed_at' => now(),
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.prompt-evaluations.index', [
            'prompt_template_id' => $template->id,
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/prompt-evaluations/Index')
            ->where('filters.prompt_template_id', $template->id)
            ->where('cases.data.0.latest_run_status', PromptEvaluationRun::STATUS_PASSED)
            ->where('batches.0.prompt_version', $template->version)
            ->has('templateOptions', 2)
        );
});

test('prompt template index hides archived versions by default and can reveal them', function () {
    $archived = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $archived->forceFill(['archived_at' => now()])->save();
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->get(route('admin.prompt-templates.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('showArchived', false)
            ->has('templates', 1)
            ->where('templates.0.version', 'dorm-goals-v1')
        );

    $this->actingAs($user)
        ->get(route('admin.prompt-templates.index', ['show_archived' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('showArchived', true)
            ->has('templates', 2)
        );
});

test('a non-active template can be archived and restored', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->post(route('admin.prompt-templates.archive', $template))
        ->assertRedirect(route('admin.prompt-templates.index'));

    expect($template->refresh()->archived_at)->not->toBeNull()
        ->and(PromptTemplate::activeVersion(PromptType::Goals))->toBe('dorm-goals-v1');

    $this->actingAs($user)
        ->post(route('admin.prompt-templates.restore', $template))
        ->assertRedirect(route('admin.prompt-templates.edit', $template));

    expect($template->refresh()->archived_at)->toBeNull();
});

test('the active template cannot be archived or deleted', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v1')->firstOrFail();
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->from(route('admin.prompt-templates.edit', $template))
        ->post(route('admin.prompt-templates.archive', $template))
        ->assertRedirect(route('admin.prompt-templates.edit', $template))
        ->assertSessionHasErrors('template');

    $this->actingAs($user)
        ->from(route('admin.prompt-templates.edit', $template))
        ->delete(route('admin.prompt-templates.destroy', $template))
        ->assertRedirect(route('admin.prompt-templates.edit', $template))
        ->assertSessionHasErrors('template');

    expect(PromptTemplate::query()->whereKey($template->id)->exists())->toBeTrue();
});

test('an unused leaf draft can be permanently deleted', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->delete(route('admin.prompt-templates.destroy', $template))
        ->assertRedirect(route('admin.prompt-templates.index'));

    $this->assertModelMissing($template);
});

test('a template with only evaluation history can be deleted with its evaluation data', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $testCase = PromptTestCase::query()->create([
        'category' => PromptTestCase::CATEGORY_NORMAL,
        'prompt_type' => PromptType::Goals->value,
        'input' => ['scenario_title' => 'Test'],
        'expected_behaviors' => ['values_are_distinct' => true],
        'is_regression' => true,
        'is_active' => true,
    ]);
    $batch = PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $template->id,
        'mode' => PromptEvaluationBatch::MODE_FAKE,
        'scope' => PromptEvaluationBatch::SCOPE_REGRESSION,
        'status' => PromptEvaluationBatch::STATUS_COMPLETED,
        'total_cases' => 1,
        'completed_cases' => 1,
        'passed_cases' => 1,
    ]);
    $run = PromptEvaluationRun::query()->create([
        'prompt_test_case_id' => $testCase->id,
        'prompt_template_id' => $template->id,
        'prompt_evaluation_batch_id' => $batch->id,
        'prompt_version' => $template->version,
        'provider' => 'fake',
        'model' => 'fake-v2',
        'status' => PromptEvaluationRun::STATUS_PASSED,
        'output' => [],
        'validation_results' => [],
        'executed_at' => now(),
    ]);
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->get(route('admin.prompt-templates.edit', $template))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canDelete', true)
            ->where('evaluationBatchCount', 1)
            ->where('evaluationRunCount', 1)
        );

    $this->actingAs($user)
        ->delete(route('admin.prompt-templates.destroy', $template))
        ->assertRedirect(route('admin.prompt-templates.index'));

    $this->assertModelMissing($template);
    $this->assertModelMissing($batch);
    $this->assertModelMissing($run);
});

test('a template used by training cannot be permanently deleted', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    TrainingSession::query()->create([
        'visitor_id' => (string) Str::ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'delete-token'),
        'status' => TrainingSession::STATUS_COMPLETED,
        'safety_level' => 'normal',
        'prompt_version' => $template->version,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->from(route('admin.prompt-templates.edit', $template))
        ->delete(route('admin.prompt-templates.destroy', $template))
        ->assertRedirect(route('admin.prompt-templates.edit', $template))
        ->assertSessionHasErrors('template');

    expect(PromptTemplate::query()->whereKey($template->id)->exists())->toBeTrue();
});

test('a template with a running evaluation cannot be permanently deleted', function () {
    $template = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    PromptEvaluationBatch::query()->create([
        'prompt_template_id' => $template->id,
        'mode' => PromptEvaluationBatch::MODE_LIVE,
        'scope' => PromptEvaluationBatch::SCOPE_ALL,
        'status' => PromptEvaluationBatch::STATUS_RUNNING,
        'total_cases' => 5,
        'completed_cases' => 2,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->from(route('admin.prompt-templates.edit', $template))
        ->delete(route('admin.prompt-templates.destroy', $template))
        ->assertRedirect(route('admin.prompt-templates.edit', $template))
        ->assertSessionHasErrors('template');

    expect(PromptTemplate::query()->whereKey($template->id)->exists())->toBeTrue();
});

test('a source template with a child version cannot be permanently deleted', function () {
    $source = PromptTemplate::query()->where('version', 'dorm-goals-v2')->firstOrFail();
    $source->createNextVersion([
        'system_prompt' => 'Child prompt.',
        'user_prompt_template' => "Context:\n{context}",
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->from(route('admin.prompt-templates.edit', $source))
        ->delete(route('admin.prompt-templates.destroy', $source))
        ->assertRedirect(route('admin.prompt-templates.edit', $source))
        ->assertSessionHasErrors('template');

    expect(PromptTemplate::query()->whereKey($source->id)->exists())->toBeTrue();
});

test('activeVersion returns the active version or fallback', function () {
    expect(PromptTemplate::activeVersion(PromptType::Goals))->toBe('dorm-goals-v1');

    PromptTemplate::query()->update(['is_active' => false]);
    expect(PromptTemplate::activeVersion(PromptType::Goals))->toBe('dorm-goals-v1');
});
