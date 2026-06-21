<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use App\Models\SafetyKeyword;
use Illuminate\Validation\Rule;

class UpdateSafetyKeywordRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pattern' => ['required', 'string', 'max:255'],
            'level' => ['required', 'string', Rule::in(SafetyKeyword::LEVELS)],
            'category' => ['required', 'string', Rule::in(SafetyKeyword::CATEGORIES)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'pattern' => '关键词',
            'level' => '级别',
            'category' => '分类',
            'is_active' => '启用',
        ];
    }
}
