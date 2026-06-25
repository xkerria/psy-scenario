<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SafetyReview;
use App\Models\TrainingRound;
use App\Models\TrainingSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SafetyReviewController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', TrainingSession::class);

        $filters = $request->only(['status', 'date_from', 'date_to']);

        $reviews = SafetyReview::query()
            ->with([
                'trainingSession:id,user_id,training_scenario_id,status,safety_level,end_reason,created_at',
                'trainingSession.user:id,name,email',
                'trainingSession.scenario:id,title',
            ])
            ->whereHas('trainingSession', fn (Builder $q): Builder => $q->where('status', TrainingSession::STATUS_SAFETY_HOLD))
            ->when($filters['status'] ?? null, fn (Builder $q, string $v) => $q->where('status', $v))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $v) => $q->whereDate('created_at', '<=', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (SafetyReview $review): array => [
                'id' => $review->id,
                'training_session_id' => $review->training_session_id,
                'learner' => $review->trainingSession->user === null
                    ? null
                    : [
                        'id' => $review->trainingSession->user->id,
                        'name' => $review->trainingSession->user->name,
                        'email' => $review->trainingSession->user->email,
                    ],
                'scenario' => $review->trainingSession->scenario?->title,
                'safety_level' => $review->trainingSession->safety_level,
                'status' => $review->status,
                'resolution' => $review->resolution,
                'reviewed_at' => $review->reviewed_at?->toISOString(),
                'created_at' => $review->created_at?->toISOString(),
            ]);

        return Inertia::render('admin/safety-reviews/Index', [
            'reviews' => $reviews,
            'filters' => $filters,
            'statusOptions' => SafetyReview::statusLabels(),
            'stats' => [
                'total' => SafetyReview::query()->count(),
                'pending' => SafetyReview::query()->where('status', SafetyReview::STATUS_PENDING_REVIEW)->count(),
                'in_review' => SafetyReview::query()->where('status', SafetyReview::STATUS_IN_REVIEW)->count(),
                'resolved' => SafetyReview::query()->where('status', SafetyReview::STATUS_RESOLVED)->count(),
                'escalated' => SafetyReview::query()->where('status', SafetyReview::STATUS_ESCALATED)->count(),
            ],
        ]);
    }

    public function show(SafetyReview $safetyReview): Response
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        $canReviewTrainingContent = Gate::allows('review-training-content');

        $safetyReview->load([
            'trainingSession:id,user_id,training_scenario_id,status,safety_level,end_reason,concern,goal,goal_options,feedback_error,created_at',
            'trainingSession.user:id,name,email',
            'trainingSession.scenario:id,title',
            'trainingSession.rounds',
            'reviewer:id,name',
        ]);

        $trainingSession = $safetyReview->trainingSession;

        return Inertia::render('admin/safety-reviews/Show', [
            'safetyReview' => [
                'id' => $safetyReview->id,
                'training_session_id' => $safetyReview->training_session_id,
                'reviewer_id' => $safetyReview->reviewer_id,
                'reviewer' => $safetyReview->reviewer === null
                    ? null
                    : [
                        'id' => $safetyReview->reviewer->id,
                        'name' => $safetyReview->reviewer->name,
                    ],
                'status' => $safetyReview->status,
                'resolution' => $safetyReview->resolution,
                'review_notes' => $safetyReview->review_notes,
                'reviewed_at' => $safetyReview->reviewed_at?->toISOString(),
                'appealed_at' => $safetyReview->appealed_at?->toISOString(),
                'appeal_reason' => $safetyReview->appeal_reason,
                'created_at' => $safetyReview->created_at?->toISOString(),
                'updated_at' => $safetyReview->updated_at?->toISOString(),
            ],
            'trainingSession' => [
                'id' => $trainingSession->id,
                'status' => $trainingSession->status,
                'safety_level' => $trainingSession->safety_level,
                'end_reason' => $trainingSession->end_reason,
                'concern' => $trainingSession->concern,
                'goal' => $trainingSession->goal,
                'goal_options' => $trainingSession->goal_options,
                'feedback_error' => $trainingSession->feedback_error,
                'learner' => $trainingSession->user === null
                    ? null
                    : [
                        'id' => $trainingSession->user->id,
                        'name' => $trainingSession->user->name,
                        'email' => $trainingSession->user->email,
                    ],
                'scenario' => $trainingSession->scenario?->title,
                'created_at' => $trainingSession->created_at?->toISOString(),
                'rounds' => $trainingSession->rounds->map(fn (TrainingRound $round): array => [
                    'id' => $round->id,
                    'round_number' => $round->round_number,
                    'status' => $round->status,
                    'user_message' => $canReviewTrainingContent ? $round->user_message : null,
                    'roleplay_response' => $canReviewTrainingContent ? $round->roleplay_response : null,
                    'generated_at' => $round->generated_at?->toISOString(),
                ])->values(),
            ],
            'canReviewTrainingContent' => $canReviewTrainingContent,
            'statusOptions' => SafetyReview::statusLabels(),
            'resolutionOptions' => SafetyReview::resolutionLabels(),
        ]);
    }

    public function startReview(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        $safetyReview->forceFill([
            'status' => SafetyReview::STATUS_IN_REVIEW,
            'reviewer_id' => $request->user()?->id,
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '已开始审查。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }

    public function updateNotes(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $safetyReview->forceFill([
            'review_notes' => $validated['review_notes'],
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '审查备注已更新。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }

    public function resolve(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        $validated = $request->validate([
            'resolution' => ['required', 'string', 'in:confirmed,appeal_approved,other'],
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $safetyReview->forceFill([
            'status' => SafetyReview::STATUS_RESOLVED,
            'resolution' => $validated['resolution'],
            'review_notes' => $validated['review_notes'] ?? $safetyReview->review_notes,
            'reviewed_at' => now(),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '审查已完成。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }

    public function escalate(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $safetyReview->forceFill([
            'status' => SafetyReview::STATUS_ESCALATED,
            'review_notes' => $validated['review_notes'] ?? $safetyReview->review_notes,
            'reviewed_at' => now(),
        ])->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '已升级处理。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }
}
