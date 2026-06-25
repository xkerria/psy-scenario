<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\RiskEvent;
use App\Models\TrainingSession;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

test('repeated training messages are rejected and recorded', function () {
    Queue::fake();
    config()->set('risk.repeat_content.max_attempts', 1);
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();
    $trainingSession = TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', 'risk-control-test'),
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
    $deviceId = (string) str()->ulid();

    $this->actingAs($user)
        ->withCookie((string) config('risk.device_cookie'), $deviceId)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '请你晚上十二点以后把音量调低。',
        ])->assertRedirect();

    $trainingSession->forceFill(['status' => TrainingSession::STATUS_TRAINING])->save();

    $this->actingAs($user)
        ->withCookie((string) config('risk.device_cookie'), $deviceId)
        ->post(route('training.sessions.rounds.store', $trainingSession), [
            'message' => '请你晚上十二点以后把音量调低。',
        ])->assertSessionHasErrors('message');

    expect(RiskEvent::query()->where('type', RiskEvent::TYPE_REPEAT_CONTENT)->exists())->toBeTrue();
});

test('frozen learner cannot log in or create training', function () {
    $user = User::factory()->create([
        'email' => 'frozen@example.com',
        'password' => 'StrongPassword123!',
        'frozen_at' => now(),
        'frozen_reason' => '异常高频请求',
    ]);

    $this->withSession(captchaSession('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'StrongPassword123!',
            'captcha_answer' => '4',
        ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
