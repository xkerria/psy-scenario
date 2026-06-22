<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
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
