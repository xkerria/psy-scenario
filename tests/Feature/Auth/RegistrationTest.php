<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

function validRegistrationPayload(array $overrides = []): array
{
    return [
        'name' => '公开注册学员',
        'email' => 'public@example.com',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => true,
        'privacy_accepted' => true,
        'ai_usage_accepted' => true,
        'training_disclaimer_accepted' => true,
        'captcha_answer' => '',
        ...$overrides,
    ];
}

test('registration screen can be rendered', function () {
    $this->withoutVite();

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/Register')
            ->where('consentVersion', config('registration.consent_version'))
            ->where('termsVersion', config('registration.terms_version'))
            ->where('privacyVersion', config('registration.privacy_version'))
            ->where('aiUsageVersion', config('registration.ai_usage_version')),
        );
});

test('user can register and is redirected to email verification', function () {
    $response = $this->post(route('register.store'), validRegistrationPayload());

    $user = User::query()->where('email', 'public@example.com')->sole();

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('verification.notice'));

    expect($user->isAdministrator())->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->registration_source)->toBe('public')
        ->and($user->consent_version)->toBe(config('registration.consent_version'))
        ->and($user->terms_version)->toBe(config('registration.terms_version'))
        ->and($user->privacy_version)->toBe(config('registration.privacy_version'))
        ->and($user->ai_usage_version)->toBe(config('registration.ai_usage_version'))
        ->and($user->consented_at)->not->toBeNull();
});

test('duplicate email registration is rejected', function () {
    User::factory()->create(['email' => 'public@example.com']);

    $this->from(route('register'))
        ->post(route('register.store'), validRegistrationPayload())
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('email');
});

test('unverified registered user cannot create training', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('training.sessions.store'), [])
        ->assertRedirect(route('verification.notice'));
});

test('verified registered user can create training', function () {
    Queue::fake();
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $this->actingAs($user)
        ->post(route('training.sessions.store'), [
            'scenario_id' => $scenario->id,
            'consent_accepted' => true,
        ])
        ->assertRedirect();

    expect($user->trainingSessions()->count())->toBe(1);
});
