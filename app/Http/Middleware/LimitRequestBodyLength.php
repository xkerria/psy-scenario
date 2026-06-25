<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LimitRequestBodyLength
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $maxBytes = (int) config('risk.request_body_max_bytes');

        if ($maxBytes > 0 && mb_strlen($request->getContent(), '8bit') > $maxBytes) {
            throw new HttpException(413, '请求内容过长，请缩短后再提交。');
        }

        return $next($request);
    }
}
