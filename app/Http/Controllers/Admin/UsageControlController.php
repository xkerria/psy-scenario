<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Llm\EnsureDefaultLlmProviders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUsageControlRequest;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\TrainingSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UsageControlController extends Controller
{
    public function edit(EnsureDefaultLlmProviders $ensureDefaultLlmProviders): Response
    {
        $setting = TrainingSetting::current();
        $providers = $ensureDefaultLlmProviders();

        return Inertia::render('admin/usage-controls/Edit', [
            'setting' => [
                'llm_mode' => $setting->llm_mode,
                'user_session_hourly_limit' => $setting->user_session_hourly_limit,
                'user_session_daily_limit' => $setting->user_session_daily_limit,
                'user_session_monthly_limit' => $setting->user_session_monthly_limit,
                'user_daily_token_limit' => $setting->user_daily_token_limit,
                'user_monthly_token_limit' => $setting->user_monthly_token_limit,
                'ip_hourly_request_limit' => $setting->ip_hourly_request_limit,
                'max_processing_sessions_per_user' => $setting->max_processing_sessions_per_user,
                'site_daily_token_budget' => $setting->site_daily_token_budget,
                'site_monthly_token_budget' => $setting->site_monthly_token_budget,
            ],
            'providers' => $providers->map(fn (LlmProvider $provider): array => [
                'id' => $provider->id,
                'name' => $provider->name,
                'model' => $provider->default_model,
                'is_enabled' => $provider->is_enabled,
                'is_default' => $provider->is_default,
                'requests_per_minute' => $provider->requests_per_minute,
                'max_concurrent_requests' => $provider->max_concurrent_requests,
            ])->values(),
            'usage' => [
                'today_tokens' => $this->usedTokensSince(today()),
                'month_tokens' => $this->usedTokensSince(now()->startOfMonth()),
                'reserved_count' => LlmUsageLedger::query()
                    ->where('status', LlmUsageLedger::STATUS_RESERVED)
                    ->count(),
            ],
        ]);
    }

    public function update(UpdateUsageControlRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            TrainingSetting::current()->update([
                'user_session_hourly_limit' => $validated['user_session_hourly_limit'],
                'user_session_daily_limit' => $validated['user_session_daily_limit'],
                'user_session_monthly_limit' => $validated['user_session_monthly_limit'],
                'user_daily_token_limit' => $validated['user_daily_token_limit'],
                'user_monthly_token_limit' => $validated['user_monthly_token_limit'],
                'ip_hourly_request_limit' => $validated['ip_hourly_request_limit'],
                'max_processing_sessions_per_user' => $validated['max_processing_sessions_per_user'],
                'site_daily_token_budget' => $validated['site_daily_token_budget'],
                'site_monthly_token_budget' => $validated['site_monthly_token_budget'],
            ]);

            foreach ($validated['providers'] as $providerSettings) {
                LlmProvider::query()
                    ->whereKey($providerSettings['id'])
                    ->update([
                        'requests_per_minute' => $providerSettings['requests_per_minute'],
                        'max_concurrent_requests' => $providerSettings['max_concurrent_requests'],
                    ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => '配额与预算设置已更新。']);

        return to_route('admin.usage-controls.edit');
    }

    private function usedTokensSince(\DateTimeInterface $periodStart): int
    {
        return (int) LlmUsageLedger::query()
            ->where('created_at', '>=', $periodStart)
            ->sum('charged_tokens');
    }
}
