<?php

namespace App\Jobs\Middleware;

use App\Models\LlmProvider;
use App\Models\TrainingSetting;
use Closure;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

class ProviderConcurrencyLimited
{
    /**
     * Process the queued job.
     *
     * @param  Closure(object): void  $next
     */
    public function handle(object $job, Closure $next): void
    {
        if (TrainingSetting::current()->llm_mode !== TrainingSetting::LLM_MODE_LIVE) {
            $next($job);

            return;
        }

        $provider = LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->first();

        if ($provider === null || $provider->max_concurrent_requests <= 0) {
            $next($job);

            return;
        }

        $lock = $this->acquireSlot($provider);

        if ($lock === null) {
            if (method_exists($job, 'release')) {
                $job->release(5);
            }

            return;
        }

        try {
            $next($job);
        } finally {
            $lock->release();
        }
    }

    private function acquireSlot(LlmProvider $provider): ?Lock
    {
        foreach (range(1, $provider->max_concurrent_requests) as $slot) {
            $lock = Cache::lock("llm-provider:{$provider->id}:concurrency:{$slot}", 60);

            if ($lock->get()) {
                return $lock;
            }
        }

        return null;
    }
}
