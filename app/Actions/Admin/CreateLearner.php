<?php

namespace App\Actions\Admin;

use App\Models\User;
use Illuminate\Support\Str;

class CreateLearner
{
    /**
     * @param  array{name: string, email: string, mark_verified: bool}  $attributes
     */
    public function __invoke(array $attributes, User $administrator): User
    {
        $learner = User::query()->create([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'password' => Str::random(64),
        ]);

        $learner->forceFill([
            'email_verified_at' => $attributes['mark_verified'] ? now() : null,
            'invited_by_user_id' => $administrator->id,
            'registration_source' => 'invited',
        ])->save();

        return $learner;
    }
}
