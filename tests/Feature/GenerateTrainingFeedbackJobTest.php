<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Contracts\TrainingFeedbackGenerator;
use App\Data\Training\TrainingFeedbackResult;
use App\Jobs\GenerateTrainingFeedback;
use App\Models\TrainingSession;

function createProcessingTrainingSession(): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'test-token'),
        'status' => TrainingSession::STATUS_PROCESSING,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'original_response' => '你能不能小声一点？',
        'safety_level' => 'normal',
        'expires_at' => now()->addDays(30),
    ]);
}

test('queued job stores feedback and marks session ready', function () {
    $trainingSession = createProcessingTrainingSession();
    $generator = Mockery::mock(TrainingFeedbackGenerator::class);
    $generator->shouldReceive('generate')
        ->once()
        ->andReturn(new TrainingFeedbackResult(
            feedback: [
                'safety_level' => 'normal',
                'strength' => '表达了影响。',
                'improvement' => '请求可以更具体。',
                'rewrite_hint' => '补充时间和行为。',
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
            provider: 'deepseek',
            model: 'deepseek-chat',
            promptVersion: 'dorm-feedback-v2',
        ));

    (new GenerateTrainingFeedback($trainingSession->id))->handle($generator);

    $trainingSession->refresh();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_FEEDBACK_READY)
        ->and($trainingSession->feedback['strength'])->toBe('表达了影响。')
        ->and($trainingSession->feedback_provider)->toBe('deepseek')
        ->and($trainingSession->feedback_started_at)->not->toBeNull()
        ->and($trainingSession->feedback_generated_at)->not->toBeNull();
});

test('failed queued job marks session as failed', function () {
    $trainingSession = createProcessingTrainingSession();
    $job = new GenerateTrainingFeedback($trainingSession->id);

    $job->failed(new RuntimeException('queue failed'));

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_FEEDBACK_FAILED)
        ->and($trainingSession->feedback_error)->not->toBeNull();
});
