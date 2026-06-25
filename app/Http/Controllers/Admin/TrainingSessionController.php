<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexTrainingSessionRequest;
use App\Models\SafetyReview;
use App\Models\TrainingRound;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    public function index(IndexTrainingSessionRequest $request): Response
    {
        Gate::authorize('viewAny', TrainingSession::class);

        $validated = $request->validated();

        $sessions = TrainingSession::query()
            ->select([
                'id',
                'user_id',
                'visitor_id',
                'training_topic_id',
                'training_scenario_id',
                'status',
                'concern',
                'goal',
                'goal_options',
                'max_rounds',
                'completed_rounds',
                'end_reason',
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
                'user:id,name,email',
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
                        ->orWhere('visitor_id', 'like', $search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery): Builder => $userQuery
                            ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%')),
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
                'processing' => TrainingSession::query()->whereIn('status', TrainingSession::PROCESSING_STATUSES)->count(),
                'completed' => TrainingSession::query()->where('status', TrainingSession::STATUS_COMPLETED)->count(),
                'safety_hold' => TrainingSession::query()->where('status', TrainingSession::STATUS_SAFETY_HOLD)->count(),
                'today' => TrainingSession::query()->whereDate('created_at', today())->count(),
                'pending_review' => SafetyReview::query()->where('status', SafetyReview::STATUS_PENDING_REVIEW)->count(),
            ],
        ]);
    }

    public function show(Request $request, TrainingSession $trainingSession): Response
    {
        Gate::authorize('view', $trainingSession);

        $trainingSession->load([
            'topic',
            'scenario',
            'user:id,name,email',
            'latestLlmCall',
            'rounds',
            'llmUsageLedgers' => fn ($query) => $query->latest()->limit(20),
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
        $goalOption = collect($session->goal_options)->firstWhere('value', $session->goal);

        return [
            'id' => $session->id,
            'visitor_id' => $session->visitor_id,
            'learner' => $session->user === null
                ? null
                : [
                    'id' => $session->user->id,
                    'name' => $session->user->name,
                    'email' => $session->user->email,
                ],
            'status' => $session->status,
            'safety_level' => $session->safety_level,
            'topic' => $session->topic->title,
            'scenario' => $session->scenario->title,
            'concern' => DormitoryTrainingContent::concerns()[$session->concern] ?? $session->concern,
            'goal' => is_array($goalOption) ? $goalOption['label'] : $session->goal,
            'completed_rounds' => $session->completed_rounds,
            'max_rounds' => $session->max_rounds,
            'end_reason' => $session->end_reason,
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
        $canReviewTrainingContent = Gate::allows('review-training-content');

        return [
            ...$this->summary($session),
            'can_review_training_content' => $canReviewTrainingContent,
            'topic_version' => $session->topic->version,
            'scenario_description' => $session->scenario->description,
            'situation_prompt' => $session->scenario->situation_prompt,
            'original_response' => $canReviewTrainingContent ? $session->original_response : null,
            'opening_message' => $canReviewTrainingContent ? $session->opening_message : null,
            'report' => $canReviewTrainingContent ? $session->report : null,
            'prompt_version' => $session->prompt_version,
            'feedback_error' => $session->feedback_error,
            'feedback_started_at' => $session->feedback_started_at?->toISOString(),
            'report_started_at' => $session->report_started_at?->toISOString(),
            'report_generated_at' => $session->report_generated_at?->toISOString(),
            'expires_at' => $session->expires_at?->toISOString(),
            'rounds' => $session->rounds->map(fn (TrainingRound $round): array => [
                'id' => $round->id,
                'round_number' => $round->round_number,
                'status' => $round->status,
                'user_message' => $canReviewTrainingContent ? $round->user_message : null,
                'roleplay_response' => $canReviewTrainingContent ? $round->roleplay_response : null,
                'coach_feedback' => $canReviewTrainingContent ? $round->coach_feedback : null,
                'error' => $round->error,
                'provider' => $round->feedback_provider,
                'model' => $round->feedback_model,
                'generated_at' => $round->generated_at?->toISOString(),
            ])->values(),
            'llm_calls' => $session->llmUsageLedgers->map(fn ($call): array => [
                'id' => $call->id,
                'operation' => $call->operation,
                'provider' => $call->provider,
                'model' => $call->model,
                'status' => $call->status,
                'duration_ms' => $call->duration_ms,
                'input_tokens' => $call->input_tokens,
                'output_tokens' => $call->output_tokens,
                'charged_tokens' => $call->charged_tokens,
                'estimated_cost' => $call->estimated_cost,
                'attempt' => $call->attempt,
                'error_type' => $call->error_type,
                'http_status' => $call->http_status,
                'fallback_type' => $call->fallback_type,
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
            TrainingSession::STATUS_SELECTING_CONCERN => '选择卡点',
            TrainingSession::STATUS_GENERATING_GOALS => '生成目标中',
            TrainingSession::STATUS_SELECTING_GOAL => '选择目标',
            TrainingSession::STATUS_TRAINING => '对话训练中',
            TrainingSession::STATUS_SAFETY_PROCESSING => '安全检查中',
            TrainingSession::STATUS_ROUND_PROCESSING => '生成回应中',
            TrainingSession::STATUS_REPORT_PROCESSING => '生成报告中',
            TrainingSession::STATUS_FAILED => '处理失败',
            TrainingSession::STATUS_SAFETY_HOLD => '安全分流',
            TrainingSession::STATUS_COMPLETED => '已完成',
        ];
    }
}
