<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CaptureAcquisition
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $visitorId = $request->cookie('analytics_visitor_id');

        if (! is_string($visitorId) || ! Str::isUlid($visitorId)) {
            $visitorId = (string) Str::ulid();
            Cookie::queue('analytics_visitor_id', $visitorId, 60 * 24 * 365);
        }

        $request->session()->put('analytics_visitor_id', $visitorId);

        if (! $request->session()->has('acquisition')) {
            $referrer = $request->headers->get('referer');
            $request->session()->put('acquisition', [
                'utm_source' => $this->value($request, 'utm_source'),
                'utm_medium' => $this->value($request, 'utm_medium'),
                'utm_campaign' => $this->value($request, 'utm_campaign'),
                'utm_content' => $this->value($request, 'utm_content'),
                'utm_term' => $this->value($request, 'utm_term'),
                'referrer_host' => is_string($referrer)
                    ? parse_url($referrer, PHP_URL_HOST)
                    : null,
            ]);
        }

        return $next($request);
    }

    private function value(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== ''
            ? Str::limit($value, 255, '')
            : null;
    }
}
