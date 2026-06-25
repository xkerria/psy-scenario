<?php

use App\Models\TrainingSetting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot manage training settings', function () {
    $this->get(route('training-settings.edit'))
        ->assertRedirect(route('login'));
});

test('administrators can update the maximum training rounds', function () {
    $this->withoutVite();
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->get(route('training-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('training-settings/Edit')
            ->where('setting.max_rounds', 5),
        );

    $this->actingAs($user)
        ->patch(route('training-settings.update'), [
            'max_rounds' => 8,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('training-settings.edit'));

    expect(TrainingSetting::current()->max_rounds)->toBe(8);
});

test('maximum training rounds must remain inside the supported range', function () {
    $user = User::factory()->administrator()->create();

    $this->actingAs($user)
        ->patch(route('training-settings.update'), [
            'max_rounds' => 21,
        ])
        ->assertSessionHasErrors('max_rounds');
});
