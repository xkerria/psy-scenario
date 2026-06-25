<?php

namespace App\Services\EmergencyContact;

use App\Contracts\EmergencyContactProvider;
use App\Models\EmergencyContact;
use App\Models\RegionConfig;

final class ChinaEmergencyContactProvider implements EmergencyContactProvider
{
    /**
     * 获取中国大陆地区的紧急联系方式，按分组返回。
     *
     * @return array{national: list<array{name: string, phone: string, description: string|null}>, psychological: list<array{name: string, phone: string, description: string|null}>, provincial: list<array{name: string, phone: string, province: string|null, description: string|null}>, local: list<array{name: string, phone: string, province: string|null, city: string|null, description: string|null}>, legal: list<array{name: string, phone: string, description: string|null}>, social: list<array{name: string, phone: string, description: string|null}>}
     */
    public function getContacts(RegionConfig $region): array
    {
        $contacts = EmergencyContact::query()
            ->where('region', $region->code)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return [
            'national' => $contacts->where('type', EmergencyContact::TYPE_HOTLINE)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
            'psychological' => $contacts->where('type', EmergencyContact::TYPE_PSYCHOLOGICAL)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
            'provincial' => $contacts->where('type', EmergencyContact::TYPE_MEDICAL)
                ->filter(fn (EmergencyContact $c): bool => $c->province !== null && $c->city === null)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'province' => $c->province,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
            'local' => $contacts->where('type', EmergencyContact::TYPE_MEDICAL)
                ->filter(fn (EmergencyContact $c): bool => $c->city !== null)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'province' => $c->province,
                    'city' => $c->city,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
            'legal' => $contacts->where('type', EmergencyContact::TYPE_LEGAL)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
            'social' => $contacts->where('type', EmergencyContact::TYPE_SOCIAL)
                ->map(fn (EmergencyContact $c): array => [
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'description' => $c->description,
                ])
                ->values()
                ->all(),
        ];
    }
}
