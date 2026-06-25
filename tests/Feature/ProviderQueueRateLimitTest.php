<?php

use App\Jobs\ClassifyTrainingRoundSafety;
use App\Jobs\GenerateTrainingGoals;
use App\Jobs\GenerateTrainingReport;
use App\Jobs\GenerateTrainingRound;
use App\Jobs\Middleware\ProviderConcurrencyLimited;
use App\Jobs\RegenerateSafetyKeywords;
use App\Jobs\RunPromptEvaluationCase;
use App\Models\LlmProvider;
use App\Models\TrainingSetting;
use Illuminate\Queue\Middleware\RateLimitedWithRedis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

function createQueueRateLimitProvider(array $overrides = []): LlmProvider
{
    return LlmProvider::query()->create([
        'provider' => 'queue-rate-limit',
        'name' => 'Queue Rate Limit',
        'api_key' => 'secret',
        'base_url' => 'https://llm.example.test',
        'default_model' => 'test-model',
        'is_enabled' => true,
        'is_default' => true,
        'requests_per_minute' => 12,
        'max_concurrent_requests' => 1,
        ...$overrides,
    ]);
}

test('llm queue rate limiter uses the active provider rpm setting', function () {
    $provider = createQueueRateLimitProvider();

    $limiter = RateLimiter::limiter('llm-provider');
    $limit = $limiter(new GenerateTrainingGoals('session-id'));

    expect($limit->maxAttempts)->toBe(12)
        ->and($limit->decaySeconds)->toBe(60)
        ->and($limit->key)->toBe("llm-provider:{$provider->id}");
});

test('all queued llm operations include provider rate and concurrency middleware', function (object $job) {
    $middleware = $job->middleware();

    expect($middleware)->toHaveCount(2)
        ->and($middleware[0])->toBeInstanceOf(RateLimitedWithRedis::class)
        ->and($middleware[1])->toBeInstanceOf(ProviderConcurrencyLimited::class)
        ->and($job->tries)->toBe(10);
})->with([
    'goals' => fn () => new GenerateTrainingGoals('session-id'),
    'safety' => fn () => new ClassifyTrainingRoundSafety('round-id'),
    'round' => fn () => new GenerateTrainingRound('round-id'),
    'report' => fn () => new GenerateTrainingReport('session-id'),
    'evaluation' => fn () => new RunPromptEvaluationCase('batch-id', 'case-id'),
    'safety keywords' => fn () => new RegenerateSafetyKeywords,
]);

test('provider concurrency middleware releases a job when all slots are occupied', function () {
    $provider = createQueueRateLimitProvider();
    $lock = Cache::lock("llm-provider:{$provider->id}:concurrency:1", 60);
    $lock->get();
    $job = new class
    {
        public ?int $releasedAfter = null;

        public function release(int $seconds): void
        {
            $this->releasedAfter = $seconds;
        }
    };
    $executed = false;

    try {
        (new ProviderConcurrencyLimited)->handle(
            $job,
            function () use (&$executed): void {
                $executed = true;
            },
        );
    } finally {
        $lock->release();
    }

    expect($executed)->toBeFalse()
        ->and($job->releasedAfter)->toBe(5);
});

test('provider concurrency middleware bypasses real llm locks in fake mode', function () {
    $provider = createQueueRateLimitProvider();
    TrainingSetting::current()->update(['llm_mode' => TrainingSetting::LLM_MODE_FAKE]);
    $lock = Cache::lock("llm-provider:{$provider->id}:concurrency:1", 60);
    $lock->get();
    $job = new class
    {
        public ?int $releasedAfter = null;

        public function release(int $seconds): void
        {
            $this->releasedAfter = $seconds;
        }
    };
    $executed = false;

    try {
        (new ProviderConcurrencyLimited)->handle(
            $job,
            function () use (&$executed): void {
                $executed = true;
            },
        );
    } finally {
        $lock->release();
    }

    expect($executed)->toBeTrue()
        ->and($job->releasedAfter)->toBeNull();
});
