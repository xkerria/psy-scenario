<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePromptTemplateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'system_prompt' => ['required', 'string', 'max:10000'],
            'user_prompt_template' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! str_contains((string) $this->input('user_prompt_template'), '{context}')) {
                    $validator->errors()->add(
                        'user_prompt_template',
                        'User Prompt 模板必须包含 {context} 占位符。',
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'system_prompt' => 'System Prompt',
            'user_prompt_template' => 'User Prompt 模板',
        ];
    }
}
