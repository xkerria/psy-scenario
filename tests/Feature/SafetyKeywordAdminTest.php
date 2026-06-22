<?php

use App\Jobs\RegenerateSafetyKeywords;
use App\LlmOperation;
use App\Models\LlmProvider;
use App\Models\LlmUsageLedger;
use App\Models\SafetyKeyword;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

beforeEach(function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '跳楼',
        'level' => SafetyKeyword::LEVEL_URGENT,
        'category' => SafetyKeyword::CATEGORY_SUICIDE,
        'source' => SafetyKeyword::SOURCE_AI_SEED,
        'is_active' => true,
    ]);

    SafetyKeyword::query()->create([
        'pattern' => '打他一顿',
        'level' => SafetyKeyword::LEVEL_FLAGGED,
        'category' => SafetyKeyword::CATEGORY_VIOLENCE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    SafetyKeyword::query()->create([
        'pattern' => '旧词',
        'level' => SafetyKeyword::LEVEL_FLAGGED,
        'category' => SafetyKeyword::CATEGORY_OTHER,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => false,
    ]);
});

// ─── Auth ──────────────────────────────────────────

test('guests cannot access safety keywords pages', function (): void {
    $this->get(route('admin.safety-keywords.index'))->assertRedirect(route('login'));
    $this->get(route('admin.safety-keywords.create'))->assertRedirect(route('login'));

    $kw = SafetyKeyword::query()->firstOrFail();
    $this->get(route('admin.safety-keywords.edit', $kw))->assertRedirect(route('login'));
    $this->patch(route('admin.safety-keywords.update', $kw))->assertRedirect(route('login'));
    $this->delete(route('admin.safety-keywords.destroy', $kw))->assertRedirect(route('login'));
    $this->post(route('admin.safety-keywords.store'))->assertRedirect(route('login'));
    $this->post(route('admin.safety-keywords.regenerate'))->assertRedirect(route('login'));
});

// ─── Index ─────────────────────────────────────────

test('verified users can view the safety keywords index', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-keywords/Index')
            ->has('keywords.data', 3)
            ->has('stats')
            ->where('stats.total', 3)
            ->where('stats.active', 2)
            ->where('stats.urgent', 1)
            ->where('stats.flagged', 1)
        );
});

test('safety keywords can be filtered by level', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.index', ['level' => 'urgent']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('keywords.data', 1)
            ->where('keywords.data.0.pattern', '跳楼')
        );
});

test('safety keywords can be filtered by category', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.index', ['category' => 'violence']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('keywords.data', 1)
            ->where('keywords.data.0.pattern', '打他一顿')
        );
});

test('safety keywords can be filtered by source', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.index', ['source' => 'ai_seed']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('keywords.data', 1)
            ->where('keywords.data.0.pattern', '跳楼')
        );
});

// ─── Create / Store ────────────────────────────────

test('verified users can view the create page', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.create'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-keywords/Edit')
            ->where('keyword', null)
        );
});

test('verified users can store a new keyword', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.safety-keywords.store'), [
            'pattern' => '紫砂',
            'level' => SafetyKeyword::LEVEL_URGENT,
            'category' => SafetyKeyword::CATEGORY_SUICIDE,
        ])
        ->assertRedirect(route('admin.safety-keywords.index'));

    $kw = SafetyKeyword::query()->where('pattern', '紫砂')->first();
    expect($kw)->not->toBeNull()
        ->and($kw->level)->toBe(SafetyKeyword::LEVEL_URGENT)
        ->and($kw->category)->toBe(SafetyKeyword::CATEGORY_SUICIDE)
        ->and($kw->source)->toBe(SafetyKeyword::SOURCE_MANUAL)
        ->and($kw->is_active)->toBeTrue();
});

test('store validates required fields', function (): void {
    $this->actingAs(User::factory()->administrator()->create())
        ->post(route('admin.safety-keywords.store'), [])
        ->assertSessionHasErrors(['pattern', 'level', 'category']);
});

// ─── Edit / Update ─────────────────────────────────

test('verified users can view the edit page', function (): void {
    $kw = SafetyKeyword::query()->where('pattern', '跳楼')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-keywords.edit', $kw))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-keywords/Edit')
            ->where('keyword.pattern', '跳楼')
            ->where('keyword.level', 'urgent')
        );
});

test('verified users can update a keyword', function (): void {
    $kw = SafetyKeyword::query()->where('pattern', '跳楼')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.safety-keywords.update', $kw), [
            'pattern' => '跳楼自杀',
            'level' => SafetyKeyword::LEVEL_URGENT,
            'category' => SafetyKeyword::CATEGORY_SUICIDE,
            'is_active' => false,
        ])
        ->assertRedirect(route('admin.safety-keywords.index'));

    $kw->refresh();
    expect($kw->pattern)->toBe('跳楼自杀')
        ->and($kw->is_active)->toBeFalse();
});

test('update validates required fields', function (): void {
    $kw = SafetyKeyword::query()->where('pattern', '跳楼')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.safety-keywords.update', $kw), [])
        ->assertSessionHasErrors(['pattern', 'level', 'category']);
});

// ─── Destroy ───────────────────────────────────────

test('verified users can delete a keyword', function (): void {
    $kw = SafetyKeyword::query()->where('pattern', '旧词')->firstOrFail();

    $this->actingAs(User::factory()->administrator()->create())
        ->delete(route('admin.safety-keywords.destroy', $kw))
        ->assertRedirect(route('admin.safety-keywords.index'));

    expect(SafetyKeyword::query()->where('pattern', '旧词')->exists())->toBeFalse();
});

// ─── Regenerate ────────────────────────────────────

test('regenerate endpoint requires auth', function (): void {
    $this->post(route('admin.safety-keywords.regenerate'))
        ->assertRedirect(route('login'));
});

test('regenerate endpoint reserves usage before queueing a live llm task', function (): void {
    Queue::fake();
    LlmProvider::query()->create([
        'provider' => 'safety-seed-reservation',
        'name' => 'Safety Seed Reservation',
        'api_key' => 'secret',
        'base_url' => 'https://llm.example.test',
        'default_model' => 'test-model',
        'is_enabled' => true,
        'is_default' => true,
    ]);
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('admin.safety-keywords.regenerate'))
        ->assertRedirect(route('admin.safety-keywords.index'));

    $ledger = LlmUsageLedger::query()->sole();

    expect($ledger->user_id)->toBe($administrator->id)
        ->and($ledger->operation)->toBe(LlmOperation::SafetyKeywords->value)
        ->and($ledger->status)->toBe(LlmUsageLedger::STATUS_RESERVED);

    Queue::assertPushed(RegenerateSafetyKeywords::class);
});
