<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\LlmUsageLedger;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use App\Models\User;

function createPrunableTrainingSession(User $user, array $overrides = []): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    return TrainingSession::query()->create([
        'user_id' => $user->id,
        'visitor_id' => (string) str()->ulid(),
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', (string) str()->ulid()),
        'status' => TrainingSession::STATUS_COMPLETED,
        'concern' => 'privacy',
        'goal' => 'state_boundary',
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'completed_rounds' => 1,
        'expires_at' => now()->subMinute(),
        ...$overrides,
    ]);
}

test('command prunes expired training sessions and unlinks ledgers', function () {
    $user = User::factory()->create();
    $expired = createPrunableTrainingSession($user);
    $round = $expired->rounds()->create([
        'round_number' => 1,
        'status' => TrainingRound::STATUS_COMPLETED,
        'user_message' => '过期消息',
        'roleplay_response' => '过期回复',
    ]);
    $ledger = LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'training_session_id' => $expired->id,
        'training_round_id' => $round->id,
    ]);

    $this->artisan('training:prune-expired')
        ->expectsOutputToContain('已删除 1 条过期训练记录。')
        ->expectsOutputToContain('处理中跳过 0 条。')
        ->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelMissing($round);

    $ledger->refresh();

    expect($ledger->user_id)->toBeNull()
        ->and($ledger->training_session_id)->toBeNull()
        ->and($ledger->training_round_id)->toBeNull();
});

test('command keeps unexpired and processing sessions', function () {
    $user = User::factory()->create();
    $unexpired = createPrunableTrainingSession($user, [
        'expires_at' => now()->addDay(),
    ]);
    $processing = createPrunableTrainingSession($user, [
        'status' => TrainingSession::STATUS_ROUND_PROCESSING,
    ]);

    $this->artisan('training:prune-expired')
        ->expectsOutputToContain('已删除 0 条过期训练记录。')
        ->expectsOutputToContain('处理中跳过 1 条。')
        ->assertSuccessful();

    $this->assertModelExists($unexpired);
    $this->assertModelExists($processing);
});

test('dry run reports counts without deleting', function () {
    $user = User::factory()->create();
    $expired = createPrunableTrainingSession($user);

    $this->artisan('training:prune-expired --dry-run')
        ->expectsOutputToContain('将删除 1 条过期训练记录。')
        ->expectsOutputToContain('处理中跳过 0 条。')
        ->assertSuccessful();

    $this->assertModelExists($expired);
});
