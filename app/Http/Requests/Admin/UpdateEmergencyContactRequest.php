<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AdminFormRequest;
use App\Models\EmergencyContact;
use Illuminate\Validation\Rule;

class UpdateEmergencyContactRequest extends AdminFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'region' => ['required', 'string', 'max:10'],
            'country' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'type' => ['required', 'string', Rule::in(EmergencyContact::TYPES)],
            'description' => ['nullable', 'string'],
            'sort_order' => ['integer', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'region' => '地区',
            'country' => '国家',
            'province' => '省份',
            'city' => '城市',
            'name' => '机构名称',
            'phone' => '电话',
            'type' => '类型',
            'description' => '描述',
            'sort_order' => '排序',
            'is_active' => '启用',
        ];
    }
}
