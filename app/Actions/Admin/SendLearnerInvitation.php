<?php

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class SendLearnerInvitation
{
    public function __invoke(User $learner): void
    {
        $status = Password::sendResetLink(['email' => $learner->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => trans($status),
            ]);
        }

        if (! $learner->hasVerifiedEmail()) {
            $learner->sendEmailVerificationNotification();
        }

        $learner->forceFill(['invited_at' => now()])->save();
    }
}
