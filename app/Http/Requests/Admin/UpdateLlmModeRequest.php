<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use App\Models\TrainingSetting;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateLlmModeRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'llm_mode' => [
                'required',
                Rule::in([
                    TrainingSetting::LLM_MODE_LIVE,
                    TrainingSetting::LLM_MODE_FAKE,
                ]),
            ],
        ];
    }
}
