<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SafetyReview;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ResolveAppealController extends Controller
{
    /**
     * 批准申诉——恢复训练。
     */
    public function approve(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        abort_unless($safetyReview->isAppealed(), 422, '该审查记录无申诉。');
        abort_if(
            $safetyReview->status === SafetyReview::STATUS_RESOLVED && $safetyReview->resolution === SafetyReview::RESOLUTION_APPEAL_APPROVED,
            422,
            '该申诉已被批准。',
        );

        DB::transaction(function () use ($request, $safetyReview): void {
            $lockedReview = SafetyReview::query()
                ->lockForUpdate()
                ->findOrFail($safetyReview->id);

            abort_unless($lockedReview->isAppealed(), 422, '该审查记录无申诉。');
            abort_if(
                $lockedReview->status === SafetyReview::STATUS_RESOLVED && $lockedReview->resolution === SafetyReview::RESOLUTION_APPEAL_APPROVED,
                422,
                '该申诉已被批准。',
            );

            $trainingSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($lockedReview->training_session_id);

            $trainingSession->forceFill([
                'status' => TrainingSession::STATUS_TRAINING,
                'end_reason' => null,
                'feedback_error' => null,
                'safety_level' => 'flagged',
                'completed_at' => null,
            ])->save();

            $lockedReview->forceFill([
                'status' => SafetyReview::STATUS_RESOLVED,
                'resolution' => SafetyReview::RESOLUTION_APPEAL_APPROVED,
                'review_notes' => $request->input('review_notes'),
                'reviewer_id' => $request->user()?->id,
                'reviewed_at' => now(),
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '申诉已批准，训练已恢复。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }

    /**
     * 驳回申诉。
     */
    public function deny(Request $request, SafetyReview $safetyReview): RedirectResponse
    {
        Gate::authorize('view', $safetyReview->trainingSession);

        abort_unless($safetyReview->isAppealed(), 422, '该审查记录无申诉。');

        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $safetyReview, $validated): void {
            $lockedReview = SafetyReview::query()
                ->lockForUpdate()
                ->findOrFail($safetyReview->id);

            abort_unless($lockedReview->isAppealed(), 422, '该审查记录无申诉。');

            $lockedReview->forceFill([
                'review_notes' => $validated['review_notes'],
                'reviewer_id' => $request->user()?->id,
                'reviewed_at' => now(),
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => '申诉已驳回。',
        ]);

        return to_route('admin.safety-reviews.show', $safetyReview);
    }
}
