<?php

namespace App\Http\Requests\LlmProvider;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreLlmProviderRequest extends FormRequest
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
            'base_url' => ['required', 'url', 'max:2048'],
            'api_key' => ['required', 'string', 'max:4096'],
            'supported_models' => ['required', 'array', 'min:1', 'max:100'],
            'supported_models.*' => ['required', 'string', 'distinct', 'max:120'],
            'default_model' => ['required', 'string', 'max:120'],
            'is_default' => ['required', 'boolean'],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $models = $this->input('supported_models', []);
                $defaultModel = $this->string('default_model')->trim()->toString();

                if (is_array($models) && $defaultModel !== '' && ! in_array($defaultModel, $models, true)) {
                    $validator->errors()->add('default_model', __('The selected model must be listed in the supported models.'));
                }
            },
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->string('name')->trim()->toString(),
            'base_url' => $this->string('base_url')->trim()->toString(),
            'api_key' => $this->string('api_key')->trim()->toString(),
            'default_model' => $this->string('default_model')->trim()->toString(),
            'supported_models' => $this->normalizeSupportedModels($this->input('supported_models')),
        ]);
    }

    /**
     * @return list<string>
     */
    private function normalizeSupportedModels(mixed $models): array
    {
        if (is_string($models)) {
            $models = explode(',', $models);
        }

        if (! is_array($models)) {
            return [];
        }

        $normalizedModels = [];

        foreach ($models as $model) {
            $modelName = Str::of((string) $model)->trim()->toString();

            if ($modelName === '' || in_array($modelName, $normalizedModels, true)) {
                continue;
            }

            $normalizedModels[] = $modelName;
        }

        return $normalizedModels;
    }
}
