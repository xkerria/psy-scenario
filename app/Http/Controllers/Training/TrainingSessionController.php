<?php

namespace App\Http\Controllers\Training;

use App\Contracts\TrainingFeedbackGenerator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Training\StoreTrainingSessionRequest;
use App\Http\Requests\Training\UpdateTrainingSessionRequest;
use App\Models\TrainingScenario;
use App\Models\TrainingSession;
use App\Services\Training\TrainingReportBuilder;
use App\Services\Training\TrainingSafetyClassifier;
use App\Support\Training\DormitoryTrainingContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TrainingSessionController extends Controller
{
    private const VISITOR_COOKIE = 'training_visitor_id';

    public function store(
        StoreTrainingSessionRequest $request,
        TrainingFeedbackGenerator $feedbackGenerator,
        TrainingSafetyClassifier $safetyClassifier,
    ): RedirectResponse {
        $validated = $request->validated();
        $scenario = TrainingScenario::query()
            ->with('topic')
            ->whereKey($validated['scenario_id'])
            ->firstOrFail();

        $visitorId = $this->visitorId($request);
        $deleteToken = Str::random(48);
        $safetyLevel = $safetyClassifier->classify($validated['original_response']);

        $trainingSession = TrainingSession::query()->create([
            'visitor_id' => $visitorId,
            'training_topic_id' => $scenario->training_topic_id,
            'training_scenario_id' => $scenario->id,
            'delete_token_hash' => hash('sha256', $deleteToken),
            'status' => $safetyLevel === 'normal'
                ? TrainingSession::STATUS_FEEDBACK_READY
                : TrainingSession::STATUS_SAFETY_HOLD,
            'concern' => $validated['concern'],
            'goal' => $validated['goal'],
            'original_response' => $validated['original_response'],
            'safety_level' => $safetyLevel,
            'expires_at' => now()->addDays(30),
        ]);

        if ($safetyLevel === 'normal') {
            $trainingSession->setRelation('scenario', $scenario);
            $trainingSession->setRelation('topic', $scenario->topic);
            $feedbackResult = $feedbackGenerator->generate($trainingSession);

            $trainingSession->forceFill([
                'feedback' => $feedbackResult->feedback,
                'feedback_provider' => $feedbackResult->provider,
                'feedback_model' => $feedbackResult->model,
                'prompt_version' => $feedbackResult->promptVersion,
            ])->save();
        }

        Cookie::queue(self::VISITOR_COOKIE, $visitorId, 60 * 24 * 30);

        return redirect()
            ->route('training.sessions.show', $trainingSession)
            ->with('deleteToken', $deleteToken);
    }

    public function show(Request $request, TrainingSession $trainingSession): Response
    {
        $this->authorizeVisitor($request, $trainingSession);

        $trainingSession->load(['topic', 'scenario']);

        return Inertia::render('training/Show', [
            'trainingSession' => $this->serializeTrainingSession($trainingSession),
        ]);
    }

    public function update(
        UpdateTrainingSessionRequest $request,
        TrainingSession $trainingSession,
        TrainingReportBuilder $reportBuilder,
    ): RedirectResponse {
        $this->authorizeVisitor($request, $trainingSession);

        if ($trainingSession->status === TrainingSession::STATUS_SAFETY_HOLD) {
            abort(422, '当前训练已进入安全分流，不能继续提交改写。');
        }

        $trainingSession->load(['topic', 'scenario']);
        $trainingSession->forceFill([
            'rewritten_response' => $request->validated('rewritten_response'),
            'status' => TrainingSession::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);
        $trainingSession->forceFill([
            'report' => $reportBuilder->build($trainingSession),
        ])->save();

        return redirect()->route('training.sessions.show', $trainingSession);
    }

    private function visitorId(Request $request): string
    {
        $visitorId = $request->cookie(self::VISITOR_COOKIE);

        if (is_string($visitorId) && Str::isUlid($visitorId)) {
            return $visitorId;
        }

        return (string) Str::ulid();
    }

    private function authorizeVisitor(Request $request, TrainingSession $trainingSession): void
    {
        abort_unless($request->cookie(self::VISITOR_COOKIE) === $trainingSession->visitor_id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeTrainingSession(TrainingSession $trainingSession): array
    {
        return [
            'id' => $trainingSession->id,
            'status' => $trainingSession->status,
            'safety_level' => $trainingSession->safety_level,
            'topic' => [
                'title' => $trainingSession->topic->title,
                'version' => $trainingSession->topic->version,
            ],
            'scenario' => [
                'title' => $trainingSession->scenario->title,
                'description' => $trainingSession->scenario->description,
                'situation_prompt' => $trainingSession->scenario->situation_prompt,
            ],
            'concern' => $trainingSession->concern,
            'concern_label' => DormitoryTrainingContent::concerns()[$trainingSession->concern] ?? $trainingSession->concern,
            'goal' => $trainingSession->goal,
            'goal_label' => DormitoryTrainingContent::goals()[$trainingSession->goal] ?? $trainingSession->goal,
            'original_response' => $trainingSession->original_response,
            'rewritten_response' => $trainingSession->rewritten_response,
            'feedback' => $trainingSession->feedback,
            'report' => $trainingSession->report,
            'feedback_provider' => $trainingSession->feedback_provider,
            'feedback_model' => $trainingSession->feedback_model,
            'prompt_version' => $trainingSession->prompt_version,
        ];
    }
}
