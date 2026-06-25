<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createAdminVisibleTrainingSession(array $attributes = []): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'admin-test-token'),
        'status' => TrainingSession::STATUS_FEEDBACK_READY,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'original_response' => '你能不能小声一点？',
        'safety_level' => 'normal',
        'feedback' => [
            'strength' => '表达了影响。',
            'improvement' => '请求可以更具体。',
            'rewrite_hint' => '补充具体时间。',
            'suggested_response' => '十二点后可以小声一点吗？',
            'next_step' => '协商共同规则。',
            'dimensions' => [
                'fact_description' => 2,
                'emotion_expression' => 2,
                'specific_request' => 2,
                'tone_stability' => 3,
                'boundary_expression' => 2,
            ],
        ],
        'expires_at' => now()->addDays(30),
        ...$attributes,
    ]);
}

test('guests cannot view admin training sessions', function () {
    $this->get(route('admin.training-sessions.index'))
        ->assertRedirect(route('login'));
});

test('administrators can view and filter training sessions', function () {
    $this->withoutVite();
    $user = User::factory()->administrator()->create();
    createAdminVisibleTrainingSession();
    createAdminVisibleTrainingSession([
        'status' => TrainingSession::STATUS_SAFETY_HOLD,
        'safety_level' => 'urgent',
        'feedback' => null,
    ]);

    $this->actingAs($user)
        ->get(route('admin.training-sessions.index', [
            'status' => TrainingSession::STATUS_SAFETY_HOLD,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/training-sessions/Index')
            ->has('sessions.data', 1)
            ->where('sessions.data.0.status', TrainingSession::STATUS_SAFETY_HOLD)
            ->where('stats.total', 2)
            ->has('statusOptions')
            ->has('scenarios', 7),
        );
});

test('administrators can view full training session details', function () {
    $this->withoutVite();
    $user = User::factory()->trainingContentReviewer()->create();
    $trainingSession = createAdminVisibleTrainingSession([
        'status' => TrainingSession::STATUS_COMPLETED,
        'completed_rounds' => 1,
        'end_reason' => TrainingSession::END_REASON_USER_STOPPED,
        'completed_at' => now(),
    ]);

    $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => 'completed',
        'user_message' => '你能不能小声一点？',
        'roleplay_response' => '你希望几点以后安静？',
        'coach_feedback' => [
            'score' => 7,
            'strength' => '提出了请求。',
            'improvement' => '补充影响。',
            'next_hint' => '说明具体时间。',
            'dimensions' => [],
        ],
    ]);

    $trainingSession->llmUsageLedgers()->create([
        'operation' => 'training_round',
        'provider' => 'deepseek',
        'model' => 'deepseek-chat',
        'status' => LlmUsageLedger::STATUS_SUCCEEDED,
        'estimated_tokens' => 500,
        'reserved_tokens' => 500,
        'duration_ms' => 800,
        'input_tokens' => 300,
        'output_tokens' => 180,
        'charged_tokens' => 480,
    ]);

    $this->actingAs($user)
        ->get(route('admin.training-sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/training-sessions/Show')
            ->where('trainingSession.id', $trainingSession->id)
            ->where('trainingSession.can_review_training_content', true)
            ->where('trainingSession.original_response', '你能不能小声一点？')
            ->where('trainingSession.rounds.0.coach_feedback.score', 7)
            ->has('trainingSession.llm_calls', 1),
        );
});

test('administrators without review permission cannot view training content', function () {
    $this->withoutVite();
    $user = User::factory()->administrator()->create();
    $trainingSession = createAdminVisibleTrainingSession([
        'status' => TrainingSession::STATUS_COMPLETED,
        'completed_rounds' => 1,
    ]);

    $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => 'completed',
        'user_message' => '这段学员原文需要隐藏。',
        'roleplay_response' => '这段角色回复需要隐藏。',
        'coach_feedback' => ['score' => 7],
    ]);

    $this->actingAs($user)
        ->get(route('admin.training-sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/training-sessions/Show')
            ->where('trainingSession.can_review_training_content', false)
            ->where('trainingSession.original_response', null)
            ->where('trainingSession.rounds.0.user_message', null)
            ->where('trainingSession.rounds.0.roleplay_response', null)
            ->where('trainingSession.rounds.0.coach_feedback', null),
        );
});
