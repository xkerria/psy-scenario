<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use App\LlmOperation;
use App\Models\LlmUsageLedger;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexLlmUsageRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'user_id' => ['nullable', 'ulid', Rule::exists('users', 'id')],
            'provider' => ['nullable', 'string', 'max:80'],
            'model' => ['nullable', 'string', 'max:120'],
            'operation' => ['nullable', 'string', Rule::in(array_column(LlmOperation::cases(), 'value'))],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    LlmUsageLedger::STATUS_RESERVED,
                    LlmUsageLedger::STATUS_SUCCEEDED,
                    LlmUsageLedger::STATUS_FAILED,
                    LlmUsageLedger::STATUS_RETRYING,
                    LlmUsageLedger::STATUS_FALLBACK,
                    LlmUsageLedger::STATUS_RELEASED,
                ]),
            ],
        ];
    }
}
