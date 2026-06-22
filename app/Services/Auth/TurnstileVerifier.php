<?php

namespace App\Services\Auth;

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class TurnstileVerifier
{
    public function verify(?string $token, ?string $ipAddress): void
    {
        if (! config('registration.turnstile.enabled')) {
            return;
        }

        if (! is_string($token) || $token === '') {
            throw ValidationException::withMessages([
                'turnstile_token' => '请完成人机验证。',
            ]);
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(3)
                ->timeout(5)
                ->post((string) config('registration.turnstile.verify_url'), [
                    'secret' => config('registration.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $ipAddress,
                ]);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'turnstile_token' => '人机验证服务暂时不可用，请稍后重试。',
            ]);
        }

        if (! $response->successful() || $response->json('success') !== true) {
            throw ValidationException::withMessages([
                'turnstile_token' => '人机验证失败，请重新验证。',
            ]);
        }
    }
}
