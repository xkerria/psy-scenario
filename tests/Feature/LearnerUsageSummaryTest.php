<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSession;
use App\Models\TrainingSetting;
use App\Models\User;
use App\Services\Training\TrainingUsageSummary;

function createUsageSummarySession(User $user, string $status, DateTimeInterface $createdAt): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $session = TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', (string) str()->ulid()),
        'status' => $status,
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);
    $session->forceFill([
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
    ])->save();

    return $session;
}

test('learner usage summary reports remaining sessions tokens and processing slots', function () {
    $this->travelTo(now()->setTime(12, 30));

    $user = User::factory()->create();
    TrainingSetting::current()->update([
        'user_session_hourly_limit' => 3,
        'user_session_daily_limit' => 4,
        'user_session_monthly_limit' => 10,
        'user_daily_token_limit' => 1000,
        'user_monthly_token_limit' => 5000,
        'max_processing_sessions_per_user' => 2,
    ]);
    createUsageSummarySession($user, TrainingSession::STATUS_GENERATING_GOALS, now()->subMinutes(10));
    createUsageSummarySession($user, TrainingSession::STATUS_COMPLETED, now()->subMinutes(20));
    createUsageSummarySession($user, TrainingSession::STATUS_COMPLETED, now()->subDays(10));
    LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'charged_tokens' => 300,
    ]);
    LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'charged_tokens' => 500,
        'created_at' => now()->subDays(10),
    ]);

    $summary = app(TrainingUsageSummary::class)->forUser($user);

    expect($summary['sessions']['hourly']['remaining'])->toBe(1)
        ->and($summary['sessions']['daily']['remaining'])->toBe(2)
        ->and($summary['sessions']['monthly']['remaining'])->toBe(7)
        ->and($summary['sessions']['processing']['remaining'])->toBe(1)
        ->and($summary['tokens']['daily']['remaining'])->toBe(700)
        ->and($summary['tokens']['monthly']['remaining'])->toBe(4200)
        ->and($summary['can_start'])->toBeTrue();
});

test('usage summary exposes a blocking reason when processing slots are exhausted', function () {
    $user = User::factory()->create();
    TrainingSetting::current()->update([
        'max_processing_sessions_per_user' => 1,
    ]);
    createUsageSummarySession($user, TrainingSession::STATUS_ROUND_PROCESSING, now());

    $summary = app(TrainingUsageSummary::class)->forUser($user);

    expect($summary['can_start'])->toBeFalse()
        ->and($summary['block_reason'])->toContain('处理中训练');
});

test('administrator usage summary remains exempt from learner limits', function () {
    $administrator = User::factory()->administrator()->create();
    TrainingSetting::current()->update([
        'user_session_daily_limit' => 1,
    ]);
    createUsageSummarySession($administrator, TrainingSession::STATUS_COMPLETED, now());

    $summary = app(TrainingUsageSummary::class)->forUser($administrator);

    expect($summary['is_exempt'])->toBeTrue()
        ->and($summary['can_start'])->toBeTrue()
        ->and($summary['block_reason'])->toBeNull();
});

test('training pages expose the learner usage summary', function () {
    $this->withoutVite();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('training.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('usage.sessions')
            ->has('usage.tokens')
            ->where('usage.can_start', true)
        );

    $this->get(route('training.sessions.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('usage.sessions')
            ->has('usage.tokens')
        );
});
