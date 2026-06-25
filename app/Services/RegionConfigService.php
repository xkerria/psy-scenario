<?php

namespace App\Services;

use App\Models\RegionConfig;
use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class RegionConfigService
{
    /**
     * 获取默认地区配置。
     */
    public function getDefaultRegion(): RegionConfig
    {
        $defaultCode = config('emergency.default_region', 'cn');

        return $this->getByCode($defaultCode)
            ?? throw new \RuntimeException("默认地区配置 '{$defaultCode}' 不存在。");
    }

    /**
     * 按代码获取地区配置。
     */
    public function getByCode(string $code): ?RegionConfig
    {
        /** @var CacheRepository $cache */
        $cache = Cache::driver();

        return $cache->remember("region_configs:code:{$code}", now()->addMinutes(30), function () use ($code): ?RegionConfig {
            return RegionConfig::query()
                ->where('code', $code)
                ->where('is_active', true)
                ->first();
        });
    }

    /**
     * 检测当前请求对应的地区。
     *
     * 优先级：emergency_region cookie → 配置默认值。
     * 后续可接入 IP 地理位置检测。
     */
    public function detectRegion(?Request $request = null): RegionConfig
    {
        if ($request !== null) {
            $cookieRegion = $request->cookie('emergency_region');

            if (is_string($cookieRegion) && $cookieRegion !== '') {
                $region = $this->getByCode($cookieRegion);

                if ($region !== null) {
                    return $region;
                }
            }
        }

        return $this->getDefaultRegion();
    }

    /**
     * 获取所有活跃的地区配置列表。
     *
     * @return Collection<int, RegionConfig>
     */
    public function getAllActive(): Collection
    {
        return RegionConfig::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * 使指定地区的缓存失效。
     */
    public function forgetCache(string $code): void
    {
        Cache::driver()->forget("region_configs:code:{$code}");
    }
}
