<?php

namespace App\Http\Requests\Admin;

use App\Models\TrainingSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTrainingSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    TrainingSession::STATUS_PROCESSING,
                    TrainingSession::STATUS_FEEDBACK_READY,
                    TrainingSession::STATUS_FEEDBACK_FAILED,
                    TrainingSession::STATUS_SAFETY_HOLD,
                    TrainingSession::STATUS_COMPLETED,
                ]),
            ],
            'scenario_id' => ['nullable', 'ulid', Rule::exists('training_scenarios', 'id')],
            'search' => ['nullable', 'string', 'max:40'],
        ];
    }
}
