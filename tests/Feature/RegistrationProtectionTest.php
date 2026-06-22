<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function protectedRegistrationPayload(array $overrides = []): array
{
    return [
        'name' => '风控测试用户',
        'email' => 'protected@example.com',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => true,
        'privacy_accepted' => true,
        'turnstile_token' => '',
        ...$overrides,
    ];
}

test('registration is rate limited by ip', function () {
    config()->set('registration.rate_limits.per_ip_per_hour', 1);
    config()->set('registration.rate_limits.per_email_per_hour', 10);

    $this->post(route('register.store'), protectedRegistrationPayload([
        'name' => '',
    ]))->assertSessionHasErrors('name');

    $this->post(route('register.store'), protectedRegistrationPayload([
        'name' => '',
        'email' => 'another@example.com',
    ]))->assertTooManyRequests();
});

test('disposable email domains are rejected', function () {
    config()->set('registration.blocked_email_domains', ['mailinator.com']);

    $this->post(route('register.store'), protectedRegistrationPayload([
        'email' => 'temporary@mailinator.com',
    ]))->assertSessionHasErrors('email');

    expect(User::query()->count())->toBe(0);
});

test('registration requires explicit terms and privacy consent', function () {
    $this->post(route('register.store'), protectedRegistrationPayload([
        'terms_accepted' => false,
        'privacy_accepted' => false,
    ]))->assertSessionHasErrors([
        'terms_accepted',
        'privacy_accepted',
    ]);

    expect(User::query()->count())->toBe(0);
});

test('turnstile is required and verified when enabled', function () {
    config()->set('registration.turnstile.enabled', true);
    config()->set('registration.turnstile.site_key', 'site-key');
    config()->set('registration.turnstile.secret_key', 'secret-key');

    $this->post(route('register.store'), protectedRegistrationPayload())
        ->assertSessionHasErrors('turnstile_token');

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response([
            'success' => true,
        ]),
    ]);

    $this->post(route('register.store'), protectedRegistrationPayload([
        'turnstile_token' => 'verified-token',
    ]))->assertRedirect(route('verification.notice'));

    Http::assertSent(fn ($request): bool => $request['secret'] === 'secret-key'
        && $request['response'] === 'verified-token');
});

test('verification email sending has a dedicated rate limit', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user);

    foreach (range(1, 3) as $_) {
        $this->post(route('verification.send'))->assertRedirect();
    }

    $this->post(route('verification.send'))->assertTooManyRequests();
});
