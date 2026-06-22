<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateUsageControlRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'user_session_hourly_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'user_session_daily_limit' => ['required', 'integer', 'min:1', 'max:10000'],
            'user_session_monthly_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'user_daily_token_limit' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'user_monthly_token_limit' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'ip_hourly_request_limit' => ['required', 'integer', 'min:1', 'max:100000'],
            'max_processing_sessions_per_user' => ['required', 'integer', 'min:1', 'max:100'],
            'site_daily_token_budget' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'site_monthly_token_budget' => ['required', 'integer', 'min:1', 'max:1000000000000'],
            'providers' => ['required', 'array'],
            'providers.*.id' => ['required', 'ulid', 'distinct', 'exists:llm_providers,id'],
            'providers.*.requests_per_minute' => ['required', 'integer', 'min:1', 'max:10000'],
            'providers.*.max_concurrent_requests' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }
}
