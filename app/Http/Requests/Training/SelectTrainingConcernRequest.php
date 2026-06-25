<?php

namespace App\Http\Requests\Training;

use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SelectTrainingConcernRequest extends FormRequest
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
            'concern' => ['required', 'string', Rule::in(array_keys(DormitoryTrainingContent::concerns()))],
        ];
    }
}
