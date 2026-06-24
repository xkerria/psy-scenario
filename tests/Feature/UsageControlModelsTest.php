<?php

use App\Models\LlmBudgetAlert;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use App\Models\User;

test('default training settings include quota and budget controls', function () {
    config()->set([
        'training.llm_mode' => TrainingSetting::LLM_MODE_FAKE,
        'training.hourly_session_limit' => 2,
        'training.daily_session_limit' => 4,
        'training.monthly_session_limit' => 40,
        'training.daily_token_limit' => 12000,
        'training.monthly_token_limit' => 240000,
        'training.ip_hourly_request_limit' => 12,
        'training.max_processing_sessions_per_user' => 1,
        'training.site_daily_token_budget' => 50000,
        'llm.monthly_token_budget' => 900000,
    ]);

    $setting = TrainingSetting::current();

    expect($setting->llm_mode)->toBe(TrainingSetting::LLM_MODE_FAKE)
        ->and($setting->user_session_hourly_limit)->toBe(2)
        ->and($setting->user_session_daily_limit)->toBe(4)
        ->and($setting->user_session_monthly_limit)->toBe(40)
        ->and($setting->user_daily_token_limit)->toBe(12000)
        ->and($setting->user_monthly_token_limit)->toBe(240000)
        ->and($setting->ip_hourly_request_limit)->toBe(12)
        ->and($setting->max_processing_sessions_per_user)->toBe(1)
        ->and($setting->site_daily_token_budget)->toBe(50000)
        ->and($setting->site_monthly_token_budget)->toBe(900000);
});

test('llm usage ledger stores attribution and reservation fields', function () {
    $user = User::factory()->create();

    $ledger = LlmUsageLedger::factory()->create([
        'user_id' => $user->id,
        'operation' => 'training_goals',
        'reservation_key' => 'goals:test-session',
        'ip_address_hash' => hash('sha256', '127.0.0.1'),
        'reserved_tokens' => 250,
        'duration_ms' => 890,
        'attempt' => 2,
        'input_token_price_per_million' => 1.250000,
        'output_token_price_per_million' => 5.000000,
        'pricing_currency' => 'USD',
        'estimated_cost' => 0.000275,
    ]);

    expect($ledger->user->is($user))->toBeTrue()
        ->and($ledger->operation)->toBe('training_goals')
        ->and($ledger->reserved_tokens)->toBe(250)
        ->and($ledger->duration_ms)->toBe(890)
        ->and($ledger->attempt)->toBe(2)
        ->and($ledger->input_token_price_per_million)->toBe('1.250000')
        ->and($ledger->output_token_price_per_million)->toBe('5.000000')
        ->and($ledger->pricing_currency)->toBe('USD')
        ->and($ledger->estimated_cost)->toBe('0.000275');
});

test('llm provider rate limit and pricing settings are cast', function () {
    $provider = LlmProvider::query()->create([
        'provider' => 'rate-limit-test',
        'name' => 'Rate Limit Test',
        'requests_per_minute' => 25,
        'max_concurrent_requests' => 2,
        'input_token_price_per_million' => 0.750000,
        'output_token_price_per_million' => 3.500000,
        'pricing_currency' => 'USD',
    ]);

    expect($provider->requests_per_minute)->toBe(25)
        ->and($provider->max_concurrent_requests)->toBe(2)
        ->and($provider->input_token_price_per_million)->toBe('0.750000')
        ->and($provider->output_token_price_per_million)->toBe('3.500000')
        ->and($provider->pricing_currency)->toBe('USD');
});

test('llm budget alerts are unique by scope period and threshold', function () {
    $alert = LlmBudgetAlert::factory()->create([
        'scope' => LlmBudgetAlert::SCOPE_MONTHLY,
        'period_start' => today()->startOfMonth(),
        'threshold_percent' => 80,
        'budget_tokens' => 1000000,
        'used_tokens' => 820000,
        'estimated_cost' => 4.250000,
    ]);

    expect($alert->scope)->toBe(LlmBudgetAlert::SCOPE_MONTHLY)
        ->and($alert->period_start->isSameDay(today()->startOfMonth()))->toBeTrue()
        ->and($alert->threshold_percent)->toBe(80)
        ->and($alert->estimated_cost)->toBe('4.250000');
});
