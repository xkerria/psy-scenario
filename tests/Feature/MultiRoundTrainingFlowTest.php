<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingRound;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function createSelectableTrainingSession(): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'test-token'),
        'status' => TrainingSession::STATUS_SELECTING_CONCERN,
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);
}

test('selecting a concern queues goal generation after changing state', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->patch(route('training.sessions.concern', $trainingSession), [
            'concern' => 'hard_to_start',
        ])
        ->assertRedirect();

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_GENERATING_GOALS);

    Queue::assertPushed(
        GenerateTrainingGoals::class,
        fn (GenerateTrainingGoals $job): bool => $job->trainingSessionId === $trainingSession->id,
    );
});

test('submitting a message creates one processing round and queues its generation', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'goal_options' => [
            ['value' => 'goal_1', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
    ])->save();

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '我们能不能商量一下晚上的音量？',
        ])
        ->assertRedirect();

    $round = TrainingRound::query()->firstOrFail();

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_ROUND_PROCESSING)
        ->and($trainingSession->completed_rounds)->toBe(0)
        ->and($round->round_number)->toBe(1);

    Queue::assertPushed(
        GenerateTrainingRound::class,
        fn (GenerateTrainingRound $job): bool => $job->trainingRoundId === $round->id,
    );
});

test('a second message is rejected while the previous round is processing', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'goal_options' => [
            ['value' => 'goal_1', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
    ])->save();

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '第一条消息。',
        ])
        ->assertRedirect();

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '重复提交的第二条消息。',
        ])
        ->assertUnprocessable();

    expect(TrainingRound::query()->count())->toBe(1);
});

test('stale goal generation becomes retryable instead of polling forever', function () {
    Queue::fake();
    $this->withoutVite();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_GENERATING_GOALS,
        'concern' => 'hard_to_start',
        'updated_at' => now()->subMinutes(5),
    ])->saveQuietly();

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->get(route('training.sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainingSession.status', TrainingSession::STATUS_FAILED)
            ->where('trainingSession.can_retry', true)
            ->where('trainingSession.feedback_error', '沟通目标生成超时，请重试。'),
        );

    expect($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_FAILED);

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->post(route('training.sessions.retry', $trainingSession))
        ->assertRedirect();

    expect($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_GENERATING_GOALS);

    Queue::assertPushed(
        GenerateTrainingGoals::class,
        fn (GenerateTrainingGoals $job): bool => $job->trainingSessionId === $trainingSession->id,
    );
});

test('stale round processing returns control to the learner', function () {
    $this->withoutVite();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_ROUND_PROCESSING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'goal_options' => [
            ['value' => 'goal_1', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
        'updated_at' => now()->subMinutes(5),
    ])->saveQuietly();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_PROCESSING,
        'user_message' => '我们能不能商量一下？',
    ]);

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->get(route('training.sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainingSession.status', TrainingSession::STATUS_TRAINING)
            ->where('trainingSession.feedback_error', '本轮回应生成超时，请重新发送。'),
        );

    expect($round->refresh()->status)->toBe(TrainingRound::STATUS_FAILED);
});
