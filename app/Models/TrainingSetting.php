<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class TrainingSetting extends Model
{
    public const LLM_MODE_LIVE = 'live';

    public const LLM_MODE_FAKE = 'fake';

    use HasUlids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'max_rounds',
        'llm_mode',
        'user_session_hourly_limit',
        'user_session_daily_limit',
        'user_session_monthly_limit',
        'user_daily_token_limit',
        'user_monthly_token_limit',
        'ip_hourly_request_limit',
        'max_processing_sessions_per_user',
        'site_daily_token_budget',
        'site_monthly_token_budget',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['key' => 'default'], [
            'max_rounds' => (int) config('training.default_max_rounds'),
            'llm_mode' => (string) config('training.llm_mode'),
            'user_session_hourly_limit' => (int) config('training.hourly_session_limit'),
            'user_session_daily_limit' => (int) config('training.daily_session_limit'),
            'user_session_monthly_limit' => (int) config('training.monthly_session_limit'),
            'user_daily_token_limit' => (int) config('training.daily_token_limit'),
            'user_monthly_token_limit' => (int) config('training.monthly_token_limit'),
            'ip_hourly_request_limit' => (int) config('training.ip_hourly_request_limit'),
            'max_processing_sessions_per_user' => (int) config('training.max_processing_sessions_per_user'),
            'site_daily_token_budget' => (int) config('training.site_daily_token_budget'),
            'site_monthly_token_budget' => (int) config('llm.monthly_token_budget'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_rounds' => 'integer',
            'user_session_hourly_limit' => 'integer',
            'user_session_daily_limit' => 'integer',
            'user_session_monthly_limit' => 'integer',
            'user_daily_token_limit' => 'integer',
            'user_monthly_token_limit' => 'integer',
            'ip_hourly_request_limit' => 'integer',
            'max_processing_sessions_per_user' => 'integer',
            'site_daily_token_budget' => 'integer',
            'site_monthly_token_budget' => 'integer',
        ];
    }
}
