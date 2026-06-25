<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\ProductEvent;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('registration stores utm attribution and records funnel events', function () {
    $this->withoutVite();

    $this->get(route('register', [
        'utm_source' => 'wechat',
        'utm_medium' => 'social',
        'utm_campaign' => 'campus-launch',
    ]))->assertOk();

    expect(ProductEvent::query()
        ->where('event', 'registration.page_viewed')
        ->where('utm_source', 'wechat')
        ->exists())->toBeTrue();

    $this->post(route('register.store'), [
        'name' => '归因用户',
        'email' => 'analytics@example.com',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => true,
        'privacy_accepted' => true,
        'ai_usage_accepted' => true,
        'training_disclaimer_accepted' => true,
        'captcha_answer' => '',
    ])->assertRedirect(route('verification.notice'));

    $user = User::query()->where('email', 'analytics@example.com')->sole();

    expect($user->utm_source)->toBe('wechat')
        ->and($user->utm_medium)->toBe('social')
        ->and($user->utm_campaign)->toBe('campus-launch')
        ->and(ProductEvent::query()
            ->where('event', 'registration.completed')
            ->where('user_id', $user->id)
            ->exists())->toBeTrue();
});

test('creating training records the registration conversion funnel', function () {
    Queue::fake();
    $user = User::factory()->create([
        'registration_source' => 'public',
        'utm_source' => 'search',
    ]);
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $this->actingAs($user)
        ->post(route('training.sessions.store'), [
            'scenario_id' => $scenario->id,
            'consent_accepted' => true,
        ])
        ->assertRedirect();

    expect(ProductEvent::query()
        ->where('event', 'training.session_created')
        ->where('user_id', $user->id)
        ->where('utm_source', 'search')
        ->exists())->toBeTrue();
});
