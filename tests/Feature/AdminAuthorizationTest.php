<?php

use App\Actions\Admin\RecordAdminAudit;
use App\Http\Middleware\AuditAdminRequest;
use App\Http\Requests\Admin\IndexLlmUsageRequest;
use App\Http\Requests\Admin\IndexPromptEvaluationRequest;
use App\Http\Requests\Admin\IndexPromptTemplateRequest;
use App\Http\Requests\Admin\IndexTrainingSessionRequest;
use App\Http\Requests\Admin\InviteLearnerRequest;
use App\Http\Requests\Admin\StoreLearnerRequest;
use App\Http\Requests\Admin\StorePromptTemplateEvaluationRequest;
use App\Http\Requests\Admin\StoreSafetyKeywordRequest;
use App\Http\Requests\Admin\UpdateLlmModeRequest;
use App\Http\Requests\Admin\UpdatePromptTemplateRequest;
use App\Http\Requests\Admin\UpdateSafetyKeywordRequest;
use App\Http\Requests\Admin\UpdateUsageControlRequest;
use App\Http\Requests\Admin\VerifyLearnerEmailRequest;
use App\Http\Requests\AdminFormRequest;
use App\Http\Requests\LlmProvider\StoreLlmProviderRequest;
use App\Http\Requests\LlmProvider\UpdateLlmProviderRequest;
use App\Http\Requests\UpdateTrainingSettingRequest;
use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

test('public registration routes are enabled without granting administrator access', function () {
    $this->withoutVite();

    $this->get('/register')->assertOk();

    expect(Route::has('register'))->toBeTrue()
        ->and(Route::has('register.store'))->toBeTrue();
});

test('the administrator gate uses the user role', function () {
    $administrator = User::factory()->administrator()->create();
    $reviewer = User::factory()->trainingContentReviewer()->create();
    $regularUser = User::factory()->create();

    expect(Gate::forUser($administrator)->allows('access-admin'))->toBeTrue()
        ->and(Gate::forUser($regularUser)->allows('access-admin'))->toBeFalse()
        ->and(Gate::forUser($administrator)->allows('review-training-content'))->toBeFalse()
        ->and(Gate::forUser($reviewer)->allows('review-training-content'))->toBeTrue();
});

test('verified non administrators cannot access backend routes', function (string $routeName) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertForbidden();
})->with([
    'dashboard' => 'dashboard',
    'training sessions' => 'admin.training-sessions.index',
    'learners' => 'admin.learners.index',
    'prompt templates' => 'admin.prompt-templates.index',
    'prompt evaluations' => 'admin.prompt-evaluations.index',
    'safety keywords' => 'admin.safety-keywords.index',
    'llm providers' => 'llm-providers.index',
    'llm usage' => 'admin.llm-usage.index',
    'training settings' => 'training-settings.edit',
    'usage controls' => 'admin.usage-controls.edit',
    'queue monitor' => 'queue-monitor',
]);

test('every application backend route uses the unified administrator middleware', function () {
    $backendRouteNames = collect(Route::getRoutes()->getRoutes())
        ->filter(function ($route): bool {
            $name = $route->getName();

            return is_string($name)
                && (
                    str_starts_with($name, 'admin.')
                    || str_starts_with($name, 'llm-providers.')
                    || str_starts_with($name, 'training-settings.')
                    || in_array($name, ['dashboard', 'queue-monitor'], true)
                );
        });

    expect($backendRouteNames)->not->toBeEmpty();

    foreach ($backendRouteNames as $route) {
        expect($route->gatherMiddleware())
            ->toContain('can:access-admin', AuditAdminRequest::class);
    }
});

test('all backend form requests share the administrator authorization strategy', function () {
    $requestClasses = [
        IndexLlmUsageRequest::class,
        IndexPromptEvaluationRequest::class,
        IndexPromptTemplateRequest::class,
        IndexTrainingSessionRequest::class,
        InviteLearnerRequest::class,
        StoreLearnerRequest::class,
        StorePromptTemplateEvaluationRequest::class,
        StoreSafetyKeywordRequest::class,
        UpdatePromptTemplateRequest::class,
        UpdateSafetyKeywordRequest::class,
        UpdateLlmModeRequest::class,
        UpdateUsageControlRequest::class,
        VerifyLearnerEmailRequest::class,
        StoreLlmProviderRequest::class,
        UpdateLlmProviderRequest::class,
        UpdateTrainingSettingRequest::class,
    ];

    foreach ($requestClasses as $requestClass) {
        expect(is_subclass_of($requestClass, AdminFormRequest::class))->toBeTrue();
    }
});

test('administrator access can be granted and revoked from the console', function () {
    $user = User::factory()->create(['email' => 'operator@example.com']);

    $this->artisan('user:grant-admin', ['email' => $user->email])
        ->expectsOutput("已授予 {$user->email} 管理员权限。")
        ->assertSuccessful();

    expect($user->refresh()->isAdministrator())->toBeTrue()
        ->and($user->canReviewTrainingContent())->toBeFalse()
        ->and(AdminAuditLog::query()->where('action', 'admin.user.granted')->exists())->toBeTrue();

    $this->artisan('user:grant-admin', [
        'email' => $user->email,
        '--revoke' => true,
    ])
        ->expectsOutput("已撤销 {$user->email} 管理员权限。")
        ->assertSuccessful();

    expect($user->refresh()->isAdministrator())->toBeFalse()
        ->and($user->canReviewTrainingContent())->toBeFalse()
        ->and(AdminAuditLog::query()->where('action', 'admin.user.revoked')->exists())->toBeTrue();
});

test('administrator access can include training content review permission', function () {
    $user = User::factory()->create(['email' => 'reviewer@example.com']);

    $this->artisan('user:grant-admin', [
        'email' => $user->email,
        '--review-training-content' => true,
    ])
        ->expectsOutput("已授予 {$user->email} 管理员权限。")
        ->assertSuccessful();

    expect($user->refresh()->isAdministrator())->toBeTrue()
        ->and($user->canReviewTrainingContent())->toBeTrue();
});

test('administrator audit subjects use ulid compatible storage', function () {
    expect(Schema::getColumnType('admin_audit_logs', 'subject_id'))->toBe('varchar');
});

test('administrator role changes roll back when audit recording fails', function () {
    $user = User::factory()->create(['email' => 'rollback@example.com']);
    $recordAdminAudit = Mockery::mock(RecordAdminAudit::class);
    $recordAdminAudit->shouldReceive('__invoke')
        ->once()
        ->andThrow(new RuntimeException('Audit storage failed.'));
    $this->app->instance(RecordAdminAudit::class, $recordAdminAudit);

    expect(fn () => Artisan::call('user:grant-admin', ['email' => $user->email]))
        ->toThrow(RuntimeException::class, 'Audit storage failed.');

    expect($user->refresh()->isAdministrator())->toBeFalse();
});

test('an initial administrator can be created securely from the console', function () {
    $this->artisan('user:create-admin', [
        'email' => 'first-admin@example.com',
        '--name' => 'First Admin',
    ])
        ->expectsQuestion('管理员密码', 'StrongPassword123!')
        ->expectsQuestion('确认管理员密码', 'StrongPassword123!')
        ->expectsOutput('已创建管理员账号：first-admin@example.com')
        ->assertSuccessful();

    $administrator = User::query()->where('email', 'first-admin@example.com')->sole();

    expect($administrator->isAdministrator())->toBeTrue()
        ->and($administrator->canReviewTrainingContent())->toBeFalse()
        ->and($administrator->hasVerifiedEmail())->toBeTrue()
        ->and(AdminAuditLog::query()->where('action', 'admin.user.created')->exists())->toBeTrue();
});

test('initial administrator can be created with training content review permission', function () {
    $this->artisan('user:create-admin', [
        'email' => 'review-admin@example.com',
        '--name' => 'Review Admin',
        '--review-training-content' => true,
    ])
        ->expectsQuestion('管理员密码', 'StrongPassword123!')
        ->expectsQuestion('确认管理员密码', 'StrongPassword123!')
        ->expectsOutput('已创建管理员账号：review-admin@example.com')
        ->assertSuccessful();

    $administrator = User::query()->where('email', 'review-admin@example.com')->sole();

    expect($administrator->isAdministrator())->toBeTrue()
        ->and($administrator->canReviewTrainingContent())->toBeTrue();
});
