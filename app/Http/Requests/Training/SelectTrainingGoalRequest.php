<?php

namespace App\Http\Requests\Training;

use App\Models\TrainingSession;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SelectTrainingGoalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('trainingSession')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'goal' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $trainingSession = $this->route('trainingSession');

                if (! $trainingSession instanceof TrainingSession) {
                    return;
                }

                $allowedGoals = collect($trainingSession->goal_options)->pluck('value');

                if (! $allowedGoals->contains($this->string('goal')->toString())) {
                    $validator->errors()->add('goal', '请选择 AI 为本次训练生成的沟通目标。');
                }
            },
        ];
    }
}
