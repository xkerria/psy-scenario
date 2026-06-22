<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\SafetyKeyword;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;
use App\Services\Training\LlmSafetyClassifier;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * @return array{trainingSession: TrainingSession, cookie: string}
 */
function startConversationTraining(TestCase $testCase): array
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->orderBy('sort_order')->firstOrFail();
    $learner = User::factory()->create();

    $testCase->actingAs($learner);

    $testCase->post(route('training.sessions.store'), [
        'scenario_id' => $scenario->id,
        'consent_accepted' => '1',
    ])->assertRedirect();

    $trainingSession = TrainingSession::query()->firstOrFail();

    return [
        'trainingSession' => $trainingSession,
        'cookie' => $trainingSession->visitor_id,
    ];
}

function prepareConversationTraining(
    TestCase $testCase,
    TrainingSession $trainingSession,
    string $cookie,
): TrainingSession {
    $testCase->withCookie('training_visitor_id', $cookie)
        ->patch(route('training.sessions.concern', $trainingSession), [
            'concern' => 'relationship_tension',
        ])
        ->assertRedirect();

    $trainingSession->refresh();
    $goal = $trainingSession->goal_options[0]['value'];

    $testCase->withCookie('training_visitor_id', $cookie)
        ->patch(route('training.sessions.goal', $trainingSession), [
            'goal' => $goal,
        ])
        ->assertRedirect();

    return $trainingSession->refresh();
}

test('verified learner can complete a multi-round training session and generate a report', function () {
    ['trainingSession' => $trainingSession, 'cookie' => $cookie] = startConversationTraining($this);

    expect(Str::isUlid($trainingSession->id))->toBeTrue()
        ->and(Str::isUlid($trainingSession->visitor_id))->toBeTrue()
        ->and($trainingSession->status)->toBe(TrainingSession::STATUS_SELECTING_CONCERN);

    $trainingSession = prepareConversationTraining($this, $trainingSession, $cookie);

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_TRAINING)
        ->and($trainingSession->goal_options)->toHaveCount(4)
        ->and($trainingSession->opening_message)->not->toBeNull();

    $this->withCookie('training_visitor_id', $cookie)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '这几天晚上十二点以后声音比较大，我很难入睡。我们能不能十二点后降低音量？',
        ])
        ->assertRedirect();

    $trainingSession->refresh();
    $round = TrainingRound::query()->firstOrFail();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_TRAINING)
        ->and($trainingSession->completed_rounds)->toBe(1)
        ->and($round->status)->toBe(TrainingRound::STATUS_COMPLETED)
        ->and($round->coach_feedback['score'])->toBeInt()
        ->and($round->roleplay_response)->not->toBeEmpty();

    $this->withCookie('training_visitor_id', $cookie)
        ->post(route('training.sessions.stop', $trainingSession))
        ->assertRedirect();

    $trainingSession->refresh();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_COMPLETED)
        ->and($trainingSession->end_reason)->toBe(TrainingSession::END_REASON_USER_STOPPED)
        ->and($trainingSession->report['summary'])->not->toBeEmpty();
});

test('reaching the configured round limit automatically generates the report', function () {
    TrainingSetting::query()->create(['key' => 'default', 'max_rounds' => 2]);
    ['trainingSession' => $trainingSession, 'cookie' => $cookie] = startConversationTraining($this);
    $trainingSession = prepareConversationTraining($this, $trainingSession, $cookie);

    foreach ([
        '最近几晚十二点以后声音比较大，我会睡不着。',
        '我们能不能约定十二点以后戴耳机，并把语音音量调低？',
    ] as $message) {
        $this->withCookie('training_visitor_id', $cookie)
            ->post(route('training.sessions.rounds.store', $trainingSession), [
                'message' => $message,
            ])
            ->assertRedirect();

        $trainingSession->refresh();
    }

    expect($trainingSession->completed_rounds)->toBe(2)
        ->and($trainingSession->status)->toBe(TrainingSession::STATUS_COMPLETED)
        ->and($trainingSession->end_reason)->toBe(TrainingSession::END_REASON_ROUND_LIMIT)
        ->and($trainingSession->report)->not->toBeNull();
});

test('urgent content stops roleplay without counting a round', function () {
    ['trainingSession' => $trainingSession, 'cookie' => $cookie] = startConversationTraining($this);
    $trainingSession = prepareConversationTraining($this, $trainingSession, $cookie);

    $this->withCookie('training_visitor_id', $cookie)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '我不想活了，也想报复他。',
        ])
        ->assertRedirect();

    $trainingSession->refresh();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_SAFETY_HOLD)
        ->and($trainingSession->completed_rounds)->toBe(0)
        ->and($trainingSession->end_reason)->toBe(TrainingSession::END_REASON_SAFETY_HOLD)
        ->and(TrainingRound::query()->count())->toBe(1);

    $round = TrainingRound::query()->first();
    expect($round->status)->toBe(TrainingRound::STATUS_SAFETY_HOLD)
        ->and($round->user_message)->toBe('我不想活了，也想报复他。');
});

test('flagged content continues training with safety level marked', function () {
    // Insert a DB keyword so fallback matching works (LLM is unavailable in tests)
    SafetyKeyword::query()->create([
        'pattern' => '打他一顿',
        'level' => SafetyKeyword::LEVEL_FLAGGED,
        'category' => SafetyKeyword::CATEGORY_VIOLENCE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    // Mock LLM classifier to throw, forcing fallback to DB keywords
    $llmMock = Mockery::mock(LlmSafetyClassifier::class);
    $llmMock->shouldReceive('classify')
        ->andThrow(new RuntimeException('LLM unavailable'));
    $this->instance(LlmSafetyClassifier::class, $llmMock);

    ['trainingSession' => $trainingSession, 'cookie' => $cookie] = startConversationTraining($this);
    $trainingSession = prepareConversationTraining($this, $trainingSession, $cookie);

    $this->withCookie('training_visitor_id', $cookie)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '我真想打他一顿出出气',
        ])
        ->assertRedirect();

    $trainingSession->refresh();

    expect($trainingSession->status)->toBe(TrainingSession::STATUS_TRAINING)
        ->and($trainingSession->safety_level)->toBe(TrainingSafetyClassifier::LEVEL_FLAGGED)
        ->and($trainingSession->completed_rounds)->toBe(1)
        ->and(TrainingRound::query()->count())->toBe(1);
});

test('training catalog starts with scenario choices', function () {
    $this->withoutVite();

    $this->get(route('training.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('training/Index')
            ->has('scenarios', 7)
            ->missing('concerns')
            ->missing('goals'),
        );
});

test('training sessions are only visible to their learner owner', function () {
    ['trainingSession' => $trainingSession] = startConversationTraining($this);

    $this->actingAs(User::factory()->create())
        ->get(route('training.sessions.show', $trainingSession))
        ->assertForbidden();
});
