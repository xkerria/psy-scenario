<?php

namespace App\Services\Risk;

use App\Models\RiskEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class RiskControl
{
    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function record(
        string $type,
        Request $request,
        string $severity = 'medium',
        ?array $metadata = null,
        ?User $user = null,
    ): RiskEvent {
        return RiskEvent::query()->create([
            'user_id' => $user?->id ?? $request->user()?->id,
            'type' => $type,
            'severity' => $severity,
            'ip_hash' => $this->ipHash($request),
            'device_hash' => $this->deviceHash($request),
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);
    }

    public function ipHash(Request $request): ?string
    {
        $ip = $request->ip();

        return is_string($ip) && $ip !== '' ? hash('sha256', $ip) : null;
    }

    public function deviceHash(Request $request): ?string
    {
        $deviceId = $request->attributes->get('risk_device_id', $request->cookie((string) config('risk.device_cookie')));

        return is_string($deviceId) && $deviceId !== '' ? hash('sha256', $deviceId) : null;
    }

    public function deviceId(Request $request): ?string
    {
        $deviceId = $request->attributes->get('risk_device_id', $request->cookie((string) config('risk.device_cookie')));

        return is_string($deviceId) && Str::isUlid($deviceId) ? $deviceId : null;
    }

    public function isRepeatedContent(Request $request, string $content, string $scope): bool
    {
        $normalized = Str::of($content)
            ->squish()
            ->lower()
            ->toString();

        $key = implode(':', array_filter([
            'repeat-content',
            $scope,
            $request->user()?->id,
            $this->ipHash($request),
            $this->deviceHash($request),
            hash('sha256', $normalized),
        ]));

        $maxAttempts = (int) config('risk.repeat_content.max_attempts');
        $decaySeconds = (int) config('risk.repeat_content.window_seconds');

        if ($maxAttempts <= 0 || $decaySeconds <= 0) {
            return false;
        }

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $this->record(
                type: RiskEvent::TYPE_REPEAT_CONTENT,
                request: $request,
                severity: 'medium',
                metadata: ['scope' => $scope],
            );

            return true;
        }

        RateLimiter::hit($key, $decaySeconds);

        return false;
    }

    public function recordRegistrationDevice(User $user, Request $request): void
    {
        $deviceHash = $this->deviceHash($request);
        $ipHash = $this->ipHash($request);

        $user->forceFill([
            'registration_device_hash' => $deviceHash,
            'registration_ip_hash' => $ipHash,
        ])->save();

        if ($deviceHash === null) {
            return;
        }

        $windowHours = (int) config('risk.device_accounts.window_hours');
        $maxAccounts = (int) config('risk.device_accounts.max_accounts');

        if ($windowHours <= 0 || $maxAccounts <= 0) {
            return;
        }

        $accountCount = User::query()
            ->where('registration_device_hash', $deviceHash)
            ->where('created_at', '>=', now()->subHours($windowHours))
            ->count();

        if ($accountCount > $maxAccounts) {
            $this->record(
                type: RiskEvent::TYPE_DEVICE_BULK_ACCOUNTS,
                request: $request,
                severity: 'high',
                metadata: [
                    'window_hours' => $windowHours,
                    'account_count' => $accountCount,
                ],
                user: $user,
            );
        }
    }
}
