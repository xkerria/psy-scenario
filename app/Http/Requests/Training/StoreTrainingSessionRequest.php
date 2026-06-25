<?php

namespace App\Http\Requests\Training;

use App\Models\TrainingSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTrainingSessionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', TrainingSession::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scenario_id' => ['required', 'ulid', Rule::exists('training_scenarios', 'id')],
            'captcha_answer' => [
                config('registration.captcha.enabled') ? 'required' : 'nullable',
                'string',
                'max:20',
            ],
        ];
    }
}
