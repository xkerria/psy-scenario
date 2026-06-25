<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class InviteLearnerRequest extends AdminFormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
        ];
    }
}
