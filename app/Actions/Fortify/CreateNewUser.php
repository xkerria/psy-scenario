<?php

namespace App\Actions\Fortify;

use App\Actions\Analytics\RecordProductEvent;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Auth\RegistrationEmailPolicy;
use App\Services\Risk\RiskControl;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private readonly RegistrationEmailPolicy $registrationEmailPolicy,
        private readonly RiskControl $riskControl,
        private readonly RecordProductEvent $recordProductEvent,
    ) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'terms_accepted' => ['accepted'],
            'privacy_accepted' => ['accepted'],
            'ai_usage_accepted' => ['accepted'],
            'training_disclaimer_accepted' => ['accepted'],
            'captcha_answer' => [
                config('registration.captcha.enabled') ? 'required' : 'nullable',
                'string',
                'max:20',
            ],
        ])->validate();

        $this->registrationEmailPolicy->validate($input['email']);

        $acquisition = request()->session()->get('acquisition', []);

        if (! is_array($acquisition)) {
            $acquisition = [];
        }

        $user = User::query()->create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);

        $user->forceFill([
            'is_admin' => false,
            'registration_source' => 'public',
            'consent_version' => config('registration.consent_version'),
            'terms_version' => config('registration.terms_version'),
            'privacy_version' => config('registration.privacy_version'),
            'ai_usage_version' => config('registration.ai_usage_version'),
            'consented_at' => now(),
            'utm_source' => $acquisition['utm_source'] ?? null,
            'utm_medium' => $acquisition['utm_medium'] ?? null,
            'utm_campaign' => $acquisition['utm_campaign'] ?? null,
            'utm_content' => $acquisition['utm_content'] ?? null,
            'utm_term' => $acquisition['utm_term'] ?? null,
            'referrer_host' => $acquisition['referrer_host'] ?? null,
        ])->save();

        ($this->recordProductEvent)(
            event: 'registration.completed',
            user: $user,
            request: request(),
        );

        $this->riskControl->recordRegistrationDevice($user, request());

        return $user;
    }
}
