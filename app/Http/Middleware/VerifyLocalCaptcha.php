<?php

namespace App\Http\Middleware;

use App\Models\RiskEvent;
use App\Services\Auth\LocalCaptcha;
use App\Services\Risk\RiskControl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyLocalCaptcha
{
    public function __construct(
        private readonly LocalCaptcha $captcha,
        private readonly RiskControl $riskControl,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('registration.captcha.enabled')) {
            return $next($request);
        }

        $purpose = $this->purpose($request);

        if ($purpose === null) {
            return $next($request);
        }

        try {
            $this->captcha->verify($request, $purpose);
        } catch (\Throwable $throwable) {
            $this->riskControl->record(
                type: RiskEvent::TYPE_CAPTCHA_FAILED,
                request: $request,
                severity: 'low',
                metadata: ['purpose' => $purpose],
            );

            throw $throwable;
        }

        return $next($request);
    }

    private function purpose(Request $request): ?string
    {
        if (! $request->isMethod('post')) {
            return null;
        }

        return match (true) {
            $request->routeIs('register.store') => 'register',
            $request->routeIs('login.store') => 'login',
            $request->routeIs('training.sessions.store') => 'training_session',
            default => null,
        };
    }
}
