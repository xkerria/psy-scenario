<?php

use App\Models\EmergencyContact;
use App\Models\User;

use function Pest\Laravel\withoutVite;

withoutVite();

beforeEach(function (): void {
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
        'name' => '旧热线',
        'phone' => '000-00000000',
        'type' => EmergencyContact::TYPE_PSYCHOLOGICAL,
        'sort_order' => 200,
        'is_active' => false,
    ]);
});

// ─── Auth ──────────────────────────────────────────

test('guests cannot access emergency contacts pages', function (): void {
    $this->get(route('admin.emergency-contacts.index'))->assertRedirect(route('login'));
    $this->get(route('admin.emergency-contacts.create'))->assertRedirect(route('login'));

    $contact = EmergencyContact::query()->firstOrFail();
    $this->get(route('admin.emergency-contacts.edit', $contact))->assertRedirect(route('login'));
    $this->patch(route('admin.emergency-contacts.update', $contact))->assertRedirect(route('login'));
    $this->delete(route('admin.emergency-contacts.destroy', $contact))->assertRedirect(route('login'));
    $this->post(route('admin.emergency-contacts.store'))->assertRedirect(route('login'));
});

test('non-admin users cannot access emergency contacts pages', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.emergency-contacts.index'))
        ->assertForbidden();
});

// ─── Index ─────────────────────────────────────────

test('administrators can view the emergency contacts index', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/emergency-contacts/Index')
            ->has('contacts.data', 3)
            ->has('stats')
            ->where('stats.total', 3)
            ->where('stats.hotline', 1)
            ->where('stats.medical', 1)
            ->where('stats.psychological', 1)
        );
});

test('emergency contacts can be filtered by type', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.index', ['type' => EmergencyContact::TYPE_HOTLINE]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('contacts.data', 1)
            ->where('contacts.data.0.name', '公安报警')
        );
});

test('emergency contacts can be filtered by region', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.index', ['region' => 'cn']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('contacts.data', 3)
        );
});

test('emergency contacts can be filtered by active status', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.index', ['is_active' => '1']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('contacts.data', 2)
        );
});

// ─── Create / Store ────────────────────────────────

test('administrators can view the create page', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/emergency-contacts/Edit')
            ->where('contact', null)
        );
});

test('administrators can store a new emergency contact', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.emergency-contacts.store'), [
            'region' => 'cn',
            'country' => '中国',
            'province' => '北京市',
            'city' => '北京市',
            'name' => '北京心理援助热线',
            'phone' => '010-82951332',
            'type' => EmergencyContact::TYPE_PSYCHOLOGICAL,
            'description' => '24小时免费心理援助',
            'sort_order' => 50,
        ])
        ->assertRedirect(route('admin.emergency-contacts.index'));

    $contact = EmergencyContact::query()->where('name', '北京心理援助热线')->first();
    expect($contact)->not->toBeNull()
        ->and($contact->region)->toBe('cn')
        ->and($contact->type)->toBe(EmergencyContact::TYPE_PSYCHOLOGICAL)
        ->and($contact->phone)->toBe('010-82951332')
        ->and($contact->is_active)->toBeTrue();
});

test('store validates required fields', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.emergency-contacts.store'), [])
        ->assertSessionHasErrors(['region', 'country', 'name', 'phone', 'type']);
});

test('store validates type is within allowed values', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.emergency-contacts.store'), [
            'region' => 'cn',
            'country' => '中国',
            'name' => '测试',
            'phone' => '123',
            'type' => 'invalid_type',
        ])
        ->assertSessionHasErrors(['type']);
});

// ─── Edit / Update ─────────────────────────────────

test('administrators can view the edit page', function (): void {
    $contact = EmergencyContact::query()->where('name', '公安报警')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.emergency-contacts.edit', $contact))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/emergency-contacts/Edit')
            ->where('contact.name', '公安报警')
            ->where('contact.type', EmergencyContact::TYPE_HOTLINE)
        );
});

test('administrators can update an emergency contact', function (): void {
    $contact = EmergencyContact::query()->where('name', '公安报警')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.emergency-contacts.update', $contact), [
            'region' => 'cn',
            'country' => '中国',
            'name' => '公安报警电话',
            'phone' => '110',
            'type' => EmergencyContact::TYPE_HOTLINE,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.emergency-contacts.index'));

    $contact->refresh();
    expect($contact->name)->toBe('公安报警电话')
        ->and($contact->is_active)->toBeFalse();
});

test('update validates required fields', function (): void {
    $contact = EmergencyContact::query()->where('name', '公安报警')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.emergency-contacts.update', $contact), [
            'region' => '',
            'country' => '',
            'name' => '',
            'phone' => '',
            'type' => '',
        ])
        ->assertSessionHasErrors(['region', 'country', 'name', 'phone', 'type']);
});

// ─── Destroy ───────────────────────────────────────

test('administrators can delete an emergency contact', function (): void {
    $contact = EmergencyContact::query()->where('name', '旧热线')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->delete(route('admin.emergency-contacts.destroy', $contact))
        ->assertRedirect(route('admin.emergency-contacts.index'));

    expect(EmergencyContact::query()->where('name', '旧热线')->exists())->toBeFalse();
});
