<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use App\Models\PromptTemplate;
use App\Models\PromptTestCase;
use App\PromptType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class IndexPromptEvaluationRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category' => [
                'nullable',
                'string',
                Rule::in(PromptTestCase::CATEGORIES),
            ],
            'prompt_type' => [
                'nullable',
                'string',
                Rule::enum(PromptType::class),
            ],
            'prompt_template_id' => [
                'nullable',
                'string',
                Rule::exists(PromptTemplate::class, 'id'),
            ],
        ];
    }
}
