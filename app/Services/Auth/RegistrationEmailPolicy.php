<?php

namespace App\Services\Auth;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationEmailPolicy
{
    public function validate(string $email): void
    {
        $domain = Str::lower(Str::afterLast($email, '@'));
        $configuredDomains = config('registration.blocked_email_domains', []);
        $blockedDomains = [];

        if (is_array($configuredDomains)) {
            foreach ($configuredDomains as $configuredDomain) {
                if (is_string($configuredDomain)) {
                    $blockedDomains[] = Str::lower(trim($configuredDomain));
                }
            }
        }

        if ($domain === '' || in_array($domain, $blockedDomains, true)) {
            throw ValidationException::withMessages([
                'email' => '该邮箱域名不支持注册，请使用长期有效的邮箱。',
            ]);
        }
    }
}
