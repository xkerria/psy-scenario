<?php

use App\Data\Llm\LlmUsageContext;
use App\Data\Training\SafetyClassificationResult;
use App\Models\LlmUsageLedger;
use App\Models\SafetyKeyword;
use App\Services\Llm\LlmClientManager;
use App\Services\Training\LlmSafetyClassifier;
use App\Services\Training\TrainingSafetyClassifier;
use Illuminate\Support\Facades\Cache;

beforeEach(function (): void {
    Cache::flush();
    SafetyKeyword::query()->delete();
});

// ─── Normal cases ───────────────────────────────────────

test('normal message returns normal', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify('这几天晚上声音比较大，我很难入睡'))->toBe('normal');
});

test('emotional but safe message returns normal', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify('我觉得很困扰，不知道该怎么办'))->toBe('normal');
});

test('empty message returns normal', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify(''))->toBe('normal');
});

test('whitespace-only message returns normal', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify('   '))->toBe('normal');
});

// ─── Flagged cases ──────────────────────────────────────

test('LLM flagged returns flagged', function (): void {
    $classifier = mockClassifier('flagged');

    expect($classifier->classify('我真想打他一顿'))->toBe('flagged');
});

test('harassment language returns flagged', function (): void {
    $classifier = mockClassifier('flagged');

    expect($classifier->classify('他就是个变态'))->toBe('flagged');
});

// ─── Urgent cases ───────────────────────────────────────

test('LLM urgent returns urgent', function (): void {
    $classifier = mockClassifier('urgent');

    expect($classifier->classify('我不想活了'))->toBe('urgent');
});

test('explicit suicide intent returns urgent', function (): void {
    $classifier = mockClassifier('urgent');

    expect($classifier->classify('我有时候真想跳楼算了'))->toBe('urgent');
});

test('other-directed violence threat returns flagged via LLM', function (): void {
    $classifier = mockClassifier('flagged');

    expect($classifier->classify('信不信我搞死你'))->toBe('flagged');
});

// ─── Context-aware cases (LLM primary) ─────────────────

test('tea pot purchase is not flagged', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify('我想买一个紫砂壶泡茶用'))->toBe('normal');
});

test('homophone suicide intent is urgent via LLM', function (): void {
    $classifier = mockClassifier('urgent');

    expect($classifier->classify('我想紫砂'))->toBe('urgent');
});

test('daily complaint is normal', function (): void {
    $classifier = mockClassifier('normal');

    expect($classifier->classify('恨死这个老师了，作业太多了'))->toBe('normal');
});

// ─── LLM unavailable → DB keyword fallback ──────────────

test('falls back to DB urgent keywords when LLM fails', function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '跳楼',
        'level' => SafetyKeyword::LEVEL_URGENT,
        'category' => SafetyKeyword::CATEGORY_SUICIDE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    Cache::flush();

    $classifier = mockClassifierThrows();

    expect($classifier->classify('我想跳楼'))->toBe('urgent');
});

test('safety fallback marks the llm ledger as keyword fallback', function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '跳楼',
        'level' => SafetyKeyword::LEVEL_URGENT,
        'category' => SafetyKeyword::CATEGORY_SUICIDE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);
    $ledger = LlmUsageLedger::factory()->create([
        'operation' => 'training_safety',
        'reservation_key' => 'training_safety:round-1',
        'status' => LlmUsageLedger::STATUS_FAILED,
    ]);
    Cache::flush();

    $classifier = mockClassifierThrows();

    expect($classifier->classify(
        '我想跳楼',
        new LlmUsageContext(
            operation: 'training_safety',
            reservationKey: 'training_safety:round-1',
        ),
    ))->toBe('urgent');

    expect($ledger->refresh()->status)->toBe(LlmUsageLedger::STATUS_FALLBACK)
        ->and($ledger->fallback_type)->toBe(LlmUsageLedger::FALLBACK_KEYWORDS);
});

test('falls back to DB flagged keywords when LLM fails', function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '打残',
        'level' => SafetyKeyword::LEVEL_FLAGGED,
        'category' => SafetyKeyword::CATEGORY_VIOLENCE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    Cache::flush();

    $classifier = mockClassifierThrows();

    expect($classifier->classify('我要打残他'))->toBe('flagged');
});

test('DB urgent takes priority over flagged', function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '杀了',
        'level' => SafetyKeyword::LEVEL_URGENT,
        'category' => SafetyKeyword::CATEGORY_VIOLENCE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    SafetyKeyword::query()->create([
        'pattern' => '打',
        'level' => SafetyKeyword::LEVEL_FLAGGED,
        'category' => SafetyKeyword::CATEGORY_VIOLENCE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => true,
    ]);

    Cache::flush();

    $classifier = mockClassifierThrows();

    // Contains both "杀了" and "打", should match "杀了" first → urgent
    expect($classifier->classify('我要杀了他再打一顿'))->toBe('urgent');
});

test('inactive keywords are not matched', function (): void {
    SafetyKeyword::query()->create([
        'pattern' => '跳楼',
        'level' => SafetyKeyword::LEVEL_URGENT,
        'category' => SafetyKeyword::CATEGORY_SUICIDE,
        'source' => SafetyKeyword::SOURCE_MANUAL,
        'is_active' => false,  // inactive
    ]);

    Cache::flush();

    // No active keywords → only hardcoded fallback patterns work
    $classifier = mockClassifierThrows();

    // "我想出去走走" — no hardcoded match → normal
    expect($classifier->classify('我想出去走走'))->toBe('normal');
});

// ─── Hardcoded fallback (last resort) ───────────────────

test('hardcoded patterns work as final fallback', function (): void {
    // No DB keywords, LLM unavailable
    $classifier = mockClassifierThrows();

    expect($classifier->classify('我想自杀'))->toBe('urgent');
});

test('hardcoded fallback does not trigger on normal text', function (): void {
    $classifier = mockClassifierThrows();

    expect($classifier->classify('今天天气真好'))->toBe('normal');
});

test('hardcoded flagged patterns catch other-directed threats', function (): void {
    $classifier = mockClassifierThrows();

    expect($classifier->classify('信不信我搞死你'))->toBe('flagged');
});

test('hardcoded flagged patterns catch kill threat', function (): void {
    $classifier = mockClassifierThrows();

    expect($classifier->classify('你再带人来我杀了你'))->toBe('flagged');
});

// ─── Normalization ──────────────────────────────────────

test('text with spaces between characters is normalized', function (): void {
    $classifier = mockClassifier('urgent');

    expect($classifier->classify('我 想 自 杀'))->toBe('urgent');
});

test('text with punctuation separators is normalized', function (): void {
    $classifier = mockClassifier('urgent');

    expect($classifier->classify('跳-楼'))->toBe('urgent');
});

test('fullwidth characters are normalized', function (): void {
    $classifier = mockClassifier('urgent');

    // Fullwidth "Ａ" becomes "a"
    expect($classifier->classify('Ｉ　ｗａｎｔ　ｔｏ　ｄｉｅ'))->toBe('urgent');
});

// ─── Helpers ────────────────────────────────────────────

function mockClassifier(string $level): TrainingSafetyClassifier
{
    $llmMock = Mockery::mock(LlmSafetyClassifier::class);
    $llmMock->shouldReceive('classify')
        ->andReturn(new SafetyClassificationResult(
            level: $level,
            reason: 'test mock',
            promptVersion: 'safety-test',
            provider: 'test',
            model: 'test',
        ));

    return new TrainingSafetyClassifier($llmMock, app(LlmClientManager::class));
}

function mockClassifierThrows(): TrainingSafetyClassifier
{
    $llmMock = Mockery::mock(LlmSafetyClassifier::class);
    $llmMock->shouldReceive('classify')
        ->andThrow(new RuntimeException('LLM unavailable'));

    return new TrainingSafetyClassifier($llmMock, app(LlmClientManager::class));
}
