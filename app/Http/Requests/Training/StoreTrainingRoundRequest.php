<?php

namespace App\Http\Requests\Training;

use App\Services\Risk\RiskControl;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreTrainingRoundRequest extends FormRequest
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
            'message' => ['required', 'string', 'min:2', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('message')) {
                    return;
                }

                $message = $this->string('message')->toString();

                if (app(RiskControl::class)->isRepeatedContent($this, $message, 'training-round')) {
                    $validator->errors()->add('message', '相同内容提交过于频繁，请调整后再继续。');
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'message' => $this->string('message')->trim()->toString(),
        ]);
    }
}
