<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateTrainingSettingRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'max_rounds' => [
                'required',
                'integer',
                'min:'.config('training.min_rounds'),
                'max:'.config('training.max_rounds'),
            ],
        ];
    }
}
