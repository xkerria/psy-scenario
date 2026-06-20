<?php

namespace App\Http\Requests\Admin;

use App\Models\PromptTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePromptTemplateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var PromptTemplate $template */
        $template = $this->route('promptTemplate');

        return [
            'version' => [
                'required',
                'string',
                'max:100',
                Rule::unique('prompt_templates', 'version')->ignore($template->id),
            ],
            'system_prompt' => ['required', 'string', 'max:10000'],
            'user_prompt_template' => ['required', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => '版本标识',
            'system_prompt' => 'System Prompt',
            'user_prompt_template' => 'User Prompt 模板',
            'is_active' => '是否启用',
        ];
    }
}
