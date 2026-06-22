<?php

namespace App\Jobs\Concerns;

use App\Jobs\Middleware\ProviderConcurrencyLimited;
use Illuminate\Queue\Middleware\RateLimitedWithRedis;

trait HasLlmProviderRateLimits
{
    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new RateLimitedWithRedis('llm-provider'))->releaseAfter(5),
            new ProviderConcurrencyLimited,
        ];
    }
}
