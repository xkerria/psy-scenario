<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Training\DeleteUserTrainingData;
use App\Http\Controllers\Controller;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Data', [
            'trainingSessionCount' => $request->user()
                ->trainingSessions()
                ->count(),
            'latestTrainingSessionAt' => $request->user()
                ->trainingSessions()
                ->latest('updated_at')
                ->value('updated_at')?->toISOString(),
        ]);
    }

    public function download(Request $request): StreamedResponse
    {
        $user = $request->user();
        $exportedAt = now();

        $sessions = TrainingSession::query()
            ->whereBelongsTo($user)
            ->with([
                'topic:id,slug,version,title,description',
                'scenario:id,slug,title,description',
                'rounds:id,training_session_id,round_number,status,user_message,roleplay_response,coach_feedback,feedback_provider,feedback_model,prompt_version,error,generated_at,created_at,updated_at',
                'llmUsageLedgers:id,training_session_id,operation,provider,model,prompt_version,status,estimated_tokens,reserved_tokens,input_tokens,output_tokens,charged_tokens,duration_ms,attempt,error_type,http_status,fallback_type,fallback_reason,estimated_cost,pricing_currency,created_at',
            ])
            ->latest('created_at')
            ->get()
            ->map(fn (TrainingSession $session): array => [
                'id' => $session->id,
                'status' => $session->status,
                'topic' => $session->topic?->only(['slug', 'version', 'title', 'description']),
                'scenario' => $session->scenario?->only(['slug', 'title', 'description']),
                'concern' => $session->concern,
                'goal' => $session->goal,
                'goal_options' => $session->goal_options,
                'opening_message' => $session->opening_message,
                'max_rounds' => $session->max_rounds,
                'completed_rounds' => $session->completed_rounds,
                'end_reason' => $session->end_reason,
                'safety_level' => $session->safety_level,
                'final_feedback' => $session->feedback,
                'report' => $session->report,
                'feedback_provider' => $session->feedback_provider,
                'feedback_model' => $session->feedback_model,
                'prompt_version' => $session->prompt_version,
                'completed_at' => $session->completed_at?->toISOString(),
                'expires_at' => $session->expires_at?->toISOString(),
                'created_at' => $session->created_at?->toISOString(),
                'updated_at' => $session->updated_at?->toISOString(),
                'rounds' => $session->rounds->map(fn ($round): array => [
                    'round_number' => $round->round_number,
                    'status' => $round->status,
                    'user_message' => $round->user_message,
                    'roleplay_response' => $round->roleplay_response,
                    'coach_feedback' => $round->coach_feedback,
                    'feedback_provider' => $round->feedback_provider,
                    'feedback_model' => $round->feedback_model,
                    'prompt_version' => $round->prompt_version,
                    'error' => $round->error,
                    'generated_at' => $round->generated_at?->toISOString(),
                    'created_at' => $round->created_at?->toISOString(),
                    'updated_at' => $round->updated_at?->toISOString(),
                ])->values(),
                'llm_usage' => $session->llmUsageLedgers->map(fn ($ledger): array => [
                    'operation' => $ledger->operation,
                    'provider' => $ledger->provider,
                    'model' => $ledger->model,
                    'prompt_version' => $ledger->prompt_version,
                    'status' => $ledger->status,
                    'estimated_tokens' => $ledger->estimated_tokens,
                    'reserved_tokens' => $ledger->reserved_tokens,
                    'input_tokens' => $ledger->input_tokens,
                    'output_tokens' => $ledger->output_tokens,
                    'charged_tokens' => $ledger->charged_tokens,
                    'duration_ms' => $ledger->duration_ms,
                    'attempt' => $ledger->attempt,
                    'error_type' => $ledger->error_type,
                    'http_status' => $ledger->http_status,
                    'fallback_type' => $ledger->fallback_type,
                    'fallback_reason' => $ledger->fallback_reason,
                    'estimated_cost' => $ledger->estimated_cost,
                    'pricing_currency' => $ledger->pricing_currency,
                    'created_at' => $ledger->created_at?->toISOString(),
                ])->values(),
            ])
            ->values();

        $payload = [
            'exported_at' => $exportedAt->toISOString(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'registration_source' => $user->registration_source,
                'consent_version' => $user->consent_version,
                'terms_version' => $user->terms_version,
                'privacy_version' => $user->privacy_version,
                'ai_usage_version' => $user->ai_usage_version,
                'consented_at' => $user->consented_at?->toISOString(),
                'created_at' => $user->created_at?->toISOString(),
            ],
            'training_sessions' => $sessions,
        ];

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, 'psy-scenario-training-data.json', [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function destroyTraining(Request $request, DeleteUserTrainingData $deleteUserTrainingData): RedirectResponse
    {
        $deletedCount = $deleteUserTrainingData($request->user());

        return to_route('data.edit')->with('toast', [
            'type' => 'success',
            'message' => $deletedCount > 0
                ? "已删除 {$deletedCount} 条训练记录。"
                : '当前没有可删除的训练记录。',
        ]);
    }
}
