<?php

namespace App\Services;

use App\Contracts\EmergencyContactProvider;
use App\Models\EmergencyContact;
use App\Models\RegionConfig;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

final class EmergencyContactService
{
    public function __construct(
        private readonly EmergencyContactProvider $provider,
    ) {}

    /**
     * 获取指定地区的紧急联系方式，按类型分组。
     *
     * @return array{national: list<array{name: string, phone: string, description: string|null}>, psychological: list<array{name: string, phone: string, description: string|null}>, provincial: list<array{name: string, phone: string, province: string|null, description: string|null}>, local: list<array{name: string, phone: string, province: string|null, city: string|null, description: string|null}>}
     */
    public function getByRegion(?RegionConfig $region = null): array
    {
        $region ??= app(RegionConfigService::class)->getDefaultRegion();

        /** @var CacheRepository $cache */
        $cache = Cache::driver();

        $cacheTtl = (int) config('emergency.cache_ttl', 1800);

        return $cache->remember("emergency_contacts:grouped:{$region->code}", $cacheTtl, function () use ($region): array {
            return $this->provider->getContacts($region);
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
