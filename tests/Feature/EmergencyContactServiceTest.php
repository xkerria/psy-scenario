<?php

use App\Models\EmergencyContact;
use App\Models\RegionConfig;
use App\Services\EmergencyContactService;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::driver()->flush();

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'name' => '公安报警',
        'phone' => '110',
        'type' => EmergencyContact::TYPE_HOTLINE,
        'description' => '全国统一报警服务电话',
        'sort_order' => 0,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'name' => '全国心理援助热线',
        'phone' => '400-161-9995',
        'type' => EmergencyContact::TYPE_PSYCHOLOGICAL,
        'sort_order' => 10,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'province' => '广东省',
        'name' => '广东省精神卫生中心',
        'phone' => '020-12320-5',
        'type' => EmergencyContact::TYPE_MEDICAL,
        'sort_order' => 50,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'province' => '广东省',
        'city' => '广州市',
        'name' => '广州市精神病医院',
        'phone' => '020-81891478',
        'type' => EmergencyContact::TYPE_MEDICAL,
        'sort_order' => 100,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'name' => '法律咨询服务热线',
        'phone' => '12348',
        'type' => EmergencyContact::TYPE_LEGAL,
        'description' => '公共法律服务热线',
        'sort_order' => 15,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'name' => '残疾人服务热线',
        'phone' => '12385',
        'type' => EmergencyContact::TYPE_SOCIAL,
        'description' => '残疾人权益保障服务热线',
        'sort_order' => 16,
        'is_active' => true,
    ]);

    EmergencyContact::query()->create([
        'region' => 'cn',
        'country' => '中国',
        'name' => '停用热线',
        'phone' => '000-00000000',
        'type' => EmergencyContact::TYPE_HOTLINE,
        'sort_order' => 200,
        'is_active' => false,
    ]);
});

/**
 * 获取迁移中预置的 cn 地区配置。
 */
function cnRegionConfig(): RegionConfig
{
    return RegionConfig::query()->where('code', 'cn')->firstOrFail();
}

/**
 * 创建美国地区配置（无联系人数据）。
 */
function usRegionConfig(): RegionConfig
{
    return RegionConfig::query()->create([
        'code' => 'us',
        'name' => 'United States',
        'locale' => 'en_US',
        'is_active' => true,
    ]);
}

test('getByRegion returns contacts grouped by type', function (): void {
    $service = app(EmergencyContactService::class);
    $result = $service->getByRegion(cnRegionConfig());

    expect($result)->toBeArray()
        ->toHaveKeys(['national', 'psychological', 'provincial', 'local', 'legal', 'social']);

    // 全国热线
    expect($result['national'])->toHaveCount(1);
    expect($result['national'][0]['name'])->toBe('公安报警');

    // 心理援助
    expect($result['psychological'])->toHaveCount(1);
    expect($result['psychological'][0]['name'])->toBe('全国心理援助热线');

    // 省级医疗
    expect($result['provincial'])->toHaveCount(1);
    expect($result['provincial'][0]['name'])->toBe('广东省精神卫生中心');

    // 地市级医疗
    expect($result['local'])->toHaveCount(1);
    expect($result['local'][0]['name'])->toBe('广州市精神病医院');

    // 法律援助
    expect($result['legal'])->toHaveCount(1);
    expect($result['legal'][0]['name'])->toBe('法律咨询服务热线');

    // 社会服务
    expect($result['social'])->toHaveCount(1);
    expect($result['social'][0]['name'])->toBe('残疾人服务热线');
});

test('getByRegion excludes inactive contacts', function (): void {
    $service = app(EmergencyContactService::class);
    $result = $service->getByRegion(cnRegionConfig());

    $allNames = collect($result)->flatten(1)->pluck('name');
    expect($allNames)->not->toContain('停用热线');
});

test('getByRegion returns empty groups for region with no contacts', function (): void {
    $service = app(EmergencyContactService::class);
    $result = $service->getByRegion(usRegionConfig());

    expect($result['national'])->toBeEmpty()
        ->and($result['psychological'])->toBeEmpty()
        ->and($result['provincial'])->toBeEmpty()
        ->and($result['local'])->toBeEmpty()
        ->and($result['legal'])->toBeEmpty()
        ->and($result['social'])->toBeEmpty();
});

test('getByRegion caches results', function (): void {
    $service = app(EmergencyContactService::class);
    $region = cnRegionConfig();

    $result1 = $service->getByRegion($region);
    $result2 = $service->getByRegion($region);

    expect($result1)->toBe($result2);
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeTrue();
});

test('forgetCache clears the cache', function (): void {
    $service = app(EmergencyContactService::class);

    // 触发缓存
    $service->getByRegion(cnRegionConfig());
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeTrue();

    // 清除缓存
    $service->forgetCache('cn');
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeFalse();
    expect(Cache::driver()->has('emergency_contacts:region:cn'))->toBeFalse();
});

test('getByRegion uses default region when null passed', function (): void {
    $service = app(EmergencyContactService::class);

    // 不传 region，使用默认 cn 地区
    $result = $service->getByRegion(null);

    expect($result)->toBeArray()
        ->toHaveKeys(['national', 'psychological', 'provincial', 'local', 'legal', 'social']);
    expect($result['national'])->not->toBeEmpty();
});
