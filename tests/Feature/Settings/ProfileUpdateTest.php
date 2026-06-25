<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmUsageLedger;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    $trainingSession = TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'profile-delete-token'),
        'status' => TrainingSession::STATUS_COMPLETED,
        'concern' => 'privacy',
        'goal' => 'state_boundary',
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);
    $round = $trainingSession->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_COMPLETED,
        'user_message' => '注销时删除这条训练消息。',
        'roleplay_response' => '注销时删除这条角色回复。',
    ]);
    $ledger = LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'training_session_id' => $trainingSession->id,
        'training_round_id' => $round->id,
    ]);

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
    $this->assertModelMissing($trainingSession);
    $this->assertModelMissing($round);

    $ledger->refresh();

    expect($ledger->user_id)->toBeNull()
        ->and($ledger->training_session_id)->toBeNull()
        ->and($ledger->training_round_id)->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});
