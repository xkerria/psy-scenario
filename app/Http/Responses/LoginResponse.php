<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        $route = $request->user()->isAdministrator()
            ? route('dashboard', absolute: false)
            : route('training.sessions.index', absolute: false);

        return redirect()->intended($route);
    }
}
