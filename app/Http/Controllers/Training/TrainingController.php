<?php

namespace App\Http\Controllers\Training;

use App\Actions\Training\EnsureDefaultTrainingCatalog;
use App\Http\Controllers\Controller;
use App\Models\LlmProvider;
use App\Models\TrainingSetting;
use App\Services\Auth\LocalCaptcha;
use App\Services\Training\TrainingUsageSummary;
use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrainingController extends Controller
{
    public function index(
        Request $request,
        EnsureDefaultTrainingCatalog $ensureDefaultTrainingCatalog,
        TrainingUsageSummary $trainingUsageSummary,
        LocalCaptcha $captcha,
    ): Response {
        $topic = $ensureDefaultTrainingCatalog();
        $setting = TrainingSetting::current();
        $activeProvider = LlmProvider::query()
            ->where('is_default', true)
            ->where('is_enabled', true)
            ->first();

        return Inertia::render('training/Index', [
            'topic' => [
                'id' => $topic->id,
                'title' => $topic->title,
                'description' => $topic->description,
                'version' => $topic->version,
            ],
            'scenarios' => $topic->scenarios->map(fn ($scenario): array => [
                'id' => $scenario->id,
                'title' => $scenario->title,
                'description' => $scenario->description,
                'situation_prompt' => $scenario->situation_prompt,
                'response_starter' => collect(DormitoryTrainingContent::scenarios())
                    ->firstWhere('slug', $scenario->slug)['response_starter'] ?? '',
            ])->values(),
            'aiProvider' => $setting->llm_mode === TrainingSetting::LLM_MODE_LIVE
                && $activeProvider?->hasApiKey() === true
                ? $activeProvider->name
                : null,
            'usage' => $request->user() !== null
                ? $trainingUsageSummary->forUser($request->user())
                : null,
            'captcha' => $request->user() !== null && $request->user()->hasVerifiedEmail()
                ? $captcha->challenge($request, 'training_session')
                : null,
        ]);
    }
}
