<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('learner daily training session quota is enforced before creating another session', function () {
    Queue::fake();
    config()->set('training.daily_session_limit', 1);
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    $payload = [
        'scenario_id' => $scenario->id,
        'consent_accepted' => true,
    ];

    $this->actingAs($user)
        ->post(route('training.sessions.store'), $payload)
        ->assertRedirect();

    $this->post(route('training.sessions.store'), $payload)
        ->assertSessionHasErrors('scenario_id');

    expect($user->trainingSessions()->count())->toBe(1);
});

test('administrator is exempt from learner daily training quota', function () {
    Queue::fake();
    config()->set('training.daily_session_limit', 1);
    $administrator = User::factory()->administrator()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    foreach (range(1, 2) as $_) {
        $this->actingAs($administrator)
            ->post(route('training.sessions.store'), [
                'scenario_id' => $scenario->id,
                'consent_accepted' => true,
            ])
            ->assertRedirect();
    }

    expect($administrator->trainingSessions()->count())->toBe(2);
});

test('learner hourly and monthly training quotas are enforced', function (string $field, int $limit) {
    Queue::fake();
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    TrainingSetting::current()->update([
        'user_session_hourly_limit' => 100,
        'user_session_daily_limit' => 100,
        'user_session_monthly_limit' => 100,
        $field => $limit,
    ]);

    $payload = [
        'scenario_id' => $scenario->id,
        'consent_accepted' => true,
    ];

    $this->actingAs($user)
        ->post(route('training.sessions.store'), $payload)
        ->assertRedirect();

    $this->post(route('training.sessions.store'), $payload)
        ->assertSessionHasErrors('scenario_id');
})->with([
    'hourly limit' => ['user_session_hourly_limit', 1],
    'monthly limit' => ['user_session_monthly_limit', 1],
]);

test('learner cannot create sessions above the processing session limit', function () {
    Queue::fake();
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    TrainingSetting::current()->update([
        'user_session_hourly_limit' => 100,
        'user_session_daily_limit' => 100,
        'user_session_monthly_limit' => 100,
        'max_processing_sessions_per_user' => 1,
    ]);
    $payload = [
        'scenario_id' => $scenario->id,
        'consent_accepted' => true,
    ];

    $this->actingAs($user)
        ->post(route('training.sessions.store'), $payload)
        ->assertRedirect();

    $user->trainingSessions()->firstOrFail()->update([
        'status' => TrainingSession::STATUS_GENERATING_GOALS,
    ]);

    $this->post(route('training.sessions.store'), $payload)
        ->assertSessionHasErrors('scenario_id');
});

test('training creation shares an ip quota across authenticated users', function () {
    Queue::fake();
    $users = User::factory()->count(2)->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    TrainingSetting::current()->update([
        'user_session_hourly_limit' => 100,
        'user_session_daily_limit' => 100,
        'user_session_monthly_limit' => 100,
        'ip_hourly_request_limit' => 1,
    ]);
    $payload = [
        'scenario_id' => $scenario->id,
        'consent_accepted' => true,
    ];

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->actingAs($users[0])
        ->post(route('training.sessions.store'), $payload)
        ->assertRedirect();

    $this->actingAs($users[1])
        ->post(route('training.sessions.store'), $payload)
        ->assertSessionHasErrors('scenario_id');
});
