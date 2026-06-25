<?php

use App\Models\RegionConfig;
use App\Services\RegionConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

beforeEach(function (): void {
    Cache::driver()->flush();
});

test('getDefaultRegion returns cn region config', function (): void {
    $service = app(RegionConfigService::class);
    $region = $service->getDefaultRegion();

    expect($region)->not->toBeNull()
        ->and($region->code)->toBe('cn')
        ->and($region->name)->toBe('中国大陆')
        ->and($region->locale)->toBe('zh_CN')
        ->and($region->is_active)->toBeTrue();
});

test('getByCode returns correct region', function (): void {
    $service = app(RegionConfigService::class);
    $region = $service->getByCode('cn');

    expect($region)->not->toBeNull()
        ->and($region->code)->toBe('cn')
        ->and($region->name)->toBe('中国大陆');
});

test('getByCode returns null for non-existent region', function (): void {
    $service = app(RegionConfigService::class);
    $region = $service->getByCode('jp');

    expect($region)->toBeNull();
});

test('getByCode returns null for inactive region', function (): void {
    RegionConfig::query()->where('code', 'cn')->update(['is_active' => false]);
    Cache::driver()->flush();

    $service = app(RegionConfigService::class);
    $region = $service->getByCode('cn');

    expect($region)->toBeNull();
});

test('getDefaultRegion falls back to configured default', function (): void {
    Config::set('emergency.default_region', 'cn');

    $service = app(RegionConfigService::class);
    $region = $service->getDefaultRegion();

    expect($region->code)->toBe('cn');
});

test('detectRegion returns default when no cookie present', function (): void {
    $request = Request::create('/training/sessions/1');
    $service = app(RegionConfigService::class);
    $region = $service->detectRegion($request);

    expect($region->code)->toBe('cn');
});

test('detectRegion returns cookie region when valid', function (): void {
    // 添加另一个地区用于测试
    RegionConfig::query()->create([
        'code' => 'hk',
        'name' => '中国香港',
        'locale' => 'zh_HK',
        'is_active' => true,
    ]);

    $request = Request::create('/training/sessions/1');
    $request->cookies->set('emergency_region', 'hk');

    $service = app(RegionConfigService::class);
    $region = $service->detectRegion($request);

    expect($region->code)->toBe('hk')
        ->and($region->name)->toBe('中国香港');
});

test('detectRegion falls back to default when cookie region is invalid', function (): void {
    $request = Request::create('/training/sessions/1');
    $request->cookies->set('emergency_region', 'jp');

    $service = app(RegionConfigService::class);
    $region = $service->detectRegion($request);

    expect($region->code)->toBe('cn');
});

test('detectRegion falls back to default when cookie region is inactive', function (): void {
    RegionConfig::query()->create([
        'code' => 'hk',
        'name' => '中国香港',
        'locale' => 'zh_HK',
        'is_active' => false,
    ]);

    $request = Request::create('/training/sessions/1');
    $request->cookies->set('emergency_region', 'hk');

    $service = app(RegionConfigService::class);
    $region = $service->detectRegion($request);

    expect($region->code)->toBe('cn');
});

test('getAllActive returns all active region configs', function (): void {
    RegionConfig::query()->create([
        'code' => 'hk',
        'name' => '中国香港',
        'locale' => 'zh_HK',
        'is_active' => true,
    ]);

    RegionConfig::query()->create([
        'code' => 'mo',
        'name' => '中国澳门',
        'locale' => 'zh_MO',
        'is_active' => false,
    ]);

    $service = app(RegionConfigService::class);
    $active = $service->getAllActive();

    expect($active)->toHaveCount(2)
        ->and($active->pluck('code')->all())->toContain('cn', 'hk')
        ->and($active->pluck('code')->all())->not->toContain('mo');
});

test('forgetCache clears region cache', function (): void {
    $service = app(RegionConfigService::class);

    // 触发缓存
    $service->getByCode('cn');
    expect(Cache::driver()->has('region_configs:code:cn'))->toBeTrue();

    // 清除缓存
    $service->forgetCache('cn');
    expect(Cache::driver()->has('region_configs:code:cn'))->toBeFalse();
});

test('getByCode caches results', function (): void {
    $service = app(RegionConfigService::class);

    $result1 = $service->getByCode('cn');
    $result2 = $service->getByCode('cn');

    expect($result1)->toBe($result2);
    expect(Cache::driver()->has('region_configs:code:cn'))->toBeTrue();
});

test('region config settings are cast to array', function (): void {
    $region = RegionConfig::query()->create([
        'code' => 'tw',
        'name' => '中国台湾',
        'locale' => 'zh_TW',
        'is_active' => true,
        'settings' => ['display_groups' => ['national', 'local']],
    ]);

    $region = $region->fresh();

    expect($region->settings)->toBeArray()
        ->and($region->settings['display_groups'])->toBe(['national', 'local']);
});
