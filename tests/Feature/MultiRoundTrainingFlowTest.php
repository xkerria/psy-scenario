<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Jobs\ClassifyTrainingRoundSafety;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingRound;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function createSelectableTrainingSession(): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'user_id' => auth()->id(),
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

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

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

test('submitting a message creates one safety processing round and queues classification', function () {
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
        ->toBe(TrainingSession::STATUS_SAFETY_PROCESSING)
        ->and($trainingSession->completed_rounds)->toBe(0)
        ->and($round->round_number)->toBe(1)
        ->and($round->status)->toBe(TrainingRound::STATUS_SAFETY_PROCESSING);

    Queue::assertPushed(
        ClassifyTrainingRoundSafety::class,
        fn (ClassifyTrainingRoundSafety $job): bool => $job->trainingRoundId === $round->id,
    );
    Queue::assertNotPushed(GenerateTrainingRound::class);
});

test('normal safety classification advances the round to response generation', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_SAFETY_PROCESSING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'goal_options' => [
            ['value' => 'goal_1', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
    ])->save();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_SAFETY_PROCESSING,
        'user_message' => '我们能不能商量一下晚上的音量？',
    ]);
    $classifier = Mockery::mock(TrainingSafetyClassifier::class);
    $classifier->shouldReceive('classify')
        ->once()
        ->with($round->user_message)
        ->andReturn(TrainingSafetyClassifier::LEVEL_NORMAL);

    (new ClassifyTrainingRoundSafety($round->id))->handle($classifier);

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_ROUND_PROCESSING)
        ->and($trainingSession->original_response)->toBe($round->user_message)
        ->and($round->refresh()->status)->toBe(TrainingRound::STATUS_PROCESSING);

    Queue::assertPushed(
        GenerateTrainingRound::class,
        fn (GenerateTrainingRound $job): bool => $job->trainingRoundId === $round->id,
    );
});

test('urgent safety classification stops training without generating a response', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_SAFETY_PROCESSING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
    ])->save();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_SAFETY_PROCESSING,
        'user_message' => '我不想活了。',
    ]);
    $classifier = Mockery::mock(TrainingSafetyClassifier::class);
    $classifier->shouldReceive('classify')
        ->once()
        ->andReturn(TrainingSafetyClassifier::LEVEL_URGENT);

    (new ClassifyTrainingRoundSafety($round->id))->handle($classifier);

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_SAFETY_HOLD)
        ->and($trainingSession->safety_level)->toBe(TrainingSafetyClassifier::LEVEL_URGENT)
        ->and($trainingSession->end_reason)->toBe(TrainingSession::END_REASON_SAFETY_HOLD)
        ->and($trainingSession->completed_rounds)->toBe(0)
        ->and($round->refresh()->status)->toBe(TrainingRound::STATUS_SAFETY_HOLD);

    Queue::assertNotPushed(GenerateTrainingRound::class);
});

test('stale safety classification jobs do not overwrite a changed session state', function () {
    Queue::fake();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
    ])->save();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_FAILED,
        'user_message' => '已经失效的消息。',
        'error' => '已恢复',
    ]);
    $classifier = Mockery::mock(TrainingSafetyClassifier::class);
    $classifier->shouldNotReceive('classify');

    (new ClassifyTrainingRoundSafety($round->id))->handle($classifier);

    expect($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_TRAINING)
        ->and($round->refresh()->status)->toBe(TrainingRound::STATUS_FAILED);

    Queue::assertNothingPushed();
});

test('failed safety classification returns the session to an interactive state', function () {
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_SAFETY_PROCESSING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
    ])->save();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_SAFETY_PROCESSING,
        'user_message' => '我们能谈谈吗？',
    ]);

    (new ClassifyTrainingRoundSafety($round->id))
        ->failed(new RuntimeException('classifier failed'));

    expect($trainingSession->refresh()->status)
        ->toBe(TrainingSession::STATUS_TRAINING)
        ->and($trainingSession->feedback_error)->toBe('安全检查失败，请重新发送。')
        ->and($round->refresh()->status)->toBe(TrainingRound::STATUS_FAILED)
        ->and($round->error)->toBe('安全检查失败，请重新发送。');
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

test('stale safety processing returns control to the learner', function () {
    $this->withoutVite();
    $trainingSession = createSelectableTrainingSession();
    $trainingSession->forceFill([
        'status' => TrainingSession::STATUS_SAFETY_PROCESSING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'updated_at' => now()->subMinutes(5),
    ])->saveQuietly();
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_SAFETY_PROCESSING,
        'user_message' => '我们能不能商量一下？',
    ]);

    $this->withCookie('training_visitor_id', $trainingSession->visitor_id)
        ->get(route('training.sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('trainingSession.status', TrainingSession::STATUS_TRAINING)
            ->where('trainingSession.feedback_error', '安全检查超时，请重新发送。'),
        );

    expect($round->refresh()->status)->toBe(TrainingRound::STATUS_FAILED)
        ->and($round->error)->toBe('安全检查超时，请重新发送。');
});
