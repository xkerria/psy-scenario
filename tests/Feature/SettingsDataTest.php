<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmUsageLedger;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createSettingsDataTrainingSession(User $user): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'settings-data-token'),
        'status' => TrainingSession::STATUS_COMPLETED,
        'concern' => 'privacy',
        'goal' => 'state_boundary',
        'goal_options' => [
            ['value' => 'state_boundary', 'label' => '说明边界', 'description' => '练习说明边界'],
        ],
        'opening_message' => '我们可以开始练习。',
        'safety_level' => 'normal',
        'feedback' => ['summary' => '整体稳定'],
        'report' => ['summary' => '训练报告'],
        'max_rounds' => 5,
        'completed_rounds' => 1,
        'completed_at' => now(),
        'expires_at' => now()->addDays(30),
    ]);
}

test('learner can view data settings', function () {
    $this->withoutVite();
    $user = User::factory()->create();
    createSettingsDataTrainingSession($user);

    $this->actingAs($user)
        ->get(route('data.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Data')
            ->where('trainingSessionCount', 1)
            ->whereType('latestTrainingSessionAt', 'string'),
        );
});

test('learner can export owned training data as json', function () {
    $user = User::factory()->create([
        'consent_version' => '2026-06-24',
        'terms_version' => '2026-06-22',
        'privacy_version' => '2026-06-22',
        'ai_usage_version' => '2026-06-24',
        'consented_at' => now(),
    ]);
    $session = createSettingsDataTrainingSession($user);
    $round = $session->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_COMPLETED,
        'user_message' => '我需要今晚安静一点。',
        'roleplay_response' => '我理解你的需要。',
        'coach_feedback' => ['score' => 8],
        'feedback_provider' => 'fake',
        'feedback_model' => 'fake-v1',
        'prompt_version' => 'round-v1',
        'generated_at' => now(),
    ]);
    LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'training_session_id' => $session->id,
        'training_round_id' => $round->id,
        'operation' => 'training_round',
    ]);

    $response = $this->actingAs($user)
        ->get(route('data.download'))
        ->assertOk()
        ->assertDownload('psy-scenario-training-data.json');

    $payload = json_decode($response->streamedContent(), true, flags: JSON_THROW_ON_ERROR);

    expect($payload['user'])
        ->toMatchArray([
            'id' => $user->id,
            'email' => $user->email,
            'consent_version' => '2026-06-24',
        ])
        ->and($payload['training_sessions'])->toHaveCount(1)
        ->and($payload['training_sessions'][0]['id'])->toBe($session->id)
        ->and($payload['training_sessions'][0]['rounds'][0]['user_message'])->toBe('我需要今晚安静一点。')
        ->and($payload['training_sessions'][0]['llm_usage'][0]['operation'])->toBe('training_round');
});

test('learner can delete owned training data and unlink ledgers', function () {
    $user = User::factory()->create();
    $session = createSettingsDataTrainingSession($user);
    $round = $session->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_COMPLETED,
        'user_message' => '请小声一些。',
        'roleplay_response' => '好的。',
    ]);
    $ledger = LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'training_session_id' => $session->id,
        'training_round_id' => $round->id,
    ]);

    $this->actingAs($user)
        ->delete(route('data.training.destroy'))
        ->assertRedirect(route('data.edit'));

    $this->assertModelMissing($session);
    $this->assertModelMissing($round);

    $ledger->refresh();

    expect($ledger->user_id)->toBeNull()
        ->and($ledger->training_session_id)->toBeNull()
        ->and($ledger->training_round_id)->toBeNull();
});
