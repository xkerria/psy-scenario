<?php

namespace App\Http\Requests\Training;

use App\Support\Training\DormitoryTrainingContent;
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
        return true;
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
            'concern' => ['required', 'string', Rule::in(array_keys(DormitoryTrainingContent::concerns()))],
            'goal' => ['required', 'string', Rule::in(array_keys(DormitoryTrainingContent::goals()))],
            'original_response' => ['required', 'string', 'min:3', 'max:500'],
            'consent_accepted' => ['accepted'],
        ];
    }
}
