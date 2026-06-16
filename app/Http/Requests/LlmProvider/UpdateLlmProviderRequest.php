<?php

namespace App\Http\Requests\LlmProvider;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLlmProviderRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'base_url' => ['nullable', 'url', 'max:2048'],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'default_model' => ['nullable', 'string', 'max:120'],
            'is_enabled' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'priority' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
