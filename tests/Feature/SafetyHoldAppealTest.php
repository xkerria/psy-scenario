<?php

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Models\AdminAuditLog;
use App\Models\SafetyReview;
use App\Models\TrainingSession;
use App\Models\User;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    $this->withoutVite();
    SafetyReview::query()->delete();
    AdminAuditLog::query()->delete();
});

/**
 * 创建测试用的 safety_hold 会话和安全审查记录
 */
function createSafetyHoldSessionWithReview(?User $user = null): TrainingSession
{
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $session = TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'user_id' => $user?->id,
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', (string) str()->random(40)),
        'status' => TrainingSession::STATUS_SAFETY_HOLD,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'safety_level' => 'urgent',
        'end_reason' => TrainingSession::END_REASON_SAFETY_HOLD,
        'feedback_error' => '安全检查已停止训练',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);

    SafetyReview::query()->create([
        'training_session_id' => $session->id,
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ]);

    return $session;
}

// ─── 学员申诉权限 ──────────────────────────────────────

test('访客不能提交申诉', function (): void {
    $session = createSafetyHoldSessionWithReview();

    $this->post(route('training.sessions.appeal', $session), [
        'appeal_reason' => '我认为系统判定有误，这只是正常的表达方式。',
    ])->assertRedirect(route('login'));
});

test('非本人会话不能申诉', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview(); // 无归属用户

    actingAs($user)
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '我认为系统判定有误。',
        ])
        ->assertForbidden();
});

test('非 safety_hold 状态不能申诉', function (): void {
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $session = TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'user_id' => $user->id,
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', (string) str()->random(40)),
        'status' => TrainingSession::STATUS_TRAINING,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'safety_level' => 'normal',
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);

    actingAs($user)
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '这条不应该被拦下。',
        ])
        ->assertStatus(422);
});

test('没有安全审查记录的会话不能申诉', function (): void {
    $user = User::factory()->create();
    $topic = app(EnsureDefaultTrainingCatalog::class)();
    $scenario = $topic->scenarios()->firstOrFail();

    $session = TrainingSession::query()->create([
        'visitor_id' => (string) str()->ulid(),
        'user_id' => $user->id,
        'training_topic_id' => $topic->id,
        'training_scenario_id' => $scenario->id,
        'delete_token_hash' => hash('sha256', (string) str()->random(40)),
        'status' => TrainingSession::STATUS_SAFETY_HOLD,
        'concern' => 'relationship_tension',
        'goal' => 'change_behavior',
        'safety_level' => 'urgent',
        'end_reason' => TrainingSession::END_REASON_SAFETY_HOLD,
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);

    actingAs($user)
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '系统可能太过敏感了。',
        ])
        ->assertNotFound();
});

// ─── 学员提交申诉 ──────────────────────────────────────

test('学员可以提交申诉', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($user)
        ->from(route('training.sessions.show', $session))
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '我认为系统判定有误，这只是正常的表达方式并非真正的危机。',
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->appealed_at)->not->toBeNull()
        ->and($review->appeal_reason)->toBe('我认为系统判定有误，这只是正常的表达方式并非真正的危机。')
        ->and($review->status)->toBe(SafetyReview::STATUS_PENDING_REVIEW)
        ->and($review->reviewer_id)->toBeNull()
        ->and($review->resolution)->toBeNull()
        ->and($review->reviewed_at)->toBeNull();
});

test('申诉理由至少10字', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);

    actingAs($user)
        ->from(route('training.sessions.show', $session))
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '太短', // 2字符
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('appeal_reason');
});

test('申诉理由必填', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);

    actingAs($user)
        ->from(route('training.sessions.show', $session))
        ->post(route('training.sessions.appeal', $session), [])
        ->assertRedirect()
        ->assertSessionHasErrors('appeal_reason');
});

test('已申诉的会话不能重复申诉', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    // 先提交第一次申诉
    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '这是一次申诉的理由内容不少于十字。',
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ])->save();

    actingAs($user)
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '这是第二次申诉理由内容不少于十字。',
        ])
        ->assertStatus(422);
});

test('申诉受理后返回成功提示并重定向到训练页面', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);

    actingAs($user)
        ->from(route('training.sessions.show', $session))
        ->post(route('training.sessions.appeal', $session), [
            'appeal_reason' => '这是一个合理的申诉理由不少于十字。',
        ])
        ->assertRedirect(route('training.sessions.show', $session));
});

// ─── 管理员批准申诉 ────────────────────────────────────

test('非管理员不能批准申诉', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '这是一个合理的申诉理由不少于十字。',
    ])->save();

    actingAs($user)
        ->post(route('admin.safety-reviews.approve-appeal', $review))
        ->assertForbidden();
});

test('管理员可以批准申诉并恢复训练', function (): void {
    $admin = User::factory()->administrator()->create();
    $user = User::factory()->create();
    $session = createSafetyHoldSessionWithReview($user);
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '我认为系统判定有误，这是正常的表达。',
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ])->save();

    actingAs($admin)
        ->from(route('admin.safety-reviews.show', $review))
        ->post(route('admin.safety-reviews.approve-appeal', $review), [
            'review_notes' => '经核查，确认为正常内容，批准恢复。',
        ])
        ->assertRedirect();

    $review->refresh();
    $session->refresh();

    expect($review->status)->toBe(SafetyReview::STATUS_RESOLVED)
        ->and($review->resolution)->toBe(SafetyReview::RESOLUTION_APPEAL_APPROVED)
        ->and($review->reviewer_id)->toBe($admin->id)
        ->and($review->reviewed_at)->not->toBeNull()
        ->and($session->status)->toBe(TrainingSession::STATUS_TRAINING)
        ->and($session->safety_level)->toBe('flagged')
        ->and($session->end_reason)->toBeNull()
        ->and($session->feedback_error)->toBeNull();
});

test('无申诉的审查记录不能批准', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($admin)
        ->post(route('admin.safety-reviews.approve-appeal', $review))
        ->assertStatus(422);
});

test('已批准的申诉不能重复批准', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '这是一个合理的申诉理由。',
        'status' => SafetyReview::STATUS_RESOLVED,
        'resolution' => SafetyReview::RESOLUTION_APPEAL_APPROVED,
    ])->save();

    // 同时训练会话已恢复
    $session->forceFill([
        'status' => TrainingSession::STATUS_TRAINING,
        'safety_level' => 'flagged',
        'end_reason' => null,
        'feedback_error' => null,
    ])->save();

    actingAs($admin)
        ->post(route('admin.safety-reviews.approve-appeal', $review))
        ->assertStatus(422);
});

// ─── 管理员驳回申诉 ────────────────────────────────────

test('管理员可以驳回申诉', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '我认为这是误判。',
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ])->save();

    actingAs($admin)
        ->from(route('admin.safety-reviews.show', $review))
        ->post(route('admin.safety-reviews.deny-appeal', $review), [
            'review_notes' => '经核查，原判定正确，申诉驳回。',
        ])
        ->assertRedirect();

    $review->refresh();
    $session->refresh();

    expect($review->review_notes)->toBe('经核查，原判定正确，申诉驳回。')
        ->and($review->reviewer_id)->toBe($admin->id)
        ->and($review->reviewed_at)->not->toBeNull()
        ->and($session->status)->toBe(TrainingSession::STATUS_SAFETY_HOLD); // 状态不变
});

test('驳回申诉时 review_notes 必填', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '这是一个申诉理由。',
    ])->save();

    actingAs($admin)
        ->from(route('admin.safety-reviews.show', $review))
        ->post(route('admin.safety-reviews.deny-appeal', $review), [])
        ->assertRedirect()
        ->assertSessionHasErrors('review_notes');
});

// ─── 审计日志 ──────────────────────────────────────────

test('批准申诉会记录审计日志', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '正常内容被误判了。',
    ])->save();

    actingAs($admin)
        ->post(route('admin.safety-reviews.approve-appeal', $review), [
            'review_notes' => '确认误判',
        ])
        ->assertRedirect();

    $audit = AdminAuditLog::query()->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->action)->toBe('admin.safety_review.appeal_approved')
        ->and($audit->subject_type)->toBe($review->getMorphClass())
        ->and($audit->subject_id)->toBe($review->id);
});

test('驳回申诉会记录审计日志', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '申诉理由字数足够十字。',
    ])->save();

    actingAs($admin)
        ->post(route('admin.safety-reviews.deny-appeal', $review), [
            'review_notes' => '驳回理由至少几个字。',
        ])
        ->assertRedirect();

    $audit = AdminAuditLog::query()->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->action)->toBe('admin.safety_review.appeal_denied')
        ->and($audit->subject_type)->toBe($review->getMorphClass())
        ->and($audit->subject_id)->toBe($review->id);
});

// ─── 索引页展示申诉统计 ─────────────────────────────────

test('审查列表页可看到申诉状态', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSessionWithReview();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'appealed_at' => now(),
        'appeal_reason' => '这是一个合理的申诉理由量够十字了。',
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ])->save();

    actingAs($admin)
        ->get(route('admin.safety-reviews.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-reviews/Index')
            ->has('reviews.data', 1)
        );
});
