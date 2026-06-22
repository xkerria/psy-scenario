<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function createOwnedTrainingSession(User $user): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'learner-session-token'),
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'hard_to_start',
        'goal' => 'goal_1',
        'goal_options' => [
            ['value' => 'goal_1', 'label' => '提出具体请求', 'description' => '练习提出请求'],
        ],
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);
}

test('anonymous visitors can browse scenarios but cannot create training sessions', function () {
    $this->withoutVite();

    $this->get(route('training.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('training/Index'));

    $this->post(route('training.sessions.store'), [])
        ->assertRedirect(route('login'));
});

test('unverified learners cannot create training sessions', function () {
    $learner = User::factory()->unverified()->create();

    $this->actingAs($learner)
        ->post(route('training.sessions.store'), [])
        ->assertRedirect(route('verification.notice'));
});

test('verified learner creates an owned training session', function () {
    Queue::fake();
    $learner = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $this->actingAs($learner)
        ->post(route('training.sessions.store'), [
            'scenario_id' => $scenario->id,
            'consent_accepted' => true,
        ])
        ->assertRedirect();

    expect(TrainingSession::query()->sole()->user_id)->toBe($learner->id);
});

test('learner history only contains owned sessions', function () {
    $this->withoutVite();
    $learner = User::factory()->create();
    $otherLearner = User::factory()->create();
    $ownedSession = createOwnedTrainingSession($learner);
    createOwnedTrainingSession($otherLearner);

    $this->actingAs($learner)
        ->get(route('training.sessions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('training/Sessions')
            ->has('sessions.data', 1)
            ->where('sessions.data.0.id', $ownedSession->id),
        );
});

test('learner can continue an owned session', function () {
    $this->withoutVite();
    $learner = User::factory()->create();
    $trainingSession = createOwnedTrainingSession($learner);

    $this->actingAs($learner)
        ->get(route('training.sessions.show', $trainingSession))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('training/Show')
            ->where('trainingSession.id', $trainingSession->id),
        );
});

test('learner cannot access or mutate another learners session', function () {
    $owner = User::factory()->create();
    $otherLearner = User::factory()->create();
    $trainingSession = createOwnedTrainingSession($owner);

    $this->actingAs($otherLearner)
        ->get(route('training.sessions.show', $trainingSession))
        ->assertForbidden();

    $this->post(route('training.sessions.rounds.store', $trainingSession), [
        'message' => '尝试操作其他人的训练。',
    ])->assertForbidden();

    $this->delete(route('training.sessions.destroy', $trainingSession))
        ->assertForbidden();

    $this->assertModelExists($trainingSession);
});

test('learner can delete an owned session and its rounds', function () {
    $learner = User::factory()->create();
    $trainingSession = createOwnedTrainingSession($learner);
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_COMPLETED,
        'user_message' => '测试消息',
        'roleplay_response' => '测试回复',
    ]);

    $this->actingAs($learner)
        ->delete(route('training.sessions.destroy', $trainingSession))
        ->assertRedirect(route('training.sessions.index'));

    $this->assertModelMissing($trainingSession);
    $this->assertModelMissing($round);
});

test('legacy anonymous sessions are not assigned to learner accounts', function () {
    $learner = User::factory()->create();
    $legacySession = createOwnedTrainingSession($learner);
    $legacySession->forceFill(['user_id' => null])->save();

    $this->actingAs($learner)
        ->get(route('training.sessions.show', $legacySession))
        ->assertForbidden();
});
