<?php

use App\Models\User;

test('public registration always creates a non administrator', function () {
    $this->post(route('register.store'), [
        'name' => '普通用户',
        'email' => 'member@example.com',
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'terms_accepted' => true,
        'privacy_accepted' => true,
        'ai_usage_accepted' => true,
        'training_disclaimer_accepted' => true,
        'captcha_answer' => '',
    ])->assertRedirect(route('verification.notice'));

    expect(User::query()->where('email', 'member@example.com')->sole()->isAdministrator())
        ->toBeFalse();
});
