<?php

namespace App\Services;

use App\Models\EmergencyContact;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

final class EmergencyContactService
{
    /**
     * 获取指定地区的紧急联系方式，按类型分组。
     *
     * @return array{national: list<array{name: string, phone: string, description: string|null}>, psychological: list<array{name: string, phone: string, description: string|null}>, provincial: list<array{name: string, phone: string, description: string|null}>, local: list<array{name: string, phone: string, description: string|null}>}
     */
    public function getByRegion(string $region = EmergencyContact::REGION_CN): array
    {
        /** @var CacheRepository $cache */
        $cache = Cache::driver();

        return $cache->remember("emergency_contacts:grouped:{$region}", now()->addMinutes(30), function () use ($region): array {
            $contacts = EmergencyContact::query()
                ->where('region', $region)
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
            ];
        });
    }

    /**
     * 使指定地区的缓存失效。
     */
    public function forgetCache(string $region = EmergencyContact::REGION_CN): void
    {
        Cache::driver()->forget("emergency_contacts:region:{$region}");
        Cache::driver()->forget("emergency_contacts:grouped:{$region}");
    }
}
