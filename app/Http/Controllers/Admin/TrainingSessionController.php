<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexTrainingSessionRequest;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    public function index(IndexTrainingSessionRequest $request): Response
    {
        $validated = $request->validated();

        $sessions = TrainingSession::query()
            ->select([
                'id',
                'visitor_id',
                'training_topic_id',
                'training_scenario_id',
                'status',
                'concern',
                'goal',
                'safety_level',
                'feedback_provider',
                'feedback_model',
                'feedback_generated_at',
                'completed_at',
                'created_at',
            ])
            ->with([
                'topic:id,title',
                'scenario:id,title',
                'latestLlmCall',
            ])
            ->when(
                $validated['status'] ?? null,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $validated['scenario_id'] ?? null,
                fn (Builder $query, string $scenarioId): Builder => $query->where('training_scenario_id', $scenarioId),
            )
            ->when(
                $validated['search'] ?? null,
                fn (Builder $query, string $search): Builder => $query->where(
                    fn (Builder $nested): Builder => $nested
                        ->where('id', 'like', $search.'%')
                        ->orWhere('visitor_id', 'like', $search.'%'),
                ),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (TrainingSession $session): array => $this->summary($session));

        return Inertia::render('admin/training-sessions/Index', [
            'sessions' => $sessions,
            'filters' => [
                'status' => $validated['status'] ?? '',
                'scenario_id' => $validated['scenario_id'] ?? '',
                'search' => $validated['search'] ?? '',
            ],
            'statusOptions' => $this->statusOptions(),
            'scenarios' => TrainingScenario::query()
                ->select(['id', 'title'])
                ->where('is_active', true)
                ->whereHas('topic', fn (Builder $query): Builder => $query->where('is_active', true))
                ->orderBy('sort_order')
                ->get(),
            'stats' => [
                'total' => TrainingSession::query()->count(),
                'processing' => TrainingSession::query()->where('status', TrainingSession::STATUS_PROCESSING)->count(),
                'completed' => TrainingSession::query()->where('status', TrainingSession::STATUS_COMPLETED)->count(),
                'safety_hold' => TrainingSession::query()->where('status', TrainingSession::STATUS_SAFETY_HOLD)->count(),
                'today' => TrainingSession::query()->whereDate('created_at', today())->count(),
            ],
        ]);
    }

    public function show(Request $request, TrainingSession $trainingSession): Response
    {
        abort_unless($request->user() !== null, 403);

        $trainingSession->load([
            'topic',
            'scenario',
            'latestLlmCall',
            'llmCalls' => fn ($query) => $query->latest()->limit(20),
        ]);

        return Inertia::render('admin/training-sessions/Show', [
            'trainingSession' => $this->detail($trainingSession),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(TrainingSession $session): array
    {
        return [
            'id' => $session->id,
            'visitor_id' => $session->visitor_id,
            'status' => $session->status,
            'safety_level' => $session->safety_level,
            'topic' => $session->topic->title,
            'scenario' => $session->scenario->title,
            'concern' => DormitoryTrainingContent::concerns()[$session->concern] ?? $session->concern,
            'goal' => DormitoryTrainingContent::goals()[$session->goal] ?? $session->goal,
            'provider' => $session->feedback_provider,
            'model' => $session->feedback_model,
            'duration_ms' => $session->latestLlmCall?->duration_ms,
            'created_at' => $session->created_at?->toISOString(),
            'feedback_generated_at' => $session->feedback_generated_at?->toISOString(),
            'completed_at' => $session->completed_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function detail(TrainingSession $session): array
    {
        return [
            ...$this->summary($session),
            'topic_version' => $session->topic->version,
            'scenario_description' => $session->scenario->description,
            'situation_prompt' => $session->scenario->situation_prompt,
            'original_response' => $session->original_response,
            'rewritten_response' => $session->rewritten_response,
            'feedback' => $session->feedback,
            'report' => $session->report,
            'prompt_version' => $session->prompt_version,
            'feedback_error' => $session->feedback_error,
            'feedback_started_at' => $session->feedback_started_at?->toISOString(),
            'expires_at' => $session->expires_at?->toISOString(),
            'llm_calls' => $session->llmCalls->map(fn ($call): array => [
                'id' => $call->id,
                'provider' => $call->provider,
                'model' => $call->model,
                'status' => $call->status,
                'duration_ms' => $call->duration_ms,
                'input_tokens' => $call->input_tokens,
                'output_tokens' => $call->output_tokens,
                'error_type' => $call->error_type,
                'http_status' => $call->http_status,
                'created_at' => $call->created_at?->toISOString(),
            ])->values(),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        return [
            TrainingSession::STATUS_PROCESSING => 'AI 分析中',
            TrainingSession::STATUS_FEEDBACK_READY => '待改写',
            TrainingSession::STATUS_FEEDBACK_FAILED => '生成失败',
            TrainingSession::STATUS_SAFETY_HOLD => '安全分流',
            TrainingSession::STATUS_COMPLETED => '已完成',
        ];
    }
}
