<?php

use App\Http\Controllers\Admin\ActivatePromptTemplateController;
use App\Http\Controllers\Admin\ArchivePromptTemplateController;
use App\Http\Controllers\Admin\DeletePromptTemplateController;
use App\Http\Controllers\Admin\EmergencyContactController;
use App\Http\Controllers\Admin\FreezeLearnerController;
use App\Http\Controllers\Admin\InviteLearnerController;
use App\Http\Controllers\Admin\LearnerController;
use App\Http\Controllers\Admin\LlmModeController;
use App\Http\Controllers\Admin\LlmUsageController;
use App\Http\Controllers\Admin\PromptEvaluationController as AdminPromptEvaluationController;
use App\Http\Controllers\Admin\PromptTemplateController as AdminPromptTemplateController;
use App\Http\Controllers\Admin\PromptTemplateEvaluationController;
use App\Http\Controllers\Admin\RegenerateSafetyKeywordsController;
use App\Http\Controllers\Admin\ResolveAppealController;
use App\Http\Controllers\Admin\RestorePromptTemplateController;
use App\Http\Controllers\Admin\RiskControlController;
use App\Http\Controllers\Admin\SafetyKeywordController;
use App\Http\Controllers\Admin\SafetyReviewController;
use App\Http\Controllers\Admin\TrainingSessionController as AdminTrainingSessionController;
use App\Http\Controllers\Admin\UsageControlController;
use App\Http\Controllers\Admin\VerifyLearnerEmailController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DefaultLlmProviderController;
use App\Http\Controllers\LlmProviderController;
use App\Http\Controllers\QueueMonitorController;
use App\Http\Controllers\TestLlmProviderConnectionController;
use App\Http\Controllers\Training\AppealSafetyHoldController;
use App\Http\Controllers\Training\DeleteTrainingSessionController;
use App\Http\Controllers\Training\RetryTrainingSessionController;
use App\Http\Controllers\Training\StopTrainingSessionController;
use App\Http\Controllers\Training\TrainingController;
use App\Http\Controllers\Training\TrainingRoundController;
use App\Http\Controllers\Training\TrainingSessionConcernController;
use App\Http\Controllers\Training\TrainingSessionController;
use App\Http\Controllers\Training\TrainingSessionGoalController;
use App\Http\Controllers\TrainingSettingController;
use App\Http\Middleware\AuditAdminRequest;
use App\Http\Middleware\VerifyLocalCaptcha;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('terms', 'legal/Terms', [
    'version' => config('registration.terms_version'),
])->name('terms');
Route::inertia('privacy', 'legal/Privacy', [
    'version' => config('registration.privacy_version'),
])->name('privacy');
Route::inertia('ai-usage', 'legal/AiUsage', [
    'version' => config('registration.ai_usage_version'),
])->name('ai-usage');

Route::get('training', [TrainingController::class, 'index'])->name('training.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('training/sessions', [TrainingSessionController::class, 'index'])
        ->name('training.sessions.index');
    Route::post('training/sessions', [TrainingSessionController::class, 'store'])
        ->middleware([VerifyLocalCaptcha::class, 'throttle:training-session-create'])
        ->name('training.sessions.store');
    Route::get('training/sessions/{trainingSession}', [TrainingSessionController::class, 'show'])
        ->name('training.sessions.show');
    Route::patch('training/sessions/{trainingSession}/concern', TrainingSessionConcernController::class)
        ->middleware('throttle:20,1')
        ->name('training.sessions.concern');
    Route::patch('training/sessions/{trainingSession}/goal', TrainingSessionGoalController::class)
        ->middleware('throttle:20,1')
        ->name('training.sessions.goal');
    Route::post('training/sessions/{trainingSession}/rounds', [TrainingRoundController::class, 'store'])
        ->middleware('throttle:training-round-submit')
        ->name('training.sessions.rounds.store');
    Route::post('training/sessions/{trainingSession}/stop', StopTrainingSessionController::class)
        ->middleware('throttle:10,1')
        ->name('training.sessions.stop');
    Route::post('training/sessions/{trainingSession}/retry', RetryTrainingSessionController::class)
        ->middleware('throttle:10,1')
        ->name('training.sessions.retry');
    Route::post('training/sessions/{trainingSession}/appeal', AppealSafetyHoldController::class)
        ->name('training.sessions.appeal');
    Route::delete('training/sessions/{trainingSession}', DeleteTrainingSessionController::class)
        ->middleware('throttle:10,1')
        ->name('training.sessions.destroy');
});

Route::middleware(['auth', 'verified', 'can:access-admin', AuditAdminRequest::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('queue-monitor', QueueMonitorController::class)->name('queue-monitor');

    Route::get('admin/training-sessions', [AdminTrainingSessionController::class, 'index'])
        ->name('admin.training-sessions.index');
    Route::get('admin/training-sessions/{trainingSession}', [AdminTrainingSessionController::class, 'show'])
        ->name('admin.training-sessions.show');

    Route::get('admin/learners', [LearnerController::class, 'index'])
        ->name('admin.learners.index');
    Route::post('admin/learners', [LearnerController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('admin.learners.store');
    Route::post('admin/learners/{learner}/invite', InviteLearnerController::class)
        ->middleware('throttle:10,1')
        ->name('admin.learners.invite');
    Route::post('admin/learners/{learner}/verify-email', VerifyLearnerEmailController::class)
        ->name('admin.learners.verify-email');
    Route::patch('admin/learners/{learner}/freeze', FreezeLearnerController::class)
        ->middleware('throttle:20,1')
        ->name('admin.learners.freeze');

    Route::get('admin/risk-controls', RiskControlController::class)
        ->name('admin.risk-controls.index');

    Route::get('admin/prompt-evaluations', [AdminPromptEvaluationController::class, 'index'])
        ->name('admin.prompt-evaluations.index');
    Route::get('admin/prompt-evaluations/{promptTestCase}', [AdminPromptEvaluationController::class, 'show'])
        ->name('admin.prompt-evaluations.show');

    Route::get('admin/prompt-templates', [AdminPromptTemplateController::class, 'index'])
        ->name('admin.prompt-templates.index');
    Route::get('admin/prompt-templates/{promptTemplate}', [AdminPromptTemplateController::class, 'edit'])
        ->name('admin.prompt-templates.edit');
    Route::patch('admin/prompt-templates/{promptTemplate}', [AdminPromptTemplateController::class, 'update'])
        ->name('admin.prompt-templates.update');
    Route::post('admin/prompt-templates/{promptTemplate}/evaluations', PromptTemplateEvaluationController::class)
        ->middleware('throttle:10,1')
        ->name('admin.prompt-templates.evaluations.store');
    Route::post('admin/prompt-templates/{promptTemplate}/activate', ActivatePromptTemplateController::class)
        ->name('admin.prompt-templates.activate');
    Route::post('admin/prompt-templates/{promptTemplate}/archive', ArchivePromptTemplateController::class)
        ->name('admin.prompt-templates.archive');
    Route::post('admin/prompt-templates/{promptTemplate}/restore', RestorePromptTemplateController::class)
        ->name('admin.prompt-templates.restore');
    Route::delete('admin/prompt-templates/{promptTemplate}', DeletePromptTemplateController::class)
        ->name('admin.prompt-templates.destroy');

    Route::get('admin/safety-keywords', [SafetyKeywordController::class, 'index'])
        ->name('admin.safety-keywords.index');
    Route::get('admin/safety-keywords/create', [SafetyKeywordController::class, 'create'])
        ->name('admin.safety-keywords.create');
    Route::post('admin/safety-keywords', [SafetyKeywordController::class, 'store'])
        ->name('admin.safety-keywords.store');
    Route::get('admin/safety-keywords/{safetyKeyword}/edit', [SafetyKeywordController::class, 'edit'])
        ->name('admin.safety-keywords.edit');
    Route::patch('admin/safety-keywords/{safetyKeyword}', [SafetyKeywordController::class, 'update'])
        ->name('admin.safety-keywords.update');
    Route::delete('admin/safety-keywords/{safetyKeyword}', [SafetyKeywordController::class, 'destroy'])
        ->name('admin.safety-keywords.destroy');
    Route::post('admin/safety-keywords/regenerate', RegenerateSafetyKeywordsController::class)
        ->middleware('throttle:5,1')
        ->name('admin.safety-keywords.regenerate');

    Route::get('admin/emergency-contacts', [EmergencyContactController::class, 'index'])
        ->name('admin.emergency-contacts.index');
    Route::get('admin/emergency-contacts/create', [EmergencyContactController::class, 'create'])
        ->name('admin.emergency-contacts.create');
    Route::post('admin/emergency-contacts', [EmergencyContactController::class, 'store'])
        ->name('admin.emergency-contacts.store');
    Route::get('admin/emergency-contacts/{emergencyContact}/edit', [EmergencyContactController::class, 'edit'])
        ->name('admin.emergency-contacts.edit');
    Route::patch('admin/emergency-contacts/{emergencyContact}', [EmergencyContactController::class, 'update'])
        ->name('admin.emergency-contacts.update');
    Route::delete('admin/emergency-contacts/{emergencyContact}', [EmergencyContactController::class, 'destroy'])
        ->name('admin.emergency-contacts.destroy');

    Route::get('admin/safety-reviews', [SafetyReviewController::class, 'index'])
        ->name('admin.safety-reviews.index');
    Route::get('admin/safety-reviews/{safetyReview}', [SafetyReviewController::class, 'show'])
        ->name('admin.safety-reviews.show');
    Route::post('admin/safety-reviews/{safetyReview}/start-review', [SafetyReviewController::class, 'startReview'])
        ->name('admin.safety-reviews.start-review');
    Route::patch('admin/safety-reviews/{safetyReview}/notes', [SafetyReviewController::class, 'updateNotes'])
        ->name('admin.safety-reviews.update-notes');
    Route::post('admin/safety-reviews/{safetyReview}/resolve', [SafetyReviewController::class, 'resolve'])
        ->name('admin.safety-reviews.resolve');
    Route::post('admin/safety-reviews/{safetyReview}/escalate', [SafetyReviewController::class, 'escalate'])
        ->name('admin.safety-reviews.escalate');
    Route::post('admin/safety-reviews/{safetyReview}/approve-appeal', [ResolveAppealController::class, 'approve'])
        ->name('admin.safety-reviews.approve-appeal');
    Route::post('admin/safety-reviews/{safetyReview}/deny-appeal', [ResolveAppealController::class, 'deny'])
        ->name('admin.safety-reviews.deny-appeal');

    Route::get('llm-providers', [LlmProviderController::class, 'index'])->name('llm-providers.index');
    Route::post('llm-providers', [LlmProviderController::class, 'store'])
        ->name('llm-providers.store');
    Route::patch('llm-providers/{llmProvider}', [LlmProviderController::class, 'update'])
        ->name('llm-providers.update');
    Route::patch('llm-providers/{llmProvider}/default', DefaultLlmProviderController::class)
        ->name('llm-providers.default');
    Route::post('llm-providers/{llmProvider}/test-connection', TestLlmProviderConnectionController::class)
        ->middleware('throttle:10,1')
        ->name('llm-providers.test-connection');

    Route::get('training-settings', [TrainingSettingController::class, 'edit'])
        ->name('training-settings.edit');
    Route::patch('training-settings', [TrainingSettingController::class, 'update'])
        ->name('training-settings.update');

    Route::get('admin/usage-controls', [UsageControlController::class, 'edit'])
        ->name('admin.usage-controls.edit');
    Route::patch('admin/usage-controls', [UsageControlController::class, 'update'])
        ->name('admin.usage-controls.update');
    Route::patch('admin/usage-controls/llm-mode', LlmModeController::class)
        ->name('admin.usage-controls.mode');
    Route::get('admin/llm-usage', [LlmUsageController::class, 'index'])
        ->name('admin.llm-usage.index');
});

require __DIR__.'/settings.php';
