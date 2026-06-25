<?php

use App\Models\EmergencyContact;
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
        'name' => '停用热线',
        'phone' => '000-00000000',
        'type' => EmergencyContact::TYPE_HOTLINE,
        'sort_order' => 200,
        'is_active' => false,
    ]);
});

test('getByRegion returns contacts grouped by type', function (): void {
    $service = new EmergencyContactService;
    $result = $service->getByRegion('cn');

    expect($result)->toBeArray()
        ->toHaveKeys(['national', 'psychological', 'provincial', 'local']);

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
});

test('getByRegion excludes inactive contacts', function (): void {
    $service = new EmergencyContactService;
    $result = $service->getByRegion('cn');

    $allNames = collect($result)->flatten(1)->pluck('name');
    expect($allNames)->not->toContain('停用热线');
});

test('getByRegion returns empty groups for region with no contacts', function (): void {
    $service = new EmergencyContactService;
    $result = $service->getByRegion('us');

    expect($result['national'])->toBeEmpty()
        ->and($result['psychological'])->toBeEmpty()
        ->and($result['provincial'])->toBeEmpty()
        ->and($result['local'])->toBeEmpty();
});

test('getByRegion caches results', function (): void {
    $service = new EmergencyContactService;

    $result1 = $service->getByRegion('cn');
    $result2 = $service->getByRegion('cn');

    expect($result1)->toBe($result2);
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeTrue();
});

test('forgetCache clears the cache', function (): void {
    $service = new EmergencyContactService;

    // 触发缓存
    $service->getByRegion('cn');
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeTrue();

    // 清除缓存
    $service->forgetCache('cn');
    expect(Cache::driver()->has('emergency_contacts:grouped:cn'))->toBeFalse();
    expect(Cache::driver()->has('emergency_contacts:region:cn'))->toBeFalse();
});
