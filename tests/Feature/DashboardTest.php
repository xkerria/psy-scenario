<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('administrators can visit the dashboard', function () {
    $this->withoutVite();
    $user = User::factory()->administrator()->create();
    $this->actingAs($user);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('stats')
            ->has('activeProvider')
            ->where('llmBudget.mode', 'live')
            ->has('llmBudget.daily')
            ->has('llmBudget.monthly')
            ->has('recentSessions'),
        );
});
