<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePublicRegistration
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('post') || ! $request->routeIs('register.store')) {
            return $next($request);
        }

        $email = Str::lower((string) $request->input('email'));
        $keys = [
            [
                'key' => 'registration:ip:'.$request->ip(),
                'limit' => (int) config('registration.rate_limits.per_ip_per_hour'),
            ],
            [
                'key' => 'registration:email:'.hash('sha256', $email),
                'limit' => (int) config('registration.rate_limits.per_email_per_hour'),
            ],
        ];

        foreach ($keys as $limiter) {
            if ($limiter['limit'] > 0 && RateLimiter::tooManyAttempts($limiter['key'], $limiter['limit'])) {
                abort(429, '注册尝试过于频繁，请稍后再试。', [
                    'Retry-After' => (string) RateLimiter::availableIn($limiter['key']),
                ]);
            }
        }

        foreach ($keys as $limiter) {
            if ($limiter['limit'] > 0) {
                RateLimiter::hit($limiter['key'], 3600);
            }
        }

        return $next($request);
    }
}
