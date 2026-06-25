<?php

use App\Http\Requests\Admin\InviteLearnerRequest;
use App\Http\Requests\Admin\StoreLearnerRequest;
use App\Http\Requests\Admin\VerifyLearnerEmailRequest;
use App\Http\Requests\AdminFormRequest;
use App\Models\AdminAuditLog;
use App\Models\RiskEvent;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('administrator can create an invited learner', function () {
    Notification::fake();
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('admin.learners.store'), [
            'name' => '受邀学员',
            'email' => 'learner@example.com',
            'send_invitation' => true,
            'mark_verified' => false,
        ])
        ->assertRedirect(route('admin.learners.index'));

    $learner = User::query()->where('email', 'learner@example.com')->sole();

    expect($learner->isAdministrator())->toBeFalse()
        ->and($learner->hasVerifiedEmail())->toBeFalse()
        ->and($learner->invited_by_user_id)->toBe($administrator->id)
        ->and($learner->invited_at)->not->toBeNull();

    Notification::assertSentTo($learner, ResetPassword::class);
    Notification::assertSentTo($learner, VerifyEmail::class);
    expect(AdminAuditLog::query()->where('action', 'admin.learner.created')->exists())->toBeTrue();
});

test('administrator can create a learner without sending an invitation', function () {
    Notification::fake();
    $administrator = User::factory()->administrator()->create();

    $this->actingAs($administrator)
        ->post(route('admin.learners.store'), [
            'name' => '待邀请学员',
            'email' => 'pending@example.com',
            'send_invitation' => false,
            'mark_verified' => true,
        ])
        ->assertRedirect(route('admin.learners.index'));

    $learner = User::query()->where('email', 'pending@example.com')->sole();

    expect($learner->hasVerifiedEmail())->toBeTrue()
        ->and($learner->invited_at)->toBeNull();

    Notification::assertNothingSent();
});

test('administrator can resend an invitation and manually verify a learner email', function () {
    Notification::fake();
    Event::fake();
    $administrator = User::factory()->administrator()->create();
    $learner = User::factory()->unverified()->create();

    $this->actingAs($administrator)
        ->post(route('admin.learners.invite', $learner))
        ->assertRedirect();

    Notification::assertSentTo($learner, ResetPassword::class);
    expect($learner->refresh()->invited_at)->not->toBeNull();

    $this->post(route('admin.learners.verify-email', $learner))
        ->assertRedirect();

    expect($learner->refresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertDispatched(Verified::class);
    expect(AdminAuditLog::query()->where('action', 'admin.learner.invitation_sent')->exists())->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'admin.learner.email_verified')->exists())->toBeTrue();
});

test('administrator can freeze and unfreeze a learner account', function () {
    $administrator = User::factory()->administrator()->create();
    $learner = User::factory()->create();

    $this->actingAs($administrator)
        ->patch(route('admin.learners.freeze', $learner), [
            'frozen' => true,
            'reason' => '异常高频训练创建',
        ])
        ->assertRedirect();

    $learner->refresh();

    expect($learner->isFrozen())->toBeTrue()
        ->and($learner->frozen_reason)->toBe('异常高频训练创建')
        ->and(AdminAuditLog::query()->where('action', 'learner.frozen')->exists())->toBeTrue()
        ->and(RiskEvent::query()->where('type', RiskEvent::TYPE_ACCOUNT_FROZEN)->exists())->toBeTrue();

    $this->patch(route('admin.learners.freeze', $learner), [
        'frozen' => false,
        'reason' => null,
    ])->assertRedirect();

    expect($learner->refresh()->isFrozen())->toBeFalse()
        ->and(AdminAuditLog::query()->where('action', 'learner.unfrozen')->exists())->toBeTrue();
});

test('non administrators cannot manage learners', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('admin.learners.index'))
        ->assertForbidden();
});

test('learner management page lists non administrator accounts', function () {
    $this->withoutVite();
    $administrator = User::factory()->administrator()->create();
    $learner = User::factory()->create();

    $this->actingAs($administrator)
        ->get(route('admin.learners.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/learners/Index')
            ->has('learners.data', 1)
            ->where('learners.data.0.id', $learner->id)
            ->where('stats.total', 1),
        );
});

test('learner admin writes use the shared administrator request authorization', function () {
    foreach ([
        StoreLearnerRequest::class,
        InviteLearnerRequest::class,
        VerifyLearnerEmailRequest::class,
    ] as $requestClass) {
        expect(is_subclass_of($requestClass, AdminFormRequest::class))->toBeTrue();
    }
});
