<?php

namespace App\Http\Requests\Admin;

use App\Models\PromptEvaluationBatch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePromptTemplateEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'mode' => [
                'required',
                Rule::in([
                    PromptEvaluationBatch::MODE_FAKE,
                    PromptEvaluationBatch::MODE_LIVE,
                ]),
            ],
            'scope' => [
                'required',
                Rule::in([
                    PromptEvaluationBatch::SCOPE_REGRESSION,
                    PromptEvaluationBatch::SCOPE_ALL,
                ]),
            ],
        ];
    }
}
