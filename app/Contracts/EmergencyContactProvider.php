<?php

namespace App\Contracts;

use App\Models\RegionConfig;

interface EmergencyContactProvider
{
    /**
     * 获取指定地区的紧急联系方式，按分组返回。
     *
     * @return array{national: list<array{name: string, phone: string, description: string|null}>, psychological: list<array{name: string, phone: string, description: string|null}>, provincial: list<array{name: string, phone: string, province: string|null, description: string|null}>, local: list<array{name: string, phone: string, province: string|null, city: string|null, description: string|null}>, legal: list<array{name: string, phone: string, description: string|null}>, social: list<array{name: string, phone: string, description: string|null}>}
     */
    public function getContacts(RegionConfig $region): array;
}
