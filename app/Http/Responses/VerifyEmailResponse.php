<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\VerifyEmailResponse as VerifyEmailResponseContract;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailResponse implements VerifyEmailResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->noContent();
        }

        $route = $request->user()->isAdministrator()
            ? route('dashboard', absolute: false)
            : route('training.sessions.index', absolute: false);

        return redirect()->intended($route.'?verified=1');
    }
}
