<?php

namespace App\Services\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class LocalCaptcha
{
    /**
     * @return array{purpose: string, question: string, expires_seconds: int}
     */
    public function challenge(Request $request, string $purpose): array
    {
        $left = random_int(2, 18);
        $right = random_int(1, 9);
        $operator = random_int(0, 1) === 1 ? '+' : '-';

        if ($operator === '-' && $left < $right) {
            [$left, $right] = [$right, $left];
        }

        $answer = $operator === '+' ? $left + $right : $left - $right;
        $expiresSeconds = (int) config('risk.captcha.expires_seconds');

        $request->session()->put($this->sessionKey($purpose), [
            'answer' => (string) $answer,
            'expires_at' => now()->addSeconds($expiresSeconds)->timestamp,
        ]);

        return [
            'purpose' => $purpose,
            'question' => "{$left} {$operator} {$right} = ?",
            'expires_seconds' => $expiresSeconds,
        ];
    }

    public function verify(Request $request, string $purpose, string $field = 'captcha_answer'): void
    {
        $challenge = $request->session()->get($this->sessionKey($purpose));
        $answer = trim((string) $request->input($field));

        if (
            ! is_array($challenge)
            || time() > (int) Arr::get($challenge, 'expires_at', 0)
            || $answer === ''
            || ! hash_equals((string) Arr::get($challenge, 'answer'), $answer)
        ) {
            throw ValidationException::withMessages([
                $field => '验证码错误或已过期，请重新计算后提交。',
            ]);
        }

        $request->session()->forget($this->sessionKey($purpose));
    }

    private function sessionKey(string $purpose): string
    {
        return "local_captcha.{$purpose}";
    }
}
