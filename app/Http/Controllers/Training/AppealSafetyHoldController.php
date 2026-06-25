<?php

namespace App\Http\Controllers\Training;

use App\Http\Controllers\Controller;
use App\Models\SafetyReview;
use App\Models\TrainingSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class AppealSafetyHoldController extends Controller
{
    public function __invoke(
        Request $request,
        TrainingSession $trainingSession,
    ): RedirectResponse {
        Gate::authorize('view', $trainingSession);

        abort_unless($trainingSession->status === TrainingSession::STATUS_SAFETY_HOLD, 422, '仅 safety_hold 状态可申诉。');

        $safetyReview = SafetyReview::query()
            ->where('training_session_id', $trainingSession->id)
            ->first();

        abort_if($safetyReview === null, 404, '未找到安全审查记录。');
        abort_if($safetyReview->isAppealed(), 422, '已提交过申诉，请等待管理员审核。');

        $validated = $request->validate([
            'appeal_reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        DB::transaction(function () use ($trainingSession, $safetyReview, $validated): void {
            $lockedSession = TrainingSession::query()
                ->lockForUpdate()
                ->findOrFail($trainingSession->id);

            abort_unless($lockedSession->status === TrainingSession::STATUS_SAFETY_HOLD, 422, '仅 safety_hold 状态可申诉。');

            $lockedReview = SafetyReview::query()
                ->lockForUpdate()
                ->findOrFail($safetyReview->id);

            abort_if($lockedReview->isAppealed(), 422, '已提交过申诉，请等待管理员审核。');

            $lockedReview->forceFill([
                'appealed_at' => now(),
                'appeal_reason' => $validated['appeal_reason'],
                'status' => SafetyReview::STATUS_PENDING_REVIEW,
                'reviewer_id' => null,
                'resolution' => null,
                'reviewed_at' => null,
            ])->save();
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => '复核申请已提交，管理员正在审核中。',
        ]);

        return to_route('training.sessions.show', $trainingSession);
    }
}
