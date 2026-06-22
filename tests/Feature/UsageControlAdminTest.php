<?php

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Models\AdminAuditLog;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use App\Models\User;

function usageControlPayload(): array
{
    return [
        'user_session_hourly_limit' => 4,
        'user_session_daily_limit' => 8,
        'user_session_monthly_limit' => 80,
        'user_daily_token_limit' => 60000,
        'user_monthly_token_limit' => 600000,
        'ip_hourly_request_limit' => 30,
        'max_processing_sessions_per_user' => 3,
        'site_daily_token_budget' => 200000,
        'site_monthly_token_budget' => 2000000,
        'providers' => LlmProvider::query()->get()->map(fn (LlmProvider $provider): array => [
            'id' => $provider->id,
            'requests_per_minute' => 25,
            'max_concurrent_requests' => 2,
        ])->all(),
    ];
}

beforeEach(function () {
    app(EnsureDefaultLlmProviders::class)();
});

test('only administrators can access usage controls', function () {
    $this->get(route('admin.usage-controls.edit'))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('admin.usage-controls.edit'))
        ->assertForbidden();
});

test('administrator can view quota budget and provider controls', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.usage-controls.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/usage-controls/Edit')
            ->where('setting.llm_mode', TrainingSetting::LLM_MODE_LIVE)
            ->has('providers', 6)
            ->has('usage')
        );
});

test('administrator can update quota budget and provider limits', function () {
    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.usage-controls.update'), usageControlPayload())
        ->assertRedirect(route('admin.usage-controls.edit'));

    $setting = TrainingSetting::current();

    expect($setting->user_session_hourly_limit)->toBe(4)
        ->and($setting->user_session_daily_limit)->toBe(8)
        ->and($setting->user_session_monthly_limit)->toBe(80)
        ->and($setting->user_daily_token_limit)->toBe(60000)
        ->and($setting->user_monthly_token_limit)->toBe(600000)
        ->and($setting->site_daily_token_budget)->toBe(200000)
        ->and($setting->site_monthly_token_budget)->toBe(2000000)
        ->and(LlmProvider::query()->where('requests_per_minute', 25)->count())->toBe(6)
        ->and(LlmProvider::query()->where('max_concurrent_requests', 2)->count())->toBe(6);
});

test('usage control update validates positive limits', function () {
    $payload = usageControlPayload();
    $payload['user_session_daily_limit'] = 0;
    $payload['providers'][0]['max_concurrent_requests'] = 0;

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.usage-controls.update'), $payload)
        ->assertSessionHasErrors([
            'user_session_daily_limit',
            'providers.0.max_concurrent_requests',
        ]);
});

test('switching to fake mode releases outstanding reservations', function () {
    LlmUsageLedger::factory()->create([
        'status' => LlmUsageLedger::STATUS_RESERVED,
        'charged_tokens' => 500,
    ]);

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.usage-controls.mode'), [
            'llm_mode' => TrainingSetting::LLM_MODE_FAKE,
        ])
        ->assertRedirect(route('admin.usage-controls.edit'));

    $ledger = LlmUsageLedger::query()->sole();

    expect(TrainingSetting::current()->llm_mode)->toBe(TrainingSetting::LLM_MODE_FAKE)
        ->and($ledger->status)->toBe(LlmUsageLedger::STATUS_RELEASED)
        ->and($ledger->charged_tokens)->toBe(0)
        ->and(AdminAuditLog::query()
            ->where('action', 'admin.llm_mode.updated')
            ->exists())->toBeTrue();
});
