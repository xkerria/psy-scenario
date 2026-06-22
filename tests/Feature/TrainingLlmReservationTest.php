<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Jobs\GenerateTrainingGoals;
use App\LlmOperation;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

function createTrainingReservationProvider(): LlmProvider
{
    return LlmProvider::query()->create([
        'provider' => 'reservation-test',
        'name' => 'Reservation Test',
        'api_key' => 'secret',
        'base_url' => 'https://llm.example.test',
        'default_model' => 'test-model',
        'supported_models' => ['test-model'],
        'is_enabled' => true,
        'is_default' => true,
        'is_custom' => true,
    ]);
}

function createTrainingReservationSession(User $user): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'reservation-token'),
        'status' => TrainingSession::STATUS_SELECTING_CONCERN,
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);
}

test('goal generation reserves attributed tokens before dispatching the job', function () {
    Queue::fake();
    createTrainingReservationProvider();
    $user = User::factory()->create();
    $trainingSession = createTrainingReservationSession($user);
    TrainingSetting::current()->update([
        'site_daily_token_budget' => 10000,
        'site_monthly_token_budget' => 10000,
        'user_daily_token_limit' => 10000,
        'user_monthly_token_limit' => 10000,
    ]);

    $this->actingAs($user)
        ->patch(route('training.sessions.concern', $trainingSession), [
            'concern' => 'hard_to_start',
        ])
        ->assertRedirect();

    $ledger = LlmUsageLedger::query()->sole();

    expect($ledger->user_id)->toBe($user->id)
        ->and($ledger->training_session_id)->toBe($trainingSession->id)
        ->and($ledger->operation)->toBe(LlmOperation::TrainingGoals->value)
        ->and($ledger->status)->toBe(LlmUsageLedger::STATUS_RESERVED)
        ->and($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_GENERATING_GOALS);

    Queue::assertPushed(GenerateTrainingGoals::class);
});

test('exhausted user token quota rejects before state change and dispatch', function () {
    Queue::fake();
    createTrainingReservationProvider();
    $user = User::factory()->create();
    $trainingSession = createTrainingReservationSession($user);
    TrainingSetting::current()->update([
        'site_daily_token_budget' => 10000,
        'site_monthly_token_budget' => 10000,
        'user_daily_token_limit' => 100,
        'user_monthly_token_limit' => 100,
    ]);
    LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'charged_tokens' => 100,
    ]);

    $this->actingAs($user)
        ->patch(route('training.sessions.concern', $trainingSession), [
            'concern' => 'hard_to_start',
        ])
        ->assertSessionHasErrors('usage');

    expect($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_SELECTING_CONCERN)
        ->and($trainingSession->concern)->toBeNull()
        ->and(LlmUsageLedger::query()->count())->toBe(1);

    Queue::assertNotPushed(GenerateTrainingGoals::class);
});

test('fake mode keeps training jobs available without reserving real tokens', function () {
    Queue::fake();
    createTrainingReservationProvider();
    $user = User::factory()->create();
    $trainingSession = createTrainingReservationSession($user);
    TrainingSetting::current()->update([
        'llm_mode' => TrainingSetting::LLM_MODE_FAKE,
    ]);

    $this->actingAs($user)
        ->patch(route('training.sessions.concern', $trainingSession), [
            'concern' => 'hard_to_start',
        ])
        ->assertRedirect();

    expect(LlmUsageLedger::query()->count())->toBe(0)
        ->and($trainingSession->refresh()->status)->toBe(TrainingSession::STATUS_GENERATING_GOALS);

    Queue::assertPushed(GenerateTrainingGoals::class);
});
