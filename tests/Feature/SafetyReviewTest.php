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
function createSafetyHoldSession(?User $user = null): TrainingSession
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
        'max_rounds' => 5,
        'expires_at' => now()->addDays(30),
    ]);

    SafetyReview::query()->create([
        'training_session_id' => $session->id,
        'status' => SafetyReview::STATUS_PENDING_REVIEW,
    ]);

    return $session;
}

// ─── 权限控制 ──────────────────────────────────────────

test('访客不能访问安全审查页面', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $this->get(route('admin.safety-reviews.index'))->assertRedirect(route('login'));
    $this->get(route('admin.safety-reviews.show', $review))->assertRedirect(route('login'));
    $this->post(route('admin.safety-reviews.start-review', $review))->assertRedirect(route('login'));
    $this->patch(route('admin.safety-reviews.update-notes', $review))->assertRedirect(route('login'));
    $this->post(route('admin.safety-reviews.resolve', $review))->assertRedirect(route('login'));
    $this->post(route('admin.safety-reviews.escalate', $review))->assertRedirect(route('login'));
});

test('非管理员不能访问安全审查页面', function (): void {
    $user = User::factory()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($user)
        ->get(route('admin.safety-reviews.index'))
        ->assertForbidden();
});

// ─── 索引页 ────────────────────────────────────────────

test('管理员可以查看安全审查列表', function (): void {
    createSafetyHoldSession();
    createSafetyHoldSession();

    actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-reviews.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-reviews/Index')
            ->has('reviews.data', 2)
            ->has('stats')
            ->where('stats.total', 2)
            ->where('stats.pending', 2)
            ->where('stats.in_review', 0)
            ->where('stats.resolved', 0)
            ->where('stats.escalated', 0)
        );
});

test('审查列表按状态筛选', function (): void {
    createSafetyHoldSession();
    $session2 = createSafetyHoldSession();

    // 标记第二个为已解决
    SafetyReview::query()->where('training_session_id', $session2->id)->update([
        'status' => SafetyReview::STATUS_RESOLVED,
        'resolution' => SafetyReview::RESOLUTION_CONFIRMED,
    ]);

    actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-reviews.index', ['status' => SafetyReview::STATUS_PENDING_REVIEW]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('reviews.data', 1)
            ->where('reviews.data.0.status', SafetyReview::STATUS_PENDING_REVIEW)
        );

    actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-reviews.index', ['status' => SafetyReview::STATUS_RESOLVED]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('reviews.data', 1)
            ->where('reviews.data.0.status', SafetyReview::STATUS_RESOLVED)
        );
});

test('审查列表空状态', function (): void {
    actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-reviews.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('reviews.data', 0)
        );
});

// ─── 详情页 ────────────────────────────────────────────

test('管理员可以查看审查详情', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->get(route('admin.safety-reviews.show', $review))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/safety-reviews/Show')
            ->where('safetyReview.id', $review->id)
            ->where('safetyReview.status', SafetyReview::STATUS_PENDING_REVIEW)
            ->where('trainingSession.id', $session->id)
        );
});

// ─── 开始审查 ──────────────────────────────────────────

test('管理员可以开始审查', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($admin)
        ->post(route('admin.safety-reviews.start-review', $review))
        ->assertRedirect();

    $review->refresh();

    expect($review->status)->toBe(SafetyReview::STATUS_IN_REVIEW)
        ->and($review->reviewer_id)->toBe($admin->id);
});

test('开始审查会记录审计日志', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($admin)
        ->post(route('admin.safety-reviews.start-review', $review))
        ->assertRedirect();

    $audit = AdminAuditLog::query()->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->action)->toBe('admin.safety_review.started')
        ->and($audit->subject_type)->toBe($review->getMorphClass())
        ->and($audit->subject_id)->toBe($review->id);
});

// ─── 更新备注 ──────────────────────────────────────────

test('管理员可以更新审查备注', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.safety-reviews.update-notes', $review), [
            'review_notes' => '已核对该学员的历史训练记录，情况属实。',
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->review_notes)->toBe('已核对该学员的历史训练记录，情况属实。');
});

test('审查备注可为空', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    // 先设置备注再清空
    $review->forceFill(['review_notes' => '之前的备注'])->save();

    actingAs(User::factory()->administrator()->create())
        ->patch(route('admin.safety-reviews.update-notes', $review), [
            'review_notes' => null,
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->review_notes)->toBeNull();
});

// ─── 解决审查 ──────────────────────────────────────────

test('管理员可以解决审查', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->post(route('admin.safety-reviews.resolve', $review), [
            'resolution' => SafetyReview::RESOLUTION_CONFIRMED,
            'review_notes' => '确认安全风险，告知用户寻求专业帮助。',
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->status)->toBe(SafetyReview::STATUS_RESOLVED)
        ->and($review->resolution)->toBe(SafetyReview::RESOLUTION_CONFIRMED)
        ->and($review->reviewed_at)->not->toBeNull()
        ->and($review->review_notes)->toBe('确认安全风险，告知用户寻求专业帮助。');
});

test('解决审查时 resolution 字段必填', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->from(route('admin.safety-reviews.show', $review))
        ->post(route('admin.safety-reviews.resolve', $review), [])
        ->assertRedirect()
        ->assertSessionHasErrors('resolution');
});

test('解决审查时 resolution 必须在允许范围内', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->from(route('admin.safety-reviews.show', $review))
        ->post(route('admin.safety-reviews.resolve', $review), [
            'resolution' => 'invalid_value',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('resolution');
});

test('解决审查会记录审计日志', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($admin)
        ->post(route('admin.safety-reviews.resolve', $review), [
            'resolution' => SafetyReview::RESOLUTION_CONFIRMED,
        ])
        ->assertRedirect();

    $audit = AdminAuditLog::query()->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->action)->toBe('admin.safety_review.resolved')
        ->and($audit->subject_type)->toBe($review->getMorphClass())
        ->and($audit->subject_id)->toBe($review->id);
});

// ─── 升级审查 ──────────────────────────────────────────

test('管理员可以升级审查', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs(User::factory()->administrator()->create())
        ->post(route('admin.safety-reviews.escalate', $review), [
            'review_notes' => '情况严重，需要上报上级主管部门。',
        ])
        ->assertRedirect();

    $review->refresh();

    expect($review->status)->toBe(SafetyReview::STATUS_ESCALATED)
        ->and($review->reviewed_at)->not->toBeNull()
        ->and($review->review_notes)->toBe('情况严重，需要上报上级主管部门。');
});

test('升级审查会记录审计日志', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    actingAs($admin)
        ->post(route('admin.safety-reviews.escalate', $review))
        ->assertRedirect();

    $audit = AdminAuditLog::query()->latest()->first();

    expect($audit)->not->toBeNull()
        ->and($audit->user_id)->toBe($admin->id)
        ->and($audit->action)->toBe('admin.safety_review.escalated')
        ->and($audit->subject_type)->toBe($review->getMorphClass())
        ->and($audit->subject_id)->toBe($review->id);
});

// ─── 模型方法 ──────────────────────────────────────────

test('SafetyReview 与 TrainingSession 关联正确', function (): void {
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    expect($review->trainingSession)->not->toBeNull()
        ->and($review->trainingSession->id)->toBe($session->id)
        ->and($review->trainingSession->status)->toBe(TrainingSession::STATUS_SAFETY_HOLD);
});

test('SafetyReview reviewer 关联正确', function (): void {
    $admin = User::factory()->administrator()->create();
    $session = createSafetyHoldSession();
    $review = SafetyReview::query()->where('training_session_id', $session->id)->firstOrFail();

    $review->forceFill([
        'status' => SafetyReview::STATUS_IN_REVIEW,
        'reviewer_id' => $admin->id,
    ])->save();

    $review->refresh()->load('reviewer');

    expect($review->reviewer)->not->toBeNull()
        ->and($review->reviewer->id)->toBe($admin->id);
});

test('SafetyReview statusLabels 返回正确的中文标签', function (): void {
    $labels = SafetyReview::statusLabels();

    expect($labels)->toBe([
        'pending_review' => '待审查',
        'in_review' => '审查中',
        'resolved' => '已解决',
        'escalated' => '已升级',
    ]);
});

test('SafetyReview resolutionLabels 返回正确的中文标签', function (): void {
    $labels = SafetyReview::resolutionLabels();

    expect($labels)->toBe([
        'confirmed' => '确认安全风险',
        'appeal_approved' => '申诉通过',
        'other' => '其他',
    ]);
});

test('SafetyReview scope pending 只返回待审查记录', function (): void {
    $session1 = createSafetyHoldSession(); // pending
    $session2 = createSafetyHoldSession();
    SafetyReview::query()->where('training_session_id', $session2->id)->update([
        'status' => SafetyReview::STATUS_RESOLVED,
        'resolution' => SafetyReview::RESOLUTION_CONFIRMED,
    ]);

    $pending = SafetyReview::query()->pending()->get();

    expect($pending)->toHaveCount(1)
        ->and($pending->first()->training_session_id)->toBe($session1->id);
});

// ─── 训练会话列表统计 ──────────────────────────────────

test('训练会话列表包含待审查统计', function (): void {
    createSafetyHoldSession(); // 创建待审查记录

    $admin = User::factory()->administrator()->create();

    actingAs($admin)
        ->get(route('admin.training-sessions.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('stats.pending_review')
            ->where('stats.pending_review', 1)
        );
});
