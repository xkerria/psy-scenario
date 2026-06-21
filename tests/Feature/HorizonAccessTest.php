<?php

use App\Http\Middleware\AuditAdminRequest;
use App\Http\Middleware\HandleInertiaRequests;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingReport;
use App\Jobs\GenerateTrainingRound;
use App\Models\User;
use Illuminate\Http\Request;

test('guests cannot access the queue monitor', function () {
    $this->get('/horizon')->assertRedirect(route('login'));
});

test('unverified users cannot access the queue monitor', function () {
    $this->actingAs(User::factory()->administrator()->unverified()->create())
        ->get('/horizon')
        ->assertRedirect(route('verification.notice'));
});

test('verified administrators can access the queue monitor and its application shortcut', function () {
    $this->actingAs(User::factory()->administrator()->create());
    $assetVersion = app(HandleInertiaRequests::class)->version(
        Request::create('/queue-monitor'),
    );

    $this->get(route('queue-monitor'))
        ->assertRedirect('/horizon');

    $this->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => $assetVersion ?? '',
    ])
        ->get(route('queue-monitor'))
        ->assertConflict()
        ->assertHeader('X-Inertia-Location', '/horizon');

    $this->get('/horizon')
        ->assertOk()
        ->assertSee('Horizon');
});

test('training generation jobs use the monitored training queue and searchable tags', function () {
    $sessionId = (string) str()->ulid();
    $roundId = (string) str()->ulid();

    $goalsJob = new GenerateTrainingGoals($sessionId);
    $roundJob = new GenerateTrainingRound($roundId);
    $reportJob = new GenerateTrainingReport($sessionId);

    expect($goalsJob->queue)->toBe('training')
        ->and($roundJob->queue)->toBe('training')
        ->and($reportJob->queue)->toBe('training')
        ->and($goalsJob->tags())->toContain('training-session:'.$sessionId, 'operation:goals')
        ->and($roundJob->tags())->toContain('training-round:'.$roundId, 'operation:round')
        ->and($reportJob->tags())->toContain('training-session:'.$sessionId, 'operation:report');
});

test('horizon worker timing safely exceeds job timeout and stays below redis retry window', function () {
    expect(config('horizon.defaults.training.timeout'))->toBeGreaterThan(45)
        ->and(config('queue.connections.redis.retry_after'))
        ->toBeGreaterThan(config('horizon.defaults.training.timeout'))
        ->and(config('horizon.defaults.training.queue'))->toBe(['training'])
        ->and(config('horizon.middleware'))->toBe([
            'web',
            'auth',
            'verified',
            'can:access-admin',
            AuditAdminRequest::class,
        ]);
});
