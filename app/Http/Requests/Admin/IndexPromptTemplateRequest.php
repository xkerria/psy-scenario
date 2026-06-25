<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;

class IndexPromptTemplateRequest extends AdminFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'show_archived' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'show_archived' => $this->boolean('show_archived'),
        ]);
    }
}
