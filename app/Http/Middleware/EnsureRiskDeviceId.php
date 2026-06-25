<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class EnsureRiskDeviceId
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $cookieName = (string) config('risk.device_cookie');
        $deviceId = $request->cookie($cookieName);

        if (! is_string($deviceId) || ! Str::isUlid($deviceId)) {
            $deviceId = (string) Str::ulid();
            Cookie::queue($cookieName, $deviceId, 60 * 24 * 365, null, null, null, true, false, 'lax');
        }

        $request->attributes->set('risk_device_id', $deviceId);

        return $next($request);
    }
}
