<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('registration page receives a local captcha challenge', function () {
    config()->set('registration.captcha.enabled', true);
    $this->withoutVite();

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->has('captcha.question')
            ->where('captcha.purpose', 'register'),
        );
});

test('login requires a valid local captcha answer when enabled', function () {
    config()->set('registration.captcha.enabled', true);
    $user = User::factory()->create([
        'email' => 'login-captcha@example.com',
        'password' => 'StrongPassword123!',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'StrongPassword123!',
        'captcha_answer' => 'wrong',
    ])->assertSessionHasErrors('captcha_answer');

    $this->withSession(captchaSession('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'StrongPassword123!',
            'captcha_answer' => '4',
        ])->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

test('training creation requires a valid local captcha answer when enabled', function () {
    config()->set('registration.captcha.enabled', true);
    Queue::fake();
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $this->actingAs($user)
        ->post(route('training.sessions.store'), [
            'scenario_id' => $scenario->id,
            'captcha_answer' => 'wrong',
        ])->assertSessionHasErrors('captcha_answer');

    $this->actingAs($user)
        ->withSession(captchaSession('training_session'))
        ->post(route('training.sessions.store'), [
            'scenario_id' => $scenario->id,
            'captcha_answer' => '4',
        ])->assertRedirect();

    expect($user->trainingSessions()->count())->toBe(1);
});
